{{-- Panduan: Rekapitulasi Capaian & Peringkat --}}
<div class="space-y-4">
    <div class="rounded-lg bg-brand-primary/5 border border-brand-primary/20 p-3.5">
        <div class="flex items-center gap-2 mb-1">
            <svg class="w-4 h-4 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <h4 class="text-xs font-bold text-brand-primary uppercase tracking-wider">Halaman: Rekapitulasi & Peringkat</h4>
        </div>
        <p class="text-xs text-text-secondary leading-relaxed">
            Rangkuman nilai akhir seluruh unit kerja, rata-rata mutu operasional klinik, serta peringkat performa staf medis dan Beautician.
        </p>
    </div>

    {{-- Penjelasan Predikat Mutu --}}
    <div class="rounded-lg border border-border-subtle p-3 space-y-2 text-xs">
        <p class="font-bold text-text-primary flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg> 4 Tingkat Predikat Mutu Kinerja:</p>
        
        <div class="overflow-hidden rounded border border-border-subtle">
            <table class="w-full text-xs">
                <thead class="bg-surface-muted">
                    <tr>
                        <th class="px-2.5 py-1.5 text-left font-semibold">Predikat</th>
                        <th class="px-2.5 py-1.5 text-right font-semibold">Rentang Skor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle text-text-secondary">
                    <tr>
                        <td class="px-2.5 py-1.5 font-medium text-success"><span class="w-2 h-2 rounded-sm bg-success inline-block mr-1.5"></span>Sangat Baik</td>
                        <td class="px-2.5 py-1.5 text-right font-semibold">≥ 100%</td>
                    </tr>
                    <tr>
                        <td class="px-2.5 py-1.5 font-medium text-brand-primary"><span class="w-2 h-2 rounded-sm bg-brand-primary inline-block mr-1.5"></span>Baik</td>
                        <td class="px-2.5 py-1.5 text-right font-semibold">85% — 99,9%</td>
                    </tr>
                    <tr>
                        <td class="px-2.5 py-1.5 font-medium text-warning"><span class="w-2 h-2 rounded-sm bg-warning inline-block mr-1.5"></span>Cukup</td>
                        <td class="px-2.5 py-1.5 text-right font-semibold">70% — 84,9%</td>
                    </tr>
                    <tr>
                        <td class="px-2.5 py-1.5 font-medium text-danger"><span class="w-2 h-2 rounded-sm bg-danger inline-block mr-1.5"></span>Kurang</td>
                        <td class="px-2.5 py-1.5 text-right font-semibold">&lt; 70%</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-md border border-brand-accent/30 bg-brand-accent/5 p-3 text-xs text-text-secondary space-y-1">
        <strong class="text-brand-primary block">Rata-rata Mutu Klinik:</strong>
        <p class="leading-relaxed">
            Angka di bagian atas tabel adalah persentase kesehatan klinik terpadu pada triwulan ini. Jika capaian berada di atas 100%, klinik dinyatakan beroperasi sangat baik.
        </p>
    </div>

    {{-- Langkah Selanjutnya --}}
    <div class="rounded-md border border-border-subtle p-3 bg-surface text-xs text-text-secondary">
        <p class="font-bold text-text-primary mb-1 flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg> Langkah Selanjutnya:</p>
        <p class="leading-relaxed">
            Setelah memeriksa peringkat unit, buka menu <strong>"Reward & Tunjangan"</strong> untuk mengevaluasi pencairan bonus tim triwulanan.
        </p>
    </div>
</div>
