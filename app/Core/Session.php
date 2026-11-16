<?php
namespace App\Core;
class Session {
    public static function start(): void {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        $path = BASE_PATH . '/storage/sessions';
        if (!is_dir($path)) mkdir($path, 0777, true);
        session_save_path($path);
        session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>isset($_SERVER['HTTPS'])]);
        session_start();
    }
    public static function set(string $k, $v): void { $_SESSION[$k] = $v; }
    public static function get(string $k, $d = null) { return $_SESSION[$k] ?? $d; }
    public static function has(string $k): bool { return isset($_SESSION[$k]); }
    public static function remove(string $k): void { unset($_SESSION[$k]); }
    public static function destroy(): void { $_SESSION = []; session_destroy(); }
    public static function flash(string $k, ?string $m = null): ?string {
        if ($m !== null) { $_SESSION['_flash'][$k] = $m; return null; }
        $msg = $_SESSION['_flash'][$k] ?? null; unset($_SESSION['_flash'][$k]); return $msg;
    }
}