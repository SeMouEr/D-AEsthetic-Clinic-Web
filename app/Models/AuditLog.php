<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'actor_name',
        'action',
        'module',
        'record_id',
        'old_values',
        'new_values',
        'description',
        'ip_address',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record an audit trail entry.
     */
    public static function record(
        mixed $action,
        ?string $module = null,
        ?string $recordId = null,
        mixed $oldValues = null,
        mixed $newValues = null,
        ?string $description = null,
        ?int $userId = null,
        ?string $actorName = null,
        ?string $ipAddress = null
    ): self {
        if ($action instanceof User) {
            $user = $action;
            $realAction = (string) ($module ?: 'ORDER_TRANSACTION');
            $desc = (string) ($recordId ?: 'Aktivitas transaksi kasir');
            $meta = is_array($oldValues) ? $oldValues : [];
            $recId = (string) ($meta['order_code'] ?? $meta['order_id'] ?? $meta['record_id'] ?? '-');

            return static::create([
                'user_id' => $user->id,
                'actor_name' => $user->name,
                'action' => $realAction,
                'module' => 'Order',
                'record_id' => $recId,
                'old_values' => null,
                'new_values' => $meta ?: null,
                'description' => $desc,
                'ip_address' => request()?->ip() ?? '127.0.0.1',
            ]);
        }

        $actor = $actorName;
        if (! $actor && auth()->check()) {
            $actor = auth()->user()->name;
        }

        return static::create([
            'user_id' => $userId ?? auth()->id(),
            'actor_name' => $actor ?? 'System',
            'action' => $action,
            'module' => $module ?? 'General',
            'record_id' => (string) ($recordId ?? '-'),
            'old_values' => is_array($oldValues) ? $oldValues : ($oldValues !== null ? ['value' => $oldValues] : null),
            'new_values' => is_array($newValues) ? $newValues : ($newValues !== null ? ['value' => $newValues] : null),
            'description' => $description,
            'ip_address' => $ipAddress ?? request()?->ip() ?? '127.0.0.1',
        ]);
    }

    // View compatibility accessors
    public function getTimestampAttribute(): string
    {
        return $this->created_at ? $this->created_at->format('d M Y H:i:s') : '-';
    }

    public function getActorAttribute(): string
    {
        return $this->actor_name ?: ($this->user?->name ?? 'System');
    }

    public function getRecordAttribute(): string
    {
        return (string) ($this->record_id ?: '-');
    }

    public function getOldValueAttribute(): string
    {
        if (empty($this->old_values)) {
            return '-';
        }

        if (is_array($this->old_values)) {
            return json_encode($this->old_values, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        return (string) $this->old_values;
    }

    public function getNewValueAttribute(): string
    {
        if (empty($this->new_values)) {
            return '-';
        }

        if (is_array($this->new_values)) {
            return json_encode($this->new_values, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        return (string) $this->new_values;
    }

    public function getHumanActionAttribute(): string
    {
        return match ($this->action) {
            'order.created', 'ORDER_TRANSACTION' => 'Transaksi kasir berhasil',
            'order.cancelled' => 'Pembatalan transaksi kasir',
            'CREATE_REWARD' => 'Menambahkan reward baru',
            'UPDATE_REWARD' => 'Mengubah data reward',
            'DELETE_REWARD' => 'Menghapus reward',
            'TOGGLE_REWARD_STATUS' => 'Mengubah status reward',
            'CREATE_TREATMENT' => 'Menambahkan treatment baru',
            'UPDATE_TREATMENT' => 'Mengubah data treatment',
            'DELETE_TREATMENT' => 'Menghapus treatment',
            'ARCHIVE_TREATMENT' => 'Mengarsipkan treatment',
            'RESTORE_TREATMENT' => 'Mengaktifkan kembali treatment',
            'TOGGLE_TREATMENT_FEATURED' => 'Mengubah tampilan unggulan treatment',
            'ADJUST_POINTS_CREDIT', 'ADJUST_POINTS' => 'Penyesuaian poin member',
            'UPDATE_SYSTEM_SETTINGS' => 'Pembaruan pengaturan klinik',
            'UPDATE_WHATSAPP_TEMPLATES' => 'Pembaruan template WhatsApp',
            'RECORD_WASTAGE' => 'Pencatatan stok rusak / kedaluwarsa',
            'CREATE_USER' => 'Menambahkan akun staf',
            'UPDATE_USER' => 'Mengubah akun staf',
            'ADMIN_ACTIVITY' => match (strtolower((string) $this->module)) {
                'bookings' => 'Pembaruan booking',
                'inventory' => 'Pencatatan stok & inventaris',
                'settings' => 'Pembaruan pengaturan klinik',
                'hero slides' => 'Pembaruan hero slider',
                'faq' => 'Pembaruan tanya jawab (FAQ)',
                'gallery' => 'Pembaruan galeri klinik',
                'testimonials' => 'Pembaruan testimoni pasien',
                'team members' => 'Pembaruan tim dokter & staf',
                'profile' => 'Pembaruan profil akun',
                default => 'Aktivitas administrasi',
            },
            default => $this->humanizeAction($this->action),
        };
    }

    public function getHumanModuleAttribute(): string
    {
        return match (strtolower((string) $this->module)) {
            'bookings' => 'Booking',
            'order' => 'Kasir POS',
            'treatments' => 'Layanan Treatment',
            'products' => 'Produk Skincare',
            'inventory' => 'Stok & FEFO',
            'categories' => 'Kategori Layanan',
            'events', 'promotions' => 'Promo & Penawaran',
            'rewards' => 'Katalog Reward',
            'points ledger', 'points' => 'Poin Member',
            'loyaltypolicy' => 'Kebijakan Membership',
            'users' => 'Akun Staf',
            'hero slides' => 'Hero Slider',
            'team members' => 'Tim Dokter & Staf',
            'testimonials' => 'Testimoni Pasien',
            'faq' => 'Tanya Jawab (FAQ)',
            'gallery' => 'Galeri Klinik',
            'settings' => 'Pengaturan Klinik',
            'profile' => 'Profil Akun',
            default => (string) $this->module ?: 'Aktivitas Umum',
        };
    }

    public function getReadableChangesAttribute(): string
    {
        $old = $this->normaliseValues($this->old_values);
        $new = $this->normaliseValues($this->new_values);

        if ($old === [] && $new === []) {
            return 'Tidak ada rincian perubahan.';
        }

        $ignoreKeys = [
            'id', 'created_at', 'updated_at', 'image_url', 'image_path',
            'order_id', 'order_code', 'user_id', 'customer_id', 'booking_id',
            'category_id', 'record_id', 'password', 'remember_token',
        ];

        $labels = [
            'name' => 'nama',
            'title' => 'judul',
            'status' => 'status',
            'is_active' => 'status aktif',
            'is_featured' => 'tampilan unggulan',
            'normal_price' => 'harga normal',
            'promo_price' => 'harga promo',
            'points_required' => 'poin yang dibutuhkan',
            'points' => 'poin',
            'description' => 'deskripsi',
            'customer_type' => 'tipe pelanggan',
            'payment_method' => 'metode pembayaran',
            'payment_status' => 'status pembayaran',
            'total_amount' => 'total tagihan',
            'stock' => 'jumlah stok',
            'role' => 'peran akun',
            'phone' => 'no. telepon',
            'email' => 'email',
            'birthdate' => 'tanggal lahir',
        ];
        $changes = [];

        foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $key) {
            if (in_array($key, $ignoreKeys, true)) {
                continue;
            }

            $before = $old[$key] ?? null;
            $after = $new[$key] ?? null;
            if ($before === $after) {
                continue;
            }

            $label = $labels[$key] ?? str_replace('_', ' ', $key);

            if ($before === null && $after !== null) {
                $changes[] = ucfirst($label).': '.$this->formatValue($after);
            } elseif ($before !== null && $after === null) {
                $changes[] = ucfirst($label).' dihapus';
            } else {
                $changes[] = ucfirst($label).': '.$this->formatValue($before).' → '.$this->formatValue($after);
            }
        }

        return $changes === [] ? 'Data aktivitas dicatat.' : implode(' • ', array_slice($changes, 0, 3));
    }

    private function humanizeAction(string $action): string
    {
        $action = strtolower(str_replace(['.', '-', '_'], ' ', $action));

        return ucfirst($action);
    }

    /** @return array<string, mixed> */
    private function normaliseValues(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        return $values;
    }

    private function formatValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'aktif' : 'nonaktif';
        }

        if (is_array($value)) {
            return 'data terstruktur';
        }

        $value = trim((string) $value);

        return mb_strlen($value) > 80 ? mb_substr($value, 0, 77).'...' : ($value === '' ? 'kosong' : $value);
    }
}
