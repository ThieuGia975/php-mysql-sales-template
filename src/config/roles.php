<?php

function role_allows(string $role, string $path): bool {
    if ($role === 'admin') return true;
    $path = rtrim($path, '/');
    $sales = ['/admin/staff-home.php','/admin/orders','/admin/orders/index.php','/admin/orders/detail.php','/admin/customers.php','/admin/returns.php'];
    $warehouse = ['/admin/staff-home.php','/admin/inventory.php','/admin/stock-movements.php'];
    return in_array($path, $role === 'sales' ? $sales : ($role === 'warehouse' ? $warehouse : []), true);
}
