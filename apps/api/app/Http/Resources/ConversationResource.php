<?php

namespace App\Http\Resources;

use App\Models\Citation;
use App\Models\Conversation;
use App\Models\ConversationNote;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Conversation */
class ConversationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'bot_id' => $this->bot_id,
            'visitor_id' => $this->visitor_id,
            'status' => $this->status,
            'assigned_to' => $this->assigned_to,
            'assignee' => $this->whenLoaded('assignee', fn () => $this->assignee ? [
                'id' => $this->assignee->id,
                'name' => $this->assignee->name,
            ] : null),
            'handoff_reason' => $this->handoff_reason,
            'visitor_email' => $this->visitor_email,
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'messages' => $this->whenLoaded('messages', fn () => $this->messages->map(fn (Message $message) => [
                'id' => $message->id,
                'role' => $message->role,
                'content' => $message->content,
                'confidence' => $message->confidence,
                'created_at' => $message->created_at?->toIso8601String(),
                'citations' => $message->relationLoaded('citations') ? $message->citations->map(fn (Citation $citation) => [
                    'chunk_id' => $citation->chunk_id,
                    'rank' => $citation->rank,
                    'score' => $citation->score,
                ]) : [],
            ])),
            'notes' => $this->whenLoaded('notes', fn () => $this->notes->map(fn (ConversationNote $note) => [
                'id' => $note->id,
                'body' => $note->body,
                'user_id' => $note->user_id,
                'created_at' => $note->created_at?->toIso8601String(),
            ])),
        ];
    }
}
