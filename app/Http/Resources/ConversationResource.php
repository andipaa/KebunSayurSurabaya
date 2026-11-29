<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'channel' => $this->channel,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'customer' => [
                'id' => $this->customer?->id,
                'name' => $this->customer?->displayName(),
                'phone' => $this->customer?->phone,
            ],
            'assigned_admin' => $this->assignedUser?->name,
            'last_intent' => $this->last_intent,
            'last_confidence' => $this->last_confidence !== null ? (float) $this->last_confidence : null,
            'message_count' => $this->message_count,
            'needs_human' => $this->isWaitingForAdmin(),
            'time' => $this->last_message_at?->timezone('Asia/Jakarta')->format('H.i'),
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
