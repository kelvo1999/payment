CREATE DATABASE IF NOT EXISTS payment_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE payment_system;

CREATE TABLE IF NOT EXISTS payment_intents (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(36) NOT NULL UNIQUE,
  order_reference VARCHAR(100) NOT NULL,
  customer_reference VARCHAR(150) NULL,
  customer_email VARCHAR(190) NULL,
  phone_number VARCHAR(15) NULL,
  amount_kes DECIMAL(12,2) NOT NULL,
  payment_currency CHAR(3) NOT NULL DEFAULT 'KES',
  provider_amount DECIMAL(12,2) NULL,
  provider_currency CHAR(3) NULL,
  exchange_rate DECIMAL(14,6) NULL,
  method ENUM('mpesa','paypal') NOT NULL,
  status ENUM('created','pending','paid','failed','cancelled','review') NOT NULL DEFAULT 'created',
  provider_reference VARCHAR(120) NULL,
  provider_checkout_id VARCHAR(120) NULL,
  result_code VARCHAR(30) NULL,
  result_description TEXT NULL,
  raw_callback JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  INDEX idx_order_reference (order_reference),
  INDEX idx_provider_checkout (provider_checkout_id),
  INDEX idx_provider_reference (provider_reference),
  INDEX idx_status_created (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  intent_id BIGINT UNSIGNED NULL,
  provider VARCHAR(20) NOT NULL,
  event_key VARCHAR(150) NOT NULL,
  event_type VARCHAR(80) NOT NULL,
  payload JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_provider_event (provider, event_key),
  CONSTRAINT fk_event_intent FOREIGN KEY (intent_id) REFERENCES payment_intents(id) ON DELETE SET NULL
) ENGINE=InnoDB;
