<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest\StorePaymentRequest;
use App\Http\Requests\PaymentRequest\UpdateStatusRequest;
use App\Models\PaymentRequest;
use App\Services\PaymentRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentRequestService $service
    ) {}

    public function index(): View
    {
        $user     = auth()->user();
        $status   = request('status');

        $payments = $this->service->listForUser($user, $status ?: null);

        return view('payments.index', compact('payments'));
    }

    public function create(): View
    {
        return view('payments.create');
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $this->service->create($request->user(), $request->validated());

        return redirect('/dashboard')
            ->with('success', 'Solicitação criada com sucesso!');
    }

    public function show(PaymentRequest $payment): View
    {
        $user = auth()->user();

        if (!$user->isFinance() && $payment->user_id !== $user->id) {
            abort(403);
        }

        $payment->load(['user', 'approver']);
        return view('payments.show', compact('payment'));
    }

    public function updateStatus(UpdateStatusRequest $request, PaymentRequest $payment): RedirectResponse
    {
        if (!$payment->isPending()) {
            return back()->with('error', 'Apenas solicitações pendentes podem ser atualizadas.');
        }

        $request->input('action') === 'approve'
            ? $this->service->approve($payment, $request->user())
            : $this->service->reject($payment, $request->user(), $request->input('rejection_reason'));

        return back()->with('success', 'Status atualizado com sucesso!');
    }
}
