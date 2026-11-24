@extends('investor.layouts.app')

@section('content')
<header class="inv-page-head">
    <div class="inv-page-head__bar" aria-hidden="true"></div>
    <div>
        <p class="inv-page-head__kicker">@lang('Catalog')</p>
        <h1>@lang('Investment packages')</h1>
        <p>@lang('Select a package, set an amount in USD (multiples of $100), then continue to payment.')</p>
    </div>
</header>

<div class="inv-package-list">
    @forelse($packages as $package)
        <article class="inv-package">
            <div>
                <h3>{{ $package->name }}</h3>
                <p>{{ $package->description }}</p>
                <div class="inv-package__meta">
                    @lang('From') ${{ number_format($package->min_amount) }}
                    @if($package->max_amount)
                        · @lang('Up to') ${{ number_format($package->max_amount) }}
                    @endif
                </div>
            </div>
            <a class="inv-btn inv-btn--primary" href="{{ route('investor.packages.show', $package) }}">@lang('Invest')</a>
        </article>
    @empty
        <div class="inv-panel">
            <div class="inv-empty">@lang('No packages are available yet.')</div>
        </div>
    @endforelse
</div>
@endsection
