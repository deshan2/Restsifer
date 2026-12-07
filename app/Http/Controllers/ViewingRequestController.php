<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Property;
use App\Models\User;
use App\Models\ViewingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ViewingRequestController extends Controller
{
    /**
     * Submit a viewing request for a publicly available property.
     */
    public function store(Request $request, Property $property): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user->status === 'active' && $user->role === 'tenant',
            403,
            'Only active tenants can request property viewings.'
        );

        abort_unless(
            $property->status === 'active'
                && $property->propertyType()
                    ->where('active', true)
                    ->exists(),
            404,
            'This property is not available for viewing requests.'
        );

        abort_if(
            (int) $property->owner_id === (int) $user->id,
            403,
            'You cannot request a viewing for your own property.'
        );

        $validated = $request->validate([
            'requested_at' => [
                'required',
                'date',
                'after:now',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $viewingRequest = DB::transaction(function () use (
            $property,
            $user,
            $validated
        ) {
            $lockedProperty = Property::query()
                ->whereKey($property->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedProperty->status === 'active'
                    && $lockedProperty->propertyType()
                        ->where('active', true)
                        ->exists(),
                404,
                'This property is not available for viewing requests.'
            );

            abort_if(
                (int) $lockedProperty->owner_id === (int) $user->id,
                403,
                'You cannot request a viewing for your own property.'
            );

            $viewingRequest = ViewingRequest::create([
                'property_id' => $lockedProperty->id,
                'tenant_id' => $user->id,
                'owner_id' => $lockedProperty->owner_id,
                'requested_at' => $validated['requested_at'],
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($this->activePropertyRecipientIds($lockedProperty) as $recipientId) {
                Notification::create([
                    'user_id' => $recipientId,
                    'type' => 'viewing.received',
                    'title' => 'New viewing request',
                    'body' => 'A tenant has requested to view your property.',
                ]);
            }

            return $viewingRequest;
        });

        $viewingRequest->load([
            'property:id,title',
            'tenant:id,name',
            'owner:id,name',
        ]);

        return response()->json([
            'message' => 'Viewing request submitted successfully.',
            'data' => $this->serializeViewingRequest($viewingRequest),
        ], 201);
    }

    /**
     * List viewing requests accessible to the authenticated participant.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $this->authorizeActiveParticipant($user);

        $query = ViewingRequest::query();

        if ($user->role === 'tenant') {
            $query->where('tenant_id', $user->id);
        } elseif ($user->role === 'landlord') {
            $query->where('owner_id', $user->id);
        } elseif ($user->role === 'agent') {
            $query->whereHas('property', function ($propertyQuery) use ($user) {
                $propertyQuery->where('agent_id', $user->id);
            });
        }

        $requests = $query
            ->with([
                'property:id,title',
                'tenant:id,name',
                'owner:id,name',
            ])
            ->latest('created_at')
            ->latest('id')
            ->paginate(15);

        $requests->getCollection()->transform(
            fn (ViewingRequest $item) => $this->serializeViewingRequest($item)
        );

        return response()->json($requests);
    }

    /**
     * View a request only as its tenant, owner, or currently assigned agent.
     */
    public function show(
        Request $request,
        ViewingRequest $viewingRequest
    ): JsonResponse {
        $user = $request->user();

        $this->authorizeActiveParticipant($user);
        $this->authorizeViewingAccess($user, $viewingRequest);

        $viewingRequest->load([
            'property:id,title',
            'tenant:id,name',
            'owner:id,name',
        ]);

        return response()->json([
            'data' => $this->serializeViewingRequest($viewingRequest),
        ]);
    }

    /**
     * Reschedule a viewing request by its tenant.
     */
    public function reschedule(
        Request $request,
        ViewingRequest $viewingRequest
    ): JsonResponse {
        $user = $request->user();

        abort_unless(
            $user->status === 'active' && $user->role === 'tenant',
            403,
            'Only active tenants can reschedule viewing requests.'
        );

        abort_if(
            (int) $viewingRequest->tenant_id !== (int) $user->id,
            404,
            'Viewing request not found.'
        );

        $validated = $request->validate([
            'requested_at' => [
                'required',
                'date',
                'after:now',
            ],
        ]);

        $updatedRequest = DB::transaction(function () use (
            $viewingRequest,
            $user,
            $validated
        ) {
            $lockedRequest = ViewingRequest::query()
                ->whereKey($viewingRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                (int) $lockedRequest->tenant_id !== (int) $user->id,
                404,
                'Viewing request not found.'
            );

            abort_unless(
                in_array($lockedRequest->status, ['pending', 'confirmed'], true),
                409,
                'Only pending or confirmed viewing requests can be rescheduled.'
            );

            $lockedRequest->update([
                'requested_at' => $validated['requested_at'],
                'status' => 'pending',
            ]);

            $property = Property::query()
                ->whereKey($lockedRequest->property_id)
                ->firstOrFail();

            foreach ($this->activePropertyRecipientIds($property) as $recipientId) {
                Notification::create([
                    'user_id' => $recipientId,
                    'type' => 'viewing.rescheduled',
                    'title' => 'Viewing request rescheduled',
                    'body' => 'A tenant has changed the requested viewing date and time.',
                ]);
            }

            return $lockedRequest;
        });

        $updatedRequest->load([
            'property:id,title',
            'tenant:id,name',
            'owner:id,name',
        ]);

        return response()->json([
            'message' => 'Viewing request rescheduled successfully.',
            'data' => $this->serializeViewingRequest($updatedRequest),
        ]);
    }

    /**
     * Confirm or decline a pending request by its owner or assigned agent.
     */
    public function updateStatus(
        Request $request,
        ViewingRequest $viewingRequest
    ): JsonResponse {
        $user = $request->user();

        $this->authorizeActiveParticipant($user);

        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                'in:confirmed,declined,completed',
            ],
        ]);

        $updatedRequest = DB::transaction(function () use (
            $viewingRequest,
            $user,
            $validated
        ) {
            $lockedRequest = ViewingRequest::query()
                ->whereKey($viewingRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newStatus = $validated['status'];

            if ($lockedRequest->initiated_by === 'landlord') {
                abort_unless(
                    $user->role === 'tenant'
                        && (int) $lockedRequest->tenant_id === (int) $user->id,
                    404,
                    'Viewing invitation not found.'
                );

                abort_unless(
                    in_array($newStatus, ['confirmed', 'declined'], true),
                    422,
                    'Tenants can only accept or decline viewing invitations.'
                );

                abort_unless(
                    $lockedRequest->status === 'pending',
                    409,
                    'Only pending viewing invitations can be answered.'
                );

                $lockedRequest->update([
                    'status' => $newStatus,
                ]);

                $notificationDetails = [
                    'confirmed' => [
                        'type' => 'viewing.invitation_accepted',
                        'title' => 'Viewing invitation accepted',
                        'body' => 'The tenant accepted your property viewing invitation.',
                    ],
                    'declined' => [
                        'type' => 'viewing.invitation_declined',
                        'title' => 'Viewing invitation declined',
                        'body' => 'The tenant declined your property viewing invitation.',
                    ],
                ];

                Notification::create([
                    'user_id' => $lockedRequest->owner_id,
                    'type' => $notificationDetails[$newStatus]['type'],
                    'title' => $notificationDetails[$newStatus]['title'],
                    'body' => $notificationDetails[$newStatus]['body'],
                ]);
            } else {
                $this->authorizePropertyManager($user, $lockedRequest);

                if ($newStatus === 'completed') {
                    abort_unless(
                        $lockedRequest->status === 'confirmed',
                        409,
                        'Only confirmed viewing requests can be marked as completed.'
                    );
                } else {
                    abort_unless(
                        $lockedRequest->status === 'pending',
                        409,
                        'Only pending viewing requests can be processed.'
                    );
                }

                $lockedRequest->update([
                    'status' => $newStatus,
                ]);

                if (in_array($newStatus, ['confirmed', 'declined'], true)) {
                    $notificationDetails = [
                        'confirmed' => [
                            'type' => 'viewing.confirmed',
                            'title' => 'Viewing request confirmed',
                            'body' => 'Your property viewing request has been confirmed.',
                        ],
                        'declined' => [
                            'type' => 'viewing.declined',
                            'title' => 'Viewing request declined',
                            'body' => 'Your property viewing request has been declined.',
                        ],
                    ];

                    Notification::create([
                        'user_id' => $lockedRequest->tenant_id,
                        'type' => $notificationDetails[$newStatus]['type'],
                        'title' => $notificationDetails[$newStatus]['title'],
                        'body' => $notificationDetails[$newStatus]['body'],
                    ]);
                }
            }

            return $lockedRequest;
        });

        $updatedRequest->load([
            'property:id,title',
            'tenant:id,name',
            'owner:id,name',
        ]);

        return response()->json([
            'message' => 'Viewing request status updated successfully.',
            'data' => $this->serializeViewingRequest($updatedRequest),
        ]);
    }
    /**
     * Cancel a pending viewing request by its tenant.
     */
    public function cancel(
        Request $request,
        ViewingRequest $viewingRequest
    ): JsonResponse {
        $user = $request->user();

        abort_unless(
            $user->status === 'active' && $user->role === 'tenant',
            403,
            'Only active tenants can cancel viewing requests.'
        );

        abort_if(
            (int) $viewingRequest->tenant_id !== (int) $user->id,
            404,
            'Viewing request not found.'
        );

        DB::transaction(function () use ($viewingRequest, $user) {
            $lockedRequest = ViewingRequest::query()
                ->whereKey($viewingRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                (int) $lockedRequest->tenant_id !== (int) $user->id,
                404,
                'Viewing request not found.'
            );

            abort_unless(
                $lockedRequest->status === 'pending',
                409,
                'Only pending viewing requests can be cancelled.'
            );

            $lockedRequest->update([
                'status' => 'cancelled',
            ]);

            $property = Property::query()
                ->whereKey($lockedRequest->property_id)
                ->firstOrFail();

            foreach ($this->activePropertyRecipientIds($property) as $recipientId) {
                Notification::create([
                    'user_id' => $recipientId,
                    'type' => 'viewing.cancelled',
                    'title' => 'Viewing request cancelled',
                    'body' => 'A tenant has cancelled a property viewing request.',
                ]);
            }
        });

        $viewingRequest->refresh();

        return response()->json([
            'message' => 'Viewing request cancelled successfully.',
            'data' => [
                'id' => $viewingRequest->id,
                'status' => $viewingRequest->status,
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
            'You are not authorized to access viewing requests.'
        );
    }

    private function authorizeViewingAccess(
        User $user,
        ViewingRequest $viewingRequest
    ): void {
        if (
            $user->role === 'tenant'
            && (int) $viewingRequest->tenant_id === (int) $user->id
        ) {
            return;
        }

        if (
            $user->role === 'landlord'
            && (int) $viewingRequest->owner_id === (int) $user->id
        ) {
            return;
        }

        if (
            $user->role === 'agent'
            && $viewingRequest->property()
                ->where('agent_id', $user->id)
                ->exists()
        ) {
            return;
        }

        abort(404, 'Viewing request not found.');
    }

    private function authorizePropertyManager(
        User $user,
        ViewingRequest $viewingRequest
    ): void {
        if (
            $user->role === 'landlord'
            && (int) $viewingRequest->owner_id === (int) $user->id
        ) {
            return;
        }

        if (
            $user->role === 'agent'
            && $viewingRequest->property()
                ->where('agent_id', $user->id)
                ->exists()
        ) {
            return;
        }

        abort(404, 'Viewing request not found.');
    }

    /**
     * Return the owner and currently active assigned agent.
     */
    private function activePropertyRecipientIds(Property $property): array
    {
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

        return array_values(array_unique($recipientIds));
    }

    /**
     * Return only fields required by the viewing-request API.
     */
    private function serializeViewingRequest(
        ViewingRequest $viewingRequest
    ): array {
        return [
            'id' => $viewingRequest->id,
            'requested_at' => $viewingRequest->requested_at,
            'status' => $viewingRequest->status,
            'notes' => $viewingRequest->notes,
            'created_at' => $viewingRequest->created_at,
            'property' => $viewingRequest->property ? [
                'id' => $viewingRequest->property->id,
                'title' => $viewingRequest->property->title,
            ] : null,
            'tenant' => $viewingRequest->tenant ? [
                'id' => $viewingRequest->tenant->id,
                'name' => $viewingRequest->tenant->name,
            ] : null,
            'owner' => $viewingRequest->owner ? [
                'id' => $viewingRequest->owner->id,
                'name' => $viewingRequest->owner->name,
            ] : null,
        ];
    }
}