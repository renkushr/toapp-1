@extends($activeTemplate . 'layouts.frontend')

@section('content')
<div class="to-home">
    @include($activeTemplate . 'partials.agent_public_nav')

    <main class="container py-5" style="max-width: 640px;">
        <div class="card border-0 shadow-sm" style="border-radius:18px;">
            <div class="card-body p-4 p-md-5 text-center">
                <div style="width:56px;height:56px;margin:0 auto 18px;border-radius:16px;background:linear-gradient(135deg,#13c8d6,#1268f3);color:#fff;display:grid;place-items:center;font-size:28px;font-weight:800;">✓</div>
                <h1 style="font-weight:800;letter-spacing:-.03em;font-size:1.75rem;">@lang('Application submitted')</h1>
                <p class="text-secondary mt-3 mb-0">
                    {{ session('status') ?: __('Application received. Our team will review your information shortly.') }}
                </p>
                <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
                    <a href="{{ route('opportunities') }}" class="btn btn-outline-primary">@lang('Back to Opportunities')</a>
                    <a href="{{ route('toapp.agent.login') }}" class="btn btn-primary">@lang('Agent login')</a>
                </div>
            </div>
        </div>
    </main>
</div>
@endsection

@if(!empty($trackLead))
@push('script')
<script>
if (window.fbq) {
    fbq('track', 'Lead');
}
if (window.history && window.history.replaceState) {
    var url = new URL(window.location.href);
    url.searchParams.delete('lead');
    window.history.replaceState({}, '', url.pathname + url.search + url.hash);
}
</script>
@endpush
@endif
