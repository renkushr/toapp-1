@once
@push('style')
<style>
:root {
    --inv-ink: #0b2033;
    --inv-muted: #5b6b7f;
    --inv-blue: #1268f3;
    --inv-cyan: #13c8d6;
    --inv-line: rgba(18, 104, 243, .14);
    --inv-paper: #ffffff;
    --inv-soft: #f3f8fc;
    --inv-radius: 12px;
}

body.investor-body {
    margin: 0;
    min-height: 100vh;
    color: var(--inv-ink);
    font-family: Poppins, sans-serif;
    background:
        linear-gradient(180deg, #f4f9fd 0%, #eef5fb 48%, #f7fbff 100%);
}

/* ——— Auth: split panel (not centered mobile card like user login) ——— */
.inv-auth {
    min-height: 100vh;
    min-height: 100dvh;
    display: grid;
    grid-template-columns: minmax(300px, .88fr) minmax(0, 1.12fr);
}

.inv-auth__brand {
    position: relative;
    overflow: hidden;
    min-height: 100vh;
    min-height: 100dvh;
    padding: 0;
    background: #fff;
    border-right: 1px solid var(--inv-line);
}

.inv-auth__visual {
    display: block;
    width: 100%;
    height: 100%;
    min-height: 100vh;
    min-height: 100dvh;
    text-decoration: none;
}

.inv-auth__visual img {
    display: block;
    width: 100%;
    height: 100%;
    min-height: 100vh;
    min-height: 100dvh;
    object-fit: cover;
    object-position: center top;
    user-select: none;
}

.inv-mark {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 28px;
    color: inherit;
    text-decoration: none;
}

.inv-mark--compact {
    margin: 0;
    color: var(--inv-ink);
}

.inv-mark__logo {
    display: block;
    width: auto;
    height: 40px;
    object-fit: contain;
}

.inv-mark--compact .inv-mark__logo {
    height: 34px;
}

.inv-mark__text {
    display: flex;
    flex-direction: column;
    line-height: 1.15;
}

.inv-mark__text strong { font-size: 1.05rem; font-weight: 700; color: var(--inv-ink); }
.inv-mark__text span { font-size: .78rem; color: var(--inv-muted); letter-spacing: .04em; }

.inv-auth__brand h1 {
    margin: 0 0 14px;
    font-size: clamp(1.8rem, 3vw, 2.4rem);
    font-weight: 700;
    letter-spacing: -.03em;
    line-height: 1.15;
    color: var(--inv-ink);
}

.inv-auth__brand p {
    margin: 0;
    max-width: 34ch;
    color: var(--inv-muted);
    font-size: .98rem;
    line-height: 1.6;
}

.inv-auth__panel {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 36px 24px;
    background: var(--inv-soft);
}

.inv-auth__panel-inner {
    width: min(100%, 420px);
}

.inv-auth__kicker {
    display: inline-block;
    margin-bottom: 10px;
    color: var(--inv-blue);
    font-size: .75rem;
    font-weight: 700;
    letter-spacing: .14em;
    text-transform: uppercase;
}

.inv-auth__panel h2 {
    margin: 0 0 8px;
    font-size: 1.65rem;
    font-weight: 700;
    letter-spacing: -.02em;
}

.inv-auth__panel .inv-lead {
    margin: 0 0 22px;
    color: var(--inv-muted);
    font-size: .95rem;
    line-height: 1.55;
}

.inv-form label {
    display: block;
    margin-bottom: 6px;
    font-size: .82rem;
    font-weight: 600;
    color: var(--inv-ink);
}

.inv-form .inv-input {
    width: 100%;
    min-height: 48px;
    padding: 10px 14px;
    border: 1px solid var(--inv-line);
    border-radius: var(--inv-radius);
    background: #fff;
    color: var(--inv-ink);
    font-size: .95rem;
    outline: none;
}

.inv-form .inv-input:focus {
    border-color: rgba(18, 104, 243, .55);
    box-shadow: 0 0 0 3px rgba(18, 104, 243, .12);
}

.inv-form .inv-field { margin-bottom: 14px; }

.inv-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 48px;
    padding: 0 18px;
    border: 0;
    border-radius: var(--inv-radius);
    font-weight: 600;
    font-size: .95rem;
    text-decoration: none;
    cursor: pointer;
}

.inv-btn--primary {
    color: #fff;
    background: linear-gradient(135deg, var(--inv-blue), var(--inv-cyan));
    box-shadow: 0 12px 28px rgba(18, 104, 243, .22);
}

.inv-btn--primary:hover { filter: brightness(1.03); color: #fff; }

.inv-btn--ghost {
    color: var(--inv-blue);
    background: rgba(18, 104, 243, .08);
}

.inv-btn--ghost:hover { background: rgba(18, 104, 243, .14); color: var(--inv-blue); }

.inv-btn--block { width: 100%; }

.inv-auth__links {
    margin-top: 18px;
    text-align: center;
    color: var(--inv-muted);
    font-size: .9rem;
}

.inv-auth__links a {
    color: var(--inv-blue);
    font-weight: 600;
    text-decoration: none;
}

.inv-alert {
    margin-bottom: 14px;
    padding: 12px 14px;
    border-radius: var(--inv-radius);
    font-size: .9rem;
}
.inv-alert--ok { background: rgba(22, 163, 74, .12); color: #15803d; }
.inv-alert--err { background: rgba(239, 68, 68, .12); color: #b91c1c; }
.inv-alert--warn { background: rgba(249, 115, 22, .12); color: #c2410c; }

/* ——— App shell: sticky top rail (not floating bottom tabs) ——— */
.inv-shell {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

.inv-top {
    position: sticky;
    top: 0;
    z-index: 30;
    border-bottom: 1px solid var(--inv-line);
    background: rgba(255, 255, 255, .92);
    backdrop-filter: blur(12px);
}

.inv-top__inner {
    width: min(1120px, calc(100% - 32px));
    margin: 0 auto;
    min-height: 64px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}

.inv-top__nav {
    display: flex;
    align-items: center;
    gap: 4px;
}

.inv-top__nav a {
    padding: 8px 12px;
    border-radius: 8px;
    color: var(--inv-muted);
    font-size: .9rem;
    font-weight: 600;
    text-decoration: none;
}

.inv-top__nav a.is-active,
.inv-top__nav a:hover {
    color: var(--inv-blue);
    background: rgba(18, 104, 243, .08);
}

.inv-top__meta {
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--inv-muted);
    font-size: .82rem;
}

.inv-main {
    width: min(1120px, calc(100% - 32px));
    margin: 0 auto;
    padding: 28px 0 56px;
    flex: 1;
}

.inv-page-head {
    display: grid;
    grid-template-columns: 4px 1fr;
    gap: 16px;
    margin-bottom: 28px;
    align-items: start;
}

.inv-page-head__bar {
    align-self: stretch;
    border-radius: 99px;
    background: linear-gradient(180deg, var(--inv-blue), var(--inv-cyan));
    min-height: 56px;
}

.inv-page-head__kicker {
    margin: 0 0 6px;
    color: var(--inv-blue);
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .16em;
    text-transform: uppercase;
}

.inv-page-head h1 {
    margin: 0 0 8px;
    font-size: clamp(1.55rem, 2.4vw, 2rem);
    font-weight: 700;
    letter-spacing: -.03em;
}

.inv-page-head p {
    margin: 0;
    max-width: 54ch;
    color: var(--inv-muted);
    line-height: 1.55;
}

.inv-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 16px;
}

.inv-metrics {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 28px;
}

.inv-metric {
    padding: 18px 18px 16px;
    border: 1px solid var(--inv-line);
    border-radius: var(--inv-radius);
    background: var(--inv-paper);
}

.inv-metric span {
    display: block;
    margin-bottom: 6px;
    color: var(--inv-muted);
    font-size: .78rem;
    font-weight: 600;
    letter-spacing: .04em;
    text-transform: uppercase;
}

.inv-metric strong {
    font-size: 1.55rem;
    font-weight: 700;
    letter-spacing: -.02em;
    color: var(--inv-ink);
}

.inv-panel {
    border: 1px solid var(--inv-line);
    border-radius: var(--inv-radius);
    background: var(--inv-paper);
    overflow: hidden;
}

.inv-panel__head {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 12px;
    padding: 16px 18px;
    border-bottom: 1px solid var(--inv-line);
}

.inv-panel__head h2 {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 700;
}

.inv-panel__head p {
    margin: 4px 0 0;
    color: var(--inv-muted);
    font-size: .85rem;
}

.inv-table {
    width: 100%;
    margin: 0;
    border-collapse: collapse;
}

.inv-table th,
.inv-table td {
    padding: 13px 18px;
    border-bottom: 1px solid rgba(15, 23, 42, .06);
    text-align: left;
    vertical-align: middle;
    font-size: .92rem;
}

.inv-table th {
    color: var(--inv-muted);
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
    background: #f8fbfe;
}

.inv-table tr:last-child td { border-bottom: 0; }

.inv-badge {
    display: inline-flex;
    align-items: center;
    min-height: 26px;
    padding: 0 10px;
    border-radius: 6px;
    font-size: .75rem;
    font-weight: 700;
}
.inv-badge--ok { background: rgba(22, 163, 74, .12); color: #15803d; }
.inv-badge--info { background: rgba(18, 104, 243, .12); color: #1268f3; }
.inv-badge--warn { background: rgba(249, 115, 22, .12); color: #c2410c; }
.inv-badge--err { background: rgba(239, 68, 68, .12); color: #dc2626; }

.inv-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 14px;
}

.inv-filters a {
    min-height: 34px;
    padding: 0 12px;
    border: 1px solid var(--inv-line);
    border-radius: 8px;
    color: var(--inv-muted);
    font-size: .82rem;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    background: #fff;
}

.inv-filters a.is-active {
    color: #fff;
    border-color: transparent;
    background: linear-gradient(135deg, var(--inv-blue), var(--inv-cyan));
}

.inv-package-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.inv-package {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 16px;
    align-items: center;
    padding: 18px 20px;
    border: 1px solid var(--inv-line);
    border-radius: var(--inv-radius);
    background: #fff;
}

.inv-package h3 {
    margin: 0 0 6px;
    font-size: 1.12rem;
    font-weight: 700;
}

.inv-package p {
    margin: 0;
    color: var(--inv-muted);
    font-size: .92rem;
    line-height: 1.5;
}

.inv-package__meta {
    margin-top: 10px;
    color: var(--inv-ink);
    font-size: .88rem;
    font-weight: 600;
}

.inv-empty {
    padding: 36px 18px;
    text-align: center;
    color: var(--inv-muted);
}

.inv-form-card {
    max-width: 520px;
    padding: 22px;
    border: 1px solid var(--inv-line);
    border-radius: var(--inv-radius);
    background: #fff;
}

@media (max-width: 860px) {
    .inv-auth { grid-template-columns: 1fr; }
    .inv-auth__brand {
        min-height: min(52vh, 420px);
        border-right: 0;
        border-bottom: 1px solid var(--inv-line);
    }
    .inv-auth__visual,
    .inv-auth__visual img {
        min-height: min(52vh, 420px);
        height: min(52vh, 420px);
        object-fit: cover;
        object-position: center top;
    }
    .inv-top__inner { flex-wrap: wrap; padding: 10px 0; min-height: 0; }
    .inv-top__nav {
        order: 3;
        width: 100%;
        overflow-x: auto;
        padding-bottom: 4px;
    }
    .inv-top__nav a { white-space: nowrap; }
    .inv-metrics { grid-template-columns: 1fr 1fr; }
    .inv-package { grid-template-columns: 1fr; }
    .inv-table th:nth-child(n+4),
    .inv-table td:nth-child(n+4) { display: none; }
}

@media (max-width: 560px) {
    .inv-metrics { grid-template-columns: 1fr; }
    .inv-top__meta span { display: none; }
}
</style>
@endpush
@endonce
