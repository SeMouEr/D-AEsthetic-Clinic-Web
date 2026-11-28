<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SequenceManagerService
{
    /**
     * Normalize all items of a model to have a dense 1..N sort_order.
     *
     * @param  class-string<Model>  $modelClass
     */
    public function normalize(string $modelClass): void
    {
        DB::transaction(function () use ($modelClass): void {
            $items = $modelClass::query()
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            $order = 1;
            foreach ($items as $item) {
                if ((int) $item->sort_order !== $order) {
                    $item->updateQuietly(['sort_order' => $order]);
                }
                $order++;
            }
        });
    }

    /**
     * Get the next available sort order for a new item (count + 1).
     *
     * @param  class-string<Model>  $modelClass
     */
    public function getNextOrder(string $modelClass): int
    {
        return (int) $modelClass::count() + 1;
    }

    /**
     * Get the maximum allowed sort order for an existing item (count).
     *
     * @param  class-string<Model>  $modelClass
     */
    public function getMaxOrder(string $modelClass): int
    {
        $count = (int) $modelClass::count();

        return max(1, $count);
    }

    /**
     * Prepare a position for inserting a new item.
     * If $targetOrder is null or outside 1..(count+1), it clamps to count + 1.
     * If $targetOrder <= count, items >= $targetOrder are shifted up (+1).
     *
     * @param  class-string<Model>  $modelClass
     */
    public function insertAt(string $modelClass, ?int $targetOrder = null): int
    {
        return DB::transaction(function () use ($modelClass, $targetOrder): int {
            $count = (int) $modelClass::count();

            if ($targetOrder === null || $targetOrder < 1 || $targetOrder > $count + 1) {
                return $count + 1;
            }

            $modelClass::query()
                ->where('sort_order', '>=', $targetOrder)
                ->increment('sort_order');

            return $targetOrder;
        });
    }

    /**
     * Reorder an existing model to a new sort_order.
     * Shifts intermediate items so there are no collisions and no gaps.
     */
    public function reorder(Model $model, int $newOrder): void
    {
        DB::transaction(function () use ($model, $newOrder): void {
            $modelClass = get_class($model);
            $count = (int) $modelClass::count();

            $targetOrder = max(1, min($newOrder, $count));
            $oldOrder = (int) $model->sort_order;

            if ($oldOrder === $targetOrder) {
                return;
            }

            if ($targetOrder < $oldOrder) {
                // Moving up: shift items in [targetOrder, oldOrder - 1] up by 1
                $modelClass::query()
                    ->where('id', '!=', $model->id)
                    ->where('sort_order', '>=', $targetOrder)
                    ->where('sort_order', '<', $oldOrder)
                    ->increment('sort_order');
            } else {
                // Moving down: shift items in [oldOrder + 1, targetOrder] down by 1
                $modelClass::query()
                    ->where('id', '!=', $model->id)
                    ->where('sort_order', '>', $oldOrder)
                    ->where('sort_order', '<=', $targetOrder)
                    ->decrement('sort_order');
            }

            $model->updateQuietly(['sort_order' => $targetOrder]);
        });
    }

    /**
     * Adjust sort orders after an item is deleted.
     * Decrements the sort order of all items that were after the deleted item.
     *
     * @param  class-string<Model>  $modelClass
     */
    public function shiftAfterDelete(string $modelClass, int $deletedOrder): void
    {
        DB::transaction(function () use ($modelClass, $deletedOrder): void {
            $modelClass::query()
                ->where('sort_order', '>', $deletedOrder)
                ->decrement('sort_order');
        });
    }

    /**
     * Move an item one position up (lower sort_order number, e.g. 3 -> 2).
     */
    public function moveUp(Model $model): bool
    {
        return DB::transaction(function () use ($model): bool {
            $modelClass = get_class($model);
            $this->normalize($modelClass);
            $model->refresh();

            $currentOrder = (int) $model->sort_order;
            if ($currentOrder <= 1) {
                return false;
            }

            $this->reorder($model, $currentOrder - 1);
            $this->normalize($modelClass);

            return true;
        });
    }

    /**
     * Move an item one position down (higher sort_order number, e.g. 2 -> 3).
     */
    public function moveDown(Model $model): bool
    {
        return DB::transaction(function () use ($model): bool {
            $modelClass = get_class($model);
            $this->normalize($modelClass);
            $model->refresh();

            $currentOrder = (int) $model->sort_order;
            $maxOrder = (int) $modelClass::count();

            if ($currentOrder >= $maxOrder) {
                return false;
            }

            $this->reorder($model, $currentOrder + 1);
            $this->normalize($modelClass);

            return true;
        });
    }
}
