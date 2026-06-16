@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0">Solicitações de Pagamento</h5>

        {{-- Filtro por status --}}
        <div class="d-flex gap-2">
            @foreach([''=>'Todas','pending'=>'Pendentes','approved'=>'Aprovadas','rejected'=>'Rejeitadas','expired'=>'Expiradas'] as $val => $label)
                <a href="{{ $val ? '?status='.$val : '/dashboard' }}"
                   class="btn btn-sm {{ request('status') == $val ? 'btn-primary' : 'btn-outline-secondary' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th>Solicitante</th>
                    <th>Valor Local</th>
                    <th>Valor EUR</th>
                    <th>Taxa</th>
                    <th>Status</th>
                    <th>Criado em</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($payments as $payment)
                    @php
                        $badges = ['pending'=>'warning','approved'=>'success','rejected'=>'danger','expired'=>'secondary'];
                        $labels = ['pending'=>'Pendente','approved'=>'Aprovada','rejected'=>'Rejeitada','expired'=>'Expirada'];
                    @endphp
                    <tr>
                        <td>{{ $payment->user->name }}</td>
                        <td class="fw-semibold">{{ number_format($payment->amount_local, 2) }} {{ $payment->currency_local }}</td>
                        <td>€ {{ number_format($payment->amount_eur, 2) }}</td>
                        <td class="text-muted small">{{ $payment->exchange_rate }}</td>
                        <td><span class="badge bg-{{ $badges[$payment->status] }}">{{ $labels[$payment->status] }}</span></td>
                        <td class="text-muted small">{{ $payment->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <a href="{{ route('payments.show', $payment) }}" class="btn btn-sm btn-outline-primary">Ver</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">Nenhuma solicitação encontrada.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3 d-flex justify-content-end">
        {{ $payments->withQueryString()->links() }}
    </div>
@endsection
