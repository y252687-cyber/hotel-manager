-- Migration 002 — HotelManager SaaS
-- Forfaits, abonnements par hôtel (essai, actif, impayé, suspendu, annulé, expiré),
-- historique des paiements d'abonnement validés par le Super Admin,
-- et codes de permission associés.
-- À exécuter une seule fois sur une base existante (après la migration 001).

CREATE TABLE IF NOT EXISTS plans (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(50) NOT NULL,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255) NULL DEFAULT NULL,
  price_monthly DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  price_yearly DECIMAL(12,2) NULL DEFAULT NULL,
  currency VARCHAR(10) NOT NULL DEFAULT 'FCFA',
  max_rooms INT UNSIGNED NULL DEFAULT NULL,
  max_users INT UNSIGNED NULL DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_plans_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO plans (code, name, description, price_monthly, price_yearly, currency, max_rooms, max_users, is_active, sort_order) VALUES
  ('starter', 'Starter', 'Petit établissement, fonctions essentielles', 15000, 150000, 'FCFA', 10, 3, 1, 1),
  ('pro', 'Pro', 'Établissement en croissance, gestion complète', 35000, 350000, 'FCFA', 30, 10, 1, 2),
  ('business', 'Business', 'Groupes et grands établissements, limites illimitées', 75000, 750000, 'FCFA', NULL, NULL, 1, 3)
ON DUPLICATE KEY UPDATE
  name = VALUES(name), description = VALUES(description),
  price_monthly = VALUES(price_monthly), price_yearly = VALUES(price_yearly),
  max_rooms = VALUES(max_rooms), max_users = VALUES(max_users),
  is_active = VALUES(is_active), sort_order = VALUES(sort_order);

CREATE TABLE IF NOT EXISTS subscriptions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  hotel_id INT UNSIGNED NOT NULL,
  plan_id INT UNSIGNED NOT NULL,
  status ENUM('trial','active','past_due','suspended','cancelled','expired') NOT NULL DEFAULT 'trial',
  billing_interval ENUM('monthly','yearly') NOT NULL DEFAULT 'monthly',
  started_at DATETIME NOT NULL,
  current_period_start DATETIME NULL DEFAULT NULL,
  current_period_end DATETIME NULL DEFAULT NULL,
  trial_ends_at DATETIME NULL DEFAULT NULL,
  grace_ends_at DATETIME NULL DEFAULT NULL,
  cancelled_at DATETIME NULL DEFAULT NULL,
  last_payment_method VARCHAR(50) NULL DEFAULT NULL,
  last_payment_reference VARCHAR(100) NULL DEFAULT NULL,
  last_amount_paid DECIMAL(12,2) NULL DEFAULT NULL,
  notes VARCHAR(255) NULL DEFAULT NULL,
  created_by INT UNSIGNED NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_subscriptions_hotel (hotel_id),
  KEY idx_subscriptions_status_period (status, current_period_end),
  KEY idx_subscriptions_trial_ends (trial_ends_at),
  CONSTRAINT fk_subscriptions_hotel FOREIGN KEY (hotel_id) REFERENCES hotels (id) ON DELETE CASCADE,
  CONSTRAINT fk_subscriptions_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE RESTRICT,
  CONSTRAINT fk_subscriptions_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscription_payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  hotel_id INT UNSIGNED NOT NULL,
  subscription_id INT UNSIGNED NOT NULL,
  plan_id INT UNSIGNED NOT NULL,
  billing_interval ENUM('monthly','yearly') NOT NULL DEFAULT 'monthly',
  months SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  method ENUM('cash','transfer','mobile_money','card','other','manual') NOT NULL DEFAULT 'manual',
  reference VARCHAR(100) NULL DEFAULT NULL,
  paid_at DATETIME NOT NULL,
  valid_from DATETIME NOT NULL,
  valid_to DATETIME NOT NULL,
  validated_by INT UNSIGNED NULL DEFAULT NULL,
  notes VARCHAR(255) NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_subpay_hotel_paid (hotel_id, paid_at),
  KEY idx_subpay_subscription (subscription_id),
  CONSTRAINT fk_subpay_hotel FOREIGN KEY (hotel_id) REFERENCES hotels (id) ON DELETE CASCADE,
  CONSTRAINT fk_subpay_subscription FOREIGN KEY (subscription_id) REFERENCES subscriptions (id) ON DELETE CASCADE,
  CONSTRAINT fk_subpay_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE RESTRICT,
  CONSTRAINT fk_subpay_validator FOREIGN KEY (validated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permissions SaaS
INSERT INTO permissions (code, description) VALUES
  ('subscriptions.manage', 'Gérer les abonnements SaaS (Super Admin)'),
  ('billing.view', 'Voir l''abonnement de l''hôtel')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 1, id FROM permissions WHERE code = 'subscriptions.manage';
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 2, id FROM permissions WHERE code = 'billing.view';

-- Base existante : chaque hôtel reçoit un abonnement Pro actif "legacy"
-- (sans date de fin = accès maintenu, à régulariser depuis l'écran Abonnements).
INSERT INTO subscriptions (hotel_id, plan_id, status, billing_interval, started_at, current_period_start, current_period_end, notes)
SELECT h.id, p.id, 'active', 'monthly', COALESCE(h.created_at, NOW()), COALESCE(h.created_at, NOW()), NULL,
       'Abonnement legacy ajouté par la migration 002'
FROM hotels h
JOIN plans p ON p.code = 'pro'
WHERE NOT EXISTS (SELECT 1 FROM subscriptions s WHERE s.hotel_id = h.id);
