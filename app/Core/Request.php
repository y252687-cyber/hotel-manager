<?php
namespace App\Core;

class Request {
    private string $method;
    private string $path;
    private array $query;
    private array $body;

    public function __construct() {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->query = $_GET;
        $this->body = $_POST;
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
        if ($base && $base !== '/' && strpos($uri, $base) === 0) $uri = substr($uri, strlen($base));
        $this->path = '/'.trim($uri, '/');
    }

    public function method(): string { return $this->method; }
    public function path(): string { return $this->path; }
    public function isPost(): bool { return $this->method === 'POST'; }
    public function isGet(): bool { return $this->method === 'GET'; }
    public function get(string $k, $d = null) { return $this->query[$k] ?? $d; }
    public function post(string $k, $d = null) { return $this->body[$k] ?? $d; }
    public function input(string $k, $d = null) { return $this->body[$k] ?? $this->query[$k] ?? $d; }
    public function ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; }
    public function userAgent(): string { return $_SERVER['HTTP_USER_AGENT'] ?? ''; }
    public function file(string $k): ?array { return $_FILES[$k] ?? null; }
    
    // AJOUT : Méthode pour détecter les requêtes AJAX
    public function isAjax(): bool {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) 
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}