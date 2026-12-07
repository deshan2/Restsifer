<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SupportTicketController extends Controller
{
    /**
     * Submit a public contact request as a guest.
     */
    public function storeContact(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'category' => [
                'required',
                'string',
                Rule::in([
                    'General enquiry',
                    'Property enquiry',
                    'Account assistance',
                    'Technical support',
                    'Feedback or suggestion',
                    'Report an issue',
                    'Other',
                ]),
            ],
            'subject' => ['required', 'string', 'min:3', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $ticket = DB::transaction(function () use ($validated) {
            $ticket = SupportTicket::create([
                'user_id' => null,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'subject' => $validated['subject'],
                'category' => $validated['category'],
                'description' => $validated['message'],
                'status' => 'open',
            ]);

            AuditLog::create([
                'actor_id' => null,
                'action' => 'support_ticket.created',
                'entity_type' => 'support_ticket',
                'entity_id' => $ticket->id,
                'description' => 'Guest contact form submission.',
                'created_at' => now(),
            ]);

            User::query()
                ->where('status', 'active')
                ->whereIn('role', ['administrator', 'support_moderator'])
                ->each(function (User $staff) use ($ticket): void {
                    Notification::create([
                        'user_id' => $staff->id,
                        'type' => 'support_ticket.created',
                        'title' => 'New guest contact request',
                        'body' => 'A guest contact request #' . $ticket->id . ' has been submitted.',
                        'created_at' => now(),
                    ]);
                });

            return $ticket;
        });

        return response()->json([
            'message' => 'Your message has been submitted successfully. Our team will get back to you.',
            'data' => $this->ticketData($ticket->fresh()),
        ], 201);
    }

    /**
     * Create a support ticket for the authenticated user.
     */
    public function store(Request $request): JsonResponse
    {
        abort_unless(
            $request->user()->status === 'active',
            403,
            'Your account is not active.'
        );

        $validated = $request->validate([
            'subject' => ['required', 'string', 'min:3', 'max:200'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'min:10', 'max:10000'],
        ]);

        $ticket = DB::transaction(function () use ($request, $validated) {
            $ticket = SupportTicket::create([
                'user_id' => $request->user()->id,
                'subject' => $validated['subject'],
                'category' => $validated['category'],
                'description' => $validated['description'],
                'status' => 'open',
            ]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => 'support_ticket.created',
                'entity_type' => 'support_ticket',
                'entity_id' => $ticket->id,
                'description' => 'Support ticket created.',
                'created_at' => now(),
            ]);

            User::query()
                ->where('status', 'active')
                ->whereIn('role', ['administrator', 'support_moderator'])
                ->each(function (User $staff) use ($ticket): void {
                    Notification::create([
                        'user_id' => $staff->id,
                        'type' => 'support_ticket.created',
                        'title' => 'New support ticket',
                        'body' => 'A new support ticket #' . $ticket->id . ' has been submitted.',
                        'created_at' => now(),
                    ]);
                });

            return $ticket;
        });

        return response()->json([
            'message' => 'Support ticket submitted successfully.',
            'data' => $this->ticketData($ticket->fresh()),
        ], 201);
    }

    /**
     * List the authenticated user's tickets.
     */
    public function index(Request $request): JsonResponse
    {
        abort_unless(
            $request->user()->status === 'active',
            403,
            'Your account is not active.'
        );

        $tickets = SupportTicket::query()
            ->where('user_id', $request->user()->id)
            ->with(['assignee:id,name'])
            ->latest()
            ->paginate(15);

        $tickets->through(
            fn (SupportTicket $ticket) => $this->ticketData($ticket)
        );

        return response()->json($tickets);
    }

    /**
     * View one ticket. Only its owner or active support staff may access it.
     */
    public function show(
        Request $request,
        SupportTicket $ticket
    ): JsonResponse {
        $this->authorizeTicketAccess($request, $ticket);

        return response()->json([
            'data' => $this->ticketData($ticket),
        ]);
    }

    /**
     * Support staff queue with optional status/category/assignment filters.
     */
    public function moderationIndex(Request $request): JsonResponse
    {
        Gate::authorize('manage-support-tickets');

        $validated = $request->validate([
            'status' => [
                'sometimes',
                Rule::in(['open', 'in_progress', 'resolved', 'closed']),
            ],
            'category' => ['sometimes', 'string', 'max:100'],
            'assigned_to' => ['sometimes', 'integer', 'exists:users,id'],
        ]);

        $tickets = SupportTicket::query()
            ->with([
                'user:id,name',
                'assignee:id,name',
            ])
            ->when(
                isset($validated['status']),
                fn ($query) => $query->where('status', $validated['status'])
            )
            ->when(
                isset($validated['category']),
                fn ($query) => $query->where('category', $validated['category'])
            )
            ->when(
                isset($validated['assigned_to']),
                fn ($query) => $query->where('assigned_to', $validated['assigned_to'])
            )
            ->latest()
            ->paginate(15);

        $tickets->through(
            fn (SupportTicket $ticket) => $this->ticketData($ticket)
        );

        return response()->json($tickets);
    }

    /**
     * Assign a ticket to a moderator.
     * Support moderators may claim unassigned tickets.
     * Only administrators may assign another staff member.
     */
    public function assign(
        Request $request,
        SupportTicket $ticket
    ): JsonResponse {
        Gate::authorize('manage-support-tickets');

        $actor = $request->user();

        $validated = $request->validate([
            'assigned_to' => [
                'sometimes',
                'integer',
                Rule::exists('users', 'id')
                    ->where('status', 'active')
                    ->whereIn('role', ['administrator', 'support_moderator']),
            ],
        ]);

        $targetId = $validated['assigned_to'] ?? $actor->id;

        if (
            (int) $targetId !== (int) $actor->id
            && $actor->role !== 'administrator'
        ) {
            abort(403, 'Only administrators can assign tickets to another staff member.');
        }

        $target = User::query()->findOrFail($targetId);

        DB::transaction(function () use ($ticket, $target, $actor): void {
            $lockedTicket = SupportTicket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedTicket->status, ['resolved', 'closed'], true)) {
                abort(409, 'Resolved or closed tickets cannot be assigned.');
            }

            if (
                $lockedTicket->assigned_to !== null
                && (int) $lockedTicket->assigned_to !== (int) $actor->id
                && $actor->role !== 'administrator'
            ) {
                abort(403, 'This ticket is already assigned to another moderator.');
            }

            $lockedTicket->forceFill([
                'assigned_to' => $target->id,
            ])->save();

            AuditLog::create([
                'actor_id' => $actor->id,
                'action' => 'support_ticket.assigned',
                'entity_type' => 'support_ticket',
                'entity_id' => $lockedTicket->id,
                'description' => 'Ticket assigned to staff member #' . $target->id,
                'created_at' => now(),
            ]);

            Notification::create([
                'user_id' => $target->id,
                'type' => 'support_ticket.assigned',
                'title' => 'Support ticket assigned',
                'body' => 'Support ticket #' . $lockedTicket->id . ' has been assigned to you.',
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'message' => 'Support ticket assigned successfully.',
            'data' => $this->ticketData($ticket->fresh()),
        ]);
    }

    /**
     * Move a ticket through its supported workflow:
     * open -> in_progress -> resolved -> closed.
     */
    public function updateStatus(
        Request $request,
        SupportTicket $ticket
    ): JsonResponse {
        Gate::authorize('manage-support-tickets');

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(['in_progress', 'resolved', 'closed']),
            ],
        ]);

        $actor = $request->user();
        $next = $validated['status'];

        DB::transaction(function () use ($ticket, $actor, $next): void {
            $lockedTicket = SupportTicket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedTicket->assigned_to !== null
                && (int) $lockedTicket->assigned_to !== (int) $actor->id
                && $actor->role !== 'administrator'
            ) {
                abort(403, 'This ticket is assigned to another moderator.');
            }

            $allowed = [
                'open' => ['in_progress'],
                'in_progress' => ['resolved'],
                'resolved' => ['closed'],
                'closed' => [],
            ];

            if (!in_array($next, $allowed[$lockedTicket->status] ?? [], true)) {
                abort(409, 'Invalid support ticket status transition.');
            }

            $lockedTicket->forceFill([
                'status' => $next,
                'assigned_to' => $lockedTicket->assigned_to ?? $actor->id,
                'resolved_at' => $next === 'resolved'
                    ? now()
                    : $lockedTicket->resolved_at,
            ])->save();

            AuditLog::create([
                'actor_id' => $actor->id,
                'action' => 'support_ticket.' . $next,
                'entity_type' => 'support_ticket',
                'entity_id' => $lockedTicket->id,
                'description' => 'Support ticket status changed to ' . $next . '.',
                'created_at' => now(),
            ]);

            Notification::create([
                'user_id' => $lockedTicket->user_id,
                'type' => 'support_ticket.' . $next,
                'title' => 'Support ticket updated',
                'body' => 'Your support ticket #' . $lockedTicket->id . ' is now ' . str_replace('_', ' ', $next) . '.',
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'message' => 'Support ticket status updated successfully.',
            'data' => $this->ticketData($ticket->fresh()),
        ]);
    }

    /**
     * Add a message to a ticket conversation.
     */
    public function storeMessage(
        Request $request,
        SupportTicket $ticket
    ): JsonResponse {
        $actor = $request->user();
        $isStaff = Gate::allows('manage-support-tickets');

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:10000'],
        ]);

        $message = DB::transaction(function () use (
            $request,
            $ticket,
            $actor,
            $isStaff,
            $validated
        ) {
            $lockedTicket = SupportTicket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorizeTicketAccess($request, $lockedTicket);

            if (
                $isStaff
                && $actor->role !== 'administrator'
                && (int) $lockedTicket->assigned_to !== (int) $actor->id
            ) {
                abort(403, 'Claim this ticket before replying.');
            }

            if (in_array($lockedTicket->status, ['resolved', 'closed'], true)) {
                abort(409, 'Resolved or closed tickets cannot receive new messages.');
            }

            $message = SupportTicketMessage::create([
                'ticket_id' => $lockedTicket->id,
                'sender_id' => $actor->id,
                'message' => $validated['message'],
                'created_at' => now(),
            ]);

            if ($isStaff) {
                Notification::create([
                    'user_id' => $lockedTicket->user_id,
                    'type' => 'support_ticket.message',
                    'title' => 'New support ticket reply',
                    'body' => 'Support staff replied to ticket #' . $lockedTicket->id . '.',
                    'created_at' => now(),
                ]);
            } else {
                $recipients = $lockedTicket->assigned_to
                    ? User::query()->whereKey($lockedTicket->assigned_to)->get()
                    : User::query()
                        ->where('status', 'active')
                        ->whereIn('role', ['administrator', 'support_moderator'])
                        ->get();

                foreach ($recipients as $recipient) {
                    Notification::create([
                        'user_id' => $recipient->id,
                        'type' => 'support_ticket.message',
                        'title' => 'New support ticket message',
                        'body' => 'A new message was added to ticket #' . $lockedTicket->id . '.',
                        'created_at' => now(),
                    ]);
                }
            }

            return $message;
        });

        return response()->json([
            'message' => 'Support ticket message sent successfully.',
            'data' => $this->messageData($message->load('sender:id,name')),
        ], 201);
    }

    /**
     * List messages after verifying ticket access.
     */
    public function messages(
        Request $request,
        SupportTicket $ticket
    ): JsonResponse {
        $this->authorizeTicketAccess($request, $ticket);

        $messages = $ticket->messages()
            ->with('sender:id,name')
            ->paginate(30);

        $messages->through(
            fn (SupportTicketMessage $message) => $this->messageData($message)
        );

        return response()->json($messages);
    }

    private function authorizeTicketAccess(
        Request $request,
        SupportTicket $ticket
    ): void {
        $user = $request->user();

        abort_unless(
            $user->status === 'active',
            403,
            'Your account is not active.'
        );

        if ((int) $ticket->user_id === (int) $user->id) {
            return;
        }

        Gate::authorize('manage-support-tickets');
    }

    private function ticketData(SupportTicket $ticket): array
    {
        $ticket->loadMissing([
            'user:id,name',
            'assignee:id,name',
        ]);

        return [
            'id' => $ticket->id,
            'name' => $ticket->name,
            'email' => $ticket->email,
            'phone' => $ticket->phone,
            'subject' => $ticket->subject,
            'category' => $ticket->category,
            'description' => $ticket->description,
            'status' => $ticket->status,
            'user' => $ticket->user,
            'assignee' => $ticket->assignee,
            'resolved_at' => $ticket->resolved_at,
            'created_at' => $ticket->created_at,
            'updated_at' => $ticket->updated_at,
        ];
    }

    private function messageData(SupportTicketMessage $message): array
    {
        $message->loadMissing('sender:id,name');

        return [
            'id' => $message->id,
            'message' => $message->message,
            'sender' => $message->sender,
            'created_at' => $message->created_at,
        ];
    }
}
