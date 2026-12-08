<div class="list-group list-group-flush portal-help-list">
    @foreach([
        [__('Super Admin'), __('Opens every menu and chooses the menus for every other admin.'), __('All')],
        [__('Operations'), __('Starts with members, products, agents, referrals, and support. Menus can be changed.'), __('Ops')],
        [__('Finance'), __('Starts with deposits, withdrawals, balances, and reports. Menus can be changed.'), __('Money')],
        [__('Support'), __('Starts with members and support. Menus can be changed.'), __('Care')],
        [__('Viewer'), __('Starts with dashboard and reports. Menus can be changed.'), __('Read')],
    ] as [$role, $desc, $tag])
        <div class="list-group-item d-flex justify-content-between gap-3">
            <div>
                <strong>{{ $role }}</strong>
                <div class="text-secondary">{{ $desc }}</div>
            </div>
            <span class="badge bg-secondary-lt">{{ $tag }}</span>
        </div>
    @endforeach
</div>
