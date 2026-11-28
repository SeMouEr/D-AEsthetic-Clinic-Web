<section data-lazy-section class="py-16 lg:py-20 bg-surface-muted">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-public.section-heading
            eyebrow="Tim Kami"
            title="Ditangani Langsung oleh Profesional"
            subtitle="Setiap perawatan di D'AEsthetic dilakukan oleh tenaga medis berpengalaman yang berdedikasi pada kenyamanan dan hasil terbaikmu."
        />

        <div class="mt-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
            @php
            $dbTeam = \App\Models\TeamMember::query()->active()->orderBy('sort_order')->get();
            $team = $dbTeam->isNotEmpty() 
                ? $dbTeam->map(fn($m) => [
                    'name' => $m->name,
                    'role' => $m->role,
                    'image' => $m->photo_url ?: asset('images/team/dr-eny.jpg')
                ])
                : collect([
                    ['name' => (string) \App\Models\Setting::get('doctor_in_charge', 'dr. Ummi Hani'), 'role' => 'Dokter Utama & Penanggung Jawab', 'image' => asset('images/team/dr-eny.jpg')],
                ]);
            @endphp

            @foreach($team as $member)
            <div class="group text-center">
                <div class="aspect-[3/4] rounded-lg overflow-hidden bg-surface-muted shadow-none border border-border-default mx-auto max-w-xs">
                    <img
                        src="{{ $member['image'] }}"
                        alt="{{ $member['name'] }}"
                        class="w-full h-full object-cover group-transition-transform duration-500"
                        loading="lazy"
                        onerror="this.onerror=null;this.src='{{ asset('images/placeholder/doctor.jpg') }}';" decoding="async" />
                </div>
                <div class="mt-4">
                    <h3 class="text-sm font-semibold text-text-primary">{{ $member['name'] }}</h3>
                    <p class="text-xs text-text-secondary mt-0.5">{{ $member['role'] }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>
