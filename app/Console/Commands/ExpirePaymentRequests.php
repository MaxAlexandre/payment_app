<?php

namespace App\Console\Commands;

use App\Services\PaymentRequestService;
use Illuminate\Console\Command;

class ExpirePaymentRequests extends Command
{
    protected $signature   = 'payments:expire';
    protected $description = 'Expira solicitações de pagamento pendentes após 48 horas';

    public function handle(PaymentRequestService $service): void
    {
        $count = $service->expireOldRequests();
        $this->info("$count solicitações expiradas.");
    }
}
