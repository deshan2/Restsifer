<?php

namespace App\Http\Controllers;

use App\Models\LandlordProfile;
use App\Models\LandlordVerificationDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LandlordProfileController extends Controller
{
    /**
     * Display the authenticated landlord's profile.
     */
    public function show(Request $request)
    {
        $user = $request->user();

        abort_unless($user && $user->role === 'landlord', 403);

        $user->load('profile');

        $landlordProfile = LandlordProfile::firstOrNew([
            'user_id' => $user->id,
        ]);

        $documents = LandlordVerificationDocument::query()
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        return view('landlord.profile.show', [
            'user' => $user,
            'profile' => $user->profile,
            'landlordProfile' => $landlordProfile,
            'documents' => $documents,
            'contactPreferences' => $user->profile?->contact_preferences ?? [
                'email' => true,
                'sms' => false,
                'in_app' => true,
            ],
        ]);
    }

    /**
     * Update personal, business and contact preference details.
     */
    public function update(Request $request)
    {
        $user = $request->user();

        abort_unless($user && $user->role === 'landlord', 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9+\-\s()]{7,20}$/',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
            'profile_type' => [
                'required',
                Rule::in(['individual', 'agency']),
            ],
            'business_name' => ['nullable', 'string', 'max:180'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'business_address' => ['nullable', 'string', 'max:5000'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'business_description' => ['nullable', 'string', 'max:5000'],
            'contact_preferences' => ['nullable', 'array'],
            'contact_preferences.email' => ['sometimes', 'boolean'],
            'contact_preferences.sms' => ['sometimes', 'boolean'],
            'contact_preferences.in_app' => ['sometimes', 'boolean'],
            'photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ]);

        if (
            $validated['profile_type'] === 'agency'
            && empty(trim($validated['business_name'] ?? ''))
        ) {
            return back()
                ->withErrors(['business_name' => 'Please enter your agency name.'])
                ->withInput();
        }

        $oldPhotoPath = $user->profile?->photo_path;
        $newPhotoPath = null;

        if ($request->hasFile('photo')) {
            $newPhotoPath = $request->file('photo')
                ->storePublicly("landlord-profiles/{$user->id}", 'public');

            if (!$newPhotoPath) {
                return back()
                    ->withErrors(['photo' => 'The profile photo could not be uploaded.'])
                    ->withInput();
            }
        }

        $preferences = [
            'email' => (bool) ($validated['contact_preferences']['email'] ?? false),
            'sms' => (bool) ($validated['contact_preferences']['sms'] ?? false),
            'in_app' => (bool) ($validated['contact_preferences']['in_app'] ?? false),
        ];

        try {
            DB::transaction(function () use (
                $user,
                $validated,
                $preferences,
                $newPhotoPath
            ): void {
                $user->forceFill([
                    'name' => trim($validated['name']),
                    'phone' => trim($validated['phone']),
                ])->save();

                $profile = $user->profile()->firstOrNew([
                    'user_id' => $user->id,
                ]);

                $profile->contact_preferences = $preferences;

                if ($newPhotoPath) {
                    $profile->photo_path = $newPhotoPath;
                }

                $profile->save();

                $businessProfile = LandlordProfile::firstOrNew([
                    'user_id' => $user->id,
                ]);

                $businessProfile->profile_type = $validated['profile_type'];

                $businessProfile->business_name =
                    $validated['profile_type'] === 'agency'
                        ? trim($validated['business_name'] ?? '')
                        : null;

                $businessProfile->registration_number =
                    $validated['profile_type'] === 'agency'
                        ? ($validated['registration_number'] ?? null)
                        : null;

                $businessProfile->business_address =
                    $validated['business_address'] ?? null;

                $businessProfile->website_url =
                    $validated['website_url'] ?? null;

                $businessProfile->business_description =
                    $validated['business_description'] ?? null;

                $businessProfile->save();
            });
        } catch (\Throwable $exception) {
            if ($newPhotoPath) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $exception;
        }

        if ($newPhotoPath && $oldPhotoPath && $oldPhotoPath !== $newPhotoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return back()->with('success', 'Your profile has been updated successfully.');
    }

    /**
     * Upload a private landlord verification document.
     */
    public function uploadDocument(Request $request)
    {
        $user = $request->user();

        abort_unless($user && $user->role === 'landlord', 403);

        $validated = $request->validate([
            'document_type' => [
                'required',
                Rule::in([
                    'identity',
                    'business_registration',
                    'ownership_proof',
                    'address_proof',
                    'other',
                ]),
            ],
            'document' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ]);

        $documentCount = LandlordVerificationDocument::query()
            ->where('user_id', $user->id)
            ->count();

        if ($documentCount >= 10) {
            return back()->withErrors([
                'document' => 'You can store a maximum of 10 verification documents.',
            ]);
        }

        $file = $request->file('document');

        $storedPath = $file->store(
            "landlord-verification/{$user->id}",
            'local'
        );

        if (!$storedPath) {
            return back()->withErrors([
                'document' => 'The document could not be uploaded.',
            ]);
        }

        try {
            LandlordVerificationDocument::create([
                'user_id' => $user->id,
                'document_type' => $validated['document_type'],
                'original_filename' => $file->getClientOriginalName(),
                'file_path' => $storedPath,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'status' => 'pending',
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($storedPath);
            throw $exception;
        }

        return back()->with(
            'success',
            'Your verification document has been uploaded for review.'
        );
    }

    /**
     * Download a document belonging to the authenticated landlord.
     */
    public function downloadDocument(Request $request, int $document)
    {
        $user = $request->user();

        abort_unless($user && $user->role === 'landlord', 403);

        $documentRecord = LandlordVerificationDocument::query()
            ->where('user_id', $user->id)
            ->findOrFail($document);

        abort_unless(
            Storage::disk('local')->exists($documentRecord->file_path),
            404
        );

        return Storage::disk('local')->download(
            $documentRecord->file_path,
            $documentRecord->original_filename
        );
    }

    /**
     * Delete one of the authenticated landlord's own documents.
     */
    public function deleteDocument(Request $request, int $document)
    {
        $user = $request->user();

        abort_unless($user && $user->role === 'landlord', 403);

        $documentRecord = LandlordVerificationDocument::query()
            ->where('user_id', $user->id)
            ->findOrFail($document);

        if ($documentRecord->status === 'approved') {
            return back()->withErrors([
                'document' => 'An approved verification document cannot be deleted here.',
            ]);
        }

        $filePath = $documentRecord->file_path;

        $documentRecord->delete();

        Storage::disk('local')->delete($filePath);

        return back()->with('success', 'The verification document has been removed.');
    }

    /**
     * Change the authenticated landlord's password.
     */
    public function updatePassword(Request $request)
    {
        $user = $request->user();

        abort_unless($user && $user->role === 'landlord', 403);

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (!Hash::check($validated['current_password'], $user->password_hash)) {
            return back()->withErrors([
                'current_password' => 'Your current password is incorrect.',
            ]);
        }

        $user->forceFill([
            'password_hash' => $validated['password'],
        ])->save();

        return back()->with('success', 'Your password has been changed successfully.');
    }
}