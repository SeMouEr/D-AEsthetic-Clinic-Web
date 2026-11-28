@php
    $type = strtolower($notification->type ?? '');
    $title = strtolower($notification->title ?? '');
    $msg = strtolower($notification->message ?? '');
    $isUnread = (bool) ($notification->unread ?? ($notification->read_at === null));

    // Categorize visual scheme
    if (str_contains($type, 'confirm') || str_contains($title, 'konfirmasi') || str_contains($title, 'berhasil') || str_contains($title, 'selesai')) {
        $iconBg = 'bg-success-subtle text-success';
        $iconName = 'check-circle';
        $hoverBorder = 'hover:border-success/50';
    } elseif (str_contains($type, 'reject') || str_contains($type, 'cancel') || str_contains($title, 'tolak') || str_contains($title, 'batal') || str_contains($title, 'kedaluwarsa')) {
        $iconBg = 'bg-danger-subtle text-danger';
        $iconName = 'x-circle';
        $hoverBorder = 'hover:border-danger/50';
    } elseif (str_contains($type, 'reschedule') || str_contains($title, 'reschedule') || str_contains($title, 'jadwal') || str_contains($title, 'pengingat')) {
        $iconBg = 'bg-warning-subtle text-warning';
        $iconName = 'calendar';
        $hoverBorder = 'hover:border-warning/50';
    } elseif (str_contains($type, 'reward') || str_contains($type, 'point') || str_contains($title, 'poin') || str_contains($title, 'reward')) {
        $iconBg = 'bg-accent-subtle text-brand-primary';
        $iconName = 'gift';
        $hoverBorder = 'hover:border-border-default';
    } else {
        $iconBg = 'bg-surface-muted text-text-primary';
        $iconName = $notification->icon ?: 'info';
        $hoverBorder = 'hover:border-border-default';
    }
@endphp

<a href="{{ $notification->action_url ?? '#' }}"
   class="group flex items-start gap-3.5 rounded-lg border px-4 py-3.5 transition-all {{ $isUnread ? 'border-border-default/90 bg-accent-subtle/30' : 'border-border-default bg-surface-raised' }} {{ $hoverBorder }} hover:shadow-none">
    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $iconBg }} transition-transform group-">
        <x-ui.icon name="{{ $iconName }}" size="sm" />
    </span>
    <span class="min-w-0 flex-1">
        <span class="flex items-start justify-between gap-3">
            <span class="text-xs sm:text-sm font-semibold text-text-primary group-hover:text-brand-primary transition-colors">{{ $notification->title }}</span>
            @if ($isUnread)
                <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-brand-accent ring-2 ring-white" title="Belum dibaca"></span>
            @endif
        </span>
        @if ($notification->message)
            <span class="mt-1 block text-xs leading-5 text-text-secondary">{{ $notification->message }}</span>
        @endif
        <span class="mt-2 block text-xs font-medium text-text-secondary">{{ $notification->time ?? ($notification->created_at?->diffForHumans() ?? '') }}</span>
    </span>
</a>

