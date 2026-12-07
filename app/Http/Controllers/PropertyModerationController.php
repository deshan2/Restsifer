<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PropertyModerationController extends Controller
{
    /**
     * List pending or active properties for moderation.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('moderate-listings');

        $validated = $request->validate([
            'status' => ['nullable', 'in:pending,active'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $status = $validated['status'] ?? 'pending';
        $perPage = (int) ($validated['per_page'] ?? 15);

        $properties = Property::query()
            ->where('status', $status)
            ->with([
                'owner',
                'agent',
                'propertyType',
                'city',
                'area',
                'amenities',
                'images',
            ])
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        $properties->getCollection()->each(function (Property $property): void {
            $property->images->each(function ($image): void {
                $image->setAttribute(
                    'image_url',
                    Storage::disk('public')->url($image->image_path)
                );
            });
        });

        return response()->json($properties);
    }

    /**
     * Approve a pending property.
     */
    public function approve(Property $property): JsonResponse
    {
        Gate::authorize('moderate-listings');

        $this->ensurePending($property);

        return $this->recordModeration(
            $property,
            'property.approved',
            'Property approved',
            'Your property listing has been approved and is now publicly available.',
            'active'
        );
    }

    /**
     * Reject a pending property with a mandatory reason.
     */
    public function reject(Request $request, Property $property): JsonResponse
    {
        Gate::authorize('moderate-listings');

        $this->ensurePending($property);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        return $this->recordModeration(
            $property,
            'property.rejected',
            'Property listing rejected',
            'Your property listing was rejected.',
            'rejected',
            $validated['reason']
        );
    }

    /**
     * Request changes while retaining pending status.
     */
    public function requestChanges(Request $request, Property $property): JsonResponse
    {
        Gate::authorize('moderate-listings');

        $this->ensurePending($property);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        return $this->recordModeration(
            $property,
            'property.changes_requested',
            'Changes requested for your property',
            'Please update your property listing using the following feedback.',
            'pending',
            $validated['reason']
        );
    }

    /**
     * Unpublish an active property by pausing it.
     */
    public function unpublish(Request $request, Property $property): JsonResponse
    {
        Gate::authorize('moderate-listings');

        abort_unless(
            $property->status === 'active',
            409,
            'Only active properties can be unpublished.'
        );

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        return $this->recordModeration(
            $property,
            'property.unpublished',
            'Property listing unpublished',
            'Your property listing has been temporarily unpublished.',
            'paused',
            $validated['reason']
        );
    }

    /**
     * Ensure that moderation review actions target pending listings.
     */
    private function ensurePending(Property $property): void
    {
        abort_unless(
            $property->status === 'pending',
            409,
            'Only pending properties can be reviewed using this action.'
        );
    }

    /**
     * Save property status, audit record and owner notification atomically.
     */
    private function recordModeration(
        Property $property,
        string $action,
        string $notificationTitle,
        string $notificationMessage,
        string $newStatus,
        ?string $reason = null
    ): JsonResponse {
        $actorId = request()->user()->id;

        DB::transaction(function () use (
            $property,
            $action,
            $notificationTitle,
            $notificationMessage,
            $newStatus,
            $reason,
            $actorId
        ): void {
            $lockedProperty = Property::query()
                ->whereKey($property->id)
                ->lockForUpdate()
                ->firstOrFail();

            $expectedStatus = $action === 'property.unpublished'
                ? 'active'
                : 'pending';

            abort_unless(
                $lockedProperty->status === $expectedStatus,
                409,
                $expectedStatus === 'pending'
                    ? 'Only pending properties can be reviewed using this action.'
                    : 'Only active properties can be unpublished.'
            );

            $lockedProperty->forceFill([
                'status' => $newStatus,
            ])->save();

            AuditLog::create([
                'actor_id' => $actorId,
                'action' => $action,
                'entity_type' => 'property',
                'entity_id' => $lockedProperty->id,
                'description' => $reason,
                'created_at' => now(),
            ]);

            $body = $notificationMessage;

            if ($reason !== null) {
                $body .= "\nReason: " . $reason;
            }

            Notification::create([
                'user_id' => $lockedProperty->owner_id,
                'type' => $action,
                'title' => $notificationTitle,
                'body' => $body,
                'created_at' => now(),
            ]);
        });

        $property->refresh();

        return response()->json([
            'message' => $notificationTitle . '.',
            'data' => $property,
        ]);
    }

}