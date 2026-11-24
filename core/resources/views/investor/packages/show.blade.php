@extends('investor.layouts.base')
@include('investor.partials.ui')

@section('body')
@php
    $minAmount = (int) $package->min_amount;
    $maxAmount = $package->max_amount !== null ? (int) $package->max_amount : null;
    $oldAmount = old('amount');
    $startAmount = is_numeric($oldAmount) ? (int) $oldAmount : 0;
@endphp

<div class="inv-amount-screen">
    <header class="inv-amount-top">
        <a class="inv-amount-icon-btn" href="{{ route('investor.packages.index') }}" aria-label="@lang('Back')">
            <i class="las la-arrow-left"></i>
        </a>
        <div class="inv-amount-top__title">@lang('Enter Amount')</div>
        <a class="inv-amount-icon-btn" href="{{ route('investor.packages.index') }}" aria-label="@lang('Close')">
            <i class="las la-times"></i>
        </a>
    </header>

    <div class="inv-amount-to">
        <span>@lang('Package')</span>
        <strong>{{ $package->name }}</strong>
    </div>

    @if($errors->any())
        <div class="inv-alert inv-alert--err" style="margin: 0 20px 12px;">{{ $errors->first() }}</div>
    @endif

    <div class="inv-amount-display" aria-live="polite">
        <div class="inv-amount-display__value">
            <span class="inv-amount-display__currency">$</span><span id="invAmountWhole">0</span><span class="inv-amount-display__cents">.00</span>
        </div>
        <div class="inv-amount-display__sub">
            <span class="inv-amount-display__dot" aria-hidden="true"></span>
            <span id="invAmountSub">0</span> USD
        </div>
    </div>

    <div class="inv-amount-asset">
        <div class="inv-amount-asset__left">
            <span class="inv-amount-asset__badge">USD</span>
            <div>
                <strong>@lang('US Dollar')</strong>
                <small>
                    @lang('Min') ${{ number_format($minAmount) }}
                    @if($maxAmount)
                        · @lang('Max') ${{ number_format($maxAmount) }}
                    @endif
                    · ×$100
                </small>
            </div>
        </div>
        <button type="button" class="inv-amount-asset__max" id="invUseMin">@lang('Use Min')</button>
    </div>

    <form id="invAmountForm" class="inv-amount-form" method="POST" action="{{ route('investor.packages.invest', $package) }}">
        @csrf
        <input type="hidden" name="amount" id="invAmountInput" value="{{ $startAmount }}">

        <div class="inv-amount-provider">
            <label for="payment_provider">@lang('Pay with')</label>
            <select id="payment_provider" name="payment_provider" required>
                @if(investorTestPaymentsEnabled())
                    <option value="test" selected>@lang('Test pay (no real charge)')</option>
                @endif
                <option value="stripe">Stripe</option>
                <option value="paypal">PayPal</option>
            </select>
        </div>

        <div class="inv-keypad" role="group" aria-label="@lang('Amount keypad')">
            @foreach([1,2,3,4,5,6,7,8,9] as $digit)
                <button type="button" class="inv-keypad__key" data-key="{{ $digit }}">{{ $digit }}</button>
            @endforeach
            <button type="button" class="inv-keypad__key inv-keypad__key--muted" data-key="00">00</button>
            <button type="button" class="inv-keypad__key" data-key="0">0</button>
            <button type="button" class="inv-keypad__key inv-keypad__key--muted" data-key="back" aria-label="@lang('Delete')">
                <i class="las la-backspace"></i>
            </button>
        </div>

        <p class="inv-amount-hint" id="invAmountHint" hidden></p>

        <button type="submit" class="inv-amount-continue" id="invContinue" disabled>
            @lang('Continue')
        </button>
    </form>
</div>
@endsection

@push('style')
<style>
.inv-amount-screen {
    min-height: 100vh;
    max-width: 430px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    color: #f8fafc;
    background: #0b1220;
    font-family: Poppins, sans-serif;
}

.inv-amount-top {
    display: grid;
    grid-template-columns: 44px 1fr 44px;
    align-items: center;
    gap: 8px;
    padding: 14px 16px 8px;
}

.inv-amount-top__title {
    text-align: center;
    font-weight: 600;
    font-size: .98rem;
}

.inv-amount-icon-btn {
    display: inline-grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    color: #e2e8f0;
    text-decoration: none;
    background: rgba(255,255,255,.06);
}

.inv-amount-to {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 8px 16px 0;
    padding: 10px 14px;
    border-radius: 999px;
    background: #161f2e;
    font-size: .88rem;
}

.inv-amount-to span { color: #94a3b8; }
.inv-amount-to strong { color: #fff; font-weight: 600; }

.inv-amount-display {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 28px 16px 18px;
    text-align: center;
}

.inv-amount-display__value {
    font-size: clamp(2.6rem, 12vw, 3.6rem);
    font-weight: 700;
    letter-spacing: -.04em;
    line-height: 1;
}

.inv-amount-display__currency { margin-right: 2px; }

.inv-amount-display__cents {
    color: #64748b;
    font-weight: 600;
    pointer-events: none;
    user-select: none;
}

.inv-amount-display__sub {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 14px;
    color: #94a3b8;
    font-size: .95rem;
    font-weight: 500;
}

.inv-amount-display__dot {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: linear-gradient(135deg, #1268f3, #13c8d6);
    box-shadow: 0 0 0 3px rgba(18, 104, 243, .2);
}

.inv-amount-asset {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: 0 16px 10px;
    padding: 12px 14px;
    border-radius: 16px;
    background: #161f2e;
}

.inv-amount-asset__left {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.inv-amount-asset__badge {
    display: inline-grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #1268f3, #13c8d6);
    color: #fff;
    font-size: .68rem;
    font-weight: 700;
}

.inv-amount-asset__left strong {
    display: block;
    font-size: .92rem;
}

.inv-amount-asset__left small {
    display: block;
    color: #94a3b8;
    font-size: .75rem;
}

.inv-amount-asset__max {
    border: 0;
    background: transparent;
    color: #60a5fa;
    font-weight: 700;
    font-size: .88rem;
    cursor: pointer;
}

.inv-amount-form {
    padding: 0 16px 24px;
}

.inv-amount-provider {
    margin-bottom: 12px;
}

.inv-amount-provider label {
    display: block;
    margin-bottom: 6px;
    color: #94a3b8;
    font-size: .75rem;
    font-weight: 600;
    letter-spacing: .06em;
    text-transform: uppercase;
}

.inv-amount-provider select {
    width: 100%;
    min-height: 46px;
    padding: 0 12px;
    border: 1px solid rgba(148, 163, 184, .2);
    border-radius: 12px;
    background: #161f2e;
    color: #fff;
}

.inv-keypad {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px 4px;
    margin: 8px 0 10px;
}

.inv-keypad__key {
    min-height: 54px;
    border: 0;
    border-radius: 12px;
    background: transparent;
    color: #fff;
    font-size: 1.45rem;
    font-weight: 500;
    cursor: pointer;
}

.inv-keypad__key:active { background: rgba(255,255,255,.06); }
.inv-keypad__key--muted { color: #cbd5e1; font-size: 1.15rem; }

.inv-amount-hint {
    min-height: 18px;
    margin: 0 0 10px;
    color: #fbbf24;
    font-size: .82rem;
    text-align: center;
}

.inv-amount-continue {
    width: 100%;
    min-height: 54px;
    border: 0;
    border-radius: 16px;
    background: #1268f3;
    color: #fff;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 12px 28px rgba(18, 104, 243, .35);
}

.inv-amount-continue:disabled {
    background: #243044;
    color: #64748b;
    box-shadow: none;
    cursor: not-allowed;
}

@media (min-width: 480px) {
    .inv-amount-screen {
        margin: 24px auto;
        min-height: calc(100vh - 48px);
        border-radius: 24px;
        overflow: hidden;
        box-shadow: 0 30px 80px rgba(11, 32, 51, .35);
    }
    body.investor-body {
        background: #e8eef5;
    }
}
</style>
@endpush

@push('script')
<script>
(function () {
    const minAmount = {{ $minAmount }};
    const maxAmount = {!! $maxAmount === null ? 'null' : (int) $maxAmount !!};
    const wholeEl = document.getElementById('invAmountWhole');
    const subEl = document.getElementById('invAmountSub');
    const inputEl = document.getElementById('invAmountInput');
    const hintEl = document.getElementById('invAmountHint');
    const continueBtn = document.getElementById('invContinue');
    const form = document.getElementById('invAmountForm');

    let digits = '';

    function parseAmount() {
        return digits === '' ? 0 : parseInt(digits, 10);
    }

    function formatGrouped(n) {
        return n.toLocaleString('en-US');
    }

    function render() {
        const amount = parseAmount();
        wholeEl.textContent = formatGrouped(amount);
        subEl.textContent = formatGrouped(amount);
        inputEl.value = String(amount);

        let ok = amount > 0 && amount >= minAmount && amount % 100 === 0;
        if (maxAmount !== null && amount > maxAmount) ok = false;

        continueBtn.disabled = !ok;

        if (amount === 0) {
            hintEl.hidden = true;
            hintEl.textContent = '';
        } else if (maxAmount !== null && amount > maxAmount) {
            hintEl.hidden = false;
            hintEl.textContent = @json(__('Amount exceeds the package maximum.'));
        } else if (amount < minAmount) {
            hintEl.hidden = false;
            hintEl.textContent = @json(__('Minimum amount is $:min', ['min' => number_format($minAmount)]));
        } else if (amount % 100 !== 0) {
            hintEl.hidden = false;
            hintEl.textContent = @json(__('Amount must be a multiple of $100. Cents (.00) are fixed.'));
        } else {
            hintEl.hidden = true;
            hintEl.textContent = '';
        }
    }

    function appendDigits(chunk) {
        const next = (digits === '0' ? '' : digits) + String(chunk);
        if (next.length > 9) return;
        const value = parseInt(next, 10);
        if (maxAmount !== null && value > maxAmount) return;
        digits = String(value);
        render();
    }

    function backspace() {
        digits = digits.slice(0, -1);
        render();
    }

    function setAmount(value) {
        const n = Math.max(0, Math.floor(Number(value) || 0));
        digits = n === 0 ? '' : String(n);
        render();
    }

    document.querySelectorAll('.inv-keypad__key').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.getAttribute('data-key');
            if (key === 'back') backspace();
            else appendDigits(key);
        });
    });

    document.getElementById('invUseMin')?.addEventListener('click', () => setAmount(minAmount));

    form?.addEventListener('submit', (e) => {
        const amount = parseAmount();
        if (!(amount >= minAmount && amount % 100 === 0 && (maxAmount === null || amount <= maxAmount))) {
            e.preventDefault();
            render();
        }
    });

    setAmount({{ $startAmount }});
})();
</script>
@endpush
