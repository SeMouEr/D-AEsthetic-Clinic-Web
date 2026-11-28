<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicFaqQuestionController extends Controller
{
    /**
     * Save a visitor question for administrator review.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:5', 'max:1000'],
            'category' => ['required', 'string', Rule::in(Faq::categories())],
        ], [
            'question.required' => 'Pertanyaan wajib diisi.',
            'question.min' => 'Pertanyaan minimal 5 karakter.',
            'question.max' => 'Pertanyaan maksimal 1000 karakter.',
            'category.required' => 'Silakan pilih kategori pertanyaan.',
            'category.in' => 'Kategori pertanyaan tidak valid.',
        ]);

        Faq::create([
            'title' => trim($validated['question']),
            'body' => null,
            'category' => $validated['category'],
            'source' => 'public_question',
            'is_published' => false,
            'author_id' => $request->user()?->id,
        ]);

        return back()->with('faq_question_success', 'Pertanyaan berhasil dikirim dan akan ditinjau oleh tim klinik sebelum ditampilkan.');
    }
}
