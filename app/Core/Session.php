<?php
namespace App\Core;
class Session {
    public static function start(): void {
        if (session_status() === PHP_SESSION_ACTIVE) return;

        $customPath = Env::get('SESSION_PATH');
        $path = is_string($customPath) && $customPath !== ''
            ? $customPath
            : BASE_PATH . '/storage/sessions';
        if (!is_dir($path)) @mkdir($path, 0770, true);
        session_save_path($path);

        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');

        $appUrl = (string) Env::get('APP_URL', '');
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
            || str_starts_with($appUrl, 'https://');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
    public static function set(string $k, $v): void { $_SESSION[$k] = $v; }
    public static function get(string $k, $d = null) { return $_SESSION[$k] ?? $d; }
    public static function has(string $k): bool { return isset($_SESSION[$k]); }
    public static function remove(string $k): void { unset($_SESSION[$k]); }
    public static function destroy(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'] ?? '/', $params['domain'] ?? '',
                (bool) ($params['secure'] ?? false), true);
        }
        session_destroy();
    }
    public static function flash(string $k, ?string $m = null): ?string {
        if ($m !== null) { $_SESSION['_flash'][$k] = $m; return null; }
        $msg = $_SESSION['_flash'][$k] ?? null; unset($_SESSION['_flash'][$k]); return $msg;
    }
}
