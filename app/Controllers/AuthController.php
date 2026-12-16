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
        Csrf::check();
        Auth::logout();
        $this->redirect(Env::get('APP_URL') . '/login');
    }

    public function showChangePassword(Request $r): void
    {
        if (!Auth::check()) {
            $this->redirect(Env::get('APP_URL') . '/login');
        }
        View::renderWithLayout('auth/change-password', 'auth', [
            'csrfField' => Csrf::field(),
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
            'forced' => Auth::mustChangePassword(),
        ]);
    }

    public function changePassword(Request $r): void
    {
        if (!Auth::check()) {
            $this->redirect(Env::get('APP_URL') . '/login');
        }
        Csrf::check();

        $current = (string) $r->post('current_password', '');
        $new = (string) $r->post('new_password', '');
        $confirm = (string) $r->post('confirm_password', '');

        if (!self::passwordPolicyOk($new)) {
            Session::flash('error', 'Mot de passe trop faible : 10 caractères minimum, avec au moins une lettre et un chiffre.');
            $this->redirect(Env::get('APP_URL') . '/change-password');
        }
        if ($new !== $confirm) {
            Session::flash('error', 'La confirmation ne correspond pas au nouveau mot de passe.');
            $this->redirect(Env::get('APP_URL') . '/change-password');
        }
        if (!Auth::changePassword((int) Auth::id(), $current, $new)) {
            Session::flash('error', 'Mot de passe actuel incorrect.');
            $this->redirect(Env::get('APP_URL') . '/change-password');
        }

        Session::flash('success', 'Mot de passe mis à jour.');
        $this->redirect(Env::get('APP_URL') . (Auth::roleId() === 1 ? '/admin/dashboard' : '/dashboard'));
    }

    public static function passwordPolicyOk(string $password): bool
    {
        return strlen($password) >= 10
            && preg_match('/[A-Za-z]/', $password) === 1
            && preg_match('/[0-9]/', $password) === 1;
    }
}