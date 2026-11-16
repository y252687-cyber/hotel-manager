<?php
namespace App\Core;
class Response {
    public function redirect(string $url): void { header("Location: {$url}"); exit; }
    public function json(array $d, int $s = 200): void {
        http_response_code($s); header('Content-Type: application/json; charset=utf-8');
        echo json_encode($d, JSON_UNESCAPED_UNICODE); exit;
    }
}