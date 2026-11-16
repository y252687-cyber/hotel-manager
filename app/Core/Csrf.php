<?php
namespace App\Core;
class Csrf {
    public static function token(): string {
        if (!Session::has('_csrf_token')) Session::set('_csrf_token', bin2hex(random_bytes(32)));
        return Session::get('_csrf_token');
    }
    public static function field(): string {
        return '<input type="hidden" name="'.Env::get('CSRF_TOKEN_NAME','hm_csrf_token').'" value="'.self::token().'">';
    }
    public static function check(): void {
        $name = Env::get('CSRF_TOKEN_NAME','hm_csrf_token');
        $t = $_POST[$name] ?? $_GET[$name] ?? '';
        if (!hash_equals(Session::get('_csrf_token',''), $t)) {
            http_response_code(419); die("Jeton CSRF invalide.");
        }
    }
}