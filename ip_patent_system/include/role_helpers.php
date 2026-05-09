<?php
// includes/role_helpers.php - Role-based helper functions

function canAccess($permission) {
    return isset($_SESSION['permissions']) && in_array($permission, $_SESSION['permissions']);
}

function hasRole($roleName) {
    return isset($_SESSION['roles']) && in_array($roleName, $_SESSION['roles']);
}

function showForRole($roleNames, $content) {
    if (is_string($roleNames)) {
        $roleNames = [$roleNames];
    }
    foreach ($roleNames as $role) {
        if (hasRole($role)) {
            echo $content;
            return;
        }
    }
}

function getRoleBasedMenu() {
    $menu = [];
    
    if (hasRole('Inventor')) {
        $menu[] = ['url' => 'disclosure', 'label' => '📝 Disclosures', 'icon' => '📝'];
        $menu[] = ['url' => 'disclosure/create', 'label' => '+ New Disclosure', 'icon' => '➕'];
    }
    
    if (hasRole('Patent Attorney')) {
        $menu[] = ['url' => 'patent', 'label' => '📄 Patents', 'icon' => '📄'];
        $menu[] = ['url' => 'patent/create', 'label' => '+ New Patent', 'icon' => '➕'];
    }
    
    if (hasRole('IP Manager')) {
        $menu[] = ['url' => 'license', 'label' => '📜 Licenses', 'icon' => '📜'];
        $menu[] = ['url' => 'annuity/deadlines', 'label' => '⏰ Deadlines', 'icon' => '⏰'];
    }
    
    if (hasRole('Admin')) {
        $menu[] = ['url' => 'admin/users', 'label' => '👥 Users', 'icon' => '👥'];
        $menu[] = ['url' => 'admin/audit', 'label' => '📋 Audit', 'icon' => '📋'];
    }
    
    return $menu;
}
?>