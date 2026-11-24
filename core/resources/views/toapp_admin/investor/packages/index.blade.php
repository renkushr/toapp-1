@extends('toapp_admin.layouts.app')

@section('content')
<div class="card mb-4">
    <div class="card-header"><h3 class="card-title mb-0">@lang('Create package')</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ route('toapp.admin.investor.packages.store') }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label">@lang('Name')</label>
                <input class="form-control" name="name" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">@lang('Min USD')</label>
                <input type="number" class="form-control" name="min_amount" value="100" step="100" min="100" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">@lang('Max USD')</label>
                <input type="number" class="form-control" name="max_amount" step="100" min="100">
            </div>
            <div class="col-md-2">
                <label class="form-label">@lang('Sort')</label>
                <input type="number" class="form-control" name="sort_order" value="0">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <label class="form-check">
                    <input class="form-check-input" type="checkbox" name="status" value="1" checked>
                    <span class="form-check-label">@lang('Active')</span>
                </label>
            </div>
            <div class="col-12">
                <label class="form-label">@lang('Description')</label>
                <textarea class="form-control" name="description" rows="2"></textarea>
            </div>
            <div class="col-12">
                <button class="btn btn-primary" type="submit">@lang('Create package')</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title mb-0">@lang('Packages')</h3></div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead>
            <tr>
                <th>@lang('Name')</th>
                <th>@lang('Min')</th>
                <th>@lang('Max')</th>
                <th>@lang('Status')</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($packages as $package)
                <tr>
                    <td>
                        <strong>{{ $package->name }}</strong>
                        <div class="text-secondary small">{{ \Illuminate\Support\Str::limit($package->description, 80) }}</div>
                    </td>
                    <td>${{ number_format($package->min_amount) }}</td>
                    <td>{{ $package->max_amount ? '$' . number_format($package->max_amount) : '—' }}</td>
                    <td>{{ $package->status ? __('Active') : __('Off') }}</td>
                    <td>
                        <details>
                            <summary class="btn btn-sm btn-outline-secondary">@lang('Edit')</summary>
                            <form method="POST" action="{{ route('toapp.admin.investor.packages.update', $package) }}" class="mt-2 p-2 border rounded">
                                @csrf
                                @method('PUT')
                                <input class="form-control mb-2" name="name" value="{{ $package->name }}" required>
                                <textarea class="form-control mb-2" name="description" rows="2">{{ $package->description }}</textarea>
                                <div class="row g-2 mb-2">
                                    <div class="col"><input type="number" class="form-control" name="min_amount" value="{{ $package->min_amount }}" step="100" min="100" required></div>
                                    <div class="col"><input type="number" class="form-control" name="max_amount" value="{{ $package->max_amount }}" step="100" min="100"></div>
                                    <div class="col"><input type="number" class="form-control" name="sort_order" value="{{ $package->sort_order }}"></div>
                                </div>
                                <label class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="status" value="1" @checked($package->status)>
                                    <span class="form-check-label">@lang('Active')</span>
                                </label>
                                <button class="btn btn-sm btn-primary" type="submit">@lang('Save')</button>
                            </form>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-4">@lang('No packages yet.')</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($packages->hasPages())
        <div class="card-footer">{{ $packages->links() }}</div>
    @endif
</div>
@endsection
