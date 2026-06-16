<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentRequestResource;
use App\Models\PaymentRequest;
use App\Services\PaymentRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

class PaymentRequestController extends Controller
{
    public function __construct(
        private readonly PaymentRequestService $service
    ) {}

    // ──────────────────────────────────────────────
    // GET /api/payment-requests
    // ──────────────────────────────────────────────
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'expired'])],
        ]);

        $payments = $this->service->listForUser(
            $request->user(),
            $request->query('status')
        );

        return PaymentRequestResource::collection($payments);
    }

    // ──────────────────────────────────────────────
    // POST /api/payment-requests
    // ──────────────────────────────────────────────
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount_local'   => ['required', 'numeric', 'min:0.01', 'max:9999999.99'],
            'currency_local' => ['required', 'string', 'size:3', 'alpha'],
            'description'    => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $payment = $this->service->create($request->user(), $data);

            return response()->json([
                'message' => 'Solicitação de pagamento criada com sucesso.',
                'data'    => new PaymentRequestResource($payment->load('user')),
            ], 201);

        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => 'Erro ao buscar taxa de câmbio.',
                'error'   => $e->getMessage(),
            ], 502);
        }
    }

    // ──────────────────────────────────────────────
    // GET /api/payment-requests/{id}
    // ──────────────────────────────────────────────
    public function show(Request $request, PaymentRequest $paymentRequest): JsonResponse
    {
        $user = $request->user();

        if (!$user->isFinance() && $paymentRequest->user_id !== $user->id) {
            return response()->json([
                'message' => 'Você não tem permissão para visualizar esta solicitação.',
            ], 403);
        }

        return response()->json([
            'data' => new PaymentRequestResource(
                $paymentRequest->load(['user', 'approver'])
            ),
        ]);
    }

    // ──────────────────────────────────────────────
    // PATCH /api/payment-requests/{id}/status
    // ──────────────────────────────────────────────
    public function updateStatus(Request $request, PaymentRequest $paymentRequest): JsonResponse
    {
        // Apenas finance pode aprovar/rejeitar
        if (!$request->user()->isFinance()) {
            return response()->json([
                'message' => 'Apenas usuários do financeiro podem aprovar ou rejeitar solicitações.',
            ], 403);
        }

        // Apenas pendentes podem ser atualizadas
        if (!$paymentRequest->isPending()) {
            return response()->json([
                'message' => 'Apenas solicitações com status pendente podem ser atualizadas.',
                'current_status' => $paymentRequest->status,
            ], 422);
        }

        $data = $request->validate([
            'action'           => ['required', Rule::in(['approve', 'reject'])],
            'rejection_reason' => ['required_if:action,reject', 'nullable', 'string', 'max:500'],
        ]);

        $payment = $data['action'] === 'approve'
            ? $this->service->approve($paymentRequest, $request->user())
            : $this->service->reject($paymentRequest, $request->user(), $data['rejection_reason']);

        return response()->json([
            'message' => $data['action'] === 'approve'
                ? 'Solicitação aprovada com sucesso.'
                : 'Solicitação rejeitada com sucesso.',
            'data' => new PaymentRequestResource($payment),
        ]);
    }
}
