@extends($activeTemplate . 'layouts.frontend')

@section('content')
@php
    $rawLicenseNumbers = old('license_numbers', null);
    $rawLicenseExpiries = old('license_expiries', null);
    if ($rawLicenseNumbers === null) {
        $stored = $step1['license_number'] ?? '';
        $rawLicenseNumbers = is_array($stored)
            ? $stored
            : (strlen(trim((string) $stored)) ? preg_split('/\s*,\s*/', (string) $stored) : ['']);
    }
    if ($rawLicenseExpiries === null) {
        $storedExpiry = $step1['license_expiries'] ?? null;
        if (is_array($storedExpiry)) {
            $rawLicenseExpiries = $storedExpiry;
        } else {
            $singleExpiry = $step1['license_expiry'] ?? '';
            $rawLicenseExpiries = collect($rawLicenseNumbers)->map(fn () => $singleExpiry)->all();
        }
    }

    $licensePairs = collect($rawLicenseNumbers)
        ->values()
        ->map(function ($number, $index) use ($rawLicenseExpiries) {
            return [
                'number' => is_string($number) ? trim($number) : $number,
                'expiry' => $rawLicenseExpiries[$index] ?? '',
            ];
        })
        ->values();
    if ($licensePairs->isEmpty()) {
        $licensePairs = collect([['number' => '', 'expiry' => '']]);
    }

    $selectedStates = collect(old('license_states', $step1['license_states'] ?? [null]))->filter(fn ($v) => $v !== null && $v !== '')->values();
    if ($selectedStates->isEmpty()) {
        $selectedStates = collect([null]);
    }

    $selectedLanguages = collect(old('languages', $step1['languages'] ?? [null]))->filter(fn ($v) => $v !== null && $v !== '')->values();
    if ($selectedLanguages->isEmpty()) {
        $selectedLanguages = collect([null]);
    }
@endphp
<div class="to-home">
    @include($activeTemplate . 'partials.public_nav')

    <main class="container py-5" style="max-width: 820px;">
        <div class="mb-3 text-secondary">@lang('Step 1 of 2') · @lang('Profile & license')</div>
        <h1 class="mb-4" style="font-weight:800;letter-spacing:-.03em;">@lang('Agent application')</h1>

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('agent.apply.step1') }}" enctype="multipart/form-data" class="card border-0 shadow-sm" style="border-radius:18px;">
            @csrf
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">@lang('First name')</label>
                        <input type="text" name="first_name" class="form-control" value="{{ old('first_name', $step1['first_name'] ?? '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">@lang('Middle name')</label>
                        <input type="text" name="middle_name" class="form-control" value="{{ old('middle_name', $step1['middle_name'] ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">@lang('Last name')</label>
                        <input type="text" name="last_name" class="form-control" value="{{ old('last_name', $step1['last_name'] ?? '') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">@lang('Date of birth')</label>
                        <input type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth', $step1['date_of_birth'] ?? '') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">@lang('Phone number')</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $step1['phone'] ?? '') }}" required>
                    </div>

                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <label class="form-label mb-0">@lang('License number & expiry')</label>
                            <button type="button" class="ta-add-row" data-target="licensePairsList" aria-label="@lang('Add license')" title="@lang('Add')">+</button>
                        </div>
                        <div id="licensePairsList" class="ta-multi-list">
                            @foreach($licensePairs as $pair)
                                <div class="ta-multi-row ta-license-pair mb-2">
                                    <div class="row g-2 align-items-stretch">
                                        <div class="col-md-6">
                                            <input type="text" name="license_numbers[]" class="form-control" value="{{ $pair['number'] }}" placeholder="@lang('License number')" required>
                                        </div>
                                        <div class="col-md-5">
                                            <input type="date" name="license_expiries[]" class="form-control" value="{{ $pair['expiry'] }}" required>
                                        </div>
                                        <div class="col-md-1 d-flex">
                                            <button type="button" class="ta-remove-row ta-remove-row--block" aria-label="@lang('Remove')" title="@lang('Remove')">−</button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <label class="form-label mb-0">@lang('License state')</label>
                            <button type="button" class="ta-add-row" data-target="licenseStatesList" aria-label="@lang('Add license state')" title="@lang('Add')">+</button>
                        </div>
                        <div id="licenseStatesList" class="ta-multi-list">
                            @foreach($selectedStates as $stateId)
                                <div class="ta-multi-row input-group mb-2">
                                    <select name="license_states[]" class="form-select" required>
                                        <option value="">@lang('Select state')</option>
                                        @foreach($states as $state)
                                            <option value="{{ $state->id }}" @selected((string) $stateId === (string) $state->id)>
                                                {{ $state->code }} — {{ $state->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="button" class="ta-remove-row" aria-label="@lang('Remove')" title="@lang('Remove')">−</button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <label class="form-label mb-0">@lang('Available languages')</label>
                            <button type="button" class="ta-add-row" data-target="languagesList" aria-label="@lang('Add language')" title="@lang('Add')">+</button>
                        </div>
                        <div id="languagesList" class="ta-multi-list">
                            @foreach($selectedLanguages as $languageId)
                                <div class="ta-multi-row input-group mb-2">
                                    <select name="languages[]" class="form-select" required>
                                        <option value="">@lang('Select language')</option>
                                        @foreach($languages as $language)
                                            <option value="{{ $language->id }}" @selected((string) $languageId === (string) $language->id)>
                                                {{ $language->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="button" class="ta-remove-row" aria-label="@lang('Remove')" title="@lang('Remove')">−</button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">@lang('Address')</label>
                        <textarea name="address" class="form-control" rows="3" required>{{ old('address', $step1['address'] ?? '') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">@lang('Attach licenses')</label>
                        <div class="ta-file">
                            <input id="licenseFiles" type="file" name="licenses[]" class="ta-file__input" accept=".jpg,.jpeg,.png,.pdf,.webp" multiple required>
                            <label for="licenseFiles" class="ta-file__btn">
                                <span class="ta-file__icon" aria-hidden="true">↑</span>
                                <span>@lang('Choose files')</span>
                            </label>
                            <div id="licenseFilesMeta" class="ta-file__meta">@lang('No file chosen')</div>
                        </div>
                        <div class="form-hint text-secondary mt-2">@lang('PDF or image, up to 5 files, 10MB each.')</div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="{{ route('opportunities') }}" class="ta-form-btn ta-form-btn--ghost">@lang('Back')</a>
                    <button type="submit" class="ta-form-btn ta-form-btn--primary">@lang('Continue')</button>
                </div>
            </div>
        </form>
    </main>
</div>

<template id="licensePairRowTpl">
    <div class="ta-multi-row ta-license-pair mb-2">
        <div class="row g-2 align-items-stretch">
            <div class="col-md-6">
                <input type="text" name="license_numbers[]" class="form-control" placeholder="@lang('License number')" required>
            </div>
            <div class="col-md-5">
                <input type="date" name="license_expiries[]" class="form-control" required>
            </div>
            <div class="col-md-1 d-flex">
                <button type="button" class="ta-remove-row ta-remove-row--block" aria-label="@lang('Remove')" title="@lang('Remove')">−</button>
            </div>
        </div>
    </div>
</template>

<template id="licenseStateRowTpl">
    <div class="ta-multi-row input-group mb-2">
        <select name="license_states[]" class="form-select" required>
            <option value="">@lang('Select state')</option>
            @foreach($states as $state)
                <option value="{{ $state->id }}">{{ $state->code }} — {{ $state->name }}</option>
            @endforeach
        </select>
        <button type="button" class="ta-remove-row" aria-label="@lang('Remove')" title="@lang('Remove')">−</button>
    </div>
</template>

<template id="languageRowTpl">
    <div class="ta-multi-row input-group mb-2">
        <select name="languages[]" class="form-select" required>
            <option value="">@lang('Select language')</option>
            @foreach($languages as $language)
                <option value="{{ $language->id }}">{{ $language->name }}</option>
            @endforeach
        </select>
        <button type="button" class="ta-remove-row" aria-label="@lang('Remove')" title="@lang('Remove')">−</button>
    </div>
</template>
@endsection

@push('style')
<style>
    .ta-add-row,
    .ta-remove-row {
        appearance: none;
        -webkit-appearance: none;
        box-sizing: border-box;
        margin: 0;
        border: 0;
        cursor: pointer;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        font-family: inherit;
        font-weight: 700;
        line-height: 1;
        text-decoration: none;
        max-width: none;
        overflow: visible;
        background-image: none;
    }

    .ta-add-row {
        width: 26px !important;
        height: 26px !important;
        min-width: 26px;
        min-height: 26px;
        padding: 0 !important;
        border: 1px solid rgba(30, 132, 244, .28) !important;
        border-radius: 999px !important;
        background: rgba(30, 132, 244, .12) !important;
        color: #1e84f4 !important;
        font-size: .95rem !important;
        box-shadow: none;
    }

    .ta-add-row:hover {
        background: rgba(30, 132, 244, .2) !important;
        color: #0b6fd1 !important;
    }

    .ta-multi-row .ta-remove-row {
        width: 44px !important;
        min-width: 44px !important;
        height: auto !important;
        min-height: 42px;
        padding: 0 !important;
        border: 1.5px solid rgba(100, 116, 139, .35) !important;
        border-radius: 0 10px 10px 0 !important;
        background: #f8fafc !important;
        color: #475569 !important;
        font-size: 1.25rem !important;
        box-shadow: none;
    }

    .ta-multi-row .ta-remove-row--block {
        width: 100% !important;
        min-width: 0 !important;
        border-radius: 10px !important;
    }

    .ta-multi-row .ta-remove-row:hover {
        background: #eef2f7 !important;
        color: #0f172a !important;
    }

    .ta-multi-list .ta-multi-row:only-child .ta-remove-row {
        display: none !important;
    }

    .ta-license-pair {
        padding: 12px;
        border: 1px solid rgba(30, 132, 244, .12);
        border-radius: 14px;
        background: #f8fbff;
    }

    .ta-file {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
        padding: 14px;
        border: 1.5px dashed rgba(30, 132, 244, .35);
        border-radius: 16px;
        background: linear-gradient(180deg, #f7fbff, #eef6ff);
    }

    .ta-file__input {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
    }

    .ta-file__btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 44px;
        padding: 0 18px;
        border-radius: 12px;
        background: linear-gradient(135deg, #18abcf, #1e84f4);
        color: #fff;
        font-size: .95rem;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 12px 28px rgba(30, 132, 244, .22);
        transition: transform .15s ease, box-shadow .15s ease;
    }

    .ta-file__btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 16px 32px rgba(30, 132, 244, .28);
        color: #fff;
    }

    .ta-file__icon {
        display: inline-grid;
        place-items: center;
        width: 22px;
        height: 22px;
        border-radius: 999px;
        background: rgba(255, 255, 255, .22);
        font-size: .85rem;
        line-height: 1;
    }

    .ta-file__meta {
        color: #587089;
        font-size: .92rem;
        font-weight: 500;
    }

    .ta-form-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 48px;
        padding: 0 22px;
        border-radius: 14px;
        font-size: 15px;
        font-weight: 600;
        text-decoration: none;
        border: 0;
        cursor: pointer;
        transition: transform .15s ease, box-shadow .15s ease;
    }

    .ta-form-btn:hover {
        transform: translateY(-1px);
        text-decoration: none;
    }

    .ta-form-btn--primary {
        background: linear-gradient(135deg, #18abcf, #1e84f4);
        color: #fff;
        box-shadow: 0 14px 30px rgba(30, 132, 244, .24);
    }

    .ta-form-btn--ghost {
        border: 1.5px solid rgba(30, 132, 244, .35);
        background: #fff;
        color: #07568f;
        box-shadow: 0 8px 20px rgba(15, 58, 95, .06);
    }

    .ta-form-btn--ghost:hover {
        color: #07568f;
        background: #f5faff;
    }

    .to-home {
        overflow-x: clip;
    }

    @media (max-width: 768px) {
        .to-home main.container {
            padding-left: 12px !important;
            padding-right: 12px !important;
            padding-top: 1.5rem !important;
            padding-bottom: 2rem !important;
        }

        .to-home h1 {
            font-size: clamp(1.55rem, 7vw, 2rem) !important;
            margin-bottom: 1rem !important;
        }

        .to-home .card-body {
            padding: 1rem !important;
        }

        .ta-file {
            flex-direction: column;
            align-items: stretch;
        }

        .ta-file__btn {
            width: 100%;
            justify-content: center;
        }

        .ta-form-btn {
            width: 100%;
        }

        .to-home .d-flex.flex-wrap.gap-2.mt-4,
        .to-home .d-flex.flex-wrap.gap-2.mt-3 {
            flex-direction: column;
        }
    }

    @media (max-width: 575px) {
        .to-home .row.g-3 > [class*="col-"] {
            flex: 0 0 100%;
            max-width: 100%;
        }
    }
</style>
@endpush

@push('script')
<script>
(function () {
    const templates = {
        licensePairsList: document.getElementById('licensePairRowTpl'),
        licenseStatesList: document.getElementById('licenseStateRowTpl'),
        languagesList: document.getElementById('languageRowTpl'),
    };

    function refreshRemoveButtons(list) {
        const rows = list.querySelectorAll('.ta-multi-row');
        rows.forEach((row) => {
            const btn = row.querySelector('.ta-remove-row');
            if (!btn) return;
            btn.style.display = rows.length > 1 ? '' : 'none';
        });
    }

    document.querySelectorAll('.ta-add-row').forEach((btn) => {
        btn.addEventListener('click', () => {
            const listId = btn.getAttribute('data-target');
            const list = document.getElementById(listId);
            const tpl = templates[listId];
            if (!list || !tpl) return;
            list.appendChild(tpl.content.cloneNode(true));
            refreshRemoveButtons(list);
        });
    });

    document.querySelectorAll('.ta-multi-list').forEach((list) => {
        list.addEventListener('click', (event) => {
            const btn = event.target.closest('.ta-remove-row');
            if (!btn || !list.contains(btn)) return;
            const rows = list.querySelectorAll('.ta-multi-row');
            if (rows.length <= 1) return;
            btn.closest('.ta-multi-row')?.remove();
            refreshRemoveButtons(list);
        });
        refreshRemoveButtons(list);
    });

    const fileInput = document.getElementById('licenseFiles');
    const fileMeta = document.getElementById('licenseFilesMeta');
    if (fileInput && fileMeta) {
        fileInput.addEventListener('change', () => {
            const files = Array.from(fileInput.files || []);
            if (!files.length) {
                fileMeta.textContent = @json(__('No file chosen'));
                return;
            }
            if (files.length === 1) {
                fileMeta.textContent = files[0].name;
                return;
            }
            fileMeta.textContent = files.length + ' ' + @json(__('files selected'));
        });
    }
})();
</script>
@endpush
