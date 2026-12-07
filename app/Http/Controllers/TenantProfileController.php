<?php

namespace App\Http\Controllers;

use App\Models\City;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class TenantProfileController extends Controller
{
    /**
     * Return the authenticated tenant's profile and available cities.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user && $user->role === 'tenant', 403);

        $user->load('profile');

        return response()->json([
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'email_verified' => $user->hasVerifiedEmail(),
                'email_verified_at' => $user->email_verified_at,
            ],
            'profile' => [
                'photo_path' => $user->profile?->photo_path,
                'photo_url' => $user->profile?->photo_path
                    ? Storage::disk('public')->url($user->profile->photo_path)
                    : null,
                'preferred_city' => $user->profile?->preferred_city,
                'contact_preferences' => $user->profile?->contact_preferences
                    ?? [
                        'email' => true,
                        'sms' => false,
                        'in_app' => true,
                    ],
            ],
            'cities' => City::query()
                ->orderBy('city_name')
                ->get(['id', 'city_name']),
        ]);
    }

    /**
     * Update the authenticated tenant's profile.
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user && $user->role === 'tenant', 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9+\-\s()]{7,20}$/',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
            'preferred_city_id' => [
                'nullable',
                'integer',
                'exists:cities,id',
            ],
            'contact_preferences' => [
                'required',
                'array',
            ],
            'contact_preferences.email' => [
                'required',
                'boolean',
            ],
            'contact_preferences.sms' => [
                'required',
                'boolean',
            ],
            'contact_preferences.in_app' => [
                'required',
                'boolean',
            ],
            'photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ]);

        $email = Str::lower($validated['email']);
        $emailChanged = Str::lower($user->email) !== $email;

        $city = isset($validated['preferred_city_id'])
            ? City::find($validated['preferred_city_id'])
            : null;

        $oldPhotoPath = $user->profile?->photo_path;
        $newPhotoPath = null;

        if ($request->hasFile('photo')) {
            $newPhotoPath = $request->file('photo')
                ->storePublicly("tenant-profiles/{$user->id}", 'public');

            if (! $newPhotoPath) {
                return response()->json([
                    'message' => 'The profile photo could not be uploaded.',
                ], 500);
            }
        }

        try {
            DB::transaction(function () use (
                $user,
                $validated,
                $email,
                $emailChanged,
                $city,
                $newPhotoPath
            ): void {
                $user->forceFill([
                    'name' => $validated['name'],
                    'email' => $email,
                    'phone' => $validated['phone'],
                    'email_verified_at' => $emailChanged
                        ? null
                        : $user->email_verified_at,
                ])->save();

                $profile = $user->profile()->firstOrNew([
                    'user_id' => $user->id,
                ]);

                $profile->preferred_city = $city?->city_name;
                $profile->contact_preferences =
                    $validated['contact_preferences'];

                if ($newPhotoPath) {
                    $profile->photo_path = $newPhotoPath;
                }

                $profile->save();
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

        $verificationEmailSent = null;

        if ($emailChanged) {
            $verificationEmailSent = true;

            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $exception) {
                $verificationEmailSent = false;
                report($exception);
            }
        }

        $user->refresh()->load('profile');

        return response()->json([
            'message' => $emailChanged
                ? 'Profile updated. Please verify your new email address.'
                : 'Your profile has been updated successfully.',
            'email_changed' => $emailChanged,
            'verification_email_sent' => $verificationEmailSent,
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'email_verified' => $user->hasVerifiedEmail(),
                'email_verified_at' => $user->email_verified_at,
            ],
            'profile' => [
                'photo_path' => $user->profile?->photo_path,
                'photo_url' => $user->profile?->photo_path
                    ? Storage::disk('public')->url($user->profile->photo_path)
                    : null,
                'preferred_city' => $user->profile?->preferred_city,
                'contact_preferences' => $user->profile?->contact_preferences,
            ],
        ]);
    }
}