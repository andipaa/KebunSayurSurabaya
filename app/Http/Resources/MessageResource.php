<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'sender' => $this->sender,
            'body' => $this->body,
            'intent' => $this->intent,
            'confidence' => $this->confidence !== null ? (float) $this->confidence : null,
            'provider' => $this->provider,
            'response_ms' => $this->response_ms,
            'meta' => $this->meta,
            'time' => $this->created_at?->timezone('Asia/Jakarta')->format('H.i'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
