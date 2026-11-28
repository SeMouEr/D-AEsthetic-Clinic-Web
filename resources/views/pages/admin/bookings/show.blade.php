@extends('layouts.admin')

@section('content')
    <div 
        x-data="{
            showRescheduleModal: false,
            showRejectModal: false,
            showConfirmModal: false,
            showAddItemModal: false,
            selectedItemId: '',
            addItemQty: 1,
            newDate: '{{ date('Y-m-d', strtotime('+1 day')) }}',
            newTime: '14:00',
            rejectReason: ''
        }"
        class="max-w-6xl mx-auto space-y-6"
    >
        {{-- Top Navigation & Header --}}
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-border-subtle pb-4">
            <div>
                <a href="{{ route('admin.bookings') }}" class="inline-flex items-center text-xs font-semibold text-text-secondary hover:text-text-primary gap-1.5 mb-2 transition-colors duration-fast">
                    <x-ui.icon name="arrow-left" size="xs" />
                    <span>Kembali ke Daftar Booking</span>
                </a>
                <div class="flex items-center gap-3 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-bold font-sans text-text-primary tracking-tight">
                        Booking <span class="font-mono text-brand-primary">#{{ $booking->booking_code }}</span>
                    </h1>
                    @php
                        $statusKey = strtolower(trim((string)$booking->status));
                        $statusVariant = match($statusKey) {
                            'completed' => 'success',
                            'confirmed' => 'info',
                            'cancelled', 'rejected' => 'danger',
                            default => 'warning',
                        };
                    @endphp
                    <x-ui.badge :variant="$statusVariant" size="md">
                        {{ ucfirst($booking->status) }}
                    </x-ui.badge>
                </div>
            </div>

            {{-- WhatsApp Action Button --}}
            @if($booking->customer_phone)
                <div class="flex items-center gap-2 self-start sm:self-auto">
                    @if($booking->status === 'rejected')
                        <a 
                            href="{{ $booking->whatsapp_reject_url }}" 
                            target="_blank"
                            class="px-3.5 py-2 rounded-sm text-xs font-semibold bg-danger hover:bg-danger/90 text-white transition-colors duration-fast inline-flex items-center gap-2 shadow-none"
                            title="Kirim pesan penolakan dan tawarkan jadwal alternatif via WhatsApp"
                        >
                            <x-ui.icon name="whatsapp" size="xs" />
                            <span>Kirim Opsi Jadwal via WA</span>
                        </a>
                    @else
                        <a 
                            href="{{ $booking->whatsapp_customer_url }}" 
                            target="_blank"
                            class="px-3.5 py-2 rounded-sm text-xs font-semibold bg-success hover:bg-success/90 text-white transition-colors duration-fast inline-flex items-center gap-2 shadow-none"
                        >
                            <x-ui.icon name="whatsapp" size="xs" />
                            <span>WhatsApp Pasien</span>
                        </a>
                    @endif
                </div>
            @endif
        </header>

        @if(session('success'))
            <div class="bg-success-subtle border border-success/30 text-success p-3.5 rounded-sm text-xs flex items-center gap-2">
                <x-ui.icon name="check" size="sm" class="shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Cancellation Requested Action Box --}}
        @if($booking->hasPendingCancellation())
            <div class="bg-danger-subtle border border-danger/40 rounded-lg p-4 text-xs text-text-primary space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <div class="space-y-1.5 flex-1">
                        <div class="flex items-center gap-2">
                            <x-ui.badge variant="danger" size="sm">
                                Action Required
                            </x-ui.badge>
                            <span class="text-danger font-semibold text-xs">Permohonan Pembatalan dari Pasien</span>
                        </div>
                        <p class="text-sm font-bold text-text-primary">
                            Pasien mengajukan pembatalan untuk booking ini.
                        </p>
                        <div class="p-3 bg-surface-raised rounded-sm border border-border-default text-text-primary">
                            <span class="font-semibold block text-xs text-danger uppercase tracking-wider mb-0.5">Alasan Pasien:</span>
                            <p class="italic font-medium">&ldquo;{{ $booking->cancellation_reason ?: 'Tidak ada alasan khusus yang dicantumkan.' }}&rdquo;</p>
                        </div>
                        @if($booking->points_used > 0)
                            <div class="flex items-center gap-2 p-2.5 bg-warning-subtle rounded-sm border border-warning/40 text-warning text-xs">
                                <x-ui.icon name="award" size="xs" class="shrink-0" />
                                <span>
                                    <strong>Poin Refund:</strong> Booking ini menggunakan <strong>{{ number_format($booking->points_used, 0, ',', '.') }} poin</strong> (Diskon Rp {{ number_format($booking->point_discount_amount, 0, ',', '.') }}). Jika pembatalan disetujui, poin akan otomatis dikembalikan ke saldo pasien.
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="flex sm:flex-col items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('admin.bookings.cancellation.approve', $booking->id) }}" class="w-full" data-confirm="Setujui pembatalan booking ini? Status akan menjadi Cancelled dan poin (jika ada) akan otomatis dikembalikan ke pasien." data-confirm-title="Setujui Pembatalan?" data-confirm-btn="Ya, Batalkan Booking" data-confirm-variant="danger" data-confirm-icon="trash">
                            @csrf
                            <button type="submit" class="w-full px-3.5 py-2 rounded-sm bg-danger hover:bg-danger/90 text-white font-medium text-xs transition-colors duration-fast flex items-center justify-center gap-1.5 cursor-pointer">
                                <x-ui.icon name="check" size="xs" />
                                <span>Setujui Pembatalan</span>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.bookings.cancellation.reject', $booking->id) }}" class="w-full" data-confirm="Tolak permohonan pembatalan? Jadwal booking tetap aktif dan pasien akan mendapat notifikasi penolakan." data-confirm-title="Tolak Pembatalan?" data-confirm-btn="Tolak Pembatalan" data-confirm-variant="warning" data-confirm-icon="alert-triangle">
                            @csrf
                            <button type="submit" class="w-full px-3.5 py-2 rounded-sm bg-surface-raised border border-border-default hover:bg-surface-muted text-text-primary font-medium text-xs transition-colors duration-fast flex items-center justify-center gap-1.5 cursor-pointer">
                                <x-ui.icon name="x" size="xs" />
                                <span>Tolak Permohonan</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        {{-- Reschedule Requested Action Box --}}
        @if($booking->hasPendingReschedule())
            <div class="bg-warning-subtle border border-warning/40 rounded-lg p-4 text-xs text-text-primary space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <div class="space-y-1.5 flex-1">
                        <div class="flex items-center gap-2">
                            <x-ui.badge variant="warning" size="sm">
                                Action Required
                            </x-ui.badge>
                            <span class="text-warning font-semibold text-xs">Permohonan Reschedule dari Pasien</span>
                        </div>
                        <p class="text-sm font-bold text-text-primary">
                            Ingin pindah ke: <span class="text-warning font-semibold">{{ $booking->reschedule_requested_date ? $booking->reschedule_requested_date->translatedFormat('l, d F Y') : '-' }} pukul {{ $booking->reschedule_requested_time }} WIB</span>
                        </p>
                        <p class="text-xs text-text-secondary">
                            Jadwal saat ini: <strong>{{ $booking->formatted_date }} pukul {{ $booking->booking_time }} WIB</strong>
                        </p>
                        @if($booking->reschedule_reason)
                            <div class="p-3 bg-surface-raised rounded-sm border border-border-default text-text-primary">
                                <span class="font-semibold block text-xs text-text-secondary uppercase tracking-wider mb-0.5">Alasan Pasien:</span>
                                <p class="italic font-medium">&ldquo;{{ $booking->reschedule_reason }}&rdquo;</p>
                            </div>
                        @endif
                    </div>

                    <div class="flex sm:flex-col items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('admin.bookings.reschedule', $booking->id) }}" class="w-full" data-confirm="Setujui permohonan pindah jadwal ke tanggal {{ $booking->reschedule_requested_date ? $booking->reschedule_requested_date->translatedFormat('d M Y') : '' }} pukul {{ $booking->reschedule_requested_time }} WIB?" data-confirm-title="Setujui Reschedule?" data-confirm-btn="Setujui Pindah Jadwal" data-confirm-variant="success" data-confirm-icon="shield-check">
                            @csrf
                            <input type="hidden" name="new_date" value="{{ $booking->reschedule_requested_date?->format('Y-m-d') }}">
                            <input type="hidden" name="new_time" value="{{ $booking->reschedule_requested_time }}">
                            <button type="submit" class="w-full px-3.5 py-2 rounded-sm bg-warning hover:bg-warning/90 text-white font-medium text-xs transition-colors duration-fast flex items-center justify-center gap-1.5 cursor-pointer">
                                <x-ui.icon name="check" size="xs" />
                                <span>Setujui Pindah Jadwal</span>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.bookings.reschedule.reject', $booking->id) }}" class="w-full" data-confirm="Tolak permohonan reschedule? Jadwal booking tetap pada waktu semula dan pasien akan mendapat notifikasi." data-confirm-title="Tolak Reschedule?" data-confirm-btn="Tolak Reschedule" data-confirm-variant="warning" data-confirm-icon="alert-triangle">
                            @csrf
                            <button type="submit" class="w-full px-3.5 py-2 rounded-sm bg-surface-raised border border-border-default hover:bg-surface-muted text-text-primary font-medium text-xs transition-colors duration-fast flex items-center justify-center gap-1.5 cursor-pointer">
                                <x-ui.icon name="x" size="xs" />
                                <span>Tolak Reschedule</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        {{-- Status Notices for Historical Actions --}}
        @if($booking->cancellation_status === 'approved')
            <div class="bg-surface-muted border border-border-default rounded-sm p-3.5 text-xs text-text-primary flex items-center gap-2">
                <x-ui.icon name="check" size="sm" class="text-text-secondary shrink-0" />
                <span>Permohonan pembatalan pasien telah <strong>disetujui</strong>. Status booking ini telah resmi dibatalkan.</span>
            </div>
        @elseif($booking->cancellation_status === 'rejected')
            <div class="bg-danger-subtle border border-danger/30 rounded-sm p-3.5 text-xs text-danger flex items-center gap-2">
                <x-ui.icon name="alert-circle" size="sm" class="shrink-0" />
                <span>Permohonan pembatalan pasien telah <strong>ditolak</strong> oleh admin. Jadwal reservasi tetap aktif.</span>
            </div>
        @endif

        @if($booking->reschedule_status === 'rejected')
            <div class="bg-warning-subtle border border-warning/30 rounded-sm p-3.5 text-xs text-warning flex items-center gap-2">
                <x-ui.icon name="info" size="sm" class="shrink-0" />
                <span>Permohonan reschedule pasien sebelumnya telah <strong>ditolak</strong>. Jadwal tetap berlaku pada waktu semula.</span>
            </div>
        @endif

        {{-- DUA KOLOM: Kiri Detail & Item (7 Cols), Kanan Tagihan & Aksi Sticky (5 Cols) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            {{-- Kolom Kiri: Informasi Pasien, Item, Dokumentasi, Catatan (7 Cols) --}}
            <div class="lg:col-span-7 space-y-6">
                
                {{-- Customer Info & Booking Details --}}
                <div class="bg-surface-raised rounded-lg border border-border-default p-4 sm:p-5 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-border-default">
                        <h2 class="text-sm font-bold text-text-primary">Identitas Pasien</h2>
                        <x-ui.badge variant="neutral" size="sm">{{ $booking->customer_type }}</x-ui.badge>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-text-secondary block">Nama Lengkap:</span>
                            <strong class="text-text-primary text-sm font-bold">{{ $booking->customer_name }}</strong>
                        </div>
                        <div>
                            <span class="text-text-secondary block">Kontak WhatsApp:</span>
                            <span class="text-text-primary font-medium">{{ $booking->customer_phone ?: '-' }}</span>
                        </div>
                        <div>
                            <span class="text-text-secondary block">Email:</span>
                            <span class="text-text-primary font-medium">{{ $booking->customer_email ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-text-secondary block">Status Membership:</span>
                            <span class="text-text-primary font-medium">
                                @if($booking->user)
                                    Member Terdaftar &bull; Saldo: {{ number_format($booking->user->available_points ?? 0) }} Poin
                                @else
                                    Pasien Tamu (Guest)
                                @endif
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Detail Treatment & Item Terjadwal --}}
                <div class="bg-surface-raised rounded-lg border border-border-default p-4 sm:p-5 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-border-default flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <h2 class="text-sm font-bold text-text-primary">Item Perawatan Terjadwal</h2>
                            <span class="text-xs font-mono font-medium text-text-secondary">{{ $booking->booking_code }}</span>
                        </div>
                        @if(!in_array($booking->status, ['completed', 'cancelled']))
                            <button 
                                type="button" 
                                @click="showAddItemModal = true"
                                class="px-2.5 py-1 rounded-sm text-xs font-semibold bg-brand-primary text-text-inverse hover:bg-brand-primary-hover inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                                title="Tambah treatment atau produk skincare langsung ke booking ini"
                            >
                                <x-ui.icon name="plus" size="xs" />
                                <span>Tambah Item</span>
                            </button>
                        @endif
                    </div>

                    <div class="space-y-3 text-xs">
                        @if($booking->items->isNotEmpty())
                            <div class="divide-y divide-border-subtle rounded-sm border border-border-default bg-surface-muted/20">
                                @foreach($booking->items as $it)
                                    <div class="p-3 flex items-center justify-between text-xs">
                                        <div class="flex items-center gap-2">
                                            <x-ui.badge :variant="$it->isProduct() ? 'warning' : 'info'" size="sm">
                                                {{ $it->isProduct() ? 'Produk' : 'Treatment' }}
                                            </x-ui.badge>
                                            <span class="font-medium text-text-primary">{{ $it->item_name_snapshot }}</span>
                                            @if($it->quantity > 1)
                                                <span class="text-text-secondary font-bold font-sans tabular-nums">x{{ $it->quantity }}</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="font-sans font-semibold tabular-nums text-text-primary">Rp {{ number_format($it->price * $it->quantity, 0, ',', '.') }}</span>
                                            @if(!in_array($booking->status, ['completed', 'cancelled']))
                                                <form method="POST" action="{{ route('admin.bookings.items.destroy', [$booking->id, $it->id]) }}" data-confirm="Hapus {{ $it->item_name_snapshot }} dari booking ini?" data-confirm-variant="danger" data-confirm-title="Hapus Item?" data-confirm-btn="Hapus Item" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="p-1 text-text-tertiary hover:text-danger rounded transition-colors cursor-pointer" title="Hapus item">
                                                        <x-ui.icon name="trash" size="xs" />
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <span class="text-xs text-text-secondary block">Total Durasi: {{ $booking->duration_minutes }} menit</span>
                        @else
                            <div class="p-3 rounded-sm border border-border-default bg-surface-muted/30 flex items-center justify-between">
                                <div>
                                    <strong class="text-text-primary text-sm font-bold block">{{ $booking->treatment?->name ?? 'Treatment' }}</strong>
                                    <span class="text-xs text-text-secondary">Durasi tindakan: {{ $booking->duration_minutes }} menit</span>
                                </div>
                                <span class="font-sans font-bold tabular-nums text-text-primary">Rp {{ number_format($booking->gross_amount, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        <div class="grid grid-cols-2 gap-3 pt-2 border-t border-border-subtle">
                            <div>
                                <span class="text-text-secondary block">Jadwal Tanggal:</span>
                                <span class="text-text-primary font-semibold">{{ $booking->formatted_date }}</span>
                            </div>
                            <div>
                                <span class="text-text-secondary block">Jam Kedatangan:</span>
                                <span class="text-text-primary font-semibold font-mono tabular-nums">{{ $booking->booking_time }} WIB</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <span class="text-text-secondary block">Pelaksana Tindakan:</span>
                                <span class="text-text-primary font-medium">{{ $booking->teamMember?->name ?: 'Tim Medis & Estetika Klinik' }}</span>
                            </div>
                            <div>
                                <span class="text-text-secondary block">Area / Ruangan:</span>
                                <span class="text-text-primary font-medium">{{ $booking->room_name ?: 'Ruang Perawatan Umum' }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Dokumentasi Foto Treatment (Privat Medis) --}}
                {{-- Dokumentasi Foto Treatment (Privat Medis) --}}
                <div x-data="treatmentPhotoManager()" class="bg-surface-raised rounded-lg border border-border-default p-4 sm:p-5 space-y-4">
                    <div class="flex items-center gap-2 pb-3 border-b border-border-default">
                        <x-ui.icon name="file-text" size="xs" class="text-brand-primary" />
                        <h2 class="text-sm font-bold text-text-primary">Dokumentasi Foto Treatment</h2>
                        <span class="ml-auto rounded-sm bg-surface-muted border border-border-subtle px-2 py-0.5 text-xs font-semibold text-text-secondary">Arsip Medis Privat</span>
                    </div>
                    <p class="text-xs text-text-secondary">Foto dokumentasi hanya dapat diakses staf klinik berwenang dan tidak ditampilkan di portal publik.</p>
                    <div x-show="cameraError" x-cloak class="rounded-md border border-border-danger bg-surface-danger px-3 py-2 text-xs font-medium text-danger" x-text="cameraError"></div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- Foto Sebelum (Before) --}}
                        <div class="rounded-sm border border-border-default bg-surface-muted/30 p-3 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between">
                                    <p class="text-xs font-semibold text-text-primary">Foto Sebelum (Before)</p>
                                    @if($booking->before_photo_path)
                                        <span class="text-xs font-semibold text-success bg-success-subtle px-1.5 py-0.5 rounded-sm border border-success/30">Tersimpan</span>
                                    @endif
                                </div>
                                @if($booking->before_photo_path)
                                    <a href="{{ route('admin.bookings.photo', [$booking->id, 'before']) }}" target="_blank" rel="noopener" class="mt-2.5 block overflow-hidden rounded-sm border border-border-default bg-surface group relative">
                                        <img src="{{ route('admin.bookings.photo', [$booking->id, 'before']) }}" alt="Foto before treatment" class="aspect-square w-full object-cover" loading="lazy" decoding="async">
                                        <div class="absolute inset-0 bg-brand-primary/0 group-hover:bg-brand-primary/20 transition-colors flex items-center justify-center opacity-0 group-hover:opacity-100 text-xs font-medium text-white">
                                            <span class="bg-black/60 px-2 py-1 rounded text-xs">Buka Gambar Penuh</span>
                                        </div>
                                    </a>
                                @else
                                    <p class="mt-2.5 rounded-sm border border-dashed border-border-default px-3 py-6 text-center text-xs text-text-tertiary">Belum ada foto before.</p>
                                @endif
                            </div>

                            <form x-ref="beforePhotoForm" method="POST" action="{{ route('admin.bookings.before-photo', $booking->id) }}" enctype="multipart/form-data" class="mt-3">
                                @csrf
                                <input x-ref="beforePhotoInput" type="file" name="before_photo" accept="image/*" class="hidden" @change="handleFileSelect($event, 'before')">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <button type="button" @click="openCamera('before')" class="inline-flex items-center gap-1.5 rounded-sm border border-border-control bg-surface px-2.5 py-1.5 text-xs font-medium text-text-primary transition-colors hover:bg-surface-muted cursor-pointer">
                                        <x-ui.icon name="camera" size="xs" />
                                        <span>{{ $booking->before_photo_path ? 'Ambil Ulang' : '+ Ambil Foto Before' }}</span>
                                    </button>
                                    <button type="button" @click="$refs.beforePhotoInput.click()" class="inline-flex items-center gap-1.5 rounded-sm border border-border-subtle bg-surface-muted px-2.5 py-1.5 text-xs font-medium text-text-secondary transition-colors hover:text-text-primary hover:bg-surface-muted/80 cursor-pointer" title="Upload file dari komputer atau galeri">
                                        <x-ui.icon name="upload" size="xs" />
                                        <span>Upload File</span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        {{-- Foto Sesudah (After) --}}
                        <div class="rounded-sm border border-border-default bg-surface-muted/30 p-3 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between">
                                    <p class="text-xs font-semibold text-text-primary">Foto Sesudah (After)</p>
                                    @if($booking->after_photo_path)
                                        <span class="text-xs font-semibold text-success bg-success-subtle px-1.5 py-0.5 rounded-sm border border-success/30">Tersimpan</span>
                                    @endif
                                </div>
                                @if($booking->after_photo_path)
                                    <a href="{{ route('admin.bookings.photo', [$booking->id, 'after']) }}" target="_blank" rel="noopener" class="mt-2.5 block overflow-hidden rounded-sm border border-border-default bg-surface group relative">
                                        <img src="{{ route('admin.bookings.photo', [$booking->id, 'after']) }}" alt="Foto after treatment" class="aspect-square w-full object-cover" loading="lazy" decoding="async">
                                        <div class="absolute inset-0 bg-brand-primary/0 group-hover:bg-brand-primary/20 transition-colors flex items-center justify-center opacity-0 group-hover:opacity-100 text-xs font-medium text-white">
                                            <span class="bg-black/60 px-2 py-1 rounded text-xs">Buka Gambar Penuh</span>
                                        </div>
                                    </a>
                                @else
                                    <p class="mt-2.5 rounded-sm border border-dashed border-border-default px-3 py-6 text-center text-xs text-text-tertiary">Foto after diisi saat tindakan selesai.</p>
                                @endif
                            </div>

                            <form x-ref="afterPhotoForm" method="POST" action="{{ route('admin.bookings.after-photo', $booking->id) }}" enctype="multipart/form-data" class="mt-3">
                                @csrf
                                <input x-ref="afterPhotoInput" type="file" name="after_photo" accept="image/*" class="hidden" @change="handleFileSelect($event, 'after')">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <button type="button" @click="openCamera('after')" class="inline-flex items-center gap-1.5 rounded-sm border border-border-control bg-surface px-2.5 py-1.5 text-xs font-medium text-text-primary transition-colors hover:bg-surface-muted cursor-pointer">
                                        <x-ui.icon name="camera" size="xs" />
                                        <span>{{ $booking->after_photo_path ? 'Ambil Ulang' : '+ Ambil Foto After' }}</span>
                                    </button>
                                    <button type="button" @click="$refs.afterPhotoInput.click()" class="inline-flex items-center gap-1.5 rounded-sm border border-border-subtle bg-surface-muted px-2.5 py-1.5 text-xs font-medium text-text-secondary transition-colors hover:text-text-primary hover:bg-surface-muted/80 cursor-pointer" title="Upload file dari komputer atau galeri">
                                        <x-ui.icon name="upload" size="xs" />
                                        <span>Upload File</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- Camera Modal Verifikasi Wajah --}}
                    <div x-show="cameraOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
                        <div @click.outside="closeCamera()" class="w-full max-w-md overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-overlay">
                            <div class="flex items-start justify-between gap-4 border-b border-border-default p-4">
                                <div>
                                    <h3 class="text-sm font-bold text-text-primary" x-text="targetType === 'before' ? 'Ambil Foto Klinis (Before)' : 'Ambil Foto Klinis (After)'">Ambil Foto Klinis Pasien</h3>
                                    <p class="mt-0.5 text-xs text-text-secondary">Posisikan wajah pasien di tengah panduan oval, lalu tahan sebentar.</p>
                                </div>
                                <button type="button" @click="closeCamera()" class="text-xl leading-none text-text-tertiary hover:text-text-primary cursor-pointer">&times;</button>
                            </div>
                            <div class="relative mx-auto aspect-square max-h-[50vh] overflow-hidden bg-black">
                                <video x-ref="cameraVideo" x-show="!capturedPreview" autoplay playsinline muted class="h-full w-full object-cover scale-x-[-1]"></video>
                                <img x-show="capturedPreview" x-cloak :src="capturedPreview" alt="Preview foto klinis" class="h-full w-full object-cover" decoding="async">
                                <div x-show="!capturedPreview" class="pointer-events-none absolute inset-[12%] rounded-[50%] border-2 border-white shadow-[0_0_0_999px_rgba(0,0,0,0.5)]"></div>
                            </div>
                            <p x-show="cameraError" x-text="cameraError" class="mx-4 mt-3 rounded-sm bg-danger-subtle px-3 py-2 text-xs font-medium text-danger"></p>
                            <div class="flex justify-end gap-2 border-t border-border-default p-3.5">
                                <button type="button" @click="capturedPreview ? retakePhoto() : closeCamera()" class="rounded-sm border border-border-control px-3 py-1.5 text-xs font-medium text-text-secondary hover:bg-surface-muted cursor-pointer" x-text="capturedPreview ? 'Ambil Ulang' : 'Batal'"></button>
                                <button type="button" x-show="!capturedPreview" @click="capturePhoto()" :disabled="!cameraReady" class="rounded-sm bg-brand-primary px-3 py-1.5 text-xs font-semibold text-text-inverse hover:bg-brand-primary-hover disabled:opacity-50 cursor-pointer">Ambil Foto</button>
                                <button type="button" x-show="capturedPreview" @click="useCapturedPhoto()" class="rounded-sm bg-brand-primary px-3 py-1.5 text-xs font-semibold text-text-inverse hover:bg-brand-primary-hover cursor-pointer">Gunakan Hasil Foto</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Catatan Keluhan & Data Medis --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div class="bg-surface-raised rounded-lg border border-border-default p-4 space-y-2">
                        <h2 class="font-bold text-text-primary pb-1.5 border-b border-border-subtle">Catatan Keluhan Pasien</h2>
                        <div class="p-2.5 bg-surface-muted/40 rounded-sm border border-border-subtle text-text-secondary leading-relaxed italic">
                            &ldquo;{{ $booking->customer_notes ?? 'Tidak ada catatan keluhan khusus dari pasien.' }}&rdquo;
                        </div>
                    </div>

                    <div class="bg-surface-raised rounded-lg border border-border-default p-4 space-y-2">
                        <h2 class="font-bold text-text-primary pb-1.5 border-b border-border-subtle">Riwayat &amp; Profil Medis</h2>
                        @php
                            $profile = $booking->user;
                            $profileMedicalData = collect([
                                'Tipe kulit' => $profile?->skin_type,
                                'Kondisi utama' => $profile?->skin_condition,
                                'Keluhan' => $profile?->complaint,
                                'Alergi' => $profile?->allergy,
                            ])->filter(fn ($value) => filled($value));
                        @endphp
                        @if($profileMedicalData->isNotEmpty() || filled($booking->health_notes))
                            <div class="space-y-1.5 text-text-secondary">
                                @foreach($profileMedicalData as $label => $value)
                                    <div><span class="font-semibold text-text-primary">{{ $label }}:</span> {{ $value }}</div>
                                @endforeach
                                @if(filled($booking->health_notes))
                                    <div><span class="font-semibold text-text-primary">Catatan internal:</span> {{ $booking->health_notes }}</div>
                                @endif
                            </div>
                        @else
                            <p class="text-text-tertiary">Belum ada riwayat medis atau alergi yang dicatat.</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Rincian Tagihan & Kontrol Aksi Sticky (5 Cols) --}}
            <div class="lg:col-span-5 space-y-6 lg:sticky lg:top-20">
                
                {{-- Rincian Tagihan Finansial --}}
                <div class="bg-surface-raised rounded-lg border border-border-default p-4 sm:p-5 space-y-3.5">
                    <div class="flex items-center justify-between pb-3 border-b border-border-default">
                        <h2 class="text-sm font-bold text-text-primary">Rincian Pembayaran</h2>
                        @if($booking->isPaid())
                            <x-ui.badge variant="success" size="sm">Lunas (Paid)</x-ui.badge>
                        @elseif($booking->isRefunded())
                            <x-ui.badge variant="warning" size="sm">Refunded</x-ui.badge>
                        @else
                            <x-ui.badge variant="danger" size="sm">Belum Lunas</x-ui.badge>
                        @endif
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between items-center text-text-secondary">
                            <span>Biaya Treatment (Gross):</span>
                            <span class="font-semibold font-sans tabular-nums text-text-primary">Rp {{ number_format($booking->gross_amount, 0, ',', '.') }}</span>
                        </div>

                        @if($booking->hasActiveOrder() && (float) ($booking->order?->discount_amount ?? 0) > 0)
                            <div class="flex justify-between items-center text-brand-primary bg-selection p-2 rounded-sm border border-info-solid/30">
                                <span class="font-medium text-xs">Potongan Diskon Kasir:</span>
                                <span class="font-bold font-sans tabular-nums text-success">-Rp {{ number_format((float) $booking->order->discount_amount, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        @if($booking->hasPointDiscount())
                            <div class="flex justify-between items-center text-warning bg-warning-subtle p-2 rounded-sm border border-warning/30">
                                <span class="font-medium text-xs">
                                    Potongan Poin ({{ number_format($booking->points_used, 0, ',', '.') }} Poin):
                                </span>
                                <span class="font-bold font-sans tabular-nums text-success">-Rp {{ number_format($booking->point_discount_amount, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        <div class="flex justify-between items-center text-sm pt-2 border-t border-border-default font-bold text-text-primary">
                            <span>Total Tagihan (Net):</span>
                            <span class="text-base font-sans tabular-nums font-bold text-text-primary">Rp {{ number_format($booking->net_price, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="pt-2.5 border-t border-border-subtle space-y-2">
                        <div class="flex items-center justify-between text-xs text-text-secondary">
                            <span>Metode: <strong class="text-text-primary">{{ strtoupper($booking->payment_method ?: 'Cash') }}</strong></span>
                            <span>Reward: <strong class="text-brand-primary">+{{ $booking->points_earned }} Poin</strong></span>
                        </div>

                        @if($booking->transaction_code || $booking->payment_notes)
                            <div class="p-2.5 rounded-md bg-surface-muted border border-border-subtle text-xs space-y-1.5">
                                @if($booking->transaction_code)
                                    <div class="flex items-center justify-between">
                                        <span class="text-text-tertiary">No. Referensi / RRN:</span>
                                        <span class="font-mono font-semibold text-text-primary tabular-nums">{{ $booking->transaction_code }}</span>
                                    </div>
                                @endif
                                @if($booking->payment_notes)
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="text-text-tertiary whitespace-nowrap">Detail / Rekening:</span>
                                        <span class="font-medium text-text-primary text-right">{{ $booking->payment_notes }}</span>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Pembayaran Disatukan ke Kasir POS --}}
                    <div class="pt-3 border-t border-border-default space-y-2">
                        @if($booking->hasActiveOrder() && $booking->order)
                            <a 
                                href="{{ route('admin.orders.show', $booking->order->id) }}" 
                                class="w-full min-h-[40px] py-2 px-3 rounded-sm text-xs font-semibold bg-surface-muted border border-border-default text-brand-primary hover:bg-surface transition-colors flex items-center justify-center gap-1.5"
                            >
                                <x-ui.icon name="file-text" size="xs" />
                                <span>Lihat Faktur Kasir ({{ $booking->order->order_code }})</span>
                            </a>
                        @elseif(! $booking->isPaid())
                            <div class="p-2.5 rounded-md bg-surface-muted/70 border border-border-subtle text-xs text-text-secondary leading-relaxed">
                                Pelunasan tagihan, pencatatan nota, dan pemotongan stok produk otomatis diproses melalui tombol <strong class="text-text-primary">Buka Kasir POS</strong> atau <strong class="text-text-primary">Selesaikan Treatment</strong> di bawah.
                            </div>
                        @endif

                        @if(! $booking->hasActiveOrder() && $booking->orders->where('payment_status', 'refunded')->isNotEmpty())
                            @php $lastRefundedOrder = $booking->orders->where('payment_status', 'refunded')->sortByDesc('id')->first(); @endphp
                            @if($lastRefundedOrder)
                                <a href="{{ route('admin.orders.show', $lastRefundedOrder->id) }}" class="w-full py-1.5 px-3 rounded-sm text-xs font-medium bg-warning-subtle/60 border border-warning/30 text-warning hover:underline flex items-center justify-center gap-1.5">
                                    <x-ui.icon name="file-text" size="xs" />
                                    <span>Riwayat Faktur Direfund ({{ $lastRefundedOrder->order_code }})</span>
                                </a>
                            @endif
                        @endif
                    </div>
                </div>

                {{-- Kontrol Aksi Operasional Kasir & Status --}}
                <div class="bg-surface-raised rounded-lg border border-border-default p-4 sm:p-5 space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-text-secondary">Tindakan Operasional</h2>
                    
                    <div class="flex flex-col gap-2.5">
                        {{-- STATUS 1: PENDING (Menunggu Verifikasi & Konfirmasi) --}}
                        @if($booking->status === 'pending')
                            <button 
                                type="button" 
                                @click="showConfirmModal = true"
                                class="w-full py-2.5 px-4 rounded-md text-xs font-bold bg-success hover:bg-success/90 text-white transition-colors cursor-pointer flex items-center justify-center gap-1.5 shadow-none"
                            >
                                <x-ui.icon name="check" size="xs" />
                                <span>Konfirmasi Booking</span>
                            </button>

                            <div class="grid grid-cols-2 gap-2 pt-1">
                                <button 
                                    type="button" 
                                    @click="showRescheduleModal = true"
                                    class="py-2 rounded-md text-xs font-medium bg-surface-raised border border-border-control hover:bg-surface-muted text-text-primary transition-colors cursor-pointer"
                                >
                                    Reschedule
                                </button>
                                <button 
                                    type="button" 
                                    @click="showRejectModal = true"
                                    class="py-2 rounded-md text-xs font-medium bg-danger-subtle border border-danger/30 text-danger hover:bg-danger-subtle/80 transition-colors cursor-pointer"
                                >
                                    Tolak Reservasi
                                </button>
                            </div>
                        @endif

                        {{-- STATUS 2: CONFIRMED (Siap Dilayani / Di Ruang Tindakan) --}}
                        @if($booking->status === 'confirmed')
                            @if($booking->hasActiveOrder() && $booking->order)
                                <a 
                                    href="{{ route('admin.orders.show', $booking->order->id) }}" 
                                    class="w-full py-2.5 px-4 rounded-md text-xs font-semibold bg-brand-primary text-text-inverse hover:bg-brand-primary-hover text-center transition-colors inline-flex items-center justify-center gap-1.5 shadow-none"
                                >
                                    <x-ui.icon name="file-text" size="xs" />
                                    <span>Lihat Faktur Kasir</span>
                                </a>
                            @else
                                <a 
                                    href="{{ route('admin.pos', ['booking_id' => $booking->id]) }}" 
                                    class="w-full py-2.5 px-4 rounded-md text-xs font-semibold bg-brand-primary text-text-inverse hover:bg-brand-primary-hover text-center transition-colors inline-flex items-center justify-center gap-1.5 shadow-none"
                                    title="Buka terminal kasir untuk menambah treatment/produk dan memproses pembayaran"
                                >
                                    <x-ui.icon name="shopping-bag" size="xs" />
                                    <span>Buka Kasir POS (Tambah Item &amp; Bayar)</span>
                                </a>
                            @endif

                            <form method="POST" action="{{ route('admin.bookings.complete', $booking->id) }}" class="w-full" data-confirm="Tandai treatment sebagai SELESAI? Status pembayaran akan diset LUNAS dan poin loyalitas (+{{ $booking->points_earned }} Poin) akan dikreditkan ke member." data-confirm-title="Selesaikan Treatment?" data-confirm-btn="Selesaikan Treatment" data-confirm-variant="success" data-confirm-icon="shield-check">
                                @csrf
                                <button 
                                    type="submit" 
                                    class="w-full py-2.5 px-4 rounded-md text-xs font-bold bg-success-subtle hover:bg-success/20 border border-success/40 text-success transition-colors cursor-pointer flex items-center justify-center gap-1.5"
                                >
                                    <x-ui.icon name="shield-check" size="xs" />
                                    <span>Selesaikan Treatment (+{{ $booking->points_earned }} Poin)</span>
                                </button>
                            </form>

                            <div class="grid grid-cols-2 gap-2 pt-1 border-t border-border-subtle">
                                <button 
                                    type="button" 
                                    @click="showRescheduleModal = true"
                                    class="py-2 rounded-md text-xs font-medium bg-surface-raised border border-border-control hover:bg-surface-muted text-text-primary transition-colors cursor-pointer"
                                >
                                    Reschedule
                                </button>

                                <form method="POST" action="{{ route('admin.bookings.cancel', $booking->id) }}" data-confirm="Batalkan booking ini? Status akan diubah menjadi Dibatalkan." data-confirm-title="Batalkan Booking?" data-confirm-btn="Ya, Batalkan" data-confirm-variant="danger" data-confirm-icon="trash" class="inline">
                                    @csrf
                                    <button 
                                        type="submit" 
                                        class="w-full py-2 rounded-md text-xs font-medium bg-danger-subtle border border-danger/30 text-danger hover:bg-danger-subtle/80 transition-colors cursor-pointer"
                                    >
                                        Batalkan
                                    </button>
                                </form>
                            </div>
                        @endif

                        {{-- STATUS 3: COMPLETED (Selesai & Lunas - Area Penyelesaian & Cetak Nota) --}}
                        @if($booking->status === 'completed')
                            <div class="rounded-lg border border-success/30 bg-success-subtle p-3.5 space-y-2">
                                <div class="flex items-start gap-2.5">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-success text-white shadow-none">
                                        <x-ui.icon name="shield-check" size="xs" />
                                    </span>
                                    <div class="min-w-0">
                                        <h3 class="text-xs font-bold text-success leading-tight">Treatment Selesai &amp; Lunas</h3>
                                        <p class="text-xs text-text-secondary mt-0.5 leading-normal">
                                            Tindakan selesai dilayani. Poin loyalitas (<strong class="font-bold text-brand-primary font-mono">+{{ $booking->points_earned }} pts</strong>) telah dikreditkan ke member.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            {{-- Tombol Utama: Lihat / Cetak Nota Pembayaran PDF --}}
                            <a 
                                href="{{ route('admin.bookings.receipt.pdf', $booking->id) }}" 
                                target="_blank" 
                                class="w-full min-h-[44px] py-2.5 px-4 rounded-md text-xs font-bold bg-brand-primary text-text-inverse hover:bg-brand-primary-hover text-center transition-colors inline-flex items-center justify-center gap-2 shadow-none"
                                title="Buka pratinjau dan cetak nota kwitansi pembayaran resmi klinik (Format PDF A5)"
                            >
                                <x-ui.icon name="printer" size="sm" />
                                <span>Lihat / Cetak Nota Pembayaran (PDF)</span>
                            </a>

                            {{-- Tombol Pendamping: Buka Faktur Kasir & WhatsApp Pasien --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-0.5">
                                @if($booking->hasActiveOrder() && $booking->order)
                                    <a 
                                        href="{{ route('admin.orders.show', $booking->order->id) }}" 
                                        class="py-2 px-3 rounded-md text-xs font-semibold bg-surface border border-border-default hover:bg-surface-muted text-text-primary text-center transition-colors inline-flex items-center justify-center gap-1.5"
                                    >
                                        <x-ui.icon name="shopping-bag" size="xs" />
                                        <span>Faktur Kasir (#{{ $booking->order->order_code }})</span>
                                    </a>
                                @else
                                    <a 
                                        href="{{ route('admin.orders') }}" 
                                        class="py-2 px-3 rounded-md text-xs font-semibold bg-surface border border-border-default hover:bg-surface-muted text-text-primary text-center transition-colors inline-flex items-center justify-center gap-1.5"
                                    >
                                        <x-ui.icon name="file-text" size="xs" />
                                        <span>Daftar Faktur POS</span>
                                    </a>
                                @endif

                                @if($booking->customer_phone)
                                    <a 
                                        href="{{ $booking->whatsapp_customer_url }}" 
                                        target="_blank" 
                                        class="py-2 px-3 rounded-md text-xs font-semibold bg-success-subtle border border-success/30 hover:bg-success/20 text-success text-center transition-colors inline-flex items-center justify-center gap-1.5"
                                        title="Kirim ucapan terima kasih dan konfirmasi penyelesaian ke WhatsApp pasien"
                                    >
                                        <x-ui.icon name="whatsapp" size="xs" />
                                        <span>Kirim Bukti via WA</span>
                                    </a>
                                @endif
                            </div>

                            {{-- Penjaga Kesalahan Operasional: Fitur Koreksi / Buka Kembali Status --}}
                            <div class="pt-3 border-t border-border-subtle" x-data="{ showReopenModal: false }">
                                <button 
                                    type="button" 
                                    @click="showReopenModal = true"
                                    class="w-full py-2 px-3 rounded-md text-xs font-medium text-text-muted hover:text-danger hover:bg-danger-subtle/50 border border-transparent hover:border-danger/20 transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                    title="Klik jika terjadi kesalahan operasional (salah klik selesai)"
                                >
                                    <x-ui.icon name="alert-triangle" size="xs" />
                                    <span>Butuh koreksi? Buka kembali booking</span>
                                </button>

                                {{-- Modal Konfirmasi Koreksi / Reopen --}}
                                <div 
                                    x-show="showReopenModal" 
                                    x-cloak 
                                    class="fixed inset-0 z-50 overflow-y-auto bg-black/60 flex items-center justify-center p-4"
                                >
                                    <div @click.outside="showReopenModal = false" class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full p-5 space-y-4">
                                        <div class="flex items-start gap-3">
                                            <span class="p-2 rounded-lg bg-danger-subtle text-danger border border-danger/20 shrink-0">
                                                <x-ui.icon name="alert-triangle" size="md" />
                                            </span>
                                            <div>
                                                <h3 class="text-sm font-bold text-text-primary">Koreksi: Buka Kembali Booking?</h3>
                                                <p class="text-xs text-text-secondary mt-0.5 leading-relaxed">
                                                    Gunakan fitur ini jika terjadi kesalahan operasional (salah klik selesai). Status akan dikembalikan ke <strong>Terkonfirmasi (Confirmed)</strong> dan transaksi kasir akan dibatalkan/direfund secara aman.
                                                </p>
                                            </div>
                                        </div>

                                        <form method="POST" action="{{ route('admin.bookings.reopen', $booking->id) }}" class="space-y-3">
                                            @csrf
                                            <div>
                                                <label class="block text-xs font-semibold text-text-primary mb-1">
                                                    Alasan Koreksi <span class="text-danger">*</span>
                                                </label>
                                                <textarea 
                                                    name="reopen_reason" 
                                                    rows="2" 
                                                    required 
                                                    minlength="5" 
                                                    placeholder="Contoh: Salah klik penyelesaian, pasien belum selesai tindakan..." 
                                                    class="w-full p-2.5 rounded-md border border-border-control text-xs text-text-primary bg-surface focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                                                ></textarea>
                                            </div>

                                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-border-subtle">
                                                <button 
                                                    type="button" 
                                                    @click="showReopenModal = false"
                                                    class="px-4 py-2 rounded-md text-xs font-semibold text-text-secondary hover:bg-surface-muted transition-colors cursor-pointer"
                                                >
                                                    Batal
                                                </button>
                                                <button 
                                                    type="submit" 
                                                    class="px-4 py-2 rounded-md text-xs font-bold bg-danger text-white hover:bg-danger/90 transition-colors cursor-pointer shadow-none"
                                                >
                                                    Ya, Buka Kembali Status
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- STATUS 4: CANCELLED / REJECTED --}}
                        @if(in_array($booking->status, ['cancelled', 'rejected']))
                            <div class="rounded-lg border border-danger/30 bg-danger-subtle p-3.5 space-y-1.5 text-xs text-danger">
                                <div class="flex items-center gap-1.5 font-bold">
                                    <x-ui.icon name="x" size="xs" />
                                    <span>Reservasi {{ ucfirst($booking->status) }}</span>
                                </div>
                                <p class="text-xs text-text-secondary">
                                    Booking ini telah dibatalkan atau ditolak. Tidak ada tindakan operasional lebih lanjut.
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- MODAL CONFIRM --}}
        <div 
            x-show="showConfirmModal" 
            class="fixed inset-0 z-50 overflow-y-auto bg-black/50 flex items-center justify-center p-4"
            style="display: none;"
        >
            <div @click.away="showConfirmModal = false" class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full p-5 space-y-4">
                <h3 class="text-base font-bold text-text-primary">Konfirmasi Booking</h3>
                <p class="text-xs text-text-secondary">Pastikan jadwal dan treatment sudah sesuai sebelum mengonfirmasi booking ini.</p>
                <form method="POST" action="{{ route('admin.bookings.confirm', $booking->id) }}" class="space-y-3 text-xs">
                    @csrf
                    <div class="rounded-sm border border-border-subtle bg-surface-muted/40 p-3 text-text-secondary">
                        Booking akan dikonfirmasi sesuai jadwal dan layanan yang dipilih pasien.
                    </div>
                    <div class="pt-3 border-t border-border-subtle flex items-center justify-end gap-2">
                        <button type="button" @click="showConfirmModal = false" class="px-3 py-1.5 rounded-sm text-xs font-medium text-text-secondary hover:text-text-primary bg-surface-muted cursor-pointer">Batal</button>
                        <button type="submit" class="px-3.5 py-1.5 rounded-sm text-xs font-semibold bg-brand-primary text-text-inverse hover:bg-brand-primary-hover cursor-pointer">Ya, Konfirmasi</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL RESCHEDULE --}}
        <div 
            x-show="showRescheduleModal" 
            class="fixed inset-0 z-50 overflow-y-auto bg-black/50 flex items-center justify-center p-4"
            style="display: none;"
        >
            <div @click.away="showRescheduleModal = false" class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full p-5 space-y-4">
                <h3 class="text-base font-bold text-text-primary">Reschedule Booking</h3>
                <p class="text-xs text-text-secondary">Pilih tanggal dan jam baru yang telah disepakati dengan pasien.</p>
                <form method="POST" action="{{ route('admin.bookings.reschedule', $booking->id) }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <x-ui.date-picker 
                            name="new_date" 
                            label="Tanggal Baru" 
                            required 
                            min="today"
                            mode="future"
                            value="{{ $booking->booking_date ? $booking->booking_date->format('Y-m-d') : date('Y-m-d') }}" 
                        />
                    </div>
                    <div>
                        <x-ui.time-picker 
                            name="new_time" 
                            label="Jam Baru (Slot Operasional)" 
                            required 
                            value="{{ $booking->booking_time }}" 
                        />
                    </div>
                    <div class="pt-3 border-t border-border-subtle flex items-center justify-end gap-2">
                        <button type="button" @click="showRescheduleModal = false" class="px-3 py-1.5 rounded-sm text-xs font-medium text-text-secondary hover:text-text-primary bg-surface-muted cursor-pointer">Batal</button>
                        <button type="submit" class="px-3.5 py-1.5 rounded-sm text-xs font-semibold bg-brand-primary text-text-inverse hover:bg-brand-primary-hover cursor-pointer">Simpan Jadwal Baru</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL REJECT --}}
        <div 
            x-show="showRejectModal" 
            class="fixed inset-0 z-50 overflow-y-auto bg-black/50 flex items-center justify-center p-4"
            style="display: none;"
        >
            <div @click.away="showRejectModal = false" class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full p-5 space-y-4">
                <h3 class="text-base font-bold text-danger">Tolak Reservasi</h3>
                <p class="text-xs text-text-secondary">Tuliskan alasan penolakan (misal: jadwal penuh atau dokter berhalangan).</p>
                <form method="POST" action="{{ route('admin.bookings.reject', $booking->id) }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <textarea rows="3" name="rejection_reason" required placeholder="Tulis alasan penolakan..." class="w-full px-2.5 py-1.5 rounded-sm border border-border-control bg-surface text-text-primary text-xs focus:ring-1 focus:ring-brand-primary resize-none"></textarea>
                    </div>
                    <div class="pt-3 border-t border-border-subtle flex items-center justify-end gap-2">
                        <button type="button" @click="showRejectModal = false" class="px-3 py-1.5 rounded-sm text-xs font-medium text-text-secondary hover:text-text-primary bg-surface-muted cursor-pointer">Batal</button>
                        <button type="submit" class="px-3.5 py-1.5 rounded-sm text-xs font-semibold bg-danger text-white hover:bg-danger/90 cursor-pointer">Tolak Reservasi</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL TAMBAH ITEM (OPTION B) --}}
        <div 
            x-show="showAddItemModal" 
            class="fixed inset-0 z-50 overflow-y-auto bg-black/50 flex items-center justify-center p-4"
            style="display: none;"
        >
            <div @click.away="showAddItemModal = false" class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full p-5 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-border-default">
                    <div>
                        <h3 class="text-base font-bold text-text-primary">Tambah Item ke Booking</h3>
                        <p class="text-xs text-text-secondary mt-0.5">Pilih layanan treatment tambahan atau produk skincare.</p>
                    </div>
                    <button type="button" @click="showAddItemModal = false" class="text-text-secondary hover:text-text-primary p-1.5 rounded-lg hover:bg-surface-muted transition-colors cursor-pointer" title="Tutup">
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>
                <form method="POST" action="{{ route('admin.bookings.items.store', $booking->id) }}" class="space-y-4 text-xs">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-text-primary mb-1.5">Pilih Layanan / Produk</label>
                        <select name="item_id" x-model="selectedItemId" required class="w-full px-3 py-2 rounded-sm border border-border-control text-xs bg-surface text-text-primary focus:outline-none focus:ring-1 focus:ring-brand-primary">
                            <option value="">-- Pilih Treatment atau Produk --</option>
                            @if(isset($catalogItems) && $catalogItems->isNotEmpty())
                                <optgroup label="Treatment Medis &amp; Estetika">
                                    @foreach($catalogItems->where('type', 'treatment') as $catItem)
                                        <option value="{{ $catItem->id }}">
                                            {{ $catItem->name }} &bull; Rp {{ number_format($catItem->effective_price, 0, ',', '.') }} ({{ $catItem->duration_minutes ?: 60 }} mnt)
                                        </option>
                                    @endforeach
                                </optgroup>
                                <optgroup label="Produk Skincare (Stok Fisik)">
                                    @foreach($catalogItems->where('type', 'product') as $catItem)
                                        <option value="{{ $catItem->id }}" {{ $catItem->stock <= 0 ? 'disabled' : '' }}>
                                            {{ $catItem->name }} &bull; Rp {{ number_format($catItem->effective_price, 0, ',', '.') }} {{ $catItem->stock <= 0 ? '(Stok Habis)' : '(Stok: ' . $catItem->stock . ')' }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-primary mb-1.5">Kuantitas (Qty)</label>
                        <input type="number" name="quantity" min="1" max="50" x-model.number="addItemQty" value="1" required class="w-full px-3 py-2 rounded-sm border border-border-control text-xs bg-surface text-text-primary font-mono focus:outline-none focus:ring-1 focus:ring-brand-primary">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-border-default">
                        <button type="button" @click="showAddItemModal = false" class="px-3.5 py-2 rounded-sm border border-border-control text-text-secondary hover:bg-surface-muted transition-colors cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-sm bg-brand-primary text-text-inverse font-semibold hover:bg-brand-primary-hover transition-colors cursor-pointer">
                            Tambahkan Item
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function treatmentPhotoManager() {
            return {
                targetType: 'after',
                cameraOpen: false,
                cameraReady: false,
                cameraError: '',
                cameraStream: null,
                capturedPreview: '',
                capturedBlob: null,

                async openCamera(type = 'after') {
                    this.targetType = type;
                    this.cameraError = '';
                    this.capturedPreview = '';
                    this.capturedBlob = null;
                    this.cameraOpen = true;

                    await this.$nextTick();

                    if (! navigator.mediaDevices?.getUserMedia) {
                        this.cameraError = 'Kamera tidak tersedia. Buka halaman melalui HTTPS atau localhost.';
                        return;
                    }

                    try {
                        this.cameraStream = await navigator.mediaDevices.getUserMedia({
                            video: { facingMode: { ideal: 'environment' } },
                            audio: false,
                        });
                        this.$refs.cameraVideo.srcObject = this.cameraStream;
                        this.cameraReady = true;
                    } catch (error) {
                        try {
                            this.cameraStream = await navigator.mediaDevices.getUserMedia({
                                video: true,
                                audio: false,
                            });
                            this.$refs.cameraVideo.srcObject = this.cameraStream;
                            this.cameraReady = true;
                        } catch (fallbackError) {
                            this.cameraError = 'Kamera tidak dapat diakses. Izinkan akses kamera pada browser lalu coba lagi.';
                        }
                    }
                },

                capturePhoto() {
                    const video = this.$refs.cameraVideo;
                    const canvas = document.createElement('canvas');
                    const size = Math.min(video.videoWidth, video.videoHeight);
                    const sourceX = (video.videoWidth - size) / 2;
                    const sourceY = (video.videoHeight - size) / 2;
                    canvas.width = 720;
                    canvas.height = 720;

                    if (! video.videoWidth || ! video.videoHeight || ! this.cameraReady) {
                        this.cameraError = 'Kamera belum siap. Tunggu beberapa saat lalu coba lagi.';
                        return;
                    }

                    canvas.getContext('2d').drawImage(video, sourceX, sourceY, size, size, 0, 0, 720, 720);
                    canvas.toBlob((blob) => {
                        if (! blob) {
                            this.cameraError = 'Foto gagal diproses. Silakan coba lagi.';
                            return;
                        }

                        this.capturedBlob = blob;
                        this.capturedPreview = URL.createObjectURL(blob);
                        this.stopCamera();
                    }, 'image/webp', 0.9);
                },

                retakePhoto() {
                    if (this.capturedPreview) {
                        URL.revokeObjectURL(this.capturedPreview);
                    }
                    this.capturedPreview = '';
                    this.capturedBlob = null;
                    this.openCamera(this.targetType);
                },

                useCapturedPhoto() {
                    if (! this.capturedBlob) {
                        return;
                    }

                    const isBefore = this.targetType === 'before';
                    const input = isBefore ? this.$refs.beforePhotoInput : this.$refs.afterPhotoInput;
                    const form = isBefore ? this.$refs.beforePhotoForm : this.$refs.afterPhotoForm;
                    const filename = isBefore ? 'before-treatment.webp' : 'after-treatment.webp';

                    const transfer = new DataTransfer();
                    transfer.items.add(new File([this.capturedBlob], filename, { type: 'image/webp' }));
                    input.files = transfer.files;
                    this.closeCamera();
                    form.submit();
                },

                handleFileSelect(event, type) {
                    const file = event.target.files?.[0];
                    if (! file) return;

                    this.cameraError = '';

                    if (! file.type.startsWith('image/')) {
                        this.cameraError = 'Silakan pilih file gambar yang valid.';
                        event.target.value = '';
                        return;
                    }

                    if (file.size > 20971520) {
                        this.cameraError = 'Ukuran file maksimal 20 MB.';
                        event.target.value = '';
                        return;
                    }

                    const form = type === 'before' ? this.$refs.beforePhotoForm : this.$refs.afterPhotoForm;
                    form.submit();
                },

                stopCamera() {
                    this.cameraStream?.getTracks().forEach((track) => track.stop());
                    this.cameraStream = null;
                    this.cameraReady = false;
                },

                closeCamera() {
                    this.stopCamera();
                    if (this.capturedPreview) {
                        URL.revokeObjectURL(this.capturedPreview);
                    }
                    this.capturedPreview = '';
                    this.capturedBlob = null;
                    this.cameraOpen = false;
                },
            };
        }
    </script>
@endsection
