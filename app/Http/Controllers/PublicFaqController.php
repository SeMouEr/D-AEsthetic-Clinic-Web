<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use Illuminate\View\View;

class PublicFaqController extends Controller
{
    /**
     * Display the public FAQ page.
     */
    public function index(): View
    {
        $faqs = Faq::published()->orderBy('sort_order')->orderBy('id')->get();

        if ($faqs->isEmpty()) {
            $faqs = collect([
                (object) [
                    'question' => 'Bagaimana cara melakukan reservasi jadwal perawatan di D\'AEsthetic Clinic?',
                    'answer' => 'Anda dapat melakukan reservasi secara online melalui menu Booking di website ini atau menghubungi kami langsung via WhatsApp resmi.',
                    'category' => 'Reservasi & Booking',
                ],
                (object) [
                    'question' => 'Apakah produk skincare dr. Eny aman untuk ibu hamil dan menyusui?',
                    'answer' => 'Sebagian besar produk dasar hidrasi kami aman. Namun untuk bahan aktif tertentu seperti Retinol, kami menyarankan konsultasi terlebih dahulu dengan dr. Eny.',
                    'category' => 'Produk & Skincare',
                ],
                (object) [
                    'question' => 'Bagaimana sistem poin dan tier membership bekerja?',
                    'answer' => 'Setiap transaksi treatment atau pembelian produk otomatis menambahkan poin reward dan akumulasi spend. Anda langsung mulai dari Bronze Member dan dapat naik ke Silver hingga Gold (tier tertinggi).',
                    'category' => 'Membership & Poin',
                ],
                (object) [
                    'question' => 'Berapa lama waktu pemulihan (downtime) setelah treatment laser atau chemical peel?',
                    'answer' => 'Sebagian besar perawatan kami memiliki zero downtime atau kemerahan ringan selama beberapa jam saja. Anda bisa langsung kembali beraktivitas normal.',
                    'category' => 'Treatment & Perawatan',
                ],
            ]);
        }

        $categories = $faqs->pluck('category')->unique()->values();
        $questionCategories = Faq::categories();

        return view('pages.faq.index', compact('faqs', 'categories', 'questionCategories'));
    }
}
