<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\HomepageBanner;
use App\Models\LegalPage;
use App\Models\PlatformSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminSettingsController extends Controller
{
    private function authorizeSettings(): void
    {
        Gate::authorize('manage-platform-settings');
    }

    public function index(): View
    {
        $this->authorizeSettings();

        $settings = PlatformSetting::all()
            ->groupBy('group')
            ->map(fn ($items) => $items->keyBy('setting_key'));

        return view('admin.settings.index', [
            'faqs' => Faq::orderBy('sort_order')->orderByDesc('id')->get(),
            'banners' => HomepageBanner::orderBy('sort_order')->orderByDesc('id')->get(),
            'legalPages' => LegalPage::orderBy('title')->get(),
            'contactSettings' => $settings->get('contact', collect()),
            'generalSettings' => $settings->get('general', collect()),
        ]);
    }

    public function storeFaq(Request $request): RedirectResponse
    {
        $this->authorizeSettings();
        $data = $request->validate([
            'category' => ['nullable', 'string', 'max:100'],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:20000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        Faq::create($data);

        return back()->with('success', 'FAQ created successfully.');
    }

    public function updateFaq(Request $request, Faq $faq): RedirectResponse
    {
        $this->authorizeSettings();
        $data = $request->validate([
            'category' => ['nullable', 'string', 'max:100'],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:20000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $faq->update($data);

        return back()->with('success', 'FAQ updated successfully.');
    }

    public function deleteFaq(Faq $faq): RedirectResponse
    {
        $this->authorizeSettings();
        $faq->delete();

        return back()->with('success', 'FAQ deleted.');
    }

    public function storeBanner(Request $request): RedirectResponse
    {
        $this->authorizeSettings();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'button_text' => ['nullable', 'string', 'max:255'],
            'button_url' => ['nullable', 'url', 'max:2048'],
            'placement' => ['required', 'string', 'max:50'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('banners', 'public');
        }
        unset($data['image']);
        $data['is_active'] = $request->boolean('is_active');
        HomepageBanner::create($data);

        return back()->with('success', 'Banner created successfully.');
    }

    public function updateBanner(Request $request, HomepageBanner $banner): RedirectResponse
    {
        $this->authorizeSettings();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'button_text' => ['nullable', 'string', 'max:255'],
            'button_url' => ['nullable', 'url', 'max:2048'],
            'placement' => ['required', 'string', 'max:50'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('image')) {
            if ($banner->image_path) {
                Storage::disk('public')->delete($banner->image_path);
            }
            $data['image_path'] = $request->file('image')->store('banners', 'public');
        }
        unset($data['image']);
        $data['is_active'] = $request->boolean('is_active');
        $banner->update($data);

        return back()->with('success', 'Banner updated successfully.');
    }

    public function deleteBanner(HomepageBanner $banner): RedirectResponse
    {
        $this->authorizeSettings();
        if ($banner->image_path) {
            Storage::disk('public')->delete($banner->image_path);
        }
        $banner->delete();

        return back()->with('success', 'Banner deleted.');
    }

    public function storeLegalPage(Request $request): RedirectResponse
    {
        $this->authorizeSettings();
        $data = $request->validate([
            'slug' => ['required', 'alpha_dash', 'max:255', 'unique:legal_pages,slug'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:50000'],
            'version' => ['nullable', 'string', 'max:50'],
            'is_published' => ['nullable', 'boolean'],
        ]);
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = $data['is_published'] ? now() : null;
        LegalPage::create($data);

        return back()->with('success', 'Legal page created successfully.');
    }

    public function updateLegalPage(Request $request, LegalPage $legalPage): RedirectResponse
    {
        $this->authorizeSettings();
        $data = $request->validate([
            'slug' => ['required', 'alpha_dash', 'max:255', Rule::unique('legal_pages', 'slug')->ignore($legalPage->id)],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:50000'],
            'version' => ['nullable', 'string', 'max:50'],
            'is_published' => ['nullable', 'boolean'],
        ]);
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = $data['is_published']
            ? ($legalPage->published_at ?? now())
            : null;
        $legalPage->update($data);

        return back()->with('success', 'Legal page updated successfully.');
    }

    public function deleteLegalPage(LegalPage $legalPage): RedirectResponse
    {
        $this->authorizeSettings();
        $legalPage->delete();

        return back()->with('success', 'Legal page deleted.');
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $this->authorizeSettings();

        $data = $request->validate([
            'contact' => ['required', 'array'],
            'contact.email' => ['nullable', 'email', 'max:255'],
            'contact.phone' => ['nullable', 'string', 'max:50'],
            'contact.address' => ['nullable', 'string', 'max:1000'],
            'contact.whatsapp' => ['nullable', 'string', 'max:50'],
            'general' => ['required', 'array'],
            'general.site_name' => ['required', 'string', 'max:100'],
            'general.tagline' => ['nullable', 'string', 'max:255'],
            'general.currency' => ['required', 'string', 'size:3'],
            'general.timezone' => ['required', 'timezone'],
            'general.maintenance_mode' => ['nullable', 'boolean'],
        ]);

        foreach ($data['contact'] as $key => $value) {
            PlatformSetting::updateOrCreate(
                ['group' => 'contact', 'setting_key' => $key],
                ['value' => $value, 'type' => 'text', 'is_public' => true]
            );
        }

        foreach ($data['general'] as $key => $value) {
            PlatformSetting::updateOrCreate(
                ['group' => 'general', 'setting_key' => $key],
                [
                    'value' => $key === 'maintenance_mode'
                        ? ($request->boolean('general.maintenance_mode') ? '1' : '0')
                        : $value,
                    'type' => $key === 'maintenance_mode' ? 'boolean' : 'text',
                    'is_public' => false,
                ]
            );
        }

        if (!array_key_exists('maintenance_mode', $data['general'])) {
            PlatformSetting::updateOrCreate(
                ['group' => 'general', 'setting_key' => 'maintenance_mode'],
                ['value' => '0', 'type' => 'boolean', 'is_public' => false]
            );
        }

        return back()->with('success', 'Platform settings saved.');
    }
}