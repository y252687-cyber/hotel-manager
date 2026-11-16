<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Csrf;
use App\Core\Auth;
use App\Core\Env;
use App\Core\View;

class AuthController extends Controller
{
    public function showLogin(Request $r): void
    {
        if (Auth::check()) {
            // Si déjà connecté, on redirige selon le rôle
            if (Auth::roleId() === 1) {
                $this->redirect(Env::get('APP_URL') . '/admin/dashboard');
            } else {
                $this->redirect(Env::get('APP_URL') . '/dashboard');
            }
        }

        View::renderWithLayout('auth/login', 'auth', [
            'csrfField' => Csrf::field(),
            'error'     => Session::flash('error'),
        ]);
    }

    public function login(Request $r): void
    {
        Csrf::check();

        $email = trim((string) $r->post('email', ''));
        $pass  = (string) $r->post('password', '');

        if (!$email || !$pass) {
            Session::flash('error', 'Champs requis.');
            $this->redirect(Env::get('APP_URL') . '/login');
        }

        if (Auth::attempt($email, $pass)) {
            // Redirection selon le rôle
            if (Auth::roleId() === 1) {
                $this->redirect(Env::get('APP_URL') . '/admin/dashboard');
            } else {
                $this->redirect(Env::get('APP_URL') . '/dashboard');
            }
        }

        Session::flash('error', 'Identifiants incorrects.');
        $this->redirect(Env::get('APP_URL') . '/login');
    }

    public function logout(Request $r): void
    {
        Auth::logout();
        $this->redirect(Env::get('APP_URL') . '/login');
    }
}