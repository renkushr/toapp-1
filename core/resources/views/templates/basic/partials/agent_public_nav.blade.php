@php
    $isOpportunities = request()->routeIs('opportunities');
    $isApply = request()->routeIs('agent.apply*');
    $agentHome = route('toapp.agent.login');
    $navId = 'agentPublicNavMenu';
@endphp

@once
    @push('style')
    <style>
        .ap-nav {
            position: sticky;
            top: 12px;
            z-index: 40;
            margin: 12px auto 0;
            width: min(1120px, calc(100% - 2rem));
            border: 1px solid rgba(255,255,255,.7);
            border-radius: 22px;
            background: rgba(255, 255, 255, .92);
            box-shadow: 0 10px 28px rgba(15, 23, 42, .08);
            backdrop-filter: blur(14px);
        }
        .ap-nav__bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 12px 16px;
        }
        .ap-brand {
            display: inline-flex;
            align-items: center;
            gap: .75rem;
            text-decoration: none;
            color: #0b2033;
            font-weight: 700;
        }
        .ap-brand img { width: 36px; height: 36px; object-fit: contain; }
        .ap-nav__desktop {
            display: flex;
            align-items: center;
            gap: .55rem;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        .ap-nav__toggle {
            display: none;
            appearance: none;
            border: 1.5px solid rgba(18, 104, 243, .28);
            background: #fff;
            width: 42px;
            height: 42px;
            border-radius: 12px;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0;
        }
        .ap-nav__toggle-lines {
            display: flex;
            flex-direction: column;
            gap: 4px;
            width: 18px;
        }
        .ap-nav__toggle-lines span {
            display: block;
            height: 2px;
            width: 100%;
            border-radius: 2px;
            background: #1268f3;
        }
        .ap-nav__panel {
            display: none;
            border-top: 1px solid rgba(15, 23, 42, .06);
            padding: 10px 12px 14px;
        }
        .ap-nav__panel.is-open { display: grid; gap: 8px; }
        .ap-nav__panel .ap-btn { width: 100%; justify-content: center; }
        .ap-nav__panel-lang { display: flex; justify-content: flex-end; margin-bottom: 4px; }
        .ap-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 0 14px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            border: 1.5px solid transparent;
        }
        .ap-btn--ghost {
            border-color: rgba(18, 104, 243, .28);
            color: #07568f;
            background: #fff;
        }
        .ap-btn--ghost.is-active,
        .ap-btn--ghost:hover {
            background: #f5faff;
            color: #07568f;
            text-decoration: none;
        }
        .ap-btn--primary {
            background: linear-gradient(135deg, #13c8d6, #1268f3);
            color: #fff;
        }
        .ap-btn--primary:hover { color: #fff; text-decoration: none; }
        @media (max-width: 768px) {
            .ap-nav { width: calc(100% - 1rem); }
            .ap-nav__bar { padding: 10px 12px; }
            .ap-brand strong { font-size: 14px; }
            .ap-nav__desktop { display: none; }
            .ap-nav__toggle { display: inline-flex; }
        }
    </style>
    @endpush
@endonce

<nav class="ap-nav" aria-label="@lang('Agent opportunities')">
    <div class="ap-nav__bar">
        <a class="ap-brand" href="{{ $agentHome }}">
            <img src="{{ asset('assets/global/img/tologo.png') }}" alt="To-App">
            <strong>To-App Agent</strong>
        </a>

        <div class="ap-nav__desktop">
            @include('partials.language_switcher', ['variant' => 'compact'])
            <a class="ap-btn ap-btn--ghost {{ $isOpportunities ? 'is-active' : '' }}" href="{{ route('opportunities') }}">@lang('Opportunities')</a>
            <a class="ap-btn ap-btn--ghost" href="{{ $agentHome }}">@lang('Agent login')</a>
            <a class="ap-btn ap-btn--primary {{ $isApply ? 'is-active' : '' }}" href="{{ route('agent.apply') }}">@lang('Apply')</a>
        </div>

        <button
            type="button"
            class="ap-nav__toggle"
            aria-controls="{{ $navId }}"
            aria-expanded="false"
            aria-label="@lang('Open menu')"
            data-ap-nav-toggle
        >
            <span class="ap-nav__toggle-lines" aria-hidden="true"><span></span><span></span><span></span></span>
        </button>
    </div>

    <div class="ap-nav__panel" id="{{ $navId }}" hidden>
        <div class="ap-nav__panel-lang">
            @include('partials.language_switcher', ['variant' => 'compact'])
        </div>
        <a class="ap-btn ap-btn--ghost {{ $isOpportunities ? 'is-active' : '' }}" href="{{ route('opportunities') }}">@lang('Opportunities')</a>
        <a class="ap-btn ap-btn--ghost" href="{{ $agentHome }}">@lang('Agent login')</a>
        <a class="ap-btn ap-btn--primary {{ $isApply ? 'is-active' : '' }}" href="{{ route('agent.apply') }}">@lang('Apply')</a>
    </div>
</nav>

@once
    @push('script')
    <script>
    (function () {
        document.querySelectorAll('[data-ap-nav-toggle]').forEach(function (btn) {
            const panel = document.getElementById(btn.getAttribute('aria-controls'));
            if (!panel) return;
            btn.addEventListener('click', function () {
                const open = panel.classList.toggle('is-open');
                panel.hidden = !open;
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                btn.setAttribute('aria-label', open ? @json(__('Close menu')) : @json(__('Open menu')));
            });
        });
    })();
    </script>
    @endpush
@endonce
