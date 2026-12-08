<?php

namespace App\Models;


use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    protected $guarded = ['id'];

    protected $casts = [
        'permissions' => 'array',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_OPERATIONS = 'operations';
    public const ROLE_FINANCE = 'finance';
    public const ROLE_SUPPORT = 'support';
    public const ROLE_VIEWER = 'viewer';

    public static function roleLabels(): array
    {
        return [
            self::ROLE_SUPER_ADMIN => 'Super Admin',
            self::ROLE_OPERATIONS => 'Operations',
            self::ROLE_FINANCE => 'Finance',
            self::ROLE_SUPPORT => 'Support',
            self::ROLE_VIEWER => 'Viewer',
        ];
    }

    /**
     * Sidebar menus a Super Admin can assign. `legacy` is the role-preset
     * permission that used to open this menu before menus were chosen one by one.
     *
     * @return array<string, array{label:string,legacy:string,route:string}>
     */
    public static function menuCatalog(): array
    {
        return [
            'dashboard' => ['label' => 'Dashboard', 'legacy' => 'dashboard', 'route' => 'toapp.admin.dashboard'],
            'admins' => ['label' => 'Admins', 'legacy' => 'admins', 'route' => 'toapp.admin.admins.index'],
            'users' => ['label' => 'Users', 'legacy' => 'users', 'route' => 'toapp.admin.users.index'],
            'plans' => ['label' => 'Products', 'legacy' => 'plans', 'route' => 'toapp.admin.plans.index'],
            'investor_invites' => ['label' => 'Investor Invites', 'legacy' => 'investors', 'route' => 'toapp.admin.investor.invitations.index'],
            'investor_packages' => ['label' => 'Investor Packages', 'legacy' => 'investors', 'route' => 'toapp.admin.investor.packages.index'],
            'investor_money' => ['label' => 'Investor Money', 'legacy' => 'investors', 'route' => 'toapp.admin.investor.investments.index'],
            'applications' => ['label' => 'Applications', 'legacy' => 'reports', 'route' => 'toapp.admin.applications.index'],
            'deposits' => ['label' => 'Deposits', 'legacy' => 'deposits', 'route' => 'toapp.admin.deposits.index'],
            'withdrawals' => ['label' => 'Withdrawals', 'legacy' => 'withdrawals', 'route' => 'toapp.admin.withdrawals.index'],
            'reports' => ['label' => 'Reports', 'legacy' => 'reports', 'route' => 'toapp.admin.reports.transactions'],
            'referrals' => ['label' => 'Referrals', 'legacy' => 'referrals', 'route' => 'toapp.admin.referrals.index'],
            'agent_reports' => ['label' => 'Agent Reports', 'legacy' => 'agents', 'route' => 'toapp.admin.reports.agents'],
            'agent_applications' => ['label' => 'Agent Applications', 'legacy' => 'agents', 'route' => 'toapp.admin.agent_applications.index'],
            'agents' => ['label' => 'Agents', 'legacy' => 'agents', 'route' => 'toapp.admin.agents.index'],
            'support' => ['label' => 'Support', 'legacy' => 'support', 'route' => 'toapp.admin.support.index'],
            'methods' => ['label' => 'Methods', 'legacy' => 'methods', 'route' => 'toapp.admin.methods.index'],
            'about' => ['label' => 'About Us', 'legacy' => 'settings', 'route' => 'toapp.admin.cms.about'],
            'settings' => ['label' => 'Settings', 'legacy' => 'settings', 'route' => 'toapp.admin.settings.edit'],
            'email' => ['label' => 'Email / SMTP', 'legacy' => 'settings', 'route' => 'toapp.admin.settings.email'],
            'readiness' => ['label' => 'Readiness', 'legacy' => 'readiness', 'route' => 'toapp.admin.readiness.index'],
        ];
    }

    public static function actionLabels(): array
    {
        return [
            'balances' => 'Balance adjustments on a user',
            'investments' => 'Approve package purchases',
        ];
    }

    public static function permissionLabels(): array
    {
        $labels = [];
        foreach (self::menuCatalog() as $key => $menu) {
            $labels[$key] = $menu['label'];
        }

        return $labels + self::actionLabels();
    }

    public static function assignableAccessKeys(): array
    {
        return array_keys(self::permissionLabels());
    }

    /**
     * Menus and actions a role preset starts with. Super Admin can change these per account.
     *
     * @return list<string>
     */
    public static function defaultAccessKeys(string $role): array
    {
        if ($role === self::ROLE_SUPER_ADMIN) {
            return self::assignableAccessKeys();
        }

        $preset = self::rolePermissions()[$role] ?? [];
        $keys = [];
        foreach (self::menuCatalog() as $menu => $meta) {
            if (in_array($meta['legacy'], $preset, true)) {
                $keys[] = $menu;
            }
        }
        foreach (array_keys(self::actionLabels()) as $action) {
            if (in_array($action, $preset, true)) {
                $keys[] = $action;
            }
        }

        return $keys;
    }

    public static function rolePermissions(): array
    {
        return [
            self::ROLE_SUPER_ADMIN => array_keys(self::permissionLabels()),
            self::ROLE_OPERATIONS => ['dashboard', 'users', 'plans', 'reports', 'referrals', 'agents', 'investors', 'support', 'readiness'],
            self::ROLE_FINANCE => ['dashboard', 'balances', 'deposits', 'withdrawals', 'reports', 'investments', 'investors', 'referrals', 'readiness'],
            self::ROLE_SUPPORT => ['dashboard', 'users', 'support', 'readiness'],
            self::ROLE_VIEWER => ['dashboard', 'reports', 'readiness'],
        ];
    }

    public function roleLabel(): string
    {
        return self::roleLabels()[$this->role ?: self::ROLE_SUPER_ADMIN] ?? 'Custom Admin';
    }

    public function isSuperAdmin(): bool
    {
        return ($this->role ?: self::ROLE_SUPER_ADMIN) === self::ROLE_SUPER_ADMIN;
    }

    /**
     * Keys currently saved for this account. Null permissions means "use the role preset".
     *
     * @return list<string>
     */
    public function selectedAccessKeys(): array
    {
        if ($this->isSuperAdmin()) {
            return self::assignableAccessKeys();
        }

        if (!is_array($this->permissions)) {
            return self::defaultAccessKeys($this->role ?: self::ROLE_SUPER_ADMIN);
        }

        return array_values(array_unique($this->permissions));
    }

    public function accessSummary(): string
    {
        if ($this->isSuperAdmin()) {
            return 'All menus';
        }

        $labels = self::permissionLabels();
        $names = [];
        foreach ($this->selectedAccessKeys() as $key) {
            if (isset($labels[$key])) {
                $names[] = $labels[$key];
            }
        }

        return $names ? implode(', ', $names) : 'No menus';
    }

    public function homeRouteName(): string
    {
        foreach (self::menuCatalog() as $menu => $meta) {
            if ($this->canAccess($menu)) {
                return $meta['route'];
            }
        }

        return 'toapp.admin.dashboard';
    }

    public function canAccess(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (is_array($this->permissions)) {
            return in_array($permission, $this->permissions, true);
        }

        $preset = self::rolePermissions()[$this->role] ?? [];
        if (in_array($permission, $preset, true)) {
            return true;
        }

        $legacy = self::menuCatalog()[$permission]['legacy'] ?? null;

        return $legacy !== null && in_array($legacy, $preset, true);
    }

    public function hasAnyAccess(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->canAccess($permission)) {
                return true;
            }
        }

        return false;
    }
}
