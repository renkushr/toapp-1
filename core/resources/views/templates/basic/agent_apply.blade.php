@extends($activeTemplate . 'layouts.frontend')

@section('content')
@php
    $rawLicenseNumbers = old('license_numbers', ['']);
    $rawLicenseExpiries = old('license_expiries', ['']);
    $rawLicenseStates = old('license_states', [null]);
    $licenseGroups = collect($rawLicenseNumbers)
        ->values()
        ->map(function ($number, $index) use ($rawLicenseExpiries, $rawLicenseStates) {
            return [
                'number' => is_string($number) ? trim($number) : $number,
                'expiry' => $rawLicenseExpiries[$index] ?? '',
                'state' => $rawLicenseStates[$index] ?? null,
            ];
        })
        ->values();
    if ($licenseGroups->isEmpty()) {
        $licenseGroups = collect([['number' => '', 'expiry' => '', 'state' => null]]);
    }

    $selectedLanguages = collect(old('languages', [null]))->filter(fn ($v) => $v !== null && $v !== '')->values();
    if ($selectedLanguages->isEmpty()) {
        $selectedLanguages = collect([null]);
    }
@endphp
<div class="to-home">
    @include($activeTemplate . 'partials.agent_public_nav')

    <main class="container py-5" style="max-width: 820px;">
        <h1 class="mb-2" style="font-weight:800;letter-spacing:-.03em;">@lang('Agent application')</h1>
        <p class="text-secondary mb-4">@lang('Submit your profile and license details. No account password is required at this step.')</p>

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('agent.apply.store') }}" enctype="multipart/form-data" class="card border-0 shadow-sm" style="border-radius:18px;" id="agentApplyForm">
            @csrf
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">@lang('First name') <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" class="form-control" value="{{ old('first_name') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">@lang('Middle name') <span class="text-danger">*</span></label>
                        <input type="text" name="middle_name" class="form-control" value="{{ old('middle_name') }}" required>
                        <div class="form-hint text-secondary mt-1">@lang('If you do not have a middle name, enter N/A.')</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">@lang('Last name') <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" class="form-control" value="{{ old('last_name') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">@lang('Email') <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">@lang('Phone number') <span class="text-danger">*</span></label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">@lang('Date of birth') <span class="text-danger">*</span></label>
                        <input type="text" name="date_of_birth" class="form-control ta-datepicker" value="{{ old('date_of_birth') }}" placeholder="@lang('Select date')" autocomplete="off" required data-max-date="today" data-year-from="1940">
                    </div>
                    <div class="col-12">
                        <div class="ta-address">
                            <div class="ta-address__title">
                                <span class="ta-address__pin" aria-hidden="true">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="10" r="2.4" fill="currentColor"/></svg>
                                </span>
                                @lang('Residential Address')
                            </div>
                            <label class="form-label">@lang('Street Address') <span class="text-danger">*</span></label>
                            <input type="text" name="address_street" class="form-control mb-3" value="{{ old('address_street') }}" placeholder="@lang('Enter street address')" required maxlength="200">
                            <label class="form-label">@lang('Apartment, Suite, Unit (Optional)')</label>
                            <input type="text" name="address_unit" class="form-control mb-3" value="{{ old('address_unit') }}" placeholder="@lang('Apt, Suite, Unit, etc.')" maxlength="100">
                            <label class="form-label">@lang('City') <span class="text-danger">*</span></label>
                            <input type="text" name="address_city" class="form-control mb-3" value="{{ old('address_city') }}" placeholder="@lang('Enter city')" required maxlength="100">
                            <div class="row g-3">
                                <div class="col-md-7">
                                    <label class="form-label">@lang('State') <span class="text-danger">*</span></label>
                                    <select name="address_state_id" class="form-select" required>
                                        <option value="">@lang('Select state')</option>
                                        @foreach($states as $state)
                                            <option value="{{ $state->id }}" @selected((string) old('address_state_id') === (string) $state->id)>{{ $state->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label">@lang('ZIP Code') <span class="text-danger">*</span></label>
                                    <input type="text" name="address_zip" class="form-control" value="{{ old('address_zip') }}" placeholder="@lang('Enter ZIP code')" required inputmode="numeric" maxlength="10" autocomplete="postal-code">
                                </div>
                            </div>
                            <label class="form-label mt-3">@lang('Country') <span class="text-danger">*</span></label>
                            <select name="address_country" class="form-select" required>
                                <option value="USA" @selected(old('address_country', 'USA') === 'USA')>USA</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <label class="form-label mb-0">@lang('Available languages') <span class="text-danger">*</span></label>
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
                        <div class="ta-license-group">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                <div class="ta-license-group__title mb-0">@lang('License details')</div>
                                <button type="button" class="ta-add-row" data-target="licenseGroupsList" aria-label="@lang('Add license')" title="@lang('Add')">+</button>
                            </div>
                            <div id="licenseGroupsList" class="ta-multi-list" data-max-groups="5">
                                @foreach($licenseGroups as $index => $group)
                                    <div class="ta-multi-row ta-license-card mb-3" data-license-group>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <strong class="ta-license-card__label">@lang('License') <span class="ta-license-card__num">{{ $index + 1 }}</span></strong>
                                            <button type="button" class="ta-remove-row ta-remove-row--chip" aria-label="@lang('Remove')" title="@lang('Remove')">−</button>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-12">
                                                <label class="form-label ta-license-state-label"><span class="ta-license-state-label__text">{{ $index === 0 ? __('Primary state') : __('License state') }}</span> <span class="text-danger">*</span></label>
                                                <select name="license_states[]" class="form-select" required>
                                                    <option value="">@lang('Select state')</option>
                                                    @foreach($states as $state)
                                                        <option value="{{ $state->id }}" @selected((string) ($group['state'] ?? '') === (string) $state->id)>
                                                            {{ $state->code }} — {{ $state->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">@lang('License number') <span class="text-danger">*</span></label>
                                                <input type="text" name="license_numbers[]" class="form-control" value="{{ $group['number'] }}" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">@lang('Expiry date') <span class="text-danger">*</span></label>
                                                <input type="text" name="license_expiries[]" class="form-control ta-datepicker" value="{{ $group['expiry'] }}" placeholder="@lang('Select date')" autocomplete="off" required data-min-date="tomorrow" data-year-to="2045">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">@lang('Attach license') <span class="text-danger">*</span></label>
                                                <div class="ta-file">
                                                    <input type="file" name="licenses[{{ $index }}]" class="ta-file__input ta-license-file" accept=".jpg,.jpeg,.png,.pdf,.webp" required data-max-mb="10" id="licenseFile{{ $index }}">
                                                    <label for="licenseFile{{ $index }}" class="ta-file__btn">
                                                        <span class="ta-file__icon" aria-hidden="true">↑</span>
                                                        <span>@lang('Choose file')</span>
                                                    </label>
                                                    <div class="ta-file__meta">@lang('No file chosen')</div>
                                                </div>
                                                <div class="ta-file-warn" hidden role="alert"></div>
                                                <div class="form-hint text-secondary mt-2">@lang('PDF or image, 10MB max.')</div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="{{ route('opportunities') }}" class="ta-form-btn ta-form-btn--ghost">@lang('Back')</a>
                    <button type="submit" class="ta-form-btn ta-form-btn--primary">@lang('Submit application')</button>
                </div>
            </div>
        </form>
    </main>
</div>

<template id="licenseGroupRowTpl">
    <div class="ta-multi-row ta-license-card mb-3" data-license-group>
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong class="ta-license-card__label">@lang('License') <span class="ta-license-card__num">1</span></strong>
            <button type="button" class="ta-remove-row ta-remove-row--chip" aria-label="@lang('Remove')" title="@lang('Remove')">−</button>
        </div>
        <div class="row g-2">
            <div class="col-12">
                <label class="form-label ta-license-state-label"><span class="ta-license-state-label__text">@lang('License state')</span> <span class="text-danger">*</span></label>
                <select name="license_states[]" class="form-select" required>
                    <option value="">@lang('Select state')</option>
                    @foreach($states as $state)
                        <option value="{{ $state->id }}">{{ $state->code }} — {{ $state->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">@lang('License number') <span class="text-danger">*</span></label>
                <input type="text" name="license_numbers[]" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">@lang('Expiry date') <span class="text-danger">*</span></label>
                <input type="text" name="license_expiries[]" class="form-control ta-datepicker" placeholder="@lang('Select date')" autocomplete="off" required data-min-date="tomorrow" data-year-to="2045">
            </div>
            <div class="col-12">
                <label class="form-label">@lang('Attach license') <span class="text-danger">*</span></label>
                <div class="ta-file">
                    <input type="file" name="licenses[]" class="ta-file__input ta-license-file" accept=".jpg,.jpeg,.png,.pdf,.webp" required data-max-mb="10">
                    <label class="ta-file__btn">
                        <span class="ta-file__icon" aria-hidden="true">↑</span>
                        <span>@lang('Choose file')</span>
                    </label>
                    <div class="ta-file__meta">@lang('No file chosen')</div>
                </div>
                <div class="ta-file-warn" hidden role="alert"></div>
                <div class="form-hint text-secondary mt-2">@lang('PDF or image, 10MB max.')</div>
            </div>
        </div>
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

@push('style-lib')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
@endpush

@push('style')
<style>
    .ta-datepicker {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%231268f3' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='4' width='18' height='18' rx='2'/%3E%3Cline x1='16' y1='2' x2='16' y2='6'/%3E%3Cline x1='8' y1='2' x2='8' y2='6'/%3E%3Cline x1='3' y1='10' x2='21' y2='10'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        background-size: 18px;
        padding-right: 42px !important;
        cursor: pointer;
        border-radius: 12px !important;
        border: 1.5px solid rgba(30, 132, 244, .22) !important;
        min-height: 46px;
        box-shadow: 0 8px 18px rgba(15, 58, 95, .04);
    }

    .ta-datepicker:focus {
        border-color: #1e84f4 !important;
        box-shadow: 0 0 0 4px rgba(30, 132, 244, .12);
    }

    .flatpickr-calendar {
        border: 0 !important;
        border-radius: 18px !important;
        box-shadow: 0 22px 48px rgba(15, 23, 42, .18) !important;
        padding: 10px 10px 12px;
        font-family: inherit;
        width: 330px !important;
    }

    .flatpickr-months { padding: 4px 2px 8px; align-items: center; }

    .flatpickr-current-month {
        display: flex !important;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: auto !important;
        left: 10% !important;
        right: 10% !important;
        padding-top: 0 !important;
        font-weight: 700;
        font-size: 100% !important;
        height: auto !important;
    }

    .flatpickr-monthDropdown-months,
    .flatpickr-year-select {
        appearance: none;
        -webkit-appearance: none;
        border: 1.5px solid rgba(30, 132, 244, .28);
        border-radius: 10px;
        background: #f5faff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%231268f3' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 8px center;
        color: #0b2033;
        font-weight: 700;
        font-size: 14px;
        padding: 6px 28px 6px 10px;
        min-height: 36px;
        cursor: pointer;
        max-width: 120px;
    }

    .flatpickr-monthDropdown-months:focus,
    .flatpickr-year-select:focus {
        outline: 0;
        border-color: #1e84f4;
        box-shadow: 0 0 0 3px rgba(30, 132, 244, .14);
    }

    .flatpickr-current-month .numInputWrapper { display: none !important; }

    .flatpickr-day { border-radius: 12px !important; font-weight: 600; }
    .flatpickr-day.selected,
    .flatpickr-day.startRange,
    .flatpickr-day.endRange {
        background: linear-gradient(135deg, #18abcf, #1e84f4) !important;
        border-color: transparent !important;
    }
    .flatpickr-day.today { border-color: rgba(30, 132, 244, .45) !important; }
    .flatpickr-day:hover { background: rgba(30, 132, 244, .12) !important; }

    .ta-license-group {
        padding: 16px;
        border: 1px solid rgba(30, 132, 244, .14);
        border-radius: 16px;
        background: linear-gradient(180deg, #fbfdff, #f3f8ff);
    }

    .ta-license-group__title {
        font-size: 15px;
        font-weight: 800;
        letter-spacing: -.02em;
        color: #0b2033;
    }

    .ta-license-card {
        padding: 14px;
        border: 1px solid rgba(30, 132, 244, .14);
        border-radius: 14px;
        background: #fff;
    }

    .ta-license-card__label { font-size: 14px; color: #0b2033; }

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
    }

    .ta-multi-row .ta-remove-row--chip {
        width: 28px !important;
        min-width: 28px !important;
        height: 28px !important;
        min-height: 28px !important;
        border-radius: 999px !important;
        font-size: 1rem !important;
    }

    .ta-multi-row .ta-remove-row:hover {
        background: #eef2f7 !important;
        color: #0f172a !important;
    }

    .ta-multi-list .ta-multi-row:only-child .ta-remove-row {
        display: none !important;
    }

    .ta-file {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
        padding: 14px;
        border: 1.5px dashed rgba(30, 132, 244, .35);
        border-radius: 16px;
        background: #f8fbff;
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
    }

    .ta-file__btn:hover { color: #fff; }
    .ta-file__icon {
        display: inline-grid;
        place-items: center;
        width: 22px;
        height: 22px;
        border-radius: 999px;
        background: rgba(255, 255, 255, .22);
        font-size: .85rem;
    }
    .ta-file__meta { color: #587089; font-size: .92rem; font-weight: 500; }
    .ta-file.is-invalid {
        border-color: rgba(220, 53, 69, .55);
        background: #fff5f5;
    }
    .ta-file-warn {
        margin-top: 10px;
        padding: 12px 14px;
        border-radius: 12px;
        border: 1px solid rgba(220, 53, 69, .28);
        background: #fff5f5;
        color: #b42318;
        font-size: .92rem;
        font-weight: 600;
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
    }
    .ta-form-btn--ghost:hover { color: #07568f; background: #f5faff; text-decoration: none; }
    .ta-address {
        padding: 18px 18px 16px;
        border-radius: 18px;
        border: 1px solid #d7e8fb;
        background: linear-gradient(180deg, #f4f9ff 0%, #f8fbff 100%);
    }
    .ta-address__title {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 14px;
        color: #0b2a4a;
        font-size: 1.15rem;
        font-weight: 800;
    }
    .ta-address__pin {
        display: inline-grid;
        place-items: center;
        width: 28px;
        height: 28px;
        border-radius: 999px;
        background: #e7f2ff;
        color: #1d6fe8;
    }
    .ta-address .form-control[readonly] {
        background: #eef3f8;
        color: #64748b;
    }
    .to-home { overflow-x: clip; }

    @media (max-width: 768px) {
        .to-home main.container {
            padding-left: 12px !important;
            padding-right: 12px !important;
        }
        .ta-file { flex-direction: column; align-items: stretch; }
        .ta-file__btn { width: 100%; justify-content: center; }
        .ta-form-btn { width: 100%; }
        .to-home .d-flex.flex-wrap.gap-2.mt-4 { flex-direction: column; }
        .flatpickr-calendar { width: min(330px, calc(100vw - 24px)) !important; }
    }
</style>
@endpush

@push('script-lib')
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
@endpush

@push('script')
<script>
(function () {
    const templates = {
        licenseGroupsList: document.getElementById('licenseGroupRowTpl'),
        languagesList: document.getElementById('languageRowTpl'),
    };

    function yearBounds(el) {
        const now = new Date().getFullYear();
        const from = Number(el.dataset.yearFrom || 1940);
        const to = Number(el.dataset.yearTo || (now + 20));
        return { from: Math.min(from, to), to: Math.max(from, to) };
    }

    function attachYearDropdown(instance, fromYear, toYear) {
        const monthBox = instance.calendarContainer.querySelector('.flatpickr-current-month');
        if (!monthBox) return;

        let select = monthBox.querySelector('.flatpickr-year-select');
        if (!select) {
            select = document.createElement('select');
            select.className = 'flatpickr-year-select';
            select.setAttribute('aria-label', 'Year');
            for (let y = toYear; y >= fromYear; y -= 1) {
                const opt = document.createElement('option');
                opt.value = String(y);
                opt.textContent = String(y);
                select.appendChild(opt);
            }
            select.addEventListener('change', function () {
                instance.changeYear(Number(select.value));
            });
            monthBox.appendChild(select);
        }

        select.value = String(instance.currentYear);
        const wrap = monthBox.querySelector('.numInputWrapper');
        if (wrap) wrap.style.display = 'none';
        instance._taYearSelect = select;
    }

    function initDatepickers(scope) {
        if (typeof flatpickr !== 'function') return;
        (scope || document).querySelectorAll('.ta-datepicker').forEach((el) => {
            if (el._flatpickr) return;
            const bounds = yearBounds(el);
            const opts = {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'M j, Y',
                allowInput: false,
                disableMobile: true,
                monthSelectorType: 'dropdown',
                onReady: function (_d, _s, instance) {
                    attachYearDropdown(instance, bounds.from, bounds.to);
                },
                onOpen: function (_d, _s, instance) {
                    attachYearDropdown(instance, bounds.from, bounds.to);
                },
                onYearChange: function (_d, _s, instance) {
                    if (instance._taYearSelect) instance._taYearSelect.value = String(instance.currentYear);
                },
                onMonthChange: function (_d, _s, instance) {
                    if (instance._taYearSelect) instance._taYearSelect.value = String(instance.currentYear);
                },
            };
            if (el.dataset.maxDate === 'today') {
                opts.maxDate = 'today';
                opts.to = new Date().getFullYear();
            }
            if (el.dataset.minDate === 'tomorrow') opts.minDate = new Date().fp_incr(1);
            flatpickr(el, opts);
        });
    }

    function reindexLicenseGroups() {
        const list = document.getElementById('licenseGroupsList');
        if (!list) return;
        list.querySelectorAll('[data-license-group]').forEach((card, index) => {
            const num = card.querySelector('.ta-license-card__num');
            if (num) num.textContent = String(index + 1);
            const stateLabel = card.querySelector('.ta-license-state-label__text');
            if (stateLabel) stateLabel.textContent = index === 0 ? @json(__('Primary state')) : @json(__('License state'));
            const file = card.querySelector('.ta-license-file');
            const label = card.querySelector('.ta-file__btn');
            if (file) {
                const id = 'licenseFile' + index;
                file.name = 'licenses[' + index + ']';
                file.id = id;
                if (label) label.setAttribute('for', id);
            }
        });
    }

    function refreshRemoveButtons(list) {
        const rows = list.querySelectorAll('.ta-multi-row');
        rows.forEach((row) => {
            const btn = row.querySelector('.ta-remove-row');
            if (!btn) return;
            btn.style.display = rows.length > 1 ? '' : 'none';
        });
    }

    function bindLicenseFile(input) {
        const box = input.closest('.ta-file');
        const meta = box?.querySelector('.ta-file__meta');
        const warn = box?.parentElement?.querySelector('.ta-file-warn');
        const maxMb = Number(input.dataset.maxMb || 10);
        const maxBytes = maxMb * 1024 * 1024;

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) {
                if (meta) meta.textContent = @json(__('No file chosen'));
                box?.classList.remove('is-invalid');
                if (warn) { warn.hidden = true; warn.textContent = ''; }
                return;
            }
            if (file.size > maxBytes) {
                if (warn) {
                    warn.hidden = false;
                    warn.textContent = @json(__('Each file must be :maxMB or smaller.', ['maxMB' => '10MB']));
                }
                box?.classList.add('is-invalid');
                input.value = '';
                if (meta) meta.textContent = @json(__('No file chosen'));
                return;
            }
            box?.classList.remove('is-invalid');
            if (warn) { warn.hidden = true; warn.textContent = ''; }
            if (meta) meta.textContent = file.name;
        });
    }

    document.querySelectorAll('.ta-add-row').forEach((btn) => {
        btn.addEventListener('click', () => {
            const listId = btn.getAttribute('data-target');
            const list = document.getElementById(listId);
            const tpl = templates[listId];
            if (!list || !tpl) return;

            if (listId === 'licenseGroupsList') {
                const max = Number(list.dataset.maxGroups || 5);
                if (list.querySelectorAll('[data-license-group]').length >= max) {
                    alert(@json(__('You can add up to :max licenses.', ['max' => 5])));
                    return;
                }
            }

            const node = tpl.content.cloneNode(true);
            list.appendChild(node);
            if (listId === 'licenseGroupsList') {
                reindexLicenseGroups();
                const last = list.querySelector('[data-license-group]:last-child .ta-license-file');
                if (last) bindLicenseFile(last);
            }
            initDatepickers(list);
            refreshRemoveButtons(list);
        });
    });

    document.querySelectorAll('.ta-multi-list').forEach((list) => {
        list.addEventListener('click', (event) => {
            const btn = event.target.closest('.ta-remove-row');
            if (!btn || !list.contains(btn)) return;
            const rows = list.querySelectorAll('.ta-multi-row');
            if (rows.length <= 1) return;
            const row = btn.closest('.ta-multi-row');
            row?.querySelectorAll('.ta-datepicker').forEach((el) => el._flatpickr?.destroy());
            row?.remove();
            if (list.id === 'licenseGroupsList') reindexLicenseGroups();
            refreshRemoveButtons(list);
        });
        refreshRemoveButtons(list);
    });

    document.querySelectorAll('.ta-license-file').forEach(bindLicenseFile);

    const applyForm = document.getElementById('agentApplyForm');
    if (applyForm) {
        applyForm.addEventListener('submit', (event) => {
            const middle = applyForm.querySelector('[name="middle_name"]');
            if (middle && !String(middle.value || '').trim()) {
                middle.value = 'N/A';
            }

            let ok = true;
            applyForm.querySelectorAll('.ta-license-file').forEach((input) => {
                if (!input.files || !input.files.length) {
                    ok = false;
                    const box = input.closest('.ta-file');
                    const warn = box?.parentElement?.querySelector('.ta-file-warn');
                    box?.classList.add('is-invalid');
                    if (warn) {
                        warn.hidden = false;
                        warn.textContent = @json(__('Please attach a license file for each license group.'));
                    }
                }
            });
            if (!ok) {
                event.preventDefault();
                applyForm.querySelector('.ta-file.is-invalid')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }

    reindexLicenseGroups();
    initDatepickers(document);
})();
</script>
@endpush
