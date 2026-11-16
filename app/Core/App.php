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
        $this->router->dispatch($this->request);
    }
}