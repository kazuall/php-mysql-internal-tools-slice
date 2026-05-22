-- 001_init.sql
-- Schéma initial : transactions, rules, belege, transaction_matches
-- Choix de design défendables en entretien :
--   - amount_cents BIGINT : jamais de float pour l'argent
--   - source_hash UNIQUE : idempotence de l'import (rerun safe)
--   - status ENUM : machine à états contrôlée, indexée
--   - FK + InnoDB : intégrité référentielle réelle
--   - utf8mb4 partout : umlauts, accents, sans surprise

CREATE TABLE transactions (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_date  DATE NOT NULL,
  description   VARCHAR(500) NOT NULL,
  amount_cents  BIGINT NOT NULL,
  currency      CHAR(3) NOT NULL DEFAULT 'EUR',
  source_file   VARCHAR(255) NOT NULL,
  source_hash   CHAR(64) NOT NULL,
  status        ENUM('new','classified','matched','review') NOT NULL DEFAULT 'new',
  imported_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_source_hash (source_hash),
  KEY ix_status (status),
  KEY ix_booking_date (booking_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rules (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(120) NOT NULL,
  pattern     VARCHAR(255) NOT NULL,
  target_tag  VARCHAR(60) NOT NULL,
  priority    INT NOT NULL DEFAULT 100,
  active      TINYINT(1) NOT NULL DEFAULT 1,
  KEY ix_priority_active (priority, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE belege (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  beleg_number  VARCHAR(60) NOT NULL,
  beleg_date    DATE NOT NULL,
  vendor        VARCHAR(200) NOT NULL,
  amount_cents  BIGINT NOT NULL,
  file_ref      VARCHAR(255) NULL,
  UNIQUE KEY uq_beleg_number (beleg_number),
  KEY ix_vendor (vendor),
  KEY ix_beleg_date (beleg_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transaction_matches (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  transaction_id  INT UNSIGNED NOT NULL,
  beleg_id        INT UNSIGNED NOT NULL,
  match_type      ENUM('auto','manual') NOT NULL,
  confidence      DECIMAL(4,3) NOT NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_match (transaction_id, beleg_id),
  CONSTRAINT fk_tm_tx FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
  CONSTRAINT fk_tm_bl FOREIGN KEY (beleg_id)       REFERENCES belege(id)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
