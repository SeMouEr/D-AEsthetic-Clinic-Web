<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Setting;
use Carbon\Carbon;

class WhatsAppHelper
{
    public const CLINIC_WHATSAPP = '6282322999336';

    public static function clinicWhatsApp(): string
    {
        return self::formatPhone((string) Setting::get('clinic_whatsapp', self::CLINIC_WHATSAPP));
    }

    /**
     * Clean phone number to standard international format without leading + or 0.
     */
    public static function formatPhone(?string $phone): string
    {
        if (empty($phone)) {
            return '';
        }

        $cleaned = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($cleaned, '0')) {
            $cleaned = '62'.substr($cleaned, 1);
        } elseif (str_starts_with($cleaned, '8')) {
            $cleaned = '62'.$cleaned;
        }

        return $cleaned;
    }

    /**
     * Generate wa.me link with URL-encoded text.
     */
    public static function makeUrl(?string $phone, string $text): string
    {
        if (empty($phone)) {
            return '#';
        }

        $formattedPhone = self::formatPhone($phone);
        $encodedText = rawurlencode($text);

        return "https://wa.me/{$formattedPhone}?text={$encodedText}";
    }

    /**
     * Master registry of default templates.
     *
     * @return array<string, string>
     */
    public static function defaultTemplates(): array
    {
        return [
            'wa_template_customer_receipt' => "Halo Admin {nama_klinik}.\n\nSaya ingin mengonfirmasi permohonan booking treatment saya:\n\n[ *RESI BOOKING PERAWATAN* ]\n--------------------------------------------------\n*Kode Booking*   : {kode_booking}\n*Nama Pasien*    : {nama_pasien}\n*No. WhatsApp*   : {no_whatsapp}\n*Perawatan*      : {nama_treatment}\n*Tanggal*        : {tanggal}\n*Jam Kedatangan* : {jam}\n*Durasi Tindakan*: {durasi}\n\n[ *RINCIAN BIAYA & PEMBAYARAN* ]\n--------------------------------------------------\n*Biaya Perawatan* : {biaya}\n*Metode Bayar*    : {metode_bayar}\n*Status Bayar*    : {status_bayar}\n\n*Catatan Keluhan / Kondisi Kulit:*\n\"{catatan_keluhan}\"\n\nMohon konfirmasi ketersediaan jadwal saya ya Min. Terima kasih!\n--------------------------------------------------\n_{nama_klinik} - Bukti Booking Resmi_",

            'wa_template_admin_confirm' => "Halo {nama_pasien},\n\nKabar baik! Reservasi treatment Anda di {nama_klinik} telah DIKONFIRMASI:\n• Kode: {kode_booking}\n• Treatment: {nama_treatment}\n• Jadwal: {tanggal}, pukul {jam} WIB\n• Ruangan: {ruangan}\n\nMohon hadir 10 menit sebelum jadwal. Jika membutuhkan perubahan jadwal, silakan hubungi kami kembali. Terima kasih!",

            'wa_template_admin_reject' => "Halo {nama_pasien},\n\nMohon maaf, permohonan reservasi Anda ({kode_booking} - {nama_treatment}) untuk jadwal {tanggal} pukul {jam} WIB belum dapat kami konfirmasi karena: {alasan}.\n\nSilakan memilih alternatif jam atau hari lain melalui website atau membalas pesan ini. Terima kasih atas pengertiannya.",

            'wa_template_order_product' => 'Halo Admin {nama_klinik}, saya ingin memesan produk {nama_produk}{ukuran_produk} seharga {harga_produk}. Apakah stoknya masih tersedia di klinik?',

            'wa_template_consult_treatment' => 'Halo Admin {nama_klinik}, saya tertarik dengan treatment {nama_treatment}. Mohon informasi jadwal dan konsultasinya.',

            'wa_template_general_inquiry' => 'Halo Admin {nama_klinik}, saya ingin berkonsultasi mengenai layanan dan perawatan klinik.',

            'wa_template_forgot_password' => 'Halo Admin {nama_klinik}, saya lupa password akun member saya dan memerlukan bantuan verifikasi akun.',

            'wa_template_referral_share' => "Halo! Rawat kesehatan kulitmu di {nama_klinik}. Gunakan kode referral saya: *{kode_referral}* saat mendaftar untuk mendapatkan bonus loyalty poin & penawaran spesial!\n\nDaftar sekarang di: {link_daftar}",
        ];
    }

    /**
     * Detailed metadata for templates and their available variables.
     *
     * @return array<string, array{title: string, category: string, description: string, variables: array<string, string>, sample_data: array<string, string>}>
     */
    public static function templateDefinitions(): array
    {
        $clinicName = (string) Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");

        return [
            'wa_template_customer_receipt' => [
                'title' => 'Resi Booking Pasien (Konfirmasi WhatsApp)',
                'category' => 'Pasien & Booking',
                'description' => 'Format pesan otomatis saat pasien selesai mengajukan booking atau menekan tombol kirim resi ke Admin klinik.',
                'variables' => [
                    'kode_booking' => 'Kode booking unik (contoh: TRX-20261029-0002)',
                    'nama_pasien' => 'Nama lengkap pasien',
                    'no_whatsapp' => 'Nomor WhatsApp pasien',
                    'nama_treatment' => 'Nama treatment / perawatan yang dipilih',
                    'tanggal' => 'Hari & tanggal kedatangan (Bahasa Indonesia)',
                    'jam' => 'Jam kedatangan pasien (contoh: 10:30 WIB)',
                    'durasi' => 'Durasi tindakan (contoh: 60 Menit)',
                    'biaya' => 'Biaya perawatan (contoh: Rp 200.000)',
                    'metode_bayar' => 'Metode pembayaran (contoh: Kasir Klinik (Tunai/QRIS))',
                    'status_bayar' => 'Status pembayaran (contoh: Belum Dibayar (Bayar di Kasir))',
                    'catatan_keluhan' => 'Catatan kondisi kulit yang dimasukkan pasien',
                    'nama_klinik' => 'Nama resmi klinik',
                ],
                'sample_data' => [
                    'kode_booking' => 'TRX-20261029-0002',
                    'nama_pasien' => 'Siti Rahma',
                    'no_whatsapp' => '081234567890',
                    'nama_treatment' => 'Injeksi Keloid',
                    'tanggal' => 'Sabtu, 03 Oktober 2026',
                    'jam' => '10:30 WIB',
                    'durasi' => '60 Menit',
                    'biaya' => 'Rp 200.000',
                    'metode_bayar' => 'Kasir Klinik (Tunai/QRIS)',
                    'status_bayar' => 'Belum Dibayar (Bayar di Kasir)',
                    'catatan_keluhan' => 'Kulit sensitif dan ada bekas keloid di lengan.',
                    'nama_klinik' => $clinicName,
                ],
            ],

            'wa_template_admin_confirm' => [
                'title' => 'Persetujuan Jadwal oleh Admin ke Pasien',
                'category' => 'Operasional Staf',
                'description' => 'Pesan yang dikirimkan oleh admin/staf klinik ke nomor WhatsApp pasien ketika jadwal booking disetujui.',
                'variables' => [
                    'nama_pasien' => 'Nama pasien',
                    'kode_booking' => 'Kode booking unik',
                    'nama_treatment' => 'Nama treatment medis',
                    'tanggal' => 'Hari dan tanggal kedatangan',
                    'jam' => 'Jam kedatangan',
                    'ruangan' => 'Nama ruangan tindakan',
                    'nama_klinik' => 'Nama resmi klinik',
                ],
                'sample_data' => [
                    'nama_pasien' => 'Siti Rahma',
                    'kode_booking' => 'TRX-20261029-0002',
                    'nama_treatment' => 'Injeksi Keloid',
                    'tanggal' => 'Sabtu, 03 Oktober 2026',
                    'jam' => '10:30',
                    'ruangan' => 'Ruang Treatment 02',
                    'nama_klinik' => $clinicName,
                ],
            ],

            'wa_template_admin_reject' => [
                'title' => 'Penolakan / Tawaran Reschedule oleh Admin',
                'category' => 'Operasional Staf',
                'description' => 'Pesan saat staf menginformasikan slot penuh atau menawarkan alternatif jam/tanggal lain kepada pasien.',
                'variables' => [
                    'nama_pasien' => 'Nama pasien',
                    'kode_booking' => 'Kode booking',
                    'nama_treatment' => 'Nama treatment',
                    'tanggal' => 'Tanggal awal yang diajukan',
                    'jam' => 'Jam awal yang diajukan',
                    'alasan' => 'Alasan penolakan / ketersediaan ruangan',
                    'nama_klinik' => 'Nama resmi klinik',
                ],
                'sample_data' => [
                    'nama_pasien' => 'Siti Rahma',
                    'kode_booking' => 'TRX-20261029-0002',
                    'nama_treatment' => 'Injeksi Keloid',
                    'tanggal' => 'Sabtu, 03 Oktober 2026',
                    'jam' => '10:30',
                    'alasan' => 'Slot ruangan perawatan pada jam tersebut sedang penuh.',
                    'nama_klinik' => $clinicName,
                ],
            ],

            'wa_template_order_product' => [
                'title' => 'Pemesanan Produk Skincare',
                'category' => 'Layanan & Produk',
                'description' => 'Pesan dari pasien saat mengklik tombol pesan produk via WhatsApp di halaman katalog atau detail produk.',
                'variables' => [
                    'nama_produk' => 'Nama produk skincare',
                    'ukuran_produk' => 'Ukuran/netto produk (contoh: " (30 ml)")',
                    'harga_produk' => 'Harga produk (contoh: Rp 150.000)',
                    'nama_klinik' => 'Nama resmi klinik',
                ],
                'sample_data' => [
                    'nama_produk' => 'Sunscreen SPF 50 Glowing UV Protection',
                    'ukuran_produk' => ' (30 ml)',
                    'harga_produk' => 'Rp 150.000',
                    'nama_klinik' => $clinicName,
                ],
            ],

            'wa_template_consult_treatment' => [
                'title' => 'Konsultasi Layanan Treatment',
                'category' => 'Layanan & Produk',
                'description' => 'Pesan dari pasien saat mengklik tombol konsultasi di halaman detail treatment.',
                'variables' => [
                    'nama_treatment' => 'Nama layanan perawatan',
                    'nama_klinik' => 'Nama resmi klinik',
                ],
                'sample_data' => [
                    'nama_treatment' => 'Hydra Facial Deluxe',
                    'nama_klinik' => $clinicName,
                ],
            ],

            'wa_template_general_inquiry' => [
                'title' => 'Bantuan & Layanan Admin Umum',
                'category' => 'Umum & Bantuan',
                'description' => 'Pesan pembuka saat pengunjung mengklik tombol WhatsApp umum (floating button, footer, FAQ, membership).',
                'variables' => [
                    'nama_klinik' => 'Nama resmi klinik',
                ],
                'sample_data' => [
                    'nama_klinik' => $clinicName,
                ],
            ],

            'wa_template_forgot_password' => [
                'title' => 'Bantuan Lupa Kata Sandi Akun',
                'category' => 'Autentikasi & Akun',
                'description' => 'Pesan WhatsApp otomatis saat pengguna meminta bantuan verifikasi reset kata sandi akun ke admin klinik.',
                'variables' => [
                    'nama_klinik' => 'Nama resmi klinik',
                ],
                'sample_data' => [
                    'nama_klinik' => $clinicName,
                ],
            ],

            'wa_template_referral_share' => [
                'title' => 'Bagikan Kode Referral Pasien',
                'category' => 'Loyalty & Referral',
                'description' => 'Pesan WhatsApp otomatis saat pasien membagikan kode referral undang teman ke kerabat/keluarga via WhatsApp.',
                'variables' => [
                    'nama_pasien' => 'Nama pasien yang mengundang',
                    'kode_referral' => 'Kode referral unik pasien',
                    'nama_klinik' => 'Nama resmi klinik',
                    'link_daftar' => 'Tautan pendaftaran dengan kode referral',
                ],
                'sample_data' => [
                    'nama_pasien' => 'Siti Rahma',
                    'kode_referral' => 'DAE-LKVR9F',
                    'nama_klinik' => $clinicName,
                    'link_daftar' => 'http://localhost:8000/register?ref=DAE-LKVR9F',
                ],
            ],
        ];
    }

    /**
     * Get template value from settings or fall back to defaults.
     */
    public static function getTemplate(string $key): string
    {
        $defaults = self::defaultTemplates();
        $stored = Setting::get($key);

        if ($stored !== null && trim((string) $stored) !== '') {
            return (string) $stored;
        }

        return $defaults[$key] ?? '';
    }

    /**
     * Replace {variable} placeholders with actual values safely.
     */
    public static function parseTemplate(string $template, array $variables = []): string
    {
        foreach ($variables as $name => $val) {
            $template = str_replace('{'.$name.'}', (string) $val, $template);
        }

        return $template;
    }

    /**
     * Generate wa.me link by parsing a configured template.
     */
    public static function makeUrlForTemplate(string $phone, string $templateKey, array $variables = []): string
    {
        $rawTemplate = self::getTemplate($templateKey);
        $parsedText = self::parseTemplate($rawTemplate, $variables);

        return self::makeUrl($phone, $parsedText);
    }

    /**
     * Customer confirmation message to clinic WhatsApp.
     */
    public static function customerBookingConfirmation(Booking $booking): string
    {
        $treatmentName = $booking->treatment?->name ?? 'Treatment Medis';

        $dateCarbon = $booking->booking_date instanceof Carbon
            ? $booking->booking_date
            : ($booking->booking_date ? Carbon::parse($booking->booking_date) : null);
        $date = $dateCarbon
            ? $dateCarbon->locale('id')->isoFormat('dddd, DD MMMM YYYY')
            : ($booking->date ?? '-');

        $time = ($booking->booking_time ?? $booking->time ?? '-').' WIB';
        $duration = $booking->duration_minutes ? "{$booking->duration_minutes} Menit" : ($booking->duration ?? '60 Menit');
        $customerName = $booking->customer_name ?: ($booking->user?->name ?: ($booking->guest_name ?: 'Pasien'));
        $customerPhone = $booking->customer_phone ?: ($booking->user?->phone ?: ($booking->guest_phone ?: '-'));
        $code = $booking->booking_code ?: ($booking->code ?: '-');
        $price = is_numeric($booking->price) ? 'Rp '.number_format((float) $booking->price, 0, ',', '.') : ($booking->price ?: '-');
        if ($booking->hasPointDiscount()) {
            $discount = $booking->discount_amount;
            $priceText = "{$price} (Hemat {$discount} pakai {$booking->points_used} Poin)";
        } else {
            $priceText = $price;
        }

        $paymentMethod = $booking->payment_method ?: 'Kasir Klinik (Tunai/QRIS)';
        $paymentStatus = strtolower((string) ($booking->getRawOriginal('payment_status') ?? $booking->payment_status ?? 'unpaid')) === 'paid'
            ? 'Sudah Dibayar (Lunas)'
            : 'Belum Dibayar (Bayar di Kasir)';
        $notes = $booking->customer_notes ?: ($booking->customerNote ?: 'Tidak ada catatan khusus');
        $clinicName = (string) Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");

        $variables = [
            'kode_booking' => $code,
            'nama_pasien' => $customerName,
            'no_whatsapp' => $customerPhone,
            'nama_treatment' => $treatmentName,
            'tanggal' => $date,
            'jam' => $time,
            'durasi' => $duration,
            'biaya' => $priceText,
            'metode_bayar' => $paymentMethod,
            'status_bayar' => $paymentStatus,
            'catatan_keluhan' => $notes,
            'nama_klinik' => $clinicName,
        ];

        return self::makeUrlForTemplate(self::clinicWhatsApp(), 'wa_template_customer_receipt', $variables);
    }

    /**
     * Admin confirmation message to customer WhatsApp.
     */
    public static function adminConfirmToCustomer(Booking $booking): string
    {
        $customerPhone = $booking->customer_phone ?? '';
        $customerName = $booking->customer_name ?: ($booking->user?->name ?: 'Pasien');
        $treatmentName = $booking->treatment?->name ?? 'Treatment Medis';

        $dateCarbon = $booking->booking_date instanceof Carbon
            ? $booking->booking_date
            : ($booking->booking_date ? Carbon::parse($booking->booking_date) : null);
        $date = $dateCarbon
            ? $dateCarbon->locale('id')->isoFormat('dddd, DD MMMM YYYY')
            : ($booking->date ?? '-');

        $time = $booking->booking_time ?? '-';
        $code = $booking->booking_code ?: ($booking->code ?: '-');
        $room = $booking->room_name ?? 'Ruang Perawatan Umum';
        $clinicName = (string) Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");

        $variables = [
            'nama_pasien' => $customerName,
            'kode_booking' => $code,
            'nama_treatment' => $treatmentName,
            'tanggal' => $date,
            'jam' => $time,
            'ruangan' => $room,
            'nama_klinik' => $clinicName,
        ];

        return self::makeUrlForTemplate($customerPhone, 'wa_template_admin_confirm', $variables);
    }

    /**
     * Admin rejection/reschedule offering message to customer WhatsApp.
     */
    public static function adminRejectToCustomer(Booking $booking, ?string $reason = null): string
    {
        $customerPhone = $booking->customer_phone ?? '';
        $customerName = $booking->customer_name ?: ($booking->user?->name ?: 'Pasien');
        $treatmentName = $booking->treatment?->name ?? 'Treatment Medis';

        $dateCarbon = $booking->booking_date instanceof Carbon
            ? $booking->booking_date
            : ($booking->booking_date ? Carbon::parse($booking->booking_date) : null);
        $date = $dateCarbon
            ? $dateCarbon->locale('id')->isoFormat('dddd, DD MMMM YYYY')
            : ($booking->date ?? '-');

        $time = $booking->booking_time ?? '-';
        $code = $booking->booking_code ?: ($booking->code ?: '-');
        $reasonText = $reason ?: ($booking->rejection_reason ?: 'Slot waktu pada jam tersebut sedang penuh.');
        $clinicName = (string) Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");

        $variables = [
            'nama_pasien' => $customerName,
            'kode_booking' => $code,
            'nama_treatment' => $treatmentName,
            'tanggal' => $date,
            'jam' => $time,
            'alasan' => $reasonText,
            'nama_klinik' => $clinicName,
        ];

        return self::makeUrlForTemplate($customerPhone, 'wa_template_admin_reject', $variables);
    }

    /**
     * WhatsApp product ordering link.
     */
    public static function productOrderUrl(mixed $product, ?string $phone = null): string
    {
        $name = is_array($product) ? ($product['name'] ?? 'Produk Skincare') : ($product->name ?? 'Produk Skincare');
        $size = is_array($product) ? ($product['size'] ?? '') : ($product->size ?? '');
        $priceVal = is_array($product) ? ($product['price'] ?? 0) : ($product->effective_price ?? $product->price ?? 0);
        $price = is_numeric($priceVal) ? 'Rp '.number_format((float) $priceVal, 0, ',', '.') : (string) $priceVal;
        $clinicName = (string) Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");

        $variables = [
            'nama_produk' => $name,
            'ukuran_produk' => $size ? ' ('.$size.')' : '',
            'harga_produk' => $price,
            'nama_klinik' => $clinicName,
        ];

        return self::makeUrlForTemplate($phone ?: self::clinicWhatsApp(), 'wa_template_order_product', $variables);
    }

    /**
     * WhatsApp treatment consultation link.
     */
    public static function treatmentConsultUrl(mixed $treatment, ?string $phone = null): string
    {
        $name = is_array($treatment) ? ($treatment['name'] ?? 'Treatment Medis') : ($treatment->name ?? 'Treatment Medis');
        $clinicName = (string) Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");

        $variables = [
            'nama_treatment' => $name,
            'nama_klinik' => $clinicName,
        ];

        return self::makeUrlForTemplate($phone ?: self::clinicWhatsApp(), 'wa_template_consult_treatment', $variables);
    }

    /**
     * WhatsApp general inquiry link.
     */
    public static function generalInquiryUrl(?string $phone = null): string
    {
        $clinicName = (string) Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");

        $variables = [
            'nama_klinik' => $clinicName,
        ];

        return self::makeUrlForTemplate($phone ?: self::clinicWhatsApp(), 'wa_template_general_inquiry', $variables);
    }

    /**
     * WhatsApp forgot password assistance link.
     */
    public static function forgotPasswordUrl(?string $phone = null): string
    {
        $clinicName = (string) Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");

        $variables = [
            'nama_klinik' => $clinicName,
        ];

        return self::makeUrlForTemplate($phone ?: self::clinicWhatsApp(), 'wa_template_forgot_password', $variables);
    }

    /**
     * Generate universal WhatsApp share link (opens WhatsApp contact/chat chooser).
     */
    public static function shareUrl(string $text): string
    {
        return 'https://api.whatsapp.com/send?text='.rawurlencode($text);
    }

    /**
     * WhatsApp referral code share link for patients to invite friends/relatives.
     */
    public static function referralShareUrl(string $referralCode, ?string $patientName = null): string
    {
        $clinicName = (string) Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
        $registerUrl = route('register', ['ref' => $referralCode]);

        $variables = [
            'nama_pasien' => $patientName ?: 'Sahabat D\'Aesthetic',
            'kode_referral' => $referralCode,
            'nama_klinik' => $clinicName,
            'link_daftar' => $registerUrl,
        ];

        $rawTemplate = self::getTemplate('wa_template_referral_share');
        $parsedText = self::parseTemplate($rawTemplate, $variables);

        return self::shareUrl($parsedText);
    }
}
