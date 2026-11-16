<?php
namespace App\Core;
class View {
    public static function render(string $v, array $d = []): void {
        $file = BASE_PATH.'/app/Views/'.str_replace('.', '/', $v).'.php';
        if (!file_exists($file)) { http_response_code(500); die("Vue introuvable: $file"); }
        extract($d, EXTR_SKIP); require $file;
    }
    public static function renderWithLayout(string $v, string $layout, array $d = []): void {
        $file = BASE_PATH.'/app/Views/'.str_replace('.', '/', $v).'.php';
        $lay = BASE_PATH.'/app/Views/layouts/'.$layout.'.php';
        if (!file_exists($file)) { http_response_code(500); die("Vue introuvable: $file"); }
        if (!file_exists($lay)) { http_response_code(500); die("Layout introuvable: $lay"); }
        ob_start(); extract($d, EXTR_SKIP); require $file; $content = ob_get_clean();
        require $lay;
    }
}