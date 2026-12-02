@extends($activeTemplate . 'layouts.frontend')

@push('style-lib')
    <link rel="shortcut icon" href="{{ asset('assets/images/logo_icon/favicon.png') }}" type="image/png">
    <link rel="icon" href="{{ asset('assets/images/logo_icon/favicon.png') }}" type="image/png">
@endpush

@push('style')
<style>
    :root {
        --to-ink: #10243f;
        --to-muted: #6a7890;
        --to-blue: #1e84f4;
        --to-cyan: #18abcf;
        --to-orange: #ffb832;
        --to-shell: #f3f7fb;
    }

    body {
        background: var(--to-shell) !important;
    }

    .page-boxed { background: transparent !important; }

    .to-opp-page {
        overflow-x: clip;
        color: var(--to-ink);
        font-family: Poppins, sans-serif;
    }

    .to-opp-hero {
        position: relative;
        min-height: min(84vh, 720px);
        display: grid;
        align-items: center;
        padding: 5.5rem 0 4rem;
        isolation: isolate;
        overflow: hidden;
        background: #dceef8;
    }

    .to-opp-hero::before {
        content: "";
        position: absolute;
        inset: 0;
        z-index: -2;
        background:
            url("{{ asset('assets/images/landing/opportunities-hero.jpg') }}") center right / cover no-repeat;
    }

    .to-opp-hero::after {
        content: "";
        position: absolute;
        inset: 0;
        z-index: -1;
        pointer-events: none;
        background:
            linear-gradient(
                90deg,
                rgba(243, 247, 251, .96) 0%,
                rgba(243, 247, 251, .78) 26%,
                rgba(243, 247, 251, .2) 48%,
                transparent 64%
            ),
            linear-gradient(
                180deg,
                transparent 72%,
                rgba(199, 210, 254, .45) 90%,
                #c7d2fe 100%
            );
    }

    .to-opp-shell {
        width: min(1120px, calc(100% - 32px));
        margin: 0 auto;
    }

    .to-opp-hero__copy {
        max-width: 560px;
        animation: toOppRise .7s ease both;
    }

    @keyframes toOppRise {
        from { opacity: 0; transform: translateY(18px); }
        to { opacity: 1; transform: none; }
    }

    .to-opp-hero__eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 18px;
        padding: 10px 14px;
        border: 1px solid rgba(24, 171, 207, .22);
        border-radius: 999px;
        background: rgba(255, 255, 255, .82);
        color: #24627e;
        font-size: 13px;
        font-weight: 600;
        box-shadow: 0 12px 36px rgba(24, 171, 207, .1);
    }

    .to-opp-hero h1 {
        margin: 0;
        color: var(--to-ink);
        font-size: clamp(34px, 5.6vw, 58px);
        font-weight: 700;
        letter-spacing: -.03em;
        line-height: 1.12;
    }

    .to-opp-hero p {
        margin: 18px 0 0;
        max-width: 34rem;
        color: var(--to-muted);
        font-size: clamp(16px, 2vw, 18px);
        line-height: 1.7;
    }

    .to-opp-hero__actions {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 28px;
    }

    .to-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 54px;
        padding: 0 26px;
        border-radius: 18px;
        font-size: 16px;
        font-weight: 600;
        text-decoration: none;
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .to-btn:hover {
        transform: translateY(-2px);
        text-decoration: none;
    }

    .to-btn--primary {
        border: 0;
        background: linear-gradient(135deg, var(--to-cyan), var(--to-blue));
        color: #fff;
        box-shadow: 0 18px 40px rgba(30, 132, 244, .26);
    }

    .to-btn--ghost {
        border: 1px solid rgba(30, 132, 244, .28);
        background: rgba(255, 255, 255, .86);
        color: #07568f;
        box-shadow: 0 14px 34px rgba(15, 58, 95, .08);
    }

    .to-opp-section {
        position: relative;
        padding: 4.5rem 0 5rem;
        overflow: hidden;
        background:
            radial-gradient(circle at 12% 18%, rgba(196, 181, 253, .55), transparent 42%),
            radial-gradient(circle at 88% 22%, rgba(59, 130, 246, .55), transparent 40%),
            linear-gradient(135deg, #c7d2fe 0%, #60a5fa 42%, #2563eb 100%);
    }

    .to-opp-section__title {
        margin: 0 0 2rem;
        color: #fff;
        text-align: center;
        font-size: clamp(1.6rem, 3.5vw, 2.35rem);
        font-weight: 700;
        letter-spacing: -.03em;
        line-height: 1.2;
        text-shadow: 0 10px 30px rgba(15, 58, 95, .18);
    }

    .to-opp-steps {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
    }

    .to-opp-step {
        padding: 1.5rem 1.15rem;
        border-radius: 22px;
        background: #fff;
        box-shadow: 0 18px 40px rgba(15, 58, 95, .14);
        text-align: center;
    }

    .to-opp-step__label {
        margin: 0 0 .55rem;
        color: #0f172a;
        font-size: .82rem;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
    }

    .to-opp-step__text {
        margin: 0;
        color: #64748b;
        font-size: .95rem;
        line-height: 1.55;
    }

    @media (max-width: 980px) {
        .to-opp-steps {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 560px) {
        .to-opp-steps {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 900px) {
        .to-opp-hero {
            min-height: auto;
            padding: 5.5rem 0 2.5rem;
            align-items: end;
        }

        .to-opp-shell {
            width: min(1120px, calc(100% - 24px));
        }

        .to-opp-hero__copy {
            max-width: none;
        }

        .to-opp-hero::before {
            background-position: 68% center;
        }

        .to-opp-hero::after {
            background:
                linear-gradient(
                    180deg,
                    rgba(243, 247, 251, .2) 0%,
                    rgba(243, 247, 251, .78) 46%,
                    rgba(199, 210, 254, .92) 78%,
                    #c7d2fe 100%
                );
        }

        .to-opp-hero__actions {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .to-opp-hero__actions .to-btn {
            width: 100%;
        }

        .to-opp-section {
            padding: 3rem 0 3.5rem;
        }
    }

    @media (max-width: 640px) {
        .to-opp-hero {
            padding: 4.75rem 0 2rem;
        }

        .to-opp-hero h1 {
            font-size: clamp(28px, 8vw, 40px);
        }

        .to-opp-hero p {
            font-size: 15px;
            line-height: 1.6;
        }

        .to-opp-hero::before {
            background-position: 72% center;
        }

        .to-btn {
            min-height: 48px;
            padding: 0 18px;
            font-size: 15px;
            border-radius: 14px;
        }

        .to-opp-section__title {
            margin-bottom: 1.25rem;
            font-size: clamp(1.35rem, 6vw, 1.75rem);
        }

        .to-opp-step {
            padding: 1.2rem 1rem;
            border-radius: 18px;
        }
    }
</style>
@endpush

@section('content')
<div class="to-opp-page">
    @include($activeTemplate . 'partials.agent_public_nav')

    <header class="to-opp-hero">
        <div class="to-opp-shell">
            @if(session('status'))
                <div class="alert alert-success mb-3">{{ session('status') }}</div>
            @endif

            <div class="to-opp-hero__copy">
                <div class="to-opp-hero__eyebrow">To-App <strong>@lang('Opportunities')</strong></div>
                <h1>@lang('Become a To-App Agent')</h1>
                <p>@lang('Join our network of licensed insurance agents and take the next step in your career. Apply online, complete your interview, and get started once approved.')</p>
                <div class="to-opp-hero__actions">
                    <a href="{{ route('agent.apply') }}" class="to-btn to-btn--primary">@lang('Start Your Journey')</a>
                    <a href="{{ route('toapp.agent.login') }}" class="to-btn to-btn--ghost">@lang('Agent login')</a>
                </div>
            </div>
        </div>
    </header>

    <section class="to-opp-section">
        <div class="to-opp-shell">
            <h2 class="to-opp-section__title">@lang('How it works')</h2>
            <div class="to-opp-steps">
                <article class="to-opp-step">
                    <p class="to-opp-step__label">@lang('Step 1')</p>
                    <p class="to-opp-step__text">@lang('Submit your profile, license details, and documents')</p>
                </article>
                <article class="to-opp-step">
                    <p class="to-opp-step__label">@lang('Step 2')</p>
                    <p class="to-opp-step__text">@lang('Our team confirms your information')</p>
                </article>
                <article class="to-opp-step">
                    <p class="to-opp-step__label">@lang('Step 3')</p>
                    <p class="to-opp-step__text">@lang('Schedule and confirm your interview')</p>
                </article>
                <article class="to-opp-step">
                    <p class="to-opp-step__label">@lang('Step 4')</p>
                    <p class="to-opp-step__text">@lang('Join the Agent portal after approval')</p>
                </article>
            </div>
        </div>
    </section>
</div>
@endsection
