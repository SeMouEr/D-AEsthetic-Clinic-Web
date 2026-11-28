<div
    x-data="actionDialog"
    x-on:app-alert.window="openAlert($event.detail)"
    x-on:app-confirm.window="openConfirm($event.detail)"
    x-cloak
    class="fixed inset-0 z-40 overflow-y-auto flex items-end sm:items-center justify-center p-0 sm:p-4 bg-brand-primary/40"
    x-show="open"
    role="dialog"
    aria-modal="true"
    aria-labelledby="action-dialog-title"
    @keydown.escape.window="cancel()"
    @keydown.tab="
        const f = $el.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])');
        if (!f.length) return;
        const first = f[0], last = f[f.length - 1];
        if ($event.shiftKey && document.activeElement === first) { last.focus(); $event.preventDefault(); }
        else if (!$event.shiftKey && document.activeElement === last) { first.focus(); $event.preventDefault(); }
    "
    style="display: none;"
>
    <!-- Card Dialog -->
    <div
        class="relative w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-t-lg sm:rounded-lg border border-border-default bg-surface-raised p-5 sm:p-6 pb-[max(1.25rem,env(safe-area-inset-bottom,0px))] sm:pb-6 text-center space-y-4 shadow-overlay animate-slide-up sm:animate-none"
        @click.outside="cancel()"
    >
        <!-- Mobile drag handle -->
        <div class="w-12 h-1.5 bg-border-strong rounded-full mx-auto -mt-2 mb-2 sm:hidden"></div>

        <!-- Icon Badge -->
        <div 
            class="mx-auto flex h-12 w-12 items-center justify-center rounded-md border"
            :class="{
                'bg-danger-subtle border-danger/30 text-danger': variant === 'danger',
                'bg-warning-subtle border-warning/30 text-warning': variant === 'warning',
                'bg-success-subtle border-success/30 text-success': variant === 'success',
                'bg-surface-muted border-border-subtle text-brand-primary': variant !== 'danger' && variant !== 'warning' && variant !== 'success'
            }"
        >
            <template x-if="icon === 'lock'">
                <x-ui.icon name="lock" size="md" />
            </template>
            <template x-if="icon === 'archive'">
                <x-ui.icon name="archive" size="md" />
            </template>
            <template x-if="icon === 'shield-check'">
                <x-ui.icon name="shield-check" size="md" />
            </template>
            <template x-if="icon === 'trash'">
                <x-ui.icon name="trash" size="md" />
            </template>
            <template x-if="icon === 'alert-triangle'">
                <x-ui.icon name="alert-triangle" size="md" />
            </template>
            <template x-if="icon === 'info'">
                <x-ui.icon name="info" size="md" />
            </template>
            <template x-if="!icon && variant === 'danger'">
                <x-ui.icon name="trash" size="md" />
            </template>
            <template x-if="!icon && variant === 'warning'">
                <x-ui.icon name="alert-triangle" size="md" />
            </template>
            <template x-if="!icon && variant === 'success'">
                <x-ui.icon name="shield-check" size="md" />
            </template>
            <template x-if="!icon && variant !== 'danger' && variant !== 'warning' && variant !== 'success'">
                <x-ui.icon name="info" size="md" />
            </template>
        </div>

        <!-- Title & Main Message -->
        <div class="space-y-1.5">
            <h3 id="action-dialog-title" class="font-sans text-base font-semibold text-text-primary" x-text="title"></h3>
            <p class="text-sm text-text-secondary leading-relaxed" x-text="message"></p>
        </div>

        <!-- Optional Explanatory Submessage -->
        <div x-show="submessage" class="p-3 rounded-md border border-border-subtle bg-surface-muted text-left text-xs text-text-secondary flex items-start gap-2">
            <x-ui.icon name="alert-circle" size="xs" class="text-text-tertiary shrink-0 mt-0.5" />
            <span x-text="submessage" class="leading-relaxed"></span>
        </div>

        <!-- Form fields (for prompt input dialogs) -->
        <template x-if="kind === 'prompt' || type === 'prompt'">
            <div class="mt-3 text-left">
                <input
                    type="text"
                    x-model="inputValue"
                    :placeholder="inputPlaceholder"
                    class="w-full min-h-[44px] sm:min-h-0 sm:h-9 px-3.5 sm:px-3 text-base sm:text-sm bg-surface-raised text-text-primary border border-border-control rounded-md focus:outline-none focus:border-border-strong focus:ring-2 focus:ring-brand-secondary/20"
                    @keydown.enter="confirm()"
                />
            </div>
        </template>

        <!-- Actions -->
        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center sm:justify-center gap-2.5 pt-2">
            <template x-if="kind === 'confirm' || type === 'confirm' || kind === 'prompt' || type === 'prompt'">
                <button
                    type="button"
                    @click="cancel()"
                    class="inline-flex items-center justify-center font-medium rounded-md text-sm sm:text-xs px-4 min-h-[44px] sm:min-h-0 sm:h-9 w-full sm:w-auto gap-2 transition-colors duration-fast border border-border-control text-brand-primary bg-transparent hover:bg-surface-muted select-none cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary"
                    x-text="cancelText || 'Batal'"
                ></button>
            </template>
            <button
                type="button"
                @click="confirm()"
                class="inline-flex items-center justify-center font-medium rounded-md text-sm sm:text-xs px-4 min-h-[44px] sm:min-h-0 sm:h-9 w-full sm:w-auto gap-2 transition-colors duration-fast text-white select-none cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2"
                :class="variant === 'danger' ? 'bg-danger hover:bg-danger/90 focus-visible:ring-danger/20' : 'bg-brand-primary hover:bg-brand-primary-hover focus-visible:ring-brand-secondary'"
                x-text="confirmText || 'Lanjutkan'"
            ></button>
        </div>
    </div>
</div>
