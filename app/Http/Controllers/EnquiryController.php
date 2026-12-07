<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\Notification;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EnquiryController extends Controller
{
    /**
     * Submit an enquiry for a publicly available property.
     */
    public function store(Request $request, Property $property): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user->status === 'active' && $user->role === 'tenant',
            403,
            'Only active tenants can submit property enquiries.'
        );

        abort_unless(
            $property->status === 'active'
                && $property->propertyType()
                    ->where('active', true)
                    ->exists(),
            404,
            'This property is not available for enquiries.'
        );

        abort_if(
            (int) $property->owner_id === (int) $user->id,
            403,
            'You cannot enquire about your own property.'
        );

        $validated = $request->validate([
            'message' => [
                'required',
                'string',
                'min:10',
                'max:5000',
            ],
        ]);

        $enquiry = DB::transaction(function () use (
            $property,
            $user,
            $validated
        ) {
            $enquiry = Enquiry::create([
                'property_id' => $property->id,
                'tenant_id' => $user->id,
                'owner_id' => $property->owner_id,
                'message' => $validated['message'],
                'status' => 'pending',
            ]);

            $recipientIds = [(int) $property->owner_id];

            if ($property->agent_id !== null) {
                $agent = User::query()
                    ->whereKey($property->agent_id)
                    ->where('role', 'agent')
                    ->where('status', 'active')
                    ->first();

                if ($agent !== null) {
                    $recipientIds[] = (int) $agent->id;
                }
            }

            foreach (array_unique($recipientIds) as $recipientId) {
                Notification::create([
                    'user_id' => $recipientId,
                    'type' => 'enquiry.received',
                    'title' => 'New property enquiry',
                    'body' => 'A tenant has submitted an enquiry about your property.',
                ]);
            }

            return $enquiry;
        });

        $enquiry->load([
            'property:id,title',
            'tenant:id,name',
            'owner:id,name',
        ]);

        return response()->json([
            'message' => 'Property enquiry submitted successfully.',
            'data' => $this->serializeEnquiry($enquiry),
        ], 201);
    }

    /**
     * List enquiries accessible to the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $this->authorizeActiveParticipant($user);

        $query = Enquiry::query();

        if ($user->role === 'tenant') {
            $query->where('tenant_id', $user->id);
        } elseif ($user->role === 'landlord') {
            $query->where('owner_id', $user->id);
        } elseif ($user->role === 'agent') {
            $query->whereHas('property', function ($propertyQuery) use ($user) {
                $propertyQuery->where('agent_id', $user->id);
            });
        }

        $enquiries = $query
            ->with([
                'property:id,title',
                'tenant:id,name',
                'owner:id,name',
            ])
            ->withMax('messages', 'sent_at')
            ->latest('created_at')
            ->latest('id')
            ->paginate(15);

        $enquiries->getCollection()->transform(
            fn (Enquiry $enquiry) => $this->serializeEnquiry($enquiry)
        );

        return response()->json($enquiries);
    }

    /**
     * View an enquiry only as its tenant, owner, or currently assigned agent.
     */
    public function show(Request $request, Enquiry $enquiry): JsonResponse
    {
        $user = $request->user();

        $this->authorizeActiveParticipant($user);
        $this->authorizeEnquiryAccess($user, $enquiry);

        $enquiry->load([
            'property:id,title',
            'tenant:id,name',
            'owner:id,name',
        ]);

        return response()->json([
            'data' => $this->serializeEnquiry($enquiry),
        ]);
    }

    /**
     * Close an enquiry by an authorized participant.
     */
    public function close(Request $request, Enquiry $enquiry): JsonResponse
    {
        $user = $request->user();

        $this->authorizeActiveParticipant($user);
        $this->authorizeEnquiryAccess($user, $enquiry);

        if ($enquiry->status === 'closed') {
            return response()->json([
                'message' => 'This enquiry is already closed.',
                'data' => [
                    'id' => $enquiry->id,
                    'status' => $enquiry->status,
                ],
            ]);
        }

        $enquiry->update([
            'status' => 'closed',
        ]);

        return response()->json([
            'message' => 'Enquiry closed successfully.',
            'data' => [
                'id' => $enquiry->id,
                'status' => $enquiry->status,
            ],
        ]);
    }

    private function authorizeActiveParticipant(User $user): void
    {
        abort_unless(
            $user->status === 'active'
                && in_array(
                    $user->role,
                    ['tenant', 'landlord', 'agent'],
                    true
                ),
            403,
            'You are not authorized to access enquiries.'
        );
    }

    private function authorizeEnquiryAccess(
        User $user,
        Enquiry $enquiry
    ): void {
        if (
            $user->role === 'tenant'
            && (int) $enquiry->tenant_id === (int) $user->id
        ) {
            return;
        }

        if (
            $user->role === 'landlord'
            && (int) $enquiry->owner_id === (int) $user->id
        ) {
            return;
        }

        if (
            $user->role === 'agent'
            && $enquiry->property()
                ->where('agent_id', $user->id)
                ->exists()
        ) {
            return;
        }

        abort(404, 'Enquiry not found.');
    }

    /**
     * Return only fields required by the enquiry API.
     * Do not expose private email addresses, phone numbers,
     * owner IDs, or agent IDs.
     */
    private function serializeEnquiry(Enquiry $enquiry): array
    {
        return [
            'id' => $enquiry->id,
            'message' => $enquiry->message,
            'status' => $enquiry->status,
            'created_at' => $enquiry->created_at,
            'last_activity_at' => $enquiry->messages_max_sent_at ?? $enquiry->created_at,
            'property' => $enquiry->property ? [
                'id' => $enquiry->property->id,
                'title' => $enquiry->property->title,
            ] : null,
            'tenant' => $enquiry->tenant ? [
                'id' => $enquiry->tenant->id,
                'name' => $enquiry->tenant->name,
            ] : null,
            'owner' => $enquiry->owner ? [
                'id' => $enquiry->owner->id,
                'name' => $enquiry->owner->name,
            ] : null,
        ];
    }
}