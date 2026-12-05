<?php
declare(strict_types=1);

/**
 * Admin staff RBAC.
 * Platform role `admin` + staff_role controls admin panel modules.
 */
function staff_role_of(?array $user = null): ?string
{
    $user = $user ?? auth_user();
    if (!$user || ($user['role'] ?? '') !== 'admin') {
        return null;
    }
    $sr = $user['staff_role'] ?? null;
    // Legacy admin rows without staff_role → full access
    return $sr ?: 'super_admin';
}

function permissions_map(): array
{
    return [
        'super_admin' => ['*'],
        'moderator' => [
            'stats.view',
            'listings.review',
            'listings.feature',
            'reports.handle',
            'duplicates.merge',
        ],
        'content' => [
            'stats.view',
            'areas.manage',
            'units.manage',
            'types.manage',
            'banners.manage',
            'projects.review',
        ],
        'support' => [
            'stats.view',
            'users.manage',
            'reports.handle',
        ],
    ];
}

function is_super_admin(?array $user = null): bool
{
    return staff_role_of($user) === 'super_admin';
}

function can(string $permission, ?array $user = null): bool
{
    $role = staff_role_of($user);
    if (!$role) {
        return false;
    }
    $map = permissions_map();
    $perms = $map[$role] ?? [];
    return in_array('*', $perms, true) || in_array($permission, $perms, true);
}

function require_perm(string $permission): void
{
    require_login();
    $user = auth_user();
    if (($user['role'] ?? '') !== 'admin' || !can($permission, $user)) {
        flash('error', current_lang() === 'ar' ? 'ليس لديك صلاحية لهذا القسم' : 'No permission for this section');
        redirect('/admin/index.php');
    }
}

function require_admin_access(): void
{
    require_login();
    $user = auth_user();
    if (($user['role'] ?? '') !== 'admin') {
        redirect('/index.php');
    }
}

function admin_nav_items(): array
{
    return [
        ['perm' => 'stats.view', 'href' => '/admin/index.php', 'label' => t('home')],
        [
            'perm' => 'units.manage',
            'href' => '/admin/units.php',
            'label' => t('admin_units'),
            'children' => [
                ['perm' => 'areas.manage', 'href' => '/admin/areas.php', 'label' => t('admin_areas')],
                ['perm' => 'types.manage', 'href' => '/admin/types.php', 'label' => t('admin_types')],
                ['perm' => 'projects.review', 'href' => '/admin/projects.php', 'label' => t('nav_projects')],
            ],
        ],
        ['perm' => 'listings.review', 'href' => '/admin/listings.php', 'label' => t('admin_listings')],
        ['perm' => 'listings.review', 'href' => '/admin/leads.php', 'label' => t('admin_leads')],
        ['perm' => 'listings.review', 'href' => '/admin/price-alerts.php', 'label' => t('admin_alerts'), 'badge' => 'price_conflicts'],
        ['perm' => 'banners.manage', 'href' => '/admin/banners.php', 'label' => t('admin_banners')],
        ['perm' => 'stats.view', 'href' => '/admin/index.php', 'label' => t('admin_stats')],
        ['perm' => 'users.manage', 'href' => '/admin/users.php', 'label' => t('admin_users')],
        ['perm' => 'duplicates.merge', 'href' => '/admin/duplicates.php', 'label' => t('admin_duplicates')],
        ['perm' => 'reports.handle', 'href' => '/admin/reports.php', 'label' => t('admin_reports')],
    ];
}

function refresh_auth_user_from_db(): void
{
    $user = auth_user();
    if (!$user) {
        return;
    }
    try {
        $stmt = db()->prepare('SELECT id, name, email, phone, role, staff_role, company_name, status FROM users WHERE id=? LIMIT 1');
        $stmt->execute([(int)$user['id']]);
        $row = $stmt->fetch();
        if ($row) {
            $_SESSION['user'] = $row;
        }
    } catch (Throwable $e) {
        // staff_role column may not exist yet
    }
}
