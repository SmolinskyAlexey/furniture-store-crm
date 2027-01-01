<?php
declare(strict_types=1);

// Права на разделы проверяются на сервере по тем же правилам, что и меню (Tpl/sidebar.php).
namespace System {
    class Auth {
        public static $auth_user = [];
        public static function isAuthUser() { return !empty(self::$auth_user); }
    }
}
namespace {
    require dirname(__DIR__) . '/System/Router.php';

    function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }

    $as = function (array $flags): void { \System\Auth::$auth_user = array_merge(['id' => 1], $flags); };

    $as(['isRootAdmin' => '1', 'isDeveloper' => '1']);
    foreach (['root', 'developer', 'admin'] as $r) check(\System\Router::userHasRole($r), "root has {$r}");

    $as(['isWarehouseAdmin' => '1', 'isRootAdmin' => '0', 'isDeveloper' => '0']);
    check(\System\Router::userHasRole('admin'), 'warehouse admin is admin');
    check(!\System\Router::userHasRole('root'), 'warehouse admin is not root');
    check(!\System\Router::userHasRole('developer'), 'warehouse admin is not developer');

    $as(['isWarehouseAdmin' => '0']);
    foreach (['root', 'developer', 'admin', 'unknown'] as $r) check(!\System\Router::userHasRole($r), "seller lacks {$r}");

    // Правила совпадают с меню
    $rules = \System\Router::getMainRules();
    $expect = [
        '/reports/' => ['role', 'root'], '/ajax/reports/' => ['role', 'root'],
        '/warehouses/' => ['role', 'root'], '/ajax/warehouses/' => ['write_role', 'root'],
        '/client_sources/' => ['role', 'root'], '/ajax/client_sources/' => ['role', 'root'],
        '/users_login_log/' => ['role', 'root'], '/ajax/users_login_log/' => ['role', 'root'],
        '/debug-log-viewer/clear/' => ['role', 'developer'], '/ajax/import/' => ['role', 'developer'],
        '/refunds/' => ['role', 'admin'], '/supplier_requests/' => ['role', 'admin'],
    ];
    foreach ($expect as $uri => [$key, $role]) {
        check(($rules[$uri][$key] ?? null) === $role, "{$uri} {$key}={$role}");
    }
    // Экраны продавца ролей не требуют
    foreach (['/', '/orders/', '/ajax/orders/', '/catalog/', '/ajax/catalog/', '/clients/', '/shifts/', '/ajax/shifts/', '/ajax/refunds/', '/ai-assistant/'] as $uri) {
        check(!isset($rules[$uri]['role']) && !isset($rules[$uri]['write_role']), "{$uri} open to sellers");
    }

    echo "OK RouterRolesRegression\n";
}
