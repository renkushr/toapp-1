@php $isEdit = (bool) $admin; @endphp
<form method="POST" action="{{ $action }}">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="card">
        <div class="card-header"><h3 class="card-title">{{ $isEdit ? __('Admin account') : __('New admin') }}</h3></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label required">@lang('Name')</label>
                    <input class="form-control" name="name" value="{{ old('name', $admin?->name) }}" required maxlength="80">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label required">@lang('Email')</label>
                    <input class="form-control" type="email" name="email" value="{{ old('email', $admin?->email) }}" required maxlength="255">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label required">@lang('Username')</label>
                    <input class="form-control" name="username" value="{{ old('username', $admin?->username) }}" required maxlength="80">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ $isEdit ? __('New password') : __('Password') }}</label>
                    <input class="form-control" type="password" name="password" @unless($isEdit) required @endunless minlength="8">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label required">@lang('Role preset')</label>
                    <select class="form-select" name="role" required>
                        @foreach($roles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', $admin?->role) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 mb-3 d-flex align-items-end">
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="status" value="1" @checked(old('status', $isEdit ? (int) $admin->status === 1 : true))>
                        <span class="form-check-label">@lang('Active admin account')</span>
                    </label>
                </div>
            </div>
            <div class="portal-form-section" id="adminMenuAccess">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <label class="form-label mb-0">@lang('Menus this admin can open')</label>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="adminMenuToggle">@lang('Select all')</button>
                </div>
                <p class="text-secondary small" id="adminMenuSuperNote">@lang('Super Admin can open every menu. Choose another role to pick menus for this account.')</p>
                <div class="portal-check-grid" id="adminMenuGrid">
                    @foreach($menus as $value => $menu)
                        <label class="form-check">
                            <input class="form-check-input admin-menu-check" type="checkbox" name="permissions[]" value="{{ $value }}" @checked(in_array($value, old('permissions', $selectedAccess), true))>
                            <span class="form-check-label">{{ __($menu['label']) }}</span>
                        </label>
                    @endforeach
                </div>
                <label class="form-label mt-3">@lang('Actions inside a page')</label>
                <div class="portal-check-grid">
                    @foreach($actions as $value => $label)
                        <label class="form-check">
                            <input class="form-check-input admin-menu-check" type="checkbox" name="permissions[]" value="{{ $value }}" @checked(in_array($value, old('permissions', $selectedAccess), true))>
                            <span class="form-check-label">{{ __($label) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="card-footer d-flex gap-2">
            <button class="btn btn-primary" type="submit">{{ $isEdit ? __('Save changes') : __('Create admin') }}</button>
            <a class="btn" href="{{ route('toapp.admin.admins.index') }}">@lang('Cancel')</a>
        </div>
    </div>
</form>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const role = document.querySelector('select[name="role"]');
    const grid = document.getElementById('adminMenuGrid');
    const note = document.getElementById('adminMenuSuperNote');
    const toggle = document.getElementById('adminMenuToggle');
    const presets = @json($roleMenus);
    const checks = () => Array.from(document.querySelectorAll('.admin-menu-check'));
    if (!role || !grid) return;

    function applyRole(resetChecks) {
        const superAdmin = role.value === 'super_admin';
        grid.parentElement.querySelectorAll('.admin-menu-check').forEach(function (box) {
            box.disabled = superAdmin;
        });
        grid.style.display = superAdmin ? 'none' : '';
        note.style.display = superAdmin ? '' : 'none';
        toggle.style.display = superAdmin ? 'none' : '';
        const actionLabel = grid.parentElement.querySelector('.form-label.mt-3');
        const actionGrid = actionLabel ? actionLabel.nextElementSibling : null;
        if (actionLabel) actionLabel.style.display = superAdmin ? 'none' : '';
        if (actionGrid) actionGrid.style.display = superAdmin ? 'none' : '';
        if (resetChecks && !superAdmin) {
            const allowed = presets[role.value] || [];
            checks().forEach(function (box) {
                box.checked = allowed.indexOf(box.value) !== -1;
            });
        }
    }

    role.addEventListener('change', function () { applyRole(true); });
    toggle.addEventListener('click', function () {
        const boxes = checks().filter(function (box) { return !box.disabled; });
        const allOn = boxes.every(function (box) { return box.checked; });
        boxes.forEach(function (box) { box.checked = !allOn; });
        toggle.textContent = allOn ? @json(__('Select all')) : @json(__('Clear'));
    });
    applyRole(false);
});
</script>
@endpush
