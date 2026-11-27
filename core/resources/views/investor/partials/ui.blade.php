@once
@push('style')
<style>
:root {
    --inv-ink: #0b2033;
    --inv-muted: #5f7388;
    --inv-soft: #f3f8fc;
    --inv-paper: #ffffff;
    --inv-yellow: #f8c030;
    --inv-yellow-deep: #e6ad12;
    --inv-blue: #0b8ad8;
    --inv-blue-deep: #0872b4;
    --inv-line: rgba(11, 138, 216, .14);
    --inv-shadow: 0 18px 50px rgba(11, 32, 51, .08);
    --inv-shadow-soft: 0 8px 24px rgba(11, 138, 216, .08);
    --inv-radius: 18px;
    --inv-pill: 999px;
    --inv-accent: var(--inv-blue);
}

* { box-sizing: border-box; }

body.investor-body {
    margin: 0;
    min-height: 100vh;
    color: var(--inv-ink);
    font-family: Manrope, sans-serif;
    background:
        radial-gradient(circle at 12% 0%, rgba(248, 192, 48, .18), transparent 28rem),
        radial-gradient(circle at 88% 8%, rgba(11, 138, 216, .12), transparent 26rem),
        var(--inv-soft);
    -webkit-font-smoothing: antialiased;
}

/* ——— Auth: Fastwork stacked invite card ——— */
.inv-auth {
    min-height: 100vh;
    min-height: 100dvh;
    display: flex;
    flex-direction: column;
    padding: 28px 20px 40px;
}

.inv-auth__top {
    display: flex;
    justify-content: center;
    margin-bottom: 28px;
}

.inv-auth__logo {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: var(--inv-ink);
}

.inv-auth__logo img {
    height: 28px;
    width: auto;
    display: block;
}

.inv-auth__logo span {
    font-size: .78rem;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--inv-blue);
}

.inv-auth__stage {
    position: relative;
    width: min(100%, 460px);
    margin: auto;
}

.inv-stack__sheet {
    position: absolute;
    inset: 18px 10px -14px;
    border-radius: var(--inv-radius);
    background: #fff;
    box-shadow: var(--inv-shadow-soft);
}

.inv-stack__sheet--2 { inset: 10px 6px -8px; transform: rotate(1.2deg); opacity: .95; }
.inv-stack__sheet--3 { inset: 20px 14px -16px; transform: rotate(-1.4deg); opacity: .7; }

.inv-stack__card {
    position: relative;
    z-index: 2;
    padding: 40px 32px 34px;
    border-radius: var(--inv-radius);
    background:
        linear-gradient(180deg, rgba(255,255,255,.92), #fff),
        repeating-linear-gradient(
            0deg,
            transparent,
            transparent 11px,
            rgba(17, 17, 17, .015) 11px,
            rgba(17, 17, 17, .015) 12px
        );
    box-shadow: var(--inv-shadow);
}

.inv-auth__kicker {
    display: inline-block;
    margin-bottom: 12px;
    padding: 4px 10px;
    border-radius: 6px;
    background: var(--inv-yellow);
    color: #1a1500;
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
}

.inv-stack__card h2 {
    margin: 0 0 10px;
    font-size: clamp(1.7rem, 4vw, 2.15rem);
    font-weight: 800;
    letter-spacing: -.04em;
    line-height: 1.15;
}

.inv-lead {
    margin: 0 0 26px;
    color: var(--inv-muted);
    font-size: .95rem;
    line-height: 1.55;
}

.inv-form label {
    display: block;
    margin-bottom: 8px;
    font-size: .82rem;
    font-weight: 600;
    color: #333;
}

.inv-form .inv-input {
    width: 100%;
    min-height: 52px;
    padding: 12px 16px;
    border: 1px solid var(--inv-line);
    border-radius: 14px;
    background: #fafafa;
    color: var(--inv-ink);
    font-size: 1rem;
    font-family: inherit;
    outline: none;
    transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
}

.inv-form .inv-input:focus {
    background: #fff;
    border-color: var(--inv-blue);
    box-shadow: 0 0 0 3px rgba(11, 138, 216, .16);
}

.inv-form .inv-field { margin-bottom: 16px; }

.inv-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 48px;
    padding: 0 22px;
    border: 0;
    border-radius: var(--inv-pill);
    font-family: inherit;
    font-weight: 700;
    font-size: .95rem;
    text-decoration: none;
    cursor: pointer;
    transition: transform .15s ease, background .15s ease, color .15s ease;
}

.inv-btn--primary {
    color: #fff;
    background: linear-gradient(135deg, var(--inv-blue), #00a0e0);
    box-shadow: 0 10px 24px rgba(11, 138, 216, .28);
}

.inv-btn--primary:hover {
    background: linear-gradient(135deg, var(--inv-blue-deep), var(--inv-blue));
    color: #fff;
    transform: translateY(-1px);
}

.inv-btn--ghost {
    color: var(--inv-blue-deep);
    background: rgba(11, 138, 216, .1);
}

.inv-btn--ghost:hover {
    background: rgba(11, 138, 216, .16);
    color: var(--inv-blue-deep);
}

.inv-btn--block { width: 100%; min-height: 54px; }

.inv-auth__links {
    margin-top: 22px;
    text-align: center;
    color: var(--inv-muted);
    font-size: .9rem;
}

.inv-auth__links a {
    color: var(--inv-blue-deep);
    font-weight: 700;
    text-decoration: none;
}

.inv-auth__links a:hover { text-decoration: underline; }

.inv-alert {
    margin-bottom: 16px;
    padding: 12px 14px;
    border-radius: 12px;
    font-size: .9rem;
}
.inv-alert--ok { background: #eaf8ef; color: #1b6b3a; }
.inv-alert--err { background: #fdeeee; color: #a32020; }
.inv-alert--warn { background: #fff4e8; color: #9a4d00; }

/* ——— App shell: Fastwork left rail ——— */
.inv-shell {
    min-height: 100vh;
    min-height: 100dvh;
    display: grid;
    grid-template-columns: 84px minmax(0, 1fr);
    background: #fff;
}

.inv-rail {
    position: sticky;
    top: 0;
    height: 100vh;
    height: 100dvh;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 18px;
    padding: 18px 10px;
    border-right: 1px solid var(--inv-line);
    background: #fff;
    z-index: 20;
}

.inv-rail__brand {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    border-radius: 14px;
    overflow: hidden;
}

.inv-rail__brand img {
    width: 40px;
    height: auto;
    object-fit: contain;
}

.inv-rail__nav {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    flex: 1;
    width: 100%;
}

.inv-rail__nav a {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    width: 100%;
    min-height: 64px;
    padding: 8px 4px;
    border-radius: 16px;
    color: #8f8f8f;
    text-decoration: none;
    font-size: .65rem;
    font-weight: 700;
    letter-spacing: .02em;
}

.inv-rail__nav a i {
    font-size: 1.35rem;
    line-height: 1;
}

.inv-rail__nav a.is-active,
.inv-rail__nav a:hover {
    color: var(--inv-blue-deep);
    background: rgba(11, 138, 216, .1);
}

.inv-rail__nav a.is-active {
    box-shadow: inset 0 0 0 1px rgba(11, 138, 216, .18);
}

.inv-rail__foot {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
}

.inv-rail__avatar {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--inv-yellow), #f06040 55%, var(--inv-blue));
    color: #fff;
    font-size: .72rem;
    font-weight: 800;
    text-shadow: 0 1px 2px rgba(0,0,0,.25);
}

.inv-rail__logout {
    width: 40px;
    height: 40px;
    border: 0;
    border-radius: 50%;
    background: #f3f3f3;
    color: #555;
    cursor: pointer;
}

.inv-rail__logout:hover { background: rgba(11, 138, 216, .1); color: var(--inv-blue-deep); }

.inv-workspace {
    min-width: 0;
    background:
        radial-gradient(circle at top right, rgba(248, 192, 48, .12), transparent 24rem),
        radial-gradient(circle at 10% 20%, rgba(11, 138, 216, .08), transparent 22rem),
        #fff;
}

.inv-main {
    width: min(980px, calc(100% - 48px));
    margin: 0 auto;
    padding: 40px 0 72px;
}

.inv-page-head {
    margin-bottom: 32px;
}

.inv-page-head__kicker {
    display: inline-block;
    margin: 0 0 12px;
    padding: 4px 10px;
    border-radius: 6px;
    background: var(--inv-yellow);
    color: #1a1500;
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .12em;
    text-transform: uppercase;
}

.inv-page-head h1 {
    margin: 0 0 10px;
    font-size: clamp(2rem, 4vw, 2.8rem);
    font-weight: 800;
    letter-spacing: -.045em;
    line-height: 1.08;
}

.inv-page-head p {
    margin: 0;
    max-width: 46ch;
    color: var(--inv-muted);
    font-size: 1.02rem;
    line-height: 1.55;
}

.inv-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 20px;
}

.inv-metrics {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 28px;
}

.inv-metric {
    padding: 22px 20px;
    border-radius: var(--inv-radius);
    background: #fff;
    box-shadow: var(--inv-shadow-soft);
    border: 1px solid var(--inv-line);
}

.inv-metric span {
    display: block;
    margin-bottom: 8px;
    color: var(--inv-muted);
    font-size: .75rem;
    font-weight: 700;
    letter-spacing: .06em;
    text-transform: uppercase;
}

.inv-metric strong {
    font-size: 1.7rem;
    font-weight: 800;
    letter-spacing: -.03em;
}

.inv-panel {
    border-radius: var(--inv-radius);
    background: #fff;
    border: 1px solid var(--inv-line);
    box-shadow: var(--inv-shadow-soft);
    overflow: hidden;
}

.inv-panel__head {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 12px;
    padding: 20px 22px;
    border-bottom: 1px solid var(--inv-line);
}

.inv-panel__head h2 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 800;
    letter-spacing: -.02em;
}

.inv-panel__head p {
    margin: 4px 0 0;
    color: var(--inv-muted);
    font-size: .88rem;
}

.inv-table {
    width: 100%;
    margin: 0;
    border-collapse: collapse;
}

.inv-table th,
.inv-table td {
    padding: 14px 22px;
    border-bottom: 1px solid rgba(17, 17, 17, .05);
    text-align: left;
    vertical-align: middle;
    font-size: .92rem;
}

.inv-table th {
    color: var(--inv-muted);
    font-size: .7rem;
    font-weight: 700;
    letter-spacing: .1em;
    text-transform: uppercase;
    background: #fafafa;
}

.inv-table tr:last-child td { border-bottom: 0; }

.inv-badge {
    display: inline-flex;
    align-items: center;
    min-height: 26px;
    padding: 0 10px;
    border-radius: 8px;
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
}
.inv-badge--ok { background: #eaf8ef; color: #1b6b3a; }
.inv-badge--info { background: rgba(11, 138, 216, .12); color: var(--inv-blue-deep); }
.inv-badge--warn { background: #fff4e8; color: #9a4d00; }
.inv-badge--err { background: #fdeeee; color: #a32020; }

.inv-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
}

.inv-filters a {
    min-height: 36px;
    padding: 0 14px;
    border-radius: var(--inv-pill);
    color: #666;
    font-size: .82rem;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    background: #f0f0f0;
}

.inv-filters a.is-active {
    color: #fff;
    background: var(--inv-blue);
}

.inv-package-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 14px;
}

.inv-package {
    display: flex;
    flex-direction: column;
    gap: 18px;
    padding: 24px;
    border-radius: var(--inv-radius);
    background: #fff;
    border: 1px solid var(--inv-line);
    box-shadow: var(--inv-shadow-soft);
}

.inv-package h3 {
    margin: 0 0 8px;
    font-size: 1.25rem;
    font-weight: 800;
    letter-spacing: -.03em;
}

.inv-package p {
    margin: 0;
    color: var(--inv-muted);
    font-size: .95rem;
    line-height: 1.55;
}

.inv-package__meta {
    margin-top: 14px;
    color: var(--inv-blue-deep);
    font-size: .88rem;
    font-weight: 700;
}

.inv-package .inv-btn { align-self: flex-start; }

.inv-empty {
    padding: 42px 18px;
    text-align: center;
    color: var(--inv-muted);
}

.inv-form-card {
    max-width: 520px;
    padding: 24px;
    border-radius: var(--inv-radius);
    background: #fff;
    border: 1px solid var(--inv-line);
    box-shadow: var(--inv-shadow-soft);
}

/* Amount screen — light Fastwork variant */
.inv-amount-screen {
    min-height: 100vh;
    min-height: 100dvh;
    max-width: 460px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    color: var(--inv-ink);
    background: var(--inv-soft);
    font-family: Manrope, sans-serif;
}

.inv-amount-top {
    display: grid;
    grid-template-columns: 44px 1fr 44px;
    align-items: center;
    gap: 8px;
    padding: 18px 16px 8px;
}

.inv-amount-top__title {
    text-align: center;
    font-weight: 700;
    font-size: .98rem;
}

.inv-amount-icon-btn {
    display: inline-grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    color: var(--inv-blue-deep);
    text-decoration: none;
    background: #fff;
    box-shadow: var(--inv-shadow-soft);
}

.inv-amount-to {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 8px 16px 0;
    padding: 12px 16px;
    border-radius: var(--inv-pill);
    background: #fff;
    border: 1px solid var(--inv-line);
    font-size: .88rem;
}

.inv-amount-to span { color: var(--inv-muted); }
.inv-amount-to strong { color: var(--inv-ink); font-weight: 700; }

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
    font-size: clamp(2.8rem, 12vw, 3.8rem);
    font-weight: 800;
    letter-spacing: -.05em;
    line-height: 1;
}

.inv-amount-display__cents {
    color: #bbb;
    font-weight: 700;
    pointer-events: none;
    user-select: none;
}

.inv-amount-display__sub {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 14px;
    color: var(--inv-muted);
    font-size: .95rem;
    font-weight: 600;
}

.inv-amount-display__dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--inv-yellow), var(--inv-blue));
}

.inv-amount-asset {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: 0 16px 10px;
    padding: 14px 16px;
    border-radius: 16px;
    background: #fff;
    border: 1px solid var(--inv-line);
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
    background: linear-gradient(135deg, var(--inv-blue), #00a0e0);
    color: #fff;
    font-size: .68rem;
    font-weight: 800;
}

.inv-amount-asset__left strong {
    display: block;
    font-size: .92rem;
}

.inv-amount-asset__left small {
    display: block;
    color: var(--inv-muted);
    font-size: .75rem;
}

.inv-amount-asset__max {
    border: 0;
    background: transparent;
    color: var(--inv-blue-deep);
    font-weight: 800;
    font-size: .88rem;
    cursor: pointer;
    font-family: inherit;
}

.inv-amount-form { padding: 0 16px 28px; }

.inv-amount-provider { margin-bottom: 12px; }

.inv-amount-provider label {
    display: block;
    margin-bottom: 6px;
    color: var(--inv-muted);
    font-size: .75rem;
    font-weight: 700;
    letter-spacing: .06em;
    text-transform: uppercase;
}

.inv-amount-provider select {
    width: 100%;
    min-height: 48px;
    padding: 0 14px;
    border: 1px solid var(--inv-line);
    border-radius: 14px;
    background: #fff;
    color: var(--inv-ink);
    font-family: inherit;
}

.inv-keypad {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
    margin: 10px 0 14px;
}

.inv-keypad__key {
    min-height: 56px;
    border: 0;
    border-radius: 16px;
    background: #fff;
    color: var(--inv-ink);
    font-size: 1.25rem;
    font-weight: 700;
    font-family: inherit;
    box-shadow: var(--inv-shadow-soft);
    cursor: pointer;
}

.inv-keypad__key--muted { color: #777; }

.inv-amount-hint {
    margin: 0 0 10px;
    color: #a32020;
    font-size: .85rem;
    text-align: center;
}

.inv-amount-continue {
    width: 100%;
    min-height: 54px;
    border: 0;
    border-radius: var(--inv-pill);
    background: linear-gradient(135deg, var(--inv-blue), #00a0e0);
    color: #fff;
    font-size: 1rem;
    font-weight: 800;
    font-family: inherit;
    cursor: pointer;
    box-shadow: 0 10px 24px rgba(11, 138, 216, .28);
}

.inv-amount-continue:disabled {
    opacity: .35;
    cursor: not-allowed;
}

@media (max-width: 860px) {
    .inv-shell {
        grid-template-columns: 1fr;
        grid-template-rows: 1fr auto;
    }

    .inv-rail {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        top: auto;
        height: auto;
        flex-direction: row;
        justify-content: space-around;
        padding: 8px 12px calc(8px + env(safe-area-inset-bottom));
        border-right: 0;
        border-top: 1px solid var(--inv-line);
        gap: 0;
    }

    .inv-rail__brand,
    .inv-rail__foot { display: none; }

    .inv-rail__nav {
        flex-direction: row;
        justify-content: space-around;
        flex: 1;
    }

    .inv-rail__nav a {
        min-height: 56px;
        width: auto;
        padding: 6px 12px;
    }

    .inv-workspace { padding-bottom: 84px; }
    .inv-main { width: min(100% - 28px, 980px); padding-top: 28px; }
    .inv-metrics { grid-template-columns: 1fr 1fr; }
    .inv-table th:nth-child(n+4),
    .inv-table td:nth-child(n+4) { display: none; }
    .inv-stack__card { padding: 32px 22px 28px; }
}

@media (max-width: 560px) {
    .inv-metrics { grid-template-columns: 1fr; }
}
</style>
@endpush
@endonce
