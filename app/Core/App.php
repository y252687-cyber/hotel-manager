<?php
namespace App\Core;
class App {
    private Router $router;
    private Request $request;
    public function __construct() {
        Session::start();
        $this->router = new Router();
        $this->request = new Request();
    }
    public function run(): void {
        foreach (['/app/Routes/auth.php', '/app/Routes/web.php'] as $f) {
            if (file_exists(BASE_PATH.$f)) { $router = $this->router; require BASE_PATH.$f; }
        }

        $path = $this->request->path();
        if ($path !== '/login' && Auth::check()) {
            if (!Auth::revalidate()) {
                header('Location: ' . Env::get('APP_URL') . '/login');
                return;
            }
            // Changement de mot de passe obligatoire à la première connexion
            if (Auth::mustChangePassword() && !in_array($path, ['/change-password', '/logout'], true)) {
                header('Location: ' . Env::get('APP_URL') . '/change-password');
                return;
            }
        }

        $this->router->dispatch($this->request);
    }
}
