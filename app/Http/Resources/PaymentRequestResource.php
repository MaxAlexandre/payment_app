<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                       => $this->id,
            'status'                   => $this->status,

            // Valor original
            'amount_local'             => (float) $this->amount_local,
            'currency_local'           => $this->currency_local,

            // Valor convertido
            'amount_eur'               => (float) $this->amount_eur,

            // Dados da taxa de câmbio (imutáveis após criação)
            'exchange_rate'            => (float) $this->exchange_rate,
            'exchange_rate_source'     => $this->exchange_rate_source,
            'exchange_rate_fetched_at' => $this->exchange_rate_fetched_at?->toISOString(),

            'description'              => $this->description,
            'rejection_reason'         => $this->rejection_reason,
            'approved_at'              => $this->approved_at?->toISOString(),
            'expires_at'               => $this->expires_at?->toISOString(),
            'created_at'               => $this->created_at->toISOString(),
            'updated_at'               => $this->updated_at->toISOString(),

            // Relacionamentos (só incluídos se carregados com load())
            'user'     => $this->whenLoaded('user', fn() => [
                'id'       => $this->user->id,
                'name'     => $this->user->name,
                'email'    => $this->user->email,
                'currency' => $this->user->currency,
                'country'  => $this->user->country,
            ]),

            'approver' => $this->whenLoaded('approver', fn() => $this->approver ? [
                'id'   => $this->approver->id,
                'name' => $this->approver->name,
            ] : null),
        ];
    }
}
