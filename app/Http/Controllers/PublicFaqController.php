<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use Illuminate\View\View;

class PublicFaqController extends Controller
{
    public function index(): View
    {
        $faqs = Faq::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $faqCategories = $faqs->groupBy(function ($faq) {
            return trim($faq->category ?? '') ?: 'General';
        });

        return view('public.faq', [
            'faqs' => $faqs,
            'faqCategories' => $faqCategories,
        ]);
    }
}