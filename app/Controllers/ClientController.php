<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Csrf;
use App\Core\Auth;
use App\Core\Env;
use App\Core\View;
use App\Models\Client;

class ClientController extends Controller
{
    public function index(Request $r): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');

        $hotelId = Auth::hotelId();
        $search = trim((string) $r->get('search', ''));

        View::renderWithLayout('clients/index', 'app', [
            'action'   => 'list',
            'clients'  => Client::all($hotelId, $search),
            'search'   => $search,
            'csrfField'=> '',
            'client'   => null,
            'error'    => Session::flash('error'),
            'success'  => Session::flash('success'),
        ]);
    }

    public function create(Request $r): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');

        View::renderWithLayout('clients/index', 'app', [
            'action'   => 'create',
            'client'   => null,
            'clients'  => [],
            'search'   => '',
            'csrfField'=> Csrf::field(),
            'error'    => Session::flash('error'),
            'success'  => null,
        ]);
    }

    public function store(Request $r): void
    {
        if (!Auth::check()) {
            if ($r->isAjax()) {
                header('Content-Type: application/json');
                http_response_code(401);
                echo json_encode(['error' => 'Session expirée.']);
                exit;
            }
            $this->redirect(Env::get('APP_URL') . '/login');
        }
        Csrf::check();

        $data = $this->validate($r);
        if (is_string($data)) {
            if ($r->isAjax()) {
                header('Content-Type: application/json');
                http_response_code(422);
                echo json_encode(['error' => $data]);
                exit;
            }
            Session::flash('error', $data);
            $this->redirect(Env::get('APP_URL') . '/clients/create');
        }

        $data['hotel_id'] = Auth::hotelId();
        $clientId = Client::create($data);

        // Si requête AJAX, on renvoie du JSON pour la modale
        if ($r->isAjax()) {
            header('Content-Type: application/json');
            echo json_encode([
                'id'    => $clientId,
                'name'  => trim($data['first_name'] . ' ' . $data['last_name']),
                'phone' => $data['phone'] ?? '',
            ]);
            exit;
        }

        Session::flash('success', 'Client créé avec succès.');
        $this->redirect(Env::get('APP_URL') . '/clients');
    }

    public function edit(Request $r, int $id): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');

        $client = Client::find($id, Auth::hotelId());
        if (!$client) {
            Session::flash('error', 'Client introuvable.');
            $this->redirect(Env::get('APP_URL') . '/clients');
        }

        View::renderWithLayout('clients/index', 'app', [
            'action'   => 'edit',
            'client'   => $client,
            'clients'  => [],
            'search'   => '',
            'csrfField'=> Csrf::field(),
            'error'    => Session::flash('error'),
            'success'  => null,
        ]);
    }

    public function update(Request $r, int $id): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        Csrf::check();

        $data = $this->validate($r);
        if (is_string($data)) {
            Session::flash('error', $data);
            $this->redirect(Env::get('APP_URL') . '/clients/' . $id . '/edit');
        }

        Client::update($id, Auth::hotelId(), $data);
        Session::flash('success', 'Client mis à jour.');
        $this->redirect(Env::get('APP_URL') . '/clients');
    }

    public function destroy(Request $r, int $id): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        Csrf::check();

        if (Client::delete($id, Auth::hotelId())) {
            Session::flash('success', 'Client supprimé.');
        } else {
            Session::flash('error', 'Impossible : ce client a des séjours enregistrés.');
        }
        $this->redirect(Env::get('APP_URL') . '/clients');
    }

    private function validate(Request $r)
    {
        $firstName = trim((string) $r->post('first_name', ''));
        $lastName  = trim((string) $r->post('last_name', ''));
        $phone     = trim((string) $r->post('phone', ''));

        if (empty($firstName)) return 'Le prénom est obligatoire.';
        if (empty($lastName)) return 'Le nom est obligatoire.';
        if (empty($phone)) return 'Le numéro de téléphone est obligatoire.';
        if (strlen($firstName) > 100 || strlen($lastName) > 100 || strlen($phone) > 30) return 'Champs trop longs.';
        $email=trim((string) $r->post('email', ''));
        if ($email !== '' && (strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false)) return 'Adresse email invalide.';
        if (strlen(trim((string) $r->post('id_document_type', ''))) > 50) return 'Type de pièce trop long.';
        if (strlen(trim((string) $r->post('id_document_number', ''))) > 100) return 'Numéro de pièce trop long.';
        if (strlen(trim((string) $r->post('address', ''))) > 255) return 'Adresse trop longue.';

        return [
            'first_name'         => $firstName,
            'last_name'          => $lastName,
            'phone'              => $phone,
            'email'              => trim((string) $r->post('email', '')),
            'id_document_type'   => trim((string) $r->post('id_document_type', '')),
            'id_document_number' => trim((string) $r->post('id_document_number', '')),
            'address'            => trim((string) $r->post('address', '')),
            'notes'              => trim((string) $r->post('notes', '')),
        ];
    }
}