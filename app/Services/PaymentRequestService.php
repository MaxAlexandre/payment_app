<?php

namespace App\Services;

use App\Models\PaymentRequest;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PaymentRequestService
{
    public function __construct(
        private readonly ExchangeRateService $exchangeService
    ) {}

    public function create(User $user, array $data): PaymentRequest
    {
        return DB::transaction(function () use ($user, $data) {
            $currency  = strtoupper($data['currency_local']);

            $rateData  = $this->exchangeService->getRateFromEur($currency);
            $amountEur = $this->exchangeService->convertToEur(
                $data['amount_local'],
                $rateData['rate']
            );

            return PaymentRequest::create([
                'user_id'                  => $user->id,
                'amount_local'             => $data['amount_local'],
                'currency_local'           => $currency,
                'amount_eur'               => $amountEur,
                'exchange_rate'            => $rateData['rate'],
                'exchange_rate_source'     => $rateData['source'],
                'exchange_rate_fetched_at' => $rateData['fetched_at'],
                'description'              => $data['description'] ?? null,
                'status'                   => 'pending',
                'expires_at'               => now()->addHours(48),
            ]);
        });
    }

    public function approve(PaymentRequest $request, User $approver): PaymentRequest
    {
        $request->update([
            'status'      => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);

        return $request->fresh(['user', 'approver']);
    }

    public function reject(PaymentRequest $request, User $approver, string $reason): PaymentRequest
    {
        $request->update([
            'status'           => 'rejected',
            'approved_by'      => $approver->id,
            'approved_at'      => now(),
            'rejection_reason' => $reason,
        ]);

        return $request->fresh(['user', 'approver']);
    }

    public function listForUser(User $user, ?string $status = null): LengthAwarePaginator
    {
        $query = $user->isFinance()
            ? PaymentRequest::with(['user', 'approver'])
            : $user->paymentRequests()->with(['user', 'approver']);

        if ($status) {
            $query->where('status', $status);
        }

        return $query->latest()->paginate(15);
    }

    public function expireOldRequests(): int
    {
        return PaymentRequest::where('status', 'pending')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);
    }
}
