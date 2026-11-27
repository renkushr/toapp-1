@extends('toapp_admin.layouts.app')

@section('content')
<div class="row row-cards">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title">@lang('Add license state')</h3></div>
            <form method="post" action="{{ route('toapp.admin.agent_catalog.states.store') }}" class="card-body">
                @csrf
                <div class="mb-3">
                    <label class="form-label">@lang('Code')</label>
                    <input type="text" name="code" class="form-control" maxlength="10" required placeholder="CA">
                </div>
                <div class="mb-3">
                    <label class="form-label">@lang('Name')</label>
                    <input type="text" name="name" class="form-control" required placeholder="California">
                </div>
                <div class="mb-3">
                    <label class="form-label">@lang('Sort order')</label>
                    <input type="number" name="sort_order" class="form-control" value="0" min="0">
                </div>
                <label class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                    <span class="form-check-label">@lang('Active')</span>
                </label>
                <button class="btn btn-primary w-100" type="submit">@lang('Add')</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">@lang('License states')</h3>
                <div class="card-actions">
                    <a href="{{ route('toapp.admin.agent_applications.index') }}" class="btn btn-outline-secondary btn-sm">@lang('Applications')</a>
                    <a href="{{ route('toapp.admin.agent_catalog.languages') }}" class="btn btn-outline-secondary btn-sm">@lang('Languages')</a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th>@lang('Code')</th>
                            <th>@lang('Name')</th>
                            <th>@lang('Order')</th>
                            <th>@lang('Active')</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($states as $state)
                            <tr>
                                <form method="post" action="{{ route('toapp.admin.agent_catalog.states.update', $state) }}">
                                    @csrf
                                    @method('PUT')
                                    <td><input type="text" name="code" value="{{ $state->code }}" class="form-control form-control-sm" required></td>
                                    <td><input type="text" name="name" value="{{ $state->name }}" class="form-control form-control-sm" required></td>
                                    <td style="width:90px;"><input type="number" name="sort_order" value="{{ $state->sort_order }}" class="form-control form-control-sm" min="0"></td>
                                    <td>
                                        <label class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($state->is_active)>
                                        </label>
                                    </td>
                                    <td><button class="btn btn-sm" type="submit">@lang('Save')</button></td>
                                </form>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
