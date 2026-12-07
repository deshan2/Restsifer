<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Enquiry;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    /**
     * Submit a property or user report.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user->status === 'active',
            403,
            'Your account is not active.'
        );

        $validated = $request->validate([
            'property_id' => [
                'nullable',
                'required_without_all:reported_user_id,enquiry_id',
                'integer',
                Rule::exists('properties', 'id')->where('status', 'active'),
            ],
            'reported_user_id' => [
                'nullable',
                'required_without_all:property_id,enquiry_id',
                'integer',
                'different:reporter_id',
                Rule::exists('users', 'id')->where('status', 'active'),
            ],
            'enquiry_id' => [
                'nullable',
                'required_without_all:property_id,reported_user_id',
                'integer',
                Rule::exists('enquiries', 'id'),
            ],
            'message_id' => [
                'nullable',
                'integer',
                Rule::exists('messages', 'id'),
            ],
            'reason' => ['required', 'string', 'min:10', 'max:255'],
            'category' => [
                'required',
                'string',
                'max:100',
                Rule::in([
                    'fraud',
                    'scam',
                    'misleading_information',
                    'inappropriate_content',
                    'harassment',
                    'duplicate_listing',
                    'suspicious_activity',
                    'other',
                ]),
            ],
        ]);

        $targets = collect([
            $validated['property_id'] ?? null,
            $validated['reported_user_id'] ?? null,
            $validated['enquiry_id'] ?? null,
        ])->filter(fn ($value) => $value !== null && $value !== '')->count();

        if ($targets !== 1) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'property_id' => 'Select exactly one report target: property, user, or enquiry.',
            ]);
        }

        if (
            isset($validated['reported_user_id'])
            && (int) $validated['reported_user_id'] === (int) $user->id
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'reported_user_id' => 'You cannot report your own account.',
            ]);
        }

        if (isset($validated['message_id']) && ! isset($validated['enquiry_id'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'message_id' => 'A message report must belong to an enquiry.',
            ]);
        }

        if (isset($validated['enquiry_id'])) {
            abort_unless(
                in_array($user->role, ['tenant', 'landlord'], true),
                403
            );

            $enquiryQuery = Enquiry::query()
                ->whereKey($validated['enquiry_id']);

            if ($user->role === 'tenant') {
                $enquiryQuery->where('tenant_id', $user->id);
            } else {
                $enquiryQuery->where('owner_id', $user->id);
            }

            $enquiry = $enquiryQuery->firstOrFail();

            if (isset($validated['message_id'])) {
                $messageExists = Message::query()
                    ->whereKey($validated['message_id'])
                    ->where('enquiry_id', $enquiry->id)
                    ->exists();

                if (! $messageExists) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'message_id' => 'The selected message does not belong to this enquiry.',
                    ]);
                }
            }
        }

        $report = Report::create([
            'reporter_id' => $user->id,
            'property_id' => $validated['property_id'] ?? null,
            'reported_user_id' => $validated['reported_user_id'] ?? null,
            'enquiry_id' => $validated['enquiry_id'] ?? null,
            'message_id' => $validated['message_id'] ?? null,
            'reason' => $validated['reason'],
            'category' => $validated['category'],
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Report submitted successfully.',
            'data' => $this->reportData($report),
        ], 201);
    }
    /**
     * List reports submitted by the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $reports = Report::query()
            ->where('reporter_id', $request->user()->id)
            ->with([
                'property:id,title',
                'reportedUser:id,name',
            ])
            ->latest()
            ->paginate(15);

        return response()->json($reports);
    }

    /**
     * Moderator review queue.
     */
    public function moderationIndex(Request $request): JsonResponse
    {
        Gate::authorize('review-reports');

        $validated = $request->validate([
            'status' => [
                'sometimes',
                Rule::in([
                    'pending',
                    'under_review',
                    'resolved',
                    'dismissed',
                ]),
            ],
            'category' => ['sometimes', 'string', 'max:100'],
        ]);

        $reports = Report::query()
            ->with([
                'reporter:id,name',
                'property:id,title',
                'reportedUser:id,name',
                'moderator:id,name',
            ])
            ->when(
                isset($validated['status']),
                fn ($query) => $query->where(
                    'status',
                    $validated['status']
                )
            )
            ->when(
                isset($validated['category']),
                fn ($query) => $query->where(
                    'category',
                    $validated['category']
                )
            )
            ->latest()
            ->paginate(15);

        return response()->json($reports);
    }

    /**
     * Assign a report to an eligible moderator.
     *
     * Moderators can claim reports for themselves.
     * Administrators may assign reports to another active moderator.
     */
    public function assign(Request $request, Report $report): JsonResponse
    {
        Gate::authorize('review-reports');

        $actor = $request->user();

        $validated = $request->validate([
            'moderator_id' => [
                'sometimes',
                'integer',
                Rule::exists('users', 'id')
                    ->where('status', 'active')
                    ->whereIn('role', [
                        'administrator',
                        'support_moderator',
                    ]),
            ],
        ]);

        $targetId = $validated['moderator_id'] ?? $actor->id;

        if (
            (int) $targetId !== (int) $actor->id
            && $actor->role !== 'administrator'
        ) {
            abort(403, 'Only administrators can assign reports to other moderators.');
        }

        $target = User::query()->findOrFail($targetId);

        DB::transaction(function () use ($report, $target, $actor): void {
            $lockedReport = Report::query()
                ->whereKey($report->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedReport->status, ['resolved', 'dismissed'], true)) {
                abort(409, 'Closed reports cannot be assigned.');
            }

            if (
                $actor->role !== 'administrator'
                && $lockedReport->moderator_id !== null
                && (int) $lockedReport->moderator_id !== (int) $actor->id
            ) {
                abort(403, 'This report is already assigned to another moderator.');
            }

            $lockedReport->forceFill([
                'moderator_id' => $target->id,
                'assigned_at' => now(),
            ])->save();

            AuditLog::create([
                'actor_id' => $actor->id,
                'action' => 'report.assigned',
                'entity_type' => 'report',
                'entity_id' => $lockedReport->id,
                'description' => 'Report assigned to moderator #' . $target->id,
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'message' => 'Report assigned successfully.',
            'data' => $this->reportData($report->fresh()),
        ]);
    }

    /**
     * Update review status and record the decision.
     */
    public function updateStatus(
        Request $request,
        Report $report
    ): JsonResponse {
        Gate::authorize('review-reports');

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(['under_review', 'resolved', 'dismissed']),
            ],
            'resolution' => [
                Rule::requiredIf(
                    in_array(
                        $request->input('status'),
                        ['resolved', 'dismissed'],
                        true
                    )
                ),
                'nullable',
                'string',
                'min:5',
                'max:2000',
            ],
        ]);

        $actor = $request->user();

        DB::transaction(function () use (
            $report,
            $validated,
            $actor
        ): void {
            $lockedReport = Report::query()
                ->whereKey($report->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedReport->status, ['resolved', 'dismissed'], true)) {
                abort(409, 'This report has already been closed.');
            }

            if (
                $lockedReport->moderator_id !== null
                && (int) $lockedReport->moderator_id !== (int) $actor->id
                && $actor->role !== 'administrator'
            ) {
                abort(403, 'This report is assigned to another moderator.');
            }

            if (
                $validated['status'] === 'under_review'
                && $lockedReport->status !== 'pending'
            ) {
                abort(409, 'Only pending reports can move into review.');
            }

            if (
                in_array($validated['status'], ['resolved', 'dismissed'], true)
                && $lockedReport->status !== 'under_review'
            ) {
                abort(409, 'A report must be under review before a final decision.');
            }

            $lockedReport->forceFill([
                'status' => $validated['status'],
                'moderator_id' => $lockedReport->moderator_id ?? $actor->id,
                'assigned_at' => $lockedReport->assigned_at ?? now(),
                'resolution' => $validated['resolution'] ?? null,
            ])->save();

            AuditLog::create([
                'actor_id' => $actor->id,
                'action' => 'report.' . $validated['status'],
                'entity_type' => 'report',
                'entity_id' => $lockedReport->id,
                'description' => $validated['resolution'] ?? 'Report review started.',
                'created_at' => now(),
            ]);

            if (
                in_array(
                    $validated['status'],
                    ['resolved', 'dismissed'],
                    true
                )
            ) {
                Notification::create([
                    'user_id' => $lockedReport->reporter_id,
                    'type' => 'report.' . $validated['status'],
                    'title' => $validated['status'] === 'resolved'
                        ? 'Your report has been resolved'
                        : 'Your report has been reviewed',
                    'body' => $validated['resolution'],
                    'created_at' => now(),
                ]);
            }
        });

        return response()->json([
            'message' => 'Report status updated successfully.',
            'data' => $this->reportData($report->fresh()),
        ]);
    }

    /**
     * Return a safe report representation.
     */
    private function reportData(Report $report): array
    {
        $report->load([
            'reporter:id,name',
            'property:id,title',
            'reportedUser:id,name',
            'moderator:id,name',
        ]);

        return [
            'id' => $report->id,
            'reporter' => $report->reporter,
            'property' => $report->property,
            'reported_user' => $report->reportedUser,
            'category' => $report->category,
            'reason' => $report->reason,
            'status' => $report->status,
            'resolution' => $report->resolution,
            'moderator' => $report->moderator,
            'assigned_at' => $report->assigned_at,
            'created_at' => $report->created_at,
            'updated_at' => $report->updated_at,
        ];
    }
}