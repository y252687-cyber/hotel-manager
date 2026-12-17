# HotelManager

Application web de gestion hôtelière **multi-établissements**, en PHP natif (8.2+),
HTML/CSS/JS et MySQL/MariaDB. Elle permet à une plateforme de gérer plusieurs
hôtels, et au personnel de chaque hôtel (selon son rôle) de gérer au quotidien :
clients, séjours à l'heure (« passage ») ou à la nuitée, réservations,
chambres et catégories, encaissements avec reçus PDF, dépenses et rapports.

## Modèle SaaS (abonnement)

Chaque hôtel créé par le Super Admin démarre avec un **essai gratuit de 14 jours**
(forfait Pro). Le Super Admin active ou renouvelle ensuite l'abonnement depuis
**Administration → Abonnements** (forfait, durée, moyen de paiement et référence
saisis manuellement — paiement en ligne automatisé à brancher ensuite).
À l'échéance, l'hôtel passe en « impayé » avec **7 jours de grâce**, puis est
**suspendu** (connexion refusée, données conservées). Les limites du forfait
(nombre de chambres et d'utilisateurs actifs) sont appliquées automatiquement.
L'admin de l'hôtel consulte son forfait et son historique via **Abonnement**.

## Rôles

| Rôle | Accès |
|---|---|
| Super Admin | Plateforme complète : création des hôtels et des comptes, activation/suspension |
| Admin Hôtel | Son établissement, son personnel, ses paramètres |
| Gestionnaire | Opérations de l'hôtel (séjours, chambres, clients, réservations, paiements) |
| Réceptionniste | Réception : séjours, encaissements, réservations, clients |
| Comptable | Paiements, dépenses, rapports |

Les droits sont granulaires (table `permissions`) et vérifiés **côté serveur**
sur chaque route. Un hôtel suspendu ne peut plus se connecter.

## Prérequis

- PHP ≥ 8.2 avec les extensions `pdo_mysql`, `mbstring`, `dom`, `xml`, `zip`
- MySQL 8 / MariaDB 10.4+ (ou serveur équivalent)
- Apache avec `mod_rewrite` (XAMPP convient en développement)
- Composer 2

## Installation

1. Récupérer le code et installer les dépendances :

   ```bash
   composer install
   ```

2. Créer la base de données (deux façons) :
   - **Installation neuve** : importer `database/schema.sql`, puis `database/seed.sql`
     (rôles, permissions et forfaits de référence).
   - **Base existante antérieure** : appliquer dans l'ordre, une seule fois,
     `database/migrations/001_fix_pending_status_and_payment_reference.sql` puis
     `database/migrations/002_saas_subscriptions.sql`, **avant** de déployer le code
     (l'accès des hôtels est conditionné à la présence d'un abonnement valide).

3. Copier la configuration et l'adapter (ne jamais committer `.env`) :

   ```bash
   cp .env.example .env
   ```

   `APP_URL` est l'URL publique de l'application, **sans slash final**,
   et doit pointer vers le dossier `public/` (voir « Sécurité » ci-dessous).

4. Créer le premier compte Super Admin (mot de passe haché généré en local) :

   ```bash
   php -r "echo password_hash('VOTRE_MOT_DE_PASSE_FORT', PASSWORD_DEFAULT);"
   ```

   ```sql
   INSERT INTO users (hotel_id, role_id, first_name, last_name, email, password_hash, is_active, must_change_password)
   VALUES (NULL, 1, 'Super', 'Admin', 'admin@votre-domaine', '<hash généré ci-dessus>', 1, 1);
   ```

5. Servir le dossier `public/` (Apache : document root = `public/` ;
   en développement XAMPP : `http://localhost/hotel-manager/public`).

## Sécurité (déploiement)

- **Document root = `public/` uniquement.** La racine du projet contient
  `.env`, le code et les sessions : des `.htaccess` de protection sont fournis
  en défense en profondeur, mais ils ne remplacent pas un bon document root.
- `APP_DEBUG=false` en production (erreurs journalisées dans `storage/logs/`,
  jamais affichées). `APP_DEBUG=true` uniquement en développement.
- HTTPS obligatoire en production (les cookies de session sont alors marqués
  `Secure` automatiquement). Idéalement, `SESSION_PATH` hors racine web.
- Sauvegardes régulières de la base (voir `storage/backups/`, ignoré par Git).

## Développement

- Point d'entrée : `public/index.php` → `App\Core\App` → routeur (`app/Routes/`).
- Contrôleurs : `app/Controllers/`, modèles : `app/Models/`, vues : `app/Views/`.
- Les montants sont en FCFA. Les reçus PDF (80 mm) sont générés avec Dompdf.
