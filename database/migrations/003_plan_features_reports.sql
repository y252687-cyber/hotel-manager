-- Migration 003 : differenciation des forfaits par fonctionnalites
-- et journal des rapports envoyes aux proprietaires.
-- Les fonctionnalites sont stockees en JSON (tableau de cles) dans plans.features.

ALTER TABLE `plans`
    ADD COLUMN `features` JSON NULL AFTER `description`;

-- Starter : gestion de base sur place, aucune fonctionnalite avancee
UPDATE `plans` SET `features` = JSON_ARRAY()
WHERE `code` = 'starter';

-- Pro : rapport quotidien au proprietaire, prolongation encaissee, exports CSV
UPDATE `plans` SET `features` = JSON_ARRAY(
    'daily_owner_report',
    'stay_extend_billing',
    'exports_csv'
) WHERE `code` = 'pro';

-- Business : tout Pro + rapport hebdomadaire, rapports detailles, support prioritaire
UPDATE `plans` SET `features` = JSON_ARRAY(
    'daily_owner_report',
    'weekly_owner_report',
    'stay_extend_billing',
    'exports_csv',
    'advanced_reports',
    'priority_support'
) WHERE `code` = 'business';

CREATE TABLE `daily_reports` (
    `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
    `hotel_id` int(10) unsigned NOT NULL,
    `period` enum('daily','weekly') NOT NULL DEFAULT 'daily',
    `report_date` date NOT NULL,
    `recipient` varchar(255) NOT NULL,
    `sent` tinyint(1) NOT NULL DEFAULT 0,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_dr_hotel` (`hotel_id`),
    KEY `idx_dr_date` (`report_date`),
    CONSTRAINT `fk_dr_hotel` FOREIGN KEY (`hotel_id`) REFERENCES `hotels` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
