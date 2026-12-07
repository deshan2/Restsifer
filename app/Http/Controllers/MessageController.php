<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\Message;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    /**
     * Send a message to an accessible enquiry conversation.
     */
    public function store(Request $request, Enquiry $enquiry): JsonResponse
    {
        $user = $request->user();

        $this->authorizeActiveParticipant($user);
        $this->authorizeEnquiryAccess($user, $enquiry);

        $validated = $request->validate([
            'message_text' => [
                'required',
                'string',
                'min:1',
                'max:5000',
            ],
        ]);

        $message = DB::transaction(function () use (
            $enquiry,
            $user,
            $validated
        ) {
            $lockedEnquiry = Enquiry::query()
                ->whereKey($enquiry->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedEnquiry->status !== 'closed',
                409,
                'Messages cannot be sent to a closed enquiry.'
            );

            // Recheck access inside the transaction so an agent who
            // has been unassigned cannot continue sending messages.
            $this->authorizeEnquiryAccess($user, $lockedEnquiry);

            abort_if(
                UserBlock::query()
                    ->where('blocker_id', $lockedEnquiry->owner_id)
                    ->where('blocked_user_id', $lockedEnquiry->tenant_id)
                    ->orWhere(function ($query) use ($lockedEnquiry) {
                        $query->where('blocker_id', $lockedEnquiry->tenant_id)
                            ->where('blocked_user_id', $lockedEnquiry->owner_id);
                    })
                    ->exists(),
                403,
                'Messaging is unavailable because one participant has blocked the other.'
            );

            $message = $lockedEnquiry->messages()->create([
                'sender_id' => $user->id,
                'message_text' => $validated['message_text'],
                'sent_at' => now(),
            ]);

            if ($lockedEnquiry->status === 'pending') {
                $lockedEnquiry->update([
                    'status' => 'responded',
                ]);
            }

            $recipientIds = $this->activeRecipientIds(
                $lockedEnquiry,
                $user
            );

            foreach ($recipientIds as $recipientId) {
                Notification::create([
                    'user_id' => $recipientId,
                    'type' => 'message.received',
                    'title' => 'New enquiry message',
                    'body' => 'You have received a new message about a property enquiry.',
                ]);
            }

            return $message;
        });

        $message->load('sender:id,name');

        return response()->json([
            'message' => 'Message sent successfully.',
            'data' => $this->serializeMessage($message),
        ], 201);
    }

    /**
     * Retrieve the chronological conversation for an enquiry.
     */
    public function index(
        Request $request,
        Enquiry $enquiry
    ): JsonResponse {
        $user = $request->user();

        $this->authorizeActiveParticipant($user);
        $this->authorizeEnquiryAccess($user, $enquiry);

        $messages = $enquiry->messages()
            ->with('sender:id,name')
            ->paginate(30);

        $messages->getCollection()->transform(
            fn (Message $message) => $this->serializeMessage($message)
        );

        return response()->json($messages);
    }

    /**
     * Mark a received message as read.
     */
    public function markRead(
        Request $request,
        Message $message
    ): JsonResponse {
        $user = $request->user();

        $this->authorizeActiveParticipant($user);

        $enquiry = $message->enquiry;

        $this->authorizeEnquiryAccess($user, $enquiry);

        abort_if(
            (int) $message->sender_id === (int) $user->id,
            404,
            'Message not found.'
        );

        if ($message->read_at === null) {
            $message->update([
                'read_at' => now(),
            ]);
        }

        return response()->json([
            'message' => 'Message marked as read.',
            'data' => [
                'id' => $message->id,
                'read_at' => $message->read_at,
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
            'You are not authorized to access messages.'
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
     * Return active conversation participants except the sender.
     */
    private function activeRecipientIds(
        Enquiry $enquiry,
        User $sender
    ): array {
        $participantIds = [
            (int) $enquiry->tenant_id,
            (int) $enquiry->owner_id,
        ];

        $agentId = $enquiry->property()
            ->value('agent_id');

        if ($agentId !== null) {
            $agent = User::query()
                ->whereKey($agentId)
                ->where('role', 'agent')
                ->where('status', 'active')
                ->first();

            if ($agent !== null) {
                $participantIds[] = (int) $agent->id;
            }
        }

        return User::query()
            ->whereIn('id', array_unique($participantIds))
            ->where('status', 'active')
            ->whereKeyNot($sender->id)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function serializeMessage(Message $message): array
    {
        return [
            'id' => $message->id,
            'message_text' => $message->message_text,
            'sent_at' => $message->sent_at,
            'read_at' => $message->read_at,
            'sender' => $message->sender ? [
                'id' => $message->sender->id,
                'name' => $message->sender->name,
            ] : null,
        ];
    }
}