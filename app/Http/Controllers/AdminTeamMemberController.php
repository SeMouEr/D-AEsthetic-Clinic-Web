<?php

namespace App\Http\Controllers;

use App\Models\TeamMember;
use App\Services\ImageOptimizerService;
use App\Services\SequenceManagerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminTeamMemberController extends Controller
{
    public function __construct(
        private readonly ImageOptimizerService $imageOptimizer,
        private readonly SequenceManagerService $sequenceManager
    ) {}

    public function index(): View
    {
        $this->sequenceManager->normalize(TeamMember::class);

        return view('pages.admin.team-members.index', [
            'members' => TeamMember::query()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $nextSortOrder = $this->sequenceManager->getNextOrder(TeamMember::class);
        $maxSortOrder = $nextSortOrder;

        return view('pages.admin.team-members.create', [
            'member' => new TeamMember(['member_type' => 'beautician', 'is_active' => true, 'sort_order' => $nextSortOrder]),
            'maxSortOrder' => $maxSortOrder,
            'nextSortOrder' => $nextSortOrder,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request, isNew: true);
        $targetOrder = $request->filled('sort_order') ? (int) $request->input('sort_order') : null;
        $data['sort_order'] = $this->sequenceManager->insertAt(TeamMember::class, $targetOrder);

        $member = TeamMember::create($data);
        $this->storePhoto($request, $member);

        return redirect()->route('admin.team-members.index')->with('success', 'Profil anggota tim berhasil ditambahkan.');
    }

    public function edit(TeamMember $teamMember): View
    {
        $maxSortOrder = $this->sequenceManager->getMaxOrder(TeamMember::class);

        return view('pages.admin.team-members.edit', [
            'member' => $teamMember,
            'maxSortOrder' => $maxSortOrder,
        ]);
    }

    public function update(Request $request, TeamMember $teamMember): RedirectResponse
    {
        $data = $this->validatedData($request, isNew: false);

        if ($request->filled('sort_order')) {
            $this->sequenceManager->reorder($teamMember, (int) $request->input('sort_order'));
            unset($data['sort_order']);
        }

        $teamMember->update($data);
        $this->storePhoto($request, $teamMember);

        return redirect()->route('admin.team-members.index')->with('success', 'Profil anggota tim berhasil diperbarui.');
    }

    public function destroy(TeamMember $teamMember): RedirectResponse
    {
        if ($teamMember->image_path) {
            Storage::disk('public')->delete($teamMember->image_path);
        }

        $oldOrder = (int) $teamMember->sort_order;
        $teamMember->delete();

        $this->sequenceManager->shiftAfterDelete(TeamMember::class, $oldOrder);

        return redirect()->route('admin.team-members.index')->with('success', 'Profil anggota tim berhasil dihapus.');
    }

    /**
     * Toggle active status of a team member.
     */
    public function toggleStatus(TeamMember $teamMember): RedirectResponse|JsonResponse
    {
        $teamMember->update(['is_active' => ! $teamMember->is_active]);

        $statusLabel = $teamMember->is_active ? 'ditampilkan' : 'disembunyikan';
        $message = "Status {$teamMember->name} berhasil diubah menjadi {$statusLabel}.";

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => $teamMember->is_active,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Move team member up one position in display order.
     */
    public function moveUp(TeamMember $teamMember): RedirectResponse|JsonResponse
    {
        $moved = $this->sequenceManager->moveUp($teamMember);
        $message = $moved
            ? "Urutan profil '{$teamMember->name}' berhasil dinaikkan."
            : "Profil '{$teamMember->name}' sudah berada di posisi teratas.";

        if (request()->expectsJson()) {
            return response()->json([
                'success' => $moved,
                'message' => $message,
            ]);
        }

        return back()->with($moved ? 'success' : 'info', $message);
    }

    /**
     * Move team member down one position in display order.
     */
    public function moveDown(TeamMember $teamMember): RedirectResponse|JsonResponse
    {
        $moved = $this->sequenceManager->moveDown($teamMember);
        $message = $moved
            ? "Urutan profil '{$teamMember->name}' berhasil diturunkan."
            : "Profil '{$teamMember->name}' sudah berada di posisi terbawah.";

        if (request()->expectsJson()) {
            return response()->json([
                'success' => $moved,
                'message' => $message,
            ]);
        }

        return back()->with($moved ? 'success' : 'info', $message);
    }

    private function validatedData(Request $request, bool $isNew = true): array
    {
        $maxAllowed = $isNew
            ? $this->sequenceManager->getNextOrder(TeamMember::class)
            : $this->sequenceManager->getMaxOrder(TeamMember::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'role' => ['required', 'string', 'max:100'],
            'member_type' => ['required', 'in:beautician,doctor,staff'],
            'bio' => ['nullable', 'string', 'max:1200'],
            'specialties' => ['nullable', 'string', 'max:500'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:'.$maxAllowed],
            'is_active' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
        ], [
            'sort_order.min' => 'Nomor urutan minimal 1.',
            'sort_order.max' => "Nomor urutan tidak boleh melompat. Urutan yang tersedia adalah 1 sampai {$maxAllowed}.",
            'photo.image' => 'File harus berupa foto/gambar (JPG, PNG, WebP).',
            'photo.max' => 'Ukuran file asli maksimal 20 MB. File di atas 3 MB akan dikompres otomatis.',
        ]);

        $data['specialties'] = collect(explode(',', $data['specialties'] ?? ''))->map(fn ($item) => trim($item))->filter()->values()->all();
        $data['is_active'] = $request->boolean('is_active');
        unset($data['photo']);

        return $data;
    }

    private function storePhoto(Request $request, TeamMember $member): void
    {
        if (! $request->hasFile('photo')) {
            return;
        }

        if ($member->image_path) {
            Storage::disk('public')->delete($member->image_path);
        }

        $member->update([
            'image_path' => $this->imageOptimizer->storeOptimized($request->file('photo'), 'team-members'),
            'image_url' => null,
        ]);
    }
}
