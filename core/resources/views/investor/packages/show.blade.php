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
