@extends('layouts.app')
@section('title', 'Nova Solicitação')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="d-flex align-items-center gap-3 mb-4">
                <a href="/dashboard" class="btn btn-sm btn-outline-secondary">← Voltar</a>
                <h5 class="fw-bold mb-0">Nova Solicitação de Pagamento</h5>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('payments.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Valor</label>
                            <input type="number" name="amount_local" step="0.01" min="0.01"
                                   class="form-control @error('amount_local') is-invalid @enderror"
                                   value="{{ old('amount_local') }}" placeholder="Ex: 550.00" required>
                            @error('amount_local')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Moeda</label>
                            <select name="currency_local" class="form-select @error('currency_local') is-invalid @enderror" required>
                                <option value="">Selecione a moeda</option>
                                @foreach(['BRL'=>'BRL — Real','USD'=>'USD — Dólar','GBP'=>'GBP — Libra','JPY'=>'JPY — Iene','NGN'=>'NGN — Naira','EUR'=>'EUR — Euro'] as $code => $label)
                                    <option value="{{ $code }}" {{ old('currency_local') == $code ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('currency_local')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">
                                Descrição <span class="text-muted fw-normal">(opcional)</span>
                            </label>
                            <textarea name="description" rows="3"
                                      class="form-control @error('description') is-invalid @enderror"
                                      placeholder="Ex: Reembolso de viagem a São Paulo">{{ old('description') }}</textarea>
                            @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            Enviar solicitação
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
