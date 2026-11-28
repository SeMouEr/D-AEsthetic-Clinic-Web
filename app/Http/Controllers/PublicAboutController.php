<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use App\Models\Setting;
use App\Models\TeamMember;

class PublicAboutController extends Controller
{
    /**
     * Display about clinic profile, doctor credentials, and facilities.
     */
    public function index()
    {
        $content = Setting::query()
            ->where('group', 'about')
            ->pluck('value', 'key')
            ->all();
        $text = static fn (string $key, string $default): string => (string) ($content[$key] ?? $default);
        $splitPoints = static function (string $value): array {
            return collect(preg_split('/\r\n|\r|\n/', $value) ?: [])
                ->map(static fn (string $line): string => trim($line))
                ->filter(static fn (string $line): bool => $line !== '')
                ->values()
                ->all();
        };
        $locationDescription = $text(
            'about_location_description',
            'Lokasi yang nyaman dan strategis dengan area parkir luas. Kami menyambut Anda setiap hari Senin hingga Minggu.'
        );

        $doctor = TeamMember::query()
            ->where('member_type', 'doctor')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->first();

        $selectedFacilityIds = collect(json_decode((string) ($content['about_facility_gallery_ids'] ?? '[]'), true))
            ->filter(fn (mixed $id): bool => is_numeric($id))
            ->map(fn (mixed $id): int => (int) $id)
            ->values();

        $facilitiesQuery = GalleryItem::query()
            ->published()
            ->whereIn('category', ['Fasilitas Klinik', 'Ruang Tindakan', 'Clinic Atmosphere'])
            ->when($selectedFacilityIds->isNotEmpty(), fn ($query) => $query->whereIn('id', $selectedFacilityIds))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(6);

        $facilities = $facilitiesQuery->get(['title', 'category', 'body', 'image_url'])
            ->map(function (GalleryItem $facility): array {
                $image = $facility->image_url;

                if ($image && ! str_starts_with($image, 'http://') && ! str_starts_with($image, 'https://')) {
                    $image = asset('storage/'.ltrim($image, '/'));
                }

                return [
                    'title' => $facility->title,
                    'desc' => $facility->body ?: 'Fasilitas klinik yang dirancang untuk memberikan kenyamanan dan keamanan selama kunjungan.',
                    'image' => $image ?: asset('images/placeholder/promo.jpg'),
                ];
            })
            ->values()
            ->all();

        $legacyMissionOne = $content['about_mission_1'] ?? '';
        if ($legacyMissionOne === 'Memberikan konsultasi dan tindakan sesuai kebutuhan klinis pasien.') {
            $legacyMissionOne = 'Memberikan konsultasi dan perawatan sesuai kebutuhan klinis setiap pasien.';
        }
        $missionText = $content['about_mission'] ?? implode("\n", array_filter([
            $legacyMissionOne ?: 'Memberikan konsultasi dan perawatan sesuai kebutuhan klinis setiap pasien.',
            $content['about_mission_2'] ?? 'Mengutamakan keamanan, transparansi, dan pendampingan berkelanjutan.',
        ]));

        return view('pages.about.index', [
            'about' => [
                'doctor' => $doctor ? [
                    'name' => $doctor->name,
                    'title' => $doctor->role,
                    'image' => $doctor->photo_url,
                    'bio' => $doctor->bio ?: 'D’AEsthetic Clinic hadir untuk memberikan perawatan kulit medis yang aman, personal, dan berbasis evaluasi dokter.',
                    'credentials' => $doctor->specialties ?: [$doctor->role],
                ] : [
                    'name' => 'dr. Ummi Hani',
                    'title' => 'Dokter Utama & Founder',
                    'image' => asset('images/team/dr-eny.jpg'),
                    'bio' => 'D’AEsthetic Clinic hadir untuk memberikan perawatan kulit medis yang aman, personal, dan berbasis evaluasi dokter.',
                    'credentials' => [
                        'Dokter Penanggung Jawab D\'AEsthetic Clinic',
                        'Sertifikasi Kompetensi Estetika Medis',
                        'Izin Praktik Resmi Tenaga Medis',
                    ],
                ],
                'vision' => $splitPoints($text('about_vision', 'Menjadi klinik estetika medis terpercaya dengan hasil perawatan yang aman dan terukur.')),
                'mission' => $splitPoints($missionText),
                'facilities' => $facilities,
            ],
            'aboutContent' => [
                'badge' => $text('about_badge', 'Klinik Kecantikan Medis Berizin Resmi'),
                'title' => $text('about_title', "Mengenal D'AEsthetic Clinic"),
                'description' => $text('about_description', 'Klinik kecantikan medis terpercaya yang memadukan keahlian dokter berlisensi, teknologi higienis terstandarisasi, dan pelayanan yang hangat serta menenangkan.'),
                'doctorEyebrow' => $text('about_doctor_eyebrow', 'Dokter Penanggung Jawab & Founder'),
                'doctorHeading' => $text('about_doctor_heading', 'Perawatan Medis Berlandaskan Sains & Integritas'),
                'credentialsHeading' => $text('about_credentials_heading', 'Kualifikasi & Sertifikasi:'),
                'doctorCta' => $text('about_doctor_cta', 'Jadwalkan Konsultasi dengan {doctor}'),
                'beauticianEyebrow' => $text('about_beautician_eyebrow', 'Tim Beautician'),
                'beauticianTitle' => $text('about_beautician_title', 'Ditemani oleh Beautician Profesional'),
                'beauticianDescription' => $text('about_beautician_description', 'Setiap sesi didukung oleh beautician terlatih yang mengutamakan kenyamanan, kebersihan, dan arahan perawatan dari tim medis kami.'),
                'emptyBeautician' => $text('about_empty_beautician', 'Profil beautician akan segera hadir.'),
                'visionTitle' => $text('about_vision_title', 'Visi Kami'),
                'missionTitle' => $text('about_mission_title', 'Misi Pelayanan'),
                'facilitiesTitle' => $text('about_facilities_title', 'Fasilitas & Suasana Klinik'),
                'facilitiesDescription' => $text('about_facilities_description', 'Didesain dengan standar medis ketat dan estetika yang menenangkan kenyamanan pasien.'),
                'locationEyebrow' => $text('about_location_eyebrow', 'Kunjungi Klinik Kami'),
                'locationTitle' => $text('about_location_title', 'Ruko Orchard Park, Batam Centre'),
                'locationDescription' => $locationDescription,
                'socialLabel' => $text('about_social_label', 'Kanal Informasi Resmi'),
                'reservationCta' => $text('about_reservation_cta', 'Reservasi Sekarang'),
                'whatsappCta' => $text('about_whatsapp_cta', 'Tanya via WhatsApp'),
            ],
            'beauticians' => TeamMember::query()
                ->where('member_type', 'beautician')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }
}
