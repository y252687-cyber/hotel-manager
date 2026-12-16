<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Csrf;
use App\Core\Auth;
use App\Core\Env;
use App\Core\View;
use App\Models\RoomCategory;

class RoomCategoryController extends Controller
{
    public function index(Request $r): void {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL').'/login');
        View::renderWithLayout('categories/index', 'app', [
            'action'     => 'list',
            'categories' => RoomCategory::all(Auth::hotelId()),
            'success'    => Session::flash('success'),
            'error'      => Session::flash('error'),
            'csrfField'  => '',
            'category'   => null,
        ]);
    }

    public function create(Request $r): void {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL').'/login');
        View::renderWithLayout('categories/index', 'app', [
            'action'     => 'create',
            'category'   => null,
            'categories' => [],
            'csrfField'  => Csrf::field(),
            'error'      => Session::flash('error'),
            'success'    => null,
        ]);
    }

    public function edit(Request $r, int $id): void {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL').'/login');
        $c = RoomCategory::find($id, Auth::hotelId());
        if (!$c) {
            Session::flash('error', 'Catégorie introuvable.');
            $this->redirect(Env::get('APP_URL').'/categories');
        }
        View::renderWithLayout('categories/index', 'app', [
            'action'     => 'edit',
            'category'   => $c,
            'categories' => [],
            'csrfField'  => Csrf::field(),
            'error'      => Session::flash('error'),
            'success'    => null,
        ]);
    }

    public function store(Request $r): void {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL').'/login');
        Csrf::check();
        $n = trim((string) $r->post('name','')); $d = trim((string) $r->post('description',''));
        $p = (float) $r->post('base_price',0); $c = (int) $r->post('capacity',1);
        if (!$n || $p <= 0 || $c < 1) {
            Session::flash('error', 'Champs invalides.');
            $this->redirect(Env::get('APP_URL').'/categories/create');
        }
        RoomCategory::create(['hotel_id' => Auth::hotelId(), 'name' => $n, 'description' => $d, 'base_price' => $p, 'capacity' => $c]);
        Session::flash('success', 'Catégorie créée.');
        $this->redirect(Env::get('APP_URL').'/categories');
    }

    public function update(Request $r, int $id): void {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL').'/login');
        Csrf::check();
        $n = trim((string) $r->post('name','')); $d = trim((string) $r->post('description',''));
        $p = (float) $r->post('base_price',0); $c = (int) $r->post('capacity',1);
        if (!$n || $p <= 0 || $c < 1 || $c > 50 || strlen($n) > 100 || strlen($d) > 255) {
            Session::flash('error', 'Champs invalides.');
            $this->redirect(Env::get('APP_URL').'/categories/'.$id.'/edit');
        }
        RoomCategory::update($id, Auth::hotelId(), ['name' => $n, 'description' => $d, 'base_price' => $p, 'capacity' => $c]);
        Session::flash('success', 'Catégorie mise à jour.');
        $this->redirect(Env::get('APP_URL').'/categories');
    }

    public function destroy(Request $r, int $id): void {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL').'/login');
        Csrf::check();
        if (RoomCategory::delete($id, Auth::hotelId())) {
            Session::flash('success', 'Catégorie supprimée.');
        } else {
            Session::flash('error', 'Impossible : des chambres utilisent cette catégorie.');
        }
        $this->redirect(Env::get('APP_URL').'/categories');
    }
}