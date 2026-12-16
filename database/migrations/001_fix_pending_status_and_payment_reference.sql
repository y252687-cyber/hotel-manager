-- Migration 001 — HotelManager
-- 1) Ajoute le statut 'pending' à stays (absent de l'ancien enum : les séjours
--    en attente étaient stockés avec le statut vide '').
-- 2) Référence de transaction sur les paiements (rapprochement Mobile Money / virement).
-- 3) Permissions granulaires complémentaires + index utiles.
-- À exécuter une seule fois sur une base existante : mysql -u <user> -p <hotel_manager> < 001_...sql

ALTER TABLE stays
  MODIFY status ENUM('pending','active','closed','cancelled') NOT NULL DEFAULT 'pending';

UPDATE stays SET status = 'pending' WHERE status = '';

ALTER TABLE payments
  ADD COLUMN reference VARCHAR(100) NULL DEFAULT NULL AFTER method;

INSERT INTO permissions (code, description) VALUES
  ('stays.extend', 'Prolonger un séjour'),
  ('stays.cancel', 'Annuler un séjour en attente'),
  ('reservations.checkin', 'Enregistrer une arrivée de réservation'),
  ('clients.create', 'Créer un client'),
  ('clients.edit', 'Modifier un client'),
  ('clients.delete', 'Supprimer un client'),
  ('settings.manage', 'Gérer les paramètres de l\'hôtel')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 2, id FROM permissions WHERE code IN ('stays.extend','stays.cancel','reservations.checkin','clients.create','clients.edit','clients.delete','settings.manage');
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 3, id FROM permissions WHERE code IN ('stays.extend','stays.cancel','reservations.checkin','clients.create','clients.edit');
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 4, id FROM permissions WHERE code IN ('stays.extend','stays.cancel','reservations.checkin','clients.create','clients.edit');

ALTER TABLE login_attempts ADD INDEX idx_login_attempts_email_success_at (email, success, attempted_at);
ALTER TABLE stays ADD INDEX idx_stays_hotel_room_status (hotel_id, room_id, status);
ALTER TABLE clients ADD INDEX idx_clients_hotel_phone (hotel_id, phone);
