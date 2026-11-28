<?php

namespace Tests\Feature;

use App\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicFaqQuestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_submit_a_question_for_admin_review(): void
    {
        $response = $this->from(route('faq.index'))->post(route('faq.questions.store'), [
            'question' => 'Apakah klinik menyediakan konsultasi sebelum treatment?',
            'category' => 'Treatment',
            'source' => 'admin',
            'is_published' => true,
        ]);

        $response->assertRedirect(route('faq.index'))
            ->assertSessionHas('faq_question_success');

        $this->assertDatabaseHas('contents', [
            'type' => 'faq',
            'title' => 'Apakah klinik menyediakan konsultasi sebelum treatment?',
            'body' => null,
            'category' => 'Treatment',
            'source' => 'public_question',
            'is_published' => false,
            'author_id' => null,
        ]);
    }

    public function test_faq_page_does_not_show_a_visitor_question_pending_review(): void
    {
        Faq::create([
            'title' => 'Pertanyaan yang masih ditinjau',
            'category' => 'Umum',
            'source' => 'public_question',
            'is_published' => false,
        ]);

        $this->get(route('faq.index'))
            ->assertDontSee('Pertanyaan yang masih ditinjau');
    }

    public function test_question_requires_a_valid_category_and_minimum_length(): void
    {
        $this->from(route('faq.index'))
            ->post(route('faq.questions.store'), [
                'question' => 'hi',
                'category' => 'Kategori tidak dikenal',
            ])
            ->assertRedirect(route('faq.index'))
            ->assertSessionHasErrors([
                'question' => 'Pertanyaan minimal 5 karakter.',
                'category' => 'Kategori pertanyaan tidak valid.',
            ]);

        $this->assertDatabaseCount('contents', 0);
    }
}
