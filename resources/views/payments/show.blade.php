@extends('layouts.app')
@section('title', 'Detalhe da Solicitação')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="d-flex align-items-center gap-3 mb-4">
                <a href="/dashboard" class="btn btn-sm btn-outline-secondary">← Voltar</a>
                <h5 class="fw-bold mb-0">Detalhe da Solicitação</h5>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body p-4">
                    @php
                        $badges = ['pending'=>'warning','approved'=>'success','rejected'=>'danger','expired'=>'secondary'];
                        $labels = ['pending'=>'Pendente','approved'=>'Aprovada','rejected'=>'Rejeitada','expired'=>'Expirada'];
                    @endphp

                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="text-muted small mb-0">Solicitante</p>
                            <p class="fw-semibold mb-0">{{ $payment->user->name }}</p>
                        </div>
                        <span class="badge bg-{{ $badges[$payment->status] }} fs-6">
                        {{ $labels[$payment->status] }}
                    </span>
                    </div>

                    <hr>

                    <div class="row g-3">
                        <div class="col-6">
                            <p class="text-muted small mb-1">Valor local</p>
                            <p class="fw-bold fs-5 mb-0">{{ number_format($payment->amount_local, 2) }} {{ $payment->currency_local }}</p>
                        </div>
                        <div class="col-6">
                            <p class="text-muted small mb-1">Valor em EUR</p>
                            <p class="fw-bold fs-5 mb-0">€ {{ number_format($payment->amount_eur, 2) }}</p>
                        </div>
                        <div class="col-6">
                            <p class="text-muted small mb-1">Taxa de câmbio</p>
                            <p class="mb-0">{{ $payment->exchange_rate }}</p>
                        </div>
                        <div class="col-6">
                            <p class="text-muted small mb-1">Fonte da taxa</p>
                            <p class="mb-0">{{ $payment->exchange_rate_source }}</p>
                        </div>
                        <div class="col-6">
                            <p class="text-muted small mb-1">Taxa consultada em</p>
                            <p class="mb-0">{{ $payment->exchange_rate_fetched_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <div class="col-6">
                            <p class="text-muted small mb-1">Expira em</p>
                            <p class="mb-0">{{ $payment->expires_at?->format('d/m/Y H:i') ?? '—' }}</p>
                        </div>
                        @if($payment->description)
                            <div class="col-12">
                                <p class="text-muted small mb-1">Descrição</p>
                                <p class="mb-0">{{ $payment->description }}</p>
                            </div>
                        @endif
                        @if($payment->rejection_reason)
                            <div class="col-12">
                                <p class="text-muted small mb-1">Motivo da rejeição</p>
                                <p class="mb-0 text-danger">{{ $payment->rejection_reason }}</p>
                            </div>
                        @endif
                        @if($payment->approver)
                            <div class="col-12">
                                <p class="text-muted small mb-1">{{ $payment->status === 'approved' ? 'Aprovado' : 'Rejeitado' }} por</p>
                                <p class="mb-0">{{ $payment->approver->name }} em {{ $payment->approved_at->format('d/m/Y H:i') }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Ações do finance --}}
            @if(auth()->user()->isFinance() && $payment->isPending())
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3">Ação financeira</h6>

                        <form method="POST" action="{{ route('payments.status', $payment) }}" id="status-form">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="action" id="action-input" value="">

                            <div class="mb-3" id="rejection-field" style="display:none">
                                <label class="form-label fw-semibold">Motivo da rejeição</label>
                                <textarea name="rejection_reason" rows="2"
                                          class="form-control @error('rejection_reason') is-invalid @enderror"
                                          placeholder="Informe o motivo..."></textarea>
                                @error('rejection_reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-success fw-semibold"
                                        onclick="submitAction('approve')">
                                    ✓ Aprovar
                                </button>
                                <button type="button" class="btn btn-outline-danger fw-semibold"
                                        onclick="toggleReject()">
                                    ✕ Rejeitar
                                </button>
                                <button type="submit" class="btn btn-danger fw-semibold d-none"
                                        id="btn-confirm-reject"
                                        onclick="document.getElementById('action-input').value='reject'">
                                    Confirmar rejeição
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
        <script>
            function submitAction(action) {
                document.getElementById('action-input').value = action;
                document.getElementById('status-form').submit();
            }

            function toggleReject() {
                const field = document.getElementById('rejection-field');
                const btn   = document.getElementById('btn-confirm-reject');
                const show  = field.style.display === 'none';
                field.style.display = show ? 'block' : 'none';
                btn.classList.toggle('d-none', !show);
            }
        </script>
    @endpush
@endsection
