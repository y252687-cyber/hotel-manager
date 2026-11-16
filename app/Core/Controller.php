<?php
namespace App\Core;
class Controller {
    protected function redirect(string $url): void { header("Location: {$url}"); exit; }
    protected function view(string $v, array $d = [], string $l = 'app'): void { View::renderWithLayout($v, $l, $d); }
}