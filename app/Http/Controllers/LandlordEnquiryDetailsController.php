<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\Notification;
use App\Models\UserBlock;
use App\Models\ViewingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LandlordEnquiryDetailsController extends Controller
{
    public function show(Request $request, Enquiry $enquiry): View
    {
        $user = $request->user();

        abort_unless(
            $user && $user->role === 'landlord' && $user->status === 'active',
            403
        );

        abort_unless(
            (int) $enquiry->owner_id === (int) $user->id,
            404
        );

        $enquiry->load([
            'property:id,title,owner_id',
            'tenant:id,name',
            'tenant.profile',
            'messages.sender:id,name',
        ]);

        $block = UserBlock::query()
            ->where('blocker_id', $user->id)
            ->where('blocked_user_id', $enquiry->tenant_id)
            ->first();

        $viewings = ViewingRequest::query()
            ->where('property_id', $enquiry->property_id)
            ->where('tenant_id', $enquiry->tenant_id)
            ->where('owner_id', $user->id)
            ->latest('created_at')
            ->get();

        return view('landlord.enquiries.show', [
            'user' => $user,
            'enquiry' => $enquiry,
            'contactPreferences' => $enquiry->tenant?->profile?->contact_preferences
                ?? [
                    'email' => true,
                    'sms' => false,
                    'in_app' => true,
                ],
            'userBlock' => $block,
            'viewings' => $viewings,
        ]);
    }

    public function block(Request $request, Enquiry $enquiry)
    {
        $user = $request->user();

        $this->authorizeOwner($user, $enquiry);

        abort_if(
            (int) $user->id === (int) $enquiry->tenant_id,
            422
        );

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        UserBlock::firstOrCreate(
            [
                'blocker_id' => $user->id,
                'blocked_user_id' => $enquiry->tenant_id,
            ],
            [
                'enquiry_id' => $enquiry->id,
                'reason' => $validated['reason'] ?? null,
            ]
        );

        return response()->json([
            'message' => 'Renter blocked successfully.',
        ]);
    }

    public function unblock(Request $request, Enquiry $enquiry)
    {
        $user = $request->user();

        $this->authorizeOwner($user, $enquiry);

        UserBlock::query()
            ->where('blocker_id', $user->id)
            ->where('blocked_user_id', $enquiry->tenant_id)
            ->delete();

        return response()->json([
            'message' => 'Renter unblocked successfully.',
        ]);
    }

    public function inviteViewing(Request $request, Enquiry $enquiry)
    {
        $user = $request->user();

        $this->authorizeOwner($user, $enquiry);

        abort_if($enquiry->status === 'closed', 409);

        abort_if(
            UserBlock::query()
                ->where('blocker_id', $user->id)
                ->where('blocked_user_id', $enquiry->tenant_id)
                ->exists(),
            403,
            'Unblock this renter before sending a viewing invitation.'
        );

        $validated = $request->validate([
            'requested_at' => ['required', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $viewing = DB::transaction(function () use (
            $user,
            $enquiry,
            $validated
        ) {
            $viewing = ViewingRequest::create([
                'property_id' => $enquiry->property_id,
                'tenant_id' => $enquiry->tenant_id,
                'owner_id' => $user->id,
                'requested_at' => $validated['requested_at'],
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
                'initiated_by' => 'landlord',
                'invited_by_id' => $user->id,
            ]);

            Notification::create([
                'user_id' => $enquiry->tenant_id,
                'type' => 'viewing.invited',
                'title' => 'Property viewing invitation',
                'body' => 'The landlord has invited you to view a property.',
                'created_at' => now(),
            ]);

            return $viewing;
        });

        return response()->json([
            'message' => 'Viewing invitation sent successfully.',
            'data' => [
                'id' => $viewing->id,
                'requested_at' => $viewing->requested_at,
                'status' => $viewing->status,
            ],
        ], 201);
    }

    private function authorizeOwner($user, Enquiry $enquiry): void
    {
        abort_unless(
            $user
                && $user->status === 'active'
                && $user->role === 'landlord'
                && (int) $enquiry->owner_id === (int) $user->id,
            404
        );
    }
}