<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment App — Acesso</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        :root {
            --brand:     #2563EB;
            --brand-dk:  #1D4ED8;
            --brand-lt:  #EFF6FF;
            --surface:   #FFFFFF;
            --muted:     #6B7280;
            --border:    #E5E7EB;
            --text:      #111827;
            --danger:    #DC2626;
            --success:   #16A34A;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #F3F4F6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .page-wrapper {
            width: 100%;
            max-width: 460px;
        }

        /* Brand header */
        .brand {
            text-align: center;
            margin-bottom: 2rem;
        }
        .brand-icon {
            width: 52px;
            height: 52px;
            background: var(--brand);
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.75rem;
        }
        .brand-icon svg { width: 28px; height: 28px; }
        .brand h1 {
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--text);
            letter-spacing: -0.02em;
        }
        .brand p {
            font-size: 0.875rem;
            color: var(--muted);
            margin-top: 0.2rem;
        }

        /* Card */
        .auth-card {
            background: var(--surface);
            border-radius: 16px;
            border: 1px solid var(--border);
            box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 16px rgba(0,0,0,.04);
            overflow: hidden;
        }

        /* Tabs */
        .tab-bar {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border-bottom: 1px solid var(--border);
            background: #F9FAFB;
        }
        .tab-btn {
            padding: 1rem;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--muted);
            background: none;
            border: none;
            cursor: pointer;
            transition: color .15s, background .15s;
            border-bottom: 2px solid transparent;
            margin-bottom: -1px;
        }
        .tab-btn:hover { color: var(--brand); background: var(--brand-lt); }
        .tab-btn.active {
            color: var(--brand);
            background: var(--surface);
            border-bottom-color: var(--brand);
        }

        /* Form panels */
        .tab-panel { display: none; padding: 1.75rem 2rem 2rem; }
        .tab-panel.active { display: block; }

        /* Form elements */
        .form-group { margin-bottom: 1.1rem; }
        .form-label {
            display: block;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 0.4rem;
        }
        .form-control {
            width: 100%;
            padding: 0.6rem 0.85rem;
            font-size: 0.9rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text);
            background: #fff;
            transition: border-color .15s, box-shadow .15s;
            outline: none;
        }
        .form-control:focus {
            border-color: var(--brand);
            box-shadow: 0 0 0 3px rgba(37,99,235,.12);
        }
        .form-control.is-invalid { border-color: var(--danger); }
        .form-control::placeholder { color: #9CA3AF; }

        select.form-control { appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%236B7280' d='M6 8L1 3h10z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 0.75rem center; padding-right: 2.2rem; }

        .field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }

        .error-msg {
            font-size: 0.775rem;
            color: var(--danger);
            margin-top: 0.3rem;
        }

        .alert-error {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            border-radius: 8px;
            padding: 0.7rem 0.9rem;
            font-size: 0.85rem;
            color: var(--danger);
            margin-bottom: 1.25rem;
            display: flex;
            gap: 0.5rem;
            align-items: flex-start;
        }
        .alert-success {
            background: #F0FDF4;
            border: 1px solid #BBF7D0;
            border-radius: 8px;
            padding: 0.7rem 0.9rem;
            font-size: 0.85rem;
            color: var(--success);
            margin-bottom: 1.25rem;
        }

        /* Submit button */
        .btn-submit {
            width: 100%;
            padding: 0.7rem 1rem;
            font-size: 0.9375rem;
            font-weight: 600;
            color: #fff;
            background: var(--brand);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background .15s, transform .1s;
            margin-top: 0.5rem;
        }
        .btn-submit:hover { background: var(--brand-dk); }
        .btn-submit:active { transform: scale(.99); }

        /* Password toggle */
        .input-wrapper { position: relative; }
        .input-wrapper .form-control { padding-right: 2.5rem; }
        .pw-toggle {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 0;
            color: var(--muted);
            line-height: 1;
        }
        .pw-toggle:hover { color: var(--brand); }

        /* Remember + hint row */
        .form-extras {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.1rem;
            font-size: 0.8125rem;
        }
        .check-label { display: flex; align-items: center; gap: 0.45rem; color: var(--muted); cursor: pointer; user-select: none; }
        .check-label input[type="checkbox"] { accent-color: var(--brand); width: 15px; height: 15px; }

        /* Role badge */
        .role-hint {
            font-size: 0.775rem;
            color: var(--muted);
            margin-top: 0.35rem;
        }

        /* Divider */
        .divider {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin: 1.25rem 0;
            font-size: 0.8rem;
            color: #9CA3AF;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        /* Quick-fill chips */
        .chips { display: flex; flex-wrap: wrap; gap: 0.4rem; }
        .chip {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.25rem 0.6rem;
            font-size: 0.775rem;
            border: 1px solid var(--border);
            border-radius: 20px;
            background: #F9FAFB;
            cursor: pointer;
            color: var(--text);
            transition: border-color .12s, background .12s;
        }
        .chip:hover { border-color: var(--brand); background: var(--brand-lt); color: var(--brand); }
        .chip .badge-role {
            font-size: 0.68rem;
            padding: 0.1rem 0.35rem;
            border-radius: 4px;
            font-weight: 600;
        }
        .badge-emp  { background: #E0E7FF; color: #3730A3; }
        .badge-fin  { background: #DCFCE7; color: #166534; }

        /* Password strength */
        .strength-bar {
            height: 3px;
            border-radius: 2px;
            background: var(--border);
            margin-top: 0.4rem;
            overflow: hidden;
        }
        .strength-fill {
            height: 100%;
            border-radius: 2px;
            width: 0%;
            transition: width .3s, background .3s;
        }
        .strength-text { font-size: 0.75rem; color: var(--muted); margin-top: 0.2rem; }

        /* Footer note */
        .card-footer-note {
            text-align: center;
            font-size: 0.8rem;
            color: var(--muted);
            padding: 1rem 2rem;
            border-top: 1px solid var(--border);
            background: #F9FAFB;
        }

        @media (max-width: 480px) {
            .tab-panel { padding: 1.5rem 1.25rem 1.75rem; }
            .field-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="page-wrapper">

    {{-- Brand --}}
    <div class="brand">
        <div class="brand-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="5" width="20" height="14" rx="3"/>
                <path d="M2 10h20"/>
                <path d="M6 15h4"/>
            </svg>
        </div>
        <h1>Payment App</h1>
        <p>Gestão de pagamentos em múltiplas moedas</p>
    </div>

    {{-- Card --}}
    <div class="auth-card">

        {{-- Tabs --}}
        <div class="tab-bar">
            <button class="tab-btn active" onclick="switchTab('login', this)">Entrar</button>
            <button class="tab-btn"        onclick="switchTab('register', this)">Criar conta</button>
        </div>

        {{-- ── LOGIN ── --}}
        <div id="tab-login" class="tab-panel active">

            @if(session('success'))
                <div class="alert-success">✓ {{ session('success') }}</div>
            @endif

            @if($errors->hasBag('login') && $errors->getBag('login')->any())
                <div class="alert-error">
                    <span>⚠</span>
                    <span>{{ $errors->getBag('login')->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}">
                @csrf

                <div class="form-group">
                    <label class="form-label" for="login_email">E-mail</label>
                    <input
                        type="email"
                        id="login_email"
                        name="email"
                        class="form-control @error('email', 'login') is-invalid @enderror"
                        value="{{ old('email') }}"
                        placeholder="seu@email.com"
                        required
                        autofocus
                    >
                    @error('email', 'login')
                    <p class="error-msg">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="login_password">Senha</label>
                    <div class="input-wrapper">
                        <input
                            type="password"
                            id="login_password"
                            name="password"
                            class="form-control"
                            placeholder="••••••••"
                            required
                        >
                        <button type="button" class="pw-toggle" onclick="togglePassword('login_password', this)" aria-label="Mostrar senha">
                            <svg id="eye-login" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <div class="form-extras">
                    <label class="check-label">
                        <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                        Lembrar-me
                    </label>
                </div>

                <button type="submit" class="btn-submit">Entrar</button>
            </form>

            <div class="divider">acesso rápido</div>

            <div class="chips">
                @foreach([
                    ['carlos@example.com',  'Carlos',  'BRL', 'emp'],
                    ['john@example.com',    'John',    'USD', 'emp'],
                    ['yuki@example.com',    'Yuki',    'JPY', 'emp'],
                    ['amara@example.com',   'Amara',   'NGN', 'emp'],
                    ['sophie@example.com',  'Sophie',  'GBP', 'emp'],
                    ['finance@example.com', 'Finance', 'EUR', 'fin'],
                ] as [$email, $name, $currency, $role])
                    <button
                        type="button"
                        class="chip"
                        onclick="quickFill('{{ $email }}')"
                        title="{{ $email }}"
                    >
                        {{ $name }}
                        <span class="badge-role badge-{{ $role }}">{{ $currency }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- ── REGISTER ── --}}
        <div id="tab-register" class="tab-panel">

            @if($errors->hasBag('register') && $errors->getBag('register')->any())
                <div class="alert-error">
                    <span>⚠</span>
                    <span>{{ $errors->getBag('register')->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('register.post') }}">
                @csrf

                <div class="form-group">
                    <label class="form-label" for="reg_name">Nome completo</label>
                    <input
                        type="text"
                        id="reg_name"
                        name="name"
                        class="form-control @error('name', 'register') is-invalid @enderror"
                        value="{{ old('name') }}"
                        placeholder="Seu nome"
                        required
                    >
                    @error('name', 'register')
                    <p class="error-msg">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="reg_email">E-mail</label>
                    <input
                        type="email"
                        id="reg_email"
                        name="email"
                        class="form-control @error('email', 'register') is-invalid @enderror"
                        value="{{ old('email') }}"
                        placeholder="seu@email.com"
                        required
                    >
                    @error('email', 'register')
                    <p class="error-msg">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field-row">
                    <div class="form-group">
                        <label class="form-label" for="reg_currency">Moeda</label>
                        <select id="reg_currency" name="currency" class="form-control @error('currency', 'register') is-invalid @enderror" required>
                            <option value="">Selecione</option>
                            @foreach([
                                'BRL' => 'BRL — Real',
                                'USD' => 'USD — Dólar',
                                'EUR' => 'EUR — Euro',
                                'GBP' => 'GBP — Libra',
                                'JPY' => 'JPY — Iene',
                                'NGN' => 'NGN — Naira',
                                'ARS' => 'ARS — Peso AR',
                                'MXN' => 'MXN — Peso MX',
                                'CLP' => 'CLP — Peso CL',
                                'CAD' => 'CAD — Dólar CA',
                            ] as $code => $label)
                                <option value="{{ $code }}" {{ old('currency') === $code ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('currency', 'register')
                        <p class="error-msg">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="reg_country">País</label>
                        <select id="reg_country" name="country" class="form-control @error('country', 'register') is-invalid @enderror">
                            <option value="">Selecione</option>
                            @foreach([
                                'BR' => 'Brasil',
                                'US' => 'Estados Unidos',
                                'DE' => 'Alemanha',
                                'GB' => 'Reino Unido',
                                'JP' => 'Japão',
                                'NG' => 'Nigéria',
                                'AR' => 'Argentina',
                                'MX' => 'México',
                                'CL' => 'Chile',
                                'CA' => 'Canadá',
                                'FR' => 'França',
                                'IT' => 'Itália',
                                'ES' => 'Espanha',
                                'PT' => 'Portugal',
                            ] as $code => $name)
                                <option value="{{ $code }}" {{ old('country') === $code ? 'selected' : '' }}>
                                    {{ $name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="reg_password">Senha</label>
                    <div class="input-wrapper">
                        <input
                            type="password"
                            id="reg_password"
                            name="password"
                            class="form-control @error('password', 'register') is-invalid @enderror"
                            placeholder="Mínimo 8 caracteres"
                            required
                            oninput="checkStrength(this.value)"
                        >
                        <button type="button" class="pw-toggle" onclick="togglePassword('reg_password', this)" aria-label="Mostrar senha">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <div class="strength-bar"><div class="strength-fill" id="strength-fill"></div></div>
                    <p class="strength-text" id="strength-text"></p>
                    @error('password', 'register')
                    <p class="error-msg">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="reg_password_confirmation">Confirmar senha</label>
                    <div class="input-wrapper">
                        <input
                            type="password"
                            id="reg_password_confirmation"
                            name="password_confirmation"
                            class="form-control"
                            placeholder="Repita a senha"
                            required
                        >
                        <button type="button" class="pw-toggle" onclick="togglePassword('reg_password_confirmation', this)" aria-label="Mostrar senha">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Criar conta</button>
            </form>
        </div>

        <div class="card-footer-note">
            Senha dos usuários de teste: <strong>password</strong>
        </div>
    </div>
</div>

<script>
    // ── Tab switching ──────────────────────────────
    function switchTab(tab, btn) {
        document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('tab-' + tab).classList.add('active');
        btn.classList.add('active');
    }

    // Open register tab if register errors exist
    @if($errors->hasBag('register') && $errors->getBag('register')->any())
    document.addEventListener('DOMContentLoaded', () => {
        switchTab('register', document.querySelectorAll('.tab-btn')[1]);
    });
    @endif

    // ── Quick fill ────────────────────────────────
    function quickFill(email) {
        document.getElementById('login_email').value    = email;
        document.getElementById('login_password').value = 'password';
    }

    // ── Password toggle ───────────────────────────
    function togglePassword(id, btn) {
        const input = document.getElementById(id);
        const isText = input.type === 'text';
        input.type = isText ? 'password' : 'text';
        btn.querySelector('svg').style.opacity = isText ? '1' : '0.5';
    }

    // ── Password strength ─────────────────────────
    function checkStrength(val) {
        const fill = document.getElementById('strength-fill');
        const text = document.getElementById('strength-text');
        let score = 0;
        if (val.length >= 8)                          score++;
        if (/[A-Z]/.test(val))                        score++;
        if (/[0-9]/.test(val))                        score++;
        if (/[^A-Za-z0-9]/.test(val))                 score++;

        const levels = [
            { w: '0%',   color: 'transparent', label: '' },
            { w: '25%',  color: '#EF4444',     label: 'Fraca' },
            { w: '50%',  color: '#F97316',     label: 'Razoável' },
            { w: '75%',  color: '#EAB308',     label: 'Boa' },
            { w: '100%', color: '#22C55E',     label: 'Forte' },
        ];

        const lvl = val.length === 0 ? levels[0] : levels[score] ?? levels[1];
        fill.style.width      = lvl.w;
        fill.style.background = lvl.color;
        text.textContent      = lvl.label;
        text.style.color      = lvl.color;
    }
</script>
</body>
</html>
