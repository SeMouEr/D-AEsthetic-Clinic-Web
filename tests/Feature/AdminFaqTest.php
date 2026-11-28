<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminFaqTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_review_and_answer_visitor_questions_before_publishing(): void
    {
        $admin = $this->createAdmin();
        $faq = Faq::create([
            'title' => 'Apakah klinik menyediakan konsultasi?',
            'category' => 'Treatment',
            'source' => 'public_question',
            'is_published' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.faq.index'))
            ->assertSee('Pertanyaan Masuk')
            ->assertSee('Apakah klinik menyediakan konsultasi?')
            ->assertSee('Belum dijawab');

        $this->actingAs($admin)
            ->put(route('admin.faq.update', $faq), [
                'title' => 'Apakah klinik menyediakan konsultasi?',
                'body' => 'Ya, konsultasi tersedia sebelum treatment agar perawatan sesuai kebutuhan pasien.',
                'category' => 'Treatment',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.faq.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('contents', [
            'id' => $faq->id,
            'source' => 'public_question',
            'body' => 'Ya, konsultasi tersedia sebelum treatment agar perawatan sesuai kebutuhan pasien.',
            'is_published' => false,
        ]);
    }

    public function test_admin_cannot_publish_a_visitor_question_before_answering_it(): void
    {
        $admin = $this->createAdmin();
        $faq = Faq::create([
            'title' => 'Apakah klinik menyediakan konsultasi?',
            'category' => 'Treatment',
            'source' => 'public_question',
            'is_published' => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.faq.toggle', $faq))
            ->assertRedirect()
            ->assertSessionHas('error', 'Tambahkan jawaban terlebih dahulu sebelum menampilkan pertanyaan ini.');

        $this->assertDatabaseHas('contents', [
            'id' => $faq->id,
            'is_published' => false,
            'body' => null,
        ]);
    }

    public function test_admin_can_publish_a_visitor_question_after_answering_it(): void
    {
        $admin = $this->createAdmin();
        $faq = Faq::create([
            'title' => 'Apakah klinik menyediakan konsultasi?',
            'body' => 'Ya, konsultasi tersedia sebelum treatment.',
            'category' => 'Treatment',
            'source' => 'public_question',
            'is_published' => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.faq.toggle', $faq))
            ->assertRedirect()
            ->assertSessionHas('success', 'FAQ berhasil diaktifkan.');

        $this->assertDatabaseHas('contents', [
            'id' => $faq->id,
            'is_published' => true,
        ]);
    }

    public function test_admin_faq_page_escapes_submitted_visitor_questions(): void
    {
        $admin = $this->createAdmin();
        Faq::create([
            'title' => '<script>alert(1)</script>',
            'category' => 'Umum',
            'source' => 'public_question',
            'is_published' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.faq.index'))
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'FAQ Admin',
            'email' => 'faq-admin@example.com',
            'phone' => '081234567890',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);
    }
}
