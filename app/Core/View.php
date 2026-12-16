<?php
namespace App\Core;
class View {
    public static function render(string $v, array $d = []): void {
        $file = BASE_PATH.'/app/Views/'.str_replace('.', '/', $v).'.php';
        if (!file_exists($file)) { error_log("[view] Vue introuvable: $file"); http_response_code(500); die("Erreur d'affichage."); }
        extract($d, EXTR_SKIP); require $file;
    }
    public static function renderWithLayout(string $v, string $layout, array $d = []): void {
        $file = BASE_PATH.'/app/Views/'.str_replace('.', '/', $v).'.php';
        $lay = BASE_PATH.'/app/Views/layouts/'.$layout.'.php';
        if (!file_exists($file)) { error_log("[view] Vue introuvable: $file"); http_response_code(500); die("Erreur d'affichage."); }
        if (!file_exists($lay)) { error_log("[view] Layout introuvable: $lay"); http_response_code(500); die("Erreur d'affichage."); }
        ob_start(); extract($d, EXTR_SKIP); require $file; $content = ob_get_clean();
        require $lay;
    }
}
