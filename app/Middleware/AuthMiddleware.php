<?php

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Env;

class AuthMiddleware
{
    public static function handle(): void
    {
        if (!Auth::check()) {
            $baseUrl = Env::get('APP_URL', 'http://localhost/hotel-manager/public');
            header("Location: {$baseUrl}/login");
            exit;
        }
    }
}