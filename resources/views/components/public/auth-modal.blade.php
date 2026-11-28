{{--
    Auth Modal — single overlay that holds Login & Register panels.
    Open via: $dispatch('open-auth-modal', { panel: 'login' })
                or  $dispatch('open-auth-modal', { panel: 'register' })
    Also listens for URL query ?modal=login / ?modal=register on page load.
--}}
<div
    x-data="{
        open: {{ ((isset($errors) && ($errors->has('identifier') || $errors->has('password'))) || session('error')) ? 'true' : 'false' }},
        panel: 'login',

        init() {
            window.addEventListener('open-auth-modal', (e) => {
                this.panel = (e.detail && e.detail.panel) ? e.detail.panel : 'login';
                this.open = true;
                document.body.classList.add('overflow-hidden');
            });
            const params = new URLSearchParams(window.location.search);
            const modal  = params.get('modal');
            if (modal === 'login' || modal === 'register') {
                this.panel = modal;
                this.open  = true;
                const clean = window.location.pathname + window.location.hash;
                window.history.replaceState(null, '', clean);
            }
            if (this.open) {
                document.body.classList.add('overflow-hidden');
            }
        },

        close() {
            this.open = false;
            document.body.classList.remove('overflow-hidden');
        }
    }"
    @keydown.escape.window="close()"
    x-cloak
>
    {{-- Backdrop --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 bg-surface-inverse/60 "
        @click="close()"
        aria-hidden="true"
    ></div>

    {{-- Modal Panel --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 pointer-events-none"
        role="dialog"
        aria-modal="true"
        :aria-label="panel === 'login' ? 'Modal Masuk' : 'Modal Daftar'"
    >
        <div 
            class="relative w-full max-w-md bg-surface-raised rounded-lg shadow-overlay border border-border-default pointer-events-auto overflow-hidden max-h-[90dvh] flex flex-col transition-all duration-200"
            :class="panel === 'register' ? 'sm:max-w-xl' : 'max-w-md'"
            @keydown.tab="
                const f = $el.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])');
                if (!f.length) return;
                const first = f[0], last = f[f.length - 1];
                if ($event.shiftKey && document.activeElement === first) { last.focus(); $event.preventDefault(); }
                else if (!$event.shiftKey && document.activeElement === last) { first.focus(); $event.preventDefault(); }
            "
        >

            {{-- Close button --}}
            <button
                type="button"
                @click="close()"
                class="absolute top-2.5 right-2.5 z-10 inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-full text-text-muted hover:bg-surface-muted hover:text-text-primary transition cursor-pointer"
                aria-label="Tutup"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                    <path d="m6 6 12 12M18 6 6 18"/>
                </svg>
            </button>

            {{-- Logo header --}}
            <div class="flex items-center gap-2.5 px-6 pt-5 pb-3.5 border-b border-border-default">
                <img src="{{ $clinicContact['logo_url'] ?? asset("images/logo/Logo D'AEsthetic Clinic - Icon Only.png") }}" alt="{{ $clinicContact['full_name'] ?? "D'AEsthetic Clinic" }}" class="h-9 w-9 object-contain shrink-0" loading="lazy" decoding="async">
                <div class="flex flex-col whitespace-nowrap">
                    <span class="font-sans font-bold text-base text-brand-primary tracking-tight leading-none">{{ $clinicContact['brand_name'] ?? "D'AEsthetic Clinic" }}</span>
                    <span class="text-xs font-medium tracking-wider text-text-tertiary leading-tight mt-0.5">{{ $clinicContact['tagline'] ?? 'by dr. Eny' }}</span>
                </div>
            </div>

            {{-- Scrollable content --}}
            <div class="overflow-y-auto flex-1 px-6 py-5">

                {{-- LOGIN PANEL --}}
                <div x-show="panel === 'login'"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100">
                    <div class="mb-5">
                        <h2 class="text-xl font-sans font-bold text-text-primary">Selamat Datang Kembali</h2>
                        <p class="text-sm text-text-muted mt-0.5">Masuk untuk melihat booking, membership, poin &amp; reward.</p>
                    </div>

                    <div x-data="authLoginModal()">
                        {{-- Smooth Error Notification Banner --}}
                        <div
                            x-show="errorMessage"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 -translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-cloak
                            class="mb-4 p-3.5 rounded-lg bg-danger-subtle border border-danger/30 text-danger flex items-start gap-2.5 shadow-none"
                        >
                            <svg class="w-5 h-5 text-danger shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div class="flex-1 text-xs">
                                <p class="font-semibold text-danger">Gagal Masuk</p>
                                <p class="mt-0.5 leading-relaxed" x-text="errorMessage"></p>
                            </div>
                            <button type="button" @click="errorMessage = ''" class="text-danger hover:text-danger text-sm leading-none cursor-pointer min-h-[32px] min-w-[32px] flex items-center justify-center">&times;</button>
                        </div>

                        {{-- Smooth Success Notification Banner --}}
                        <div
                            x-show="successMessage"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 -translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-cloak
                            class="mb-4 p-3.5 rounded-lg bg-success-subtle border border-success/30 text-success flex items-center gap-2.5 shadow-none text-xs font-semibold"
                        >
                            <svg class="w-5 h-5 text-success shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span x-text="successMessage"></span>
                        </div>

                        <form @submit.prevent="submitLogin()" class="space-y-4">
                            <div>
                                <label class="block text-xs font-semibold text-text-secondary mb-1.5">
                                    Email atau Nomor WhatsApp <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="text"
                                    name="identifier"
                                    placeholder="email@example.com atau 08xxxxxxxxxx"
                                    required
                                    x-model="identifier"
                                    class="w-full min-h-[44px] px-4 py-2.5 rounded-lg border border-border-default bg-surface-muted/50 text-base sm:text-xs text-text-primary focus:bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus transition-all placeholder:text-text-tertiary"
                                />
                            </div>

                            <div x-data="{ show: false }" class="relative">
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block text-xs font-semibold text-text-secondary">
                                        Password <span class="text-danger">*</span>
                                    </label>
                                    <a href="{{ route('forgot.password') }}" class="text-primary text-xs hover:underline min-h-[32px] inline-flex items-center">
                                        Lupa Password?
                                    </a>
                                </div>
                                <div class="relative">
                                    <input
                                        :type="show ? 'text' : 'password'"
                                        name="password"
                                        placeholder="Masukkan password Anda"
                                        required
                                        x-model="password"
                                        class="w-full min-h-[44px] px-4 py-2.5 rounded-lg border border-border-default bg-surface-muted/50 text-base sm:text-xs text-text-primary focus:bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus transition-all placeholder:text-text-tertiary pr-12"
                                    />
                                    <button
                                        type="button"
                                        @click="show = !show"
                                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center justify-center min-w-[44px] min-h-[44px] text-text-muted hover:text-text-secondary transition cursor-pointer"
                                        aria-label="Lihat atau sembunyikan password"
                                    >
                                        <span x-show="!show"><x-ui.icon name="eye" size="sm" /></span>
                                        <span x-show="show" style="display:none"><x-ui.icon name="eye-off" size="sm" /></span>
                                    </button>
                                </div>
                            </div>

                            <x-ui.button
                                variant="primary"
                                x-bind:disabled="!identifier || !password || isLoading"
                                type="submit"
                                class="w-full justify-center min-h-[44px] text-sm sm:text-xs font-bold mt-2"
                            >
                                <span x-show="!isLoading">Masuk</span>
                                <span x-show="isLoading" x-cloak class="inline-flex items-center gap-2">
                                    <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <span>Memproses...</span>
                                </span>
                            </x-ui.button>
                        </form>

                        <p class="mt-4 text-center text-xs text-text-secondary">
                            Belum punya akun?
                            <button type="button" @click="panel = 'register'"
                                class="text-primary underline font-semibold cursor-pointer min-h-[36px] inline-flex items-center">
                                Daftar Sekarang
                            </button>
                        </p>
                    </div>
                </div>

                {{-- REGISTER PANEL --}}
                <div x-show="panel === 'register'"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100">
                    <div class="mb-3">
                        <h2 class="text-lg sm:text-xl font-sans font-bold text-text-primary">Buat Akun Baru</h2>
                        <p class="text-xs sm:text-sm text-text-muted mt-0.5">Daftar gratis untuk akses membership, poin &amp; reward.</p>
                    </div>

                    <div x-data="authRegisterModal()">
                        {{-- General error alert --}}
                        <div
                            x-show="generalError"
                            x-cloak
                            class="mb-3 p-3 rounded-lg bg-danger-subtle border border-danger/30 text-xs text-danger font-medium"
                            x-text="generalError"
                        ></div>

                        <form @submit.prevent="submitRegister()" class="space-y-2.5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-xs font-semibold text-text-secondary mb-1">
                                        Nama Lengkap <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        name="name"
                                        placeholder="Masukkan nama lengkap"
                                        required
                                        x-model="name"
                                        @input="name = name.replace(/[0-9]/g, '')"
                                        class="w-full min-h-[44px] px-3.5 py-2 rounded-lg border border-border-default bg-surface-muted/50 text-base sm:text-xs text-text-primary focus:bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus transition-all placeholder:text-text-tertiary"
                                    />
                                    <p x-show="errors.name" x-text="errors.name ? errors.name[0] : ''" class="mt-1 text-xs text-danger font-medium" x-cloak></p>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-text-secondary mb-1">
                                        Nomor WhatsApp <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        name="phone"
                                        placeholder="08xxxxxxxxxx"
                                        required
                                        x-model="phone"
                                        class="w-full min-h-[44px] px-3.5 py-2 rounded-lg border border-border-default bg-surface-muted/50 text-base sm:text-xs text-text-primary focus:bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus transition-all placeholder:text-text-tertiary"
                                    />
                                    <p x-show="errors.phone" x-text="errors.phone ? errors.phone[0] : ''" class="mt-1 text-xs text-danger font-medium" x-cloak></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-xs font-semibold text-text-secondary mb-1">
                                        Email <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="email"
                                        name="email"
                                        placeholder="email@example.com"
                                        required
                                        x-model="email"
                                        class="w-full min-h-[44px] px-3.5 py-2 rounded-lg border border-border-default bg-surface-muted/50 text-base sm:text-xs text-text-primary focus:bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus transition-all placeholder:text-text-tertiary"
                                    />
                                    <p x-show="errors.email" x-text="errors.email ? errors.email[0] : ''" class="mt-1 text-xs text-danger font-medium" x-cloak></p>
                                </div>

                                <div class="relative" @click.outside="birthdatePickerOpen = false" @keydown.escape.window="birthdatePickerOpen = false">
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="block text-xs font-semibold text-text-secondary">
                                            Tanggal Lahir <span class="text-danger">*</span>
                                        </label>
                                        <span class="text-xs font-medium text-text-primary bg-surface-muted px-2 py-0.5 rounded-sm">Min. 18 thn</span>
                                    </div>

                                    <input type="hidden" name="birthdate" :value="birthdate" />

                                    <button
                                        type="button"
                                        @click="openBirthdatePicker()"
                                        class="w-full min-h-[44px] px-3.5 py-2 rounded-lg border bg-surface-muted/50 text-base sm:text-xs text-left transition-all flex items-center justify-between group focus:outline-none focus:ring-2 focus:ring-focus focus:bg-surface-raised cursor-pointer"
                                        :class="errors.birthdate ? 'border-danger/30 bg-danger-subtle' : (birthdatePickerOpen ? 'border-border-default ring-2 ring-focus/20 bg-surface-raised' : 'border-border-default hover:border-border-default')"
                                    >
                                        <div class="flex items-center gap-2 truncate">
                                            <span class="text-text-muted group-hover:text-text-primary transition-colors">
                                                <x-ui.icon name="calendar" size="xs" />
                                            </span>
                                            <span
                                                x-text="birthdateFormatted || 'Pilih tanggal lahir'"
                                                :class="birthdate ? 'font-semibold text-text-primary' : 'text-text-muted'"
                                            ></span>
                                        </div>

                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <span
                                                x-show="birthdate"
                                                @click.stop="birthdate = ''; birthdatePickerOpen = false"
                                                class="p-1 rounded-md text-text-muted hover:text-text-secondary hover:bg-surface-muted/60 transition min-w-[32px] min-h-[32px] flex items-center justify-center cursor-pointer"
                                                title="Hapus tanggal"
                                            >
                                                <x-ui.icon name="x" size="xs" />
                                            </span>
                                            <span class="text-text-muted transition-transform duration-200" :class="birthdatePickerOpen ? 'rotate-180' : ''">
                                                <x-ui.icon name="chevron-down" size="xs" />
                                            </span>
                                        </div>
                                    </button>

                                    <p x-show="errors.birthdate" x-text="errors.birthdate ? errors.birthdate[0] : ''" class="mt-1 text-xs text-danger font-medium" x-cloak></p>

                                    {{-- Custom Aesthetic Popover --}}
                                    <div
                                        x-show="birthdatePickerOpen"
                                        x-cloak
                                        x-transition:enter="transition ease-out duration-200 transform"
                                        x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                        x-transition:leave="transition ease-in duration-150 transform"
                                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                        x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                        class="absolute left-0 right-0 sm:left-auto sm:right-0 sm:w-[19rem] mt-1.5 z-40 rounded-lg bg-surface-raised p-3.5 shadow-overlay border border-border-default ring-1 ring-border-default/10"
                                    >
                                    {{-- Header Controls --}}
                                    <div class="flex items-center justify-between gap-1 pb-2.5 mb-2 border-b border-border-default">
                                        <div class="flex items-center gap-1">
                                            <button
                                                type="button"
                                                @click="birthdateViewMode = (birthdateViewMode === 'months' ? 'days' : 'months')"
                                                class="px-2 py-1 min-h-[36px] rounded-lg text-xs font-bold text-text-primary hover:bg-surface-muted hover:text-text-primary transition flex items-center gap-1 cursor-pointer"
                                                :class="birthdateViewMode === 'months' ? 'bg-surface-muted text-text-primary' : ''"
                                            >
                                                <span x-text="birthdateMonthsList[birthdateViewMonth]"></span>
                                                <x-ui.icon name="chevron-down" size="xs" class="w-3 h-3 text-text-muted" />
                                            </button>

                                            <button
                                                type="button"
                                                @click="birthdateViewMode = (birthdateViewMode === 'years' ? 'days' : 'years')"
                                                class="px-2 py-1 min-h-[36px] rounded-lg text-xs font-bold text-text-primary hover:bg-surface-muted hover:text-text-primary transition flex items-center gap-1 cursor-pointer"
                                                :class="birthdateViewMode === 'years' ? 'bg-surface-muted text-text-primary' : ''"
                                            >
                                                <span x-text="birthdateViewYear"></span>
                                                <x-ui.icon name="chevron-down" size="xs" class="w-3 h-3 text-text-muted" />
                                            </button>
                                        </div>

                                        <div class="flex items-center gap-0.5" x-show="birthdateViewMode === 'days'">
                                            <button
                                                type="button"
                                                @click="prevBirthdateMonth()"
                                                class="p-1 min-h-[36px] min-w-[36px] flex items-center justify-center rounded-lg text-text-muted hover:text-text-primary hover:bg-surface-muted transition cursor-pointer"
                                                aria-label="Bulan sebelumnya"
                                            >
                                                <x-ui.icon name="chevron-left" size="xs" />
                                            </button>
                                            <button
                                                type="button"
                                                @click="nextBirthdateMonth()"
                                                :disabled="birthdateViewYear >= maxBirthdateYear && birthdateViewMonth >= maxBirthdate.getMonth()"
                                                class="p-1 min-h-[36px] min-w-[36px] flex items-center justify-center rounded-lg text-text-muted hover:text-text-primary hover:bg-surface-muted transition disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer"
                                                aria-label="Bulan berikutnya"
                                            >
                                                <x-ui.icon name="chevron-right" size="xs" />
                                            </button>
                                        </div>

                                        <button
                                            type="button"
                                            x-show="birthdateViewMode !== 'days'"
                                            @click="birthdateViewMode = 'days'"
                                            class="text-xs font-semibold text-text-primary hover:underline px-1 min-h-[36px] flex items-center cursor-pointer"
                                        >
                                            Kembali
                                        </button>
                                    </div>

                                    {{-- Mode 1: Days Calendar --}}
                                    <div x-show="birthdateViewMode === 'days'">
                                        <div class="grid grid-cols-7 gap-1 text-center mb-1">
                                            <template x-for="d in ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab']" :key="d">
                                                <span class="text-xs font-semibold uppercase tracking-wider text-text-muted py-1" x-text="d"></span>
                                            </template>
                                        </div>

                                        <div class="grid grid-cols-7 gap-1 text-center">
                                            <template x-for="(item, idx) in birthdateDays" :key="idx">
                                                <div>
                                                    <template x-if="item">
                                                        <button
                                                            type="button"
                                                            :disabled="item.disabled"
                                                            @click="selectBirthdateDay(item)"
                                                            class="w-full aspect-square rounded-lg flex items-center justify-center text-xs transition-all cursor-pointer font-medium min-h-[32px]"
                                                            :class="item.isSelected
                                                                ? 'bg-surface-inverse text-white font-bold shadow-none scale-105'
                                                                : (item.disabled
                                                                    ? 'text-text-inverse/70 cursor-not-allowed opacity-35'
                                                                    : 'text-text-secondary hover:bg-surface-muted hover:text-text-primary ')"
                                                            x-text="item.day"
                                                        ></button>
                                                    </template>
                                                    <template x-if="!item">
                                                        <div class="w-full aspect-square"></div>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>

                                        <div class="mt-3 pt-2 border-t border-border-default flex items-center justify-between text-xs">
                                            <span class="text-text-muted">Maksimal thn <strong class="text-text-secondary" x-text="maxBirthdateYear"></strong> (18+)</span>
                                            <button
                                                type="button"
                                                @click="birthdatePickerOpen = false"
                                                class="font-semibold text-text-primary hover:text-text-primary transition cursor-pointer min-h-[36px] px-2 flex items-center"
                                            >
                                                Tutup
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Mode 2: Quick Month Selector --}}
                                    <div x-show="birthdateViewMode === 'months'" x-cloak class="py-1">
                                        <p class="text-xs font-semibold text-text-muted mb-2">Pilih Bulan:</p>
                                        <div class="grid grid-cols-3 gap-1.5">
                                            <template x-for="(mName, mIdx) in birthdateMonthsList" :key="mIdx">
                                                <button
                                                    type="button"
                                                    :disabled="birthdateViewYear >= maxBirthdateYear && mIdx > maxBirthdate.getMonth()"
                                                    @click="selectBirthdateMonth(mIdx)"
                                                    class="py-2.5 px-1 rounded-lg text-xs font-medium text-center transition cursor-pointer min-h-[40px]"
                                                    :class="birthdateViewMonth === mIdx
                                                        ? 'bg-surface-inverse text-white font-bold shadow-none'
                                                        : (birthdateViewYear >= maxBirthdateYear && mIdx > maxBirthdate.getMonth()
                                                            ? 'text-text-inverse/70 cursor-not-allowed opacity-40'
                                                            : 'text-text-secondary bg-surface-muted hover:bg-surface-muted hover:text-text-primary')"
                                                    x-text="mName"
                                                ></button>
                                            </template>
                                        </div>
                                    </div>

                                    {{-- Mode 3: Quick Year Selector (Scrollable Grid) --}}
                                    <div x-show="birthdateViewMode === 'years'" x-cloak class="py-1">
                                        <div class="flex items-center justify-between mb-2">
                                            <p class="text-xs font-semibold text-text-muted">Pilih Tahun Lahir:</p>
                                            <span class="text-xs text-text-primary font-semibold bg-surface-muted px-2 py-0.5 rounded-sm">Usia 18+</span>
                                        </div>
                                        <div class="max-h-52 overflow-y-auto grid grid-cols-4 gap-1.5 pr-1">
                                            <template x-for="y in birthdateYearsList" :key="y">
                                                <button
                                                    type="button"
                                                    @click="selectBirthdateYear(y)"
                                                    class="py-2.5 rounded-lg text-xs font-semibold text-center transition cursor-pointer min-h-[40px]"
                                                    :class="birthdateViewYear === y
                                                        ? 'bg-surface-inverse text-white shadow-none font-bold'
                                                        : 'text-text-secondary bg-surface-muted hover:bg-surface-muted hover:text-text-primary'"
                                                    x-text="y"
                                                ></button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div x-data="{ show: false }" class="relative">
                                    <label class="block text-xs font-semibold text-text-secondary mb-1">
                                        Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="relative">
                                        <input
                                            :type="show ? 'text' : 'password'"
                                            name="password"
                                            placeholder="Minimal 8 karakter"
                                            required
                                            minlength="8"
                                            x-model="password"
                                            class="w-full min-h-[44px] px-3.5 py-2 rounded-lg border border-border-default bg-surface-muted/50 text-base sm:text-xs text-text-primary focus:bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus transition-all placeholder:text-text-tertiary pr-12"
                                        />
                                        <button
                                            type="button"
                                            @click="show = !show"
                                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center justify-center min-w-[44px] min-h-[44px] text-text-muted hover:text-text-secondary transition cursor-pointer"
                                            aria-label="Lihat atau sembunyikan password"
                                        >
                                            <span x-show="!show"><x-ui.icon name="eye" size="sm" /></span>
                                            <span x-show="show" style="display:none"><x-ui.icon name="eye-off" size="sm" /></span>
                                        </button>
                                    </div>
                                    <p x-show="errors.password" x-text="errors.password ? errors.password[0] : ''" class="mt-1 text-xs text-danger font-medium" x-cloak></p>
                                </div>

                                <div x-data="{ show: false }" class="relative">
                                    <label class="block text-xs font-semibold text-text-secondary mb-1">
                                        Konfirmasi Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="relative">
                                        <input
                                            :type="show ? 'text' : 'password'"
                                            name="password_confirmation"
                                            placeholder="Ulangi password"
                                            required
                                            minlength="8"
                                            x-model="password_confirmation"
                                            class="w-full min-h-[44px] px-3.5 py-2 rounded-lg border border-border-default bg-surface-muted/50 text-base sm:text-xs text-text-primary focus:bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus transition-all placeholder:text-text-tertiary pr-12"
                                        />
                                        <button
                                            type="button"
                                            @click="show = !show"
                                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center justify-center min-w-[44px] min-h-[44px] text-text-muted hover:text-text-secondary transition cursor-pointer"
                                            aria-label="Lihat atau sembunyikan password"
                                        >
                                            <span x-show="!show"><x-ui.icon name="eye" size="sm" /></span>
                                            <span x-show="show" style="display:none"><x-ui.icon name="eye-off" size="sm" /></span>
                                        </button>
                                    </div>
                                    <p x-show="errors.password_confirmation" x-text="errors.password_confirmation ? errors.password_confirmation[0] : ''" class="mt-1 text-xs text-danger font-medium" x-cloak></p>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-xs font-semibold text-text-secondary">
                                        Kode Referral <span class="font-normal text-text-muted">(Opsional)</span>
                                    </label>
                                    @if(\App\Models\Setting::isReferralRefereeEnabled())
                                        <span class="text-xs font-medium text-success bg-success-subtle px-2 py-0.5 rounded-sm">
                                            +{{ \App\Models\Setting::getReferralRefereePoints() }} Poin Tambahan
                                        </span>
                                    @endif
                                </div>
                                <input
                                    type="text"
                                    name="referral_code"
                                    placeholder="Contoh: DAE-XYZ123"
                                    x-model="referral_code"
                                    class="w-full min-h-[44px] px-3.5 py-2 rounded-lg border border-border-default bg-surface-muted/50 text-base sm:text-xs text-text-primary focus:bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus transition-all placeholder:text-text-tertiary uppercase"
                                />
                                <p x-show="errors.referral_code" x-text="errors.referral_code ? errors.referral_code[0] : ''" class="mt-1 text-xs text-danger font-medium" x-cloak></p>
                            </div>

                            <div
                                x-show="generalError || (errors && Object.keys(errors).length > 0)"
                                x-cloak
                                role="alert"
                                class="p-3 rounded-lg bg-danger-subtle border border-danger/30 text-xs text-danger font-medium flex items-center justify-between gap-2"
                            >
                                <span x-text="generalError || Object.values(errors || {})[0]?.[0] || 'Mohon periksa kembali data pendaftaran Anda di atas.'"></span>
                                <button type="button" @click="generalError = ''; errors = {}" class="text-danger/70 hover:text-danger text-sm leading-none cursor-pointer px-1" aria-label="Tutup pesan">&times;</button>
                            </div>

                            <div
                                x-show="generalSuccess"
                                x-cloak
                                class="p-3 rounded-lg bg-success-subtle border border-success/30 text-xs text-success font-semibold"
                                x-text="generalSuccess"
                            ></div>

                            <x-ui.button
                                variant="primary"
                                x-bind:disabled="isLoading"
                                class="w-full justify-center min-h-[44px] text-sm sm:text-xs font-bold mt-1"
                                type="submit"
                            >
                                <span x-show="!isLoading">Daftar Sekarang</span>
                                <span x-show="isLoading" x-cloak class="inline-flex items-center gap-2">
                                    <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <span>Memproses...</span>
                                </span>
                            </x-ui.button>
                        </form>

                        <p class="mt-3 text-center text-xs text-text-secondary">
                            Sudah punya akun?
                            <button type="button" @click="panel = 'login'"
                                class="text-primary underline font-semibold cursor-pointer min-h-[36px] inline-flex items-center">
                                Masuk
                            </button>
                        </p>
                    </div>
                </div>

            </div>{{-- end scrollable --}}
        </div>
    </div>
</div>

<script>
    function authLoginModal() {
        return {
            identifier: @js(old('identifier', '')),
            password: '',
            errorMessage: @js((isset($errors) ? ($errors->first('identifier') ?: $errors->first('password')) : '') ?: session('error') ?: ''),
            successMessage: @js(session('status') ?: session('warning') ?: ''),
            isLoading: false,

            async submitLogin() {
                if (!this.identifier || !this.password) return;
                this.errorMessage = '';
                this.successMessage = '';
                this.isLoading = true;

                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                    const response = await fetch('{{ route('login', [], false) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token
                        },
                        body: JSON.stringify({
                            identifier: this.identifier,
                            password: this.password
                        })
                    });

                    if (response.redirected) {
                        window.location.href = response.url;
                        return;
                    }

                    let data = {};
                    try {
                        data = await response.json();
                    } catch (parseError) {
                        if (response.status === 419) {
                            this.errorMessage = 'Sesi telah kedaluwarsa karena browser dibuka cukup lama. Memuat ulang halaman...';
                            setTimeout(() => window.location.reload(), 1200);
                            this.isLoading = false;
                            return;
                        }
                        this.errorMessage = 'Terjadi kendala pada server (Kode ' + response.status + '). Silakan refresh halaman browser.';
                        this.isLoading = false;
                        return;
                    }

                    if (response.status === 419 || (data.message && data.message.toLowerCase().includes('csrf'))) {
                        this.errorMessage = 'Sesi telah kedaluwarsa karena browser dibuka cukup lama. Memuat ulang halaman...';
                        setTimeout(() => window.location.reload(), 1200);
                        this.isLoading = false;
                        return;
                    }

                    if (!response.ok) {
                        this.errorMessage = data.errors?.identifier?.[0]
                            || data.errors?.password?.[0]
                            || data.message
                            || 'Email atau nomor WhatsApp belum terdaftar.';
                        this.isLoading = false;
                        return;
                    }

                    this.successMessage = data.message || 'Login berhasil! Sedang mengalihkan...';
                    setTimeout(() => {
                        window.location.href = data.redirect || '/account';
                    }, 300);
                } catch (err) {
                    this.errorMessage = 'Terjadi kendala koneksi ke server. Silakan coba kembali atau refresh halaman.';
                    this.isLoading = false;
                }
            }
        };
    }

    function authRegisterModal() {
        return {
            name: '',
            phone: '',
            email: '',
            birthdate: '',
            password: '',
            password_confirmation: '',
            referral_code: '',
            errors: {},
            generalError: '',
            generalSuccess: '',
            isLoading: false,

            // Custom Birthdate Picker State (Min. 18 Years)
            birthdatePickerOpen: false,
            birthdateViewYear: new Date().getFullYear() - 18,
            birthdateViewMonth: new Date().getMonth(),
            birthdateViewMode: 'days', // 'days' | 'months' | 'years'

            get maxBirthdate() {
                const d = new Date();
                return new Date(d.getFullYear() - 18, d.getMonth(), d.getDate(), 23, 59, 59);
            },

            get maxBirthdateYear() {
                return new Date().getFullYear() - 18;
            },

            get minBirthdateYear() {
                return new Date().getFullYear() - 95;
            },

            get birthdateYearsList() {
                const years = [];
                for (let y = this.maxBirthdateYear; y >= this.minBirthdateYear; y--) {
                    years.push(y);
                }
                return years;
            },

            get birthdateMonthsList() {
                return [
                    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
                ];
            },

            get birthdateFormatted() {
                if (!this.birthdate) return '';
                try {
                    const parts = this.birthdate.split('-');
                    if (parts.length === 3) {
                        const year = parseInt(parts[0], 10);
                        const month = parseInt(parts[1], 10) - 1;
                        const day = parseInt(parts[2], 10);
                        const d = new Date(year, month, day);
                        const age = this.calculateAge(d);
                        const monthName = this.birthdateMonthsList[month] || '';
                        return `${day} ${monthName} ${year} (${age} thn)`;
                    }
                } catch (e) {
                    return this.birthdate;
                }
                return this.birthdate;
            },

            calculateAge(birthDate) {
                const today = new Date();
                let age = today.getFullYear() - birthDate.getFullYear();
                const m = today.getMonth() - birthDate.getMonth();
                if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
                    age--;
                }
                return Math.max(0, age);
            },

            get birthdateDays() {
                const year = this.birthdateViewYear;
                const month = this.birthdateViewMonth;
                const firstDayIndex = new Date(year, month, 1).getDay();
                const totalDays = new Date(year, month + 1, 0).getDate();
                const max = this.maxBirthdate;

                const days = [];
                for (let i = 0; i < firstDayIndex; i++) {
                    days.push(null);
                }

                for (let d = 1; d <= totalDays; d++) {
                    const dateObj = new Date(year, month, d);
                    const iso = `${year}-${String(month + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                    const disabled = dateObj > max;
                    const isSelected = this.birthdate === iso;
                    days.push({
                        day: d,
                        iso: iso,
                        disabled: disabled,
                        isSelected: isSelected
                    });
                }
                return days;
            },

            openBirthdatePicker() {
                if (this.birthdate) {
                    const parts = this.birthdate.split('-');
                    if (parts.length === 3) {
                        this.birthdateViewYear = parseInt(parts[0], 10);
                        this.birthdateViewMonth = parseInt(parts[1], 10) - 1;
                    }
                } else {
                    this.birthdateViewYear = this.maxBirthdateYear;
                    this.birthdateViewMonth = new Date().getMonth();
                }
                this.birthdateViewMode = 'days';
                this.birthdatePickerOpen = true;
            },

            prevBirthdateMonth() {
                if (this.birthdateViewMonth === 0) {
                    this.birthdateViewMonth = 11;
                    this.birthdateViewYear--;
                } else {
                    this.birthdateViewMonth--;
                }
            },

            nextBirthdateMonth() {
                const nextMonth = this.birthdateViewMonth + 1;
                const nextYear = nextMonth > 11 ? this.birthdateViewYear + 1 : this.birthdateViewYear;
                if (nextYear > this.maxBirthdateYear || (nextYear === this.maxBirthdateYear && (nextMonth % 12) > this.maxBirthdate.getMonth())) {
                    return;
                }
                if (this.birthdateViewMonth === 11) {
                    this.birthdateViewMonth = 0;
                    this.birthdateViewYear++;
                } else {
                    this.birthdateViewMonth++;
                }
            },

            selectBirthdateDay(dayObj) {
                if (!dayObj || dayObj.disabled) return;
                this.birthdate = dayObj.iso;
                this.birthdatePickerOpen = false;
                if (this.errors && this.errors.birthdate) {
                    delete this.errors.birthdate;
                }
            },

            selectBirthdateYear(y) {
                this.birthdateViewYear = y;
                if (y === this.maxBirthdateYear && this.birthdateViewMonth > this.maxBirthdate.getMonth()) {
                    this.birthdateViewMonth = this.maxBirthdate.getMonth();
                }
                this.birthdateViewMode = 'days';
            },

            selectBirthdateMonth(m) {
                if (this.birthdateViewYear === this.maxBirthdateYear && m > this.maxBirthdate.getMonth()) {
                    return;
                }
                this.birthdateViewMonth = m;
                this.birthdateViewMode = 'days';
            },

            async submitRegister() {
                this.errors = {};
                this.generalError = '';

                if (!this.name.trim()) {
                    this.errors = { name: ['Nama lengkap wajib diisi.'] };
                    return;
                }

                if (/\d/.test(this.name)) {
                    this.errors = { name: ['Nama lengkap tidak boleh mengandung angka.'] };
                    return;
                }

                if (!this.birthdate) {
                    this.errors = { birthdate: ['Tanggal lahir wajib diisi.'] };
                    return;
                }

                this.isLoading = true;

                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                    const response = await fetch('{{ route('register', [], false) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token
                        },
                        body: JSON.stringify({
                            name: this.name,
                            phone: this.phone,
                            email: this.email,
                            birthdate: this.birthdate,
                            password: this.password,
                            password_confirmation: this.password_confirmation,
                            referral_code: this.referral_code
                        })
                    });

                    let data = {};
                    try {
                        data = await response.json();
                    } catch (parseError) {
                        if (response.status === 419) {
                            this.generalError = 'Sesi telah kedaluwarsa karena browser dibuka cukup lama. Memuat ulang halaman...';
                            setTimeout(() => window.location.reload(), 1200);
                            this.isLoading = false;
                            return;
                        }
                        this.generalError = 'Terjadi kendala pada server (Kode ' + response.status + '). Silakan refresh halaman browser.';
                        this.isLoading = false;
                        return;
                    }

                    if (response.status === 419 || (data.message && data.message.toLowerCase().includes('csrf'))) {
                        this.generalError = 'Sesi telah kedaluwarsa karena browser dibuka cukup lama. Memuat ulang halaman...';
                        setTimeout(() => window.location.reload(), 1200);
                        this.isLoading = false;
                        return;
                    }

                    if (!response.ok) {
                        if (data.errors) {
                            this.errors = data.errors;
                        } else {
                            this.generalError = data.message || 'Pendaftaran gagal. Mohon periksa isian data Anda.';
                        }
                        this.isLoading = false;
                        return;
                    }

                    this.generalSuccess = data.message || 'Pendaftaran berhasil! Sedang mengalihkan...';
                    setTimeout(() => {
                        window.location.href = data.redirect || '/account';
                    }, 300);
                } catch (err) {
                    this.generalError = 'Terjadi kendala koneksi ke server. Silakan coba kembali atau refresh halaman.';
                    this.isLoading = false;
                }
            }
        };
    }

    if (window.Alpine) {
        Alpine.data('authLoginModal', authLoginModal);
        Alpine.data('authRegisterModal', authRegisterModal);
    } else {
        document.addEventListener('alpine:init', () => {
            Alpine.data('authLoginModal', authLoginModal);
            Alpine.data('authRegisterModal', authRegisterModal);
        });
    }
</script>
