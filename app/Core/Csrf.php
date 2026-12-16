<?php
namespace App\Core;
class Csrf {
    public static function token(): string {
        if (!Session::has('_csrf_token')) Session::set('_csrf_token', bin2hex(random_bytes(32)));
        return (string) Session::get('_csrf_token');
    }
    public static function field(): string {
        $name = (string) Env::get('CSRF_TOKEN_NAME', 'hm_csrf_token');
        return '<input type="hidden" name="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }
    public static function rotate(): void {
        Session::set('_csrf_token', bin2hex(random_bytes(32)));
    }
    public static function check(): void {
        $name = (string) Env::get('CSRF_TOKEN_NAME', 'hm_csrf_token');
        // Jeton accepté uniquement en POST (jamais dans l'URL)
        $t = $_POST[$name] ?? '';
        if (!is_string($t) || !hash_equals((string) Session::get('_csrf_token', ''), $t)) {
            http_response_code(419); die("Jeton CSRF invalide.");
        }
    }
}
