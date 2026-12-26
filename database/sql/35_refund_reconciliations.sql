-- Patch 35: run on staging after taking a backup, before enabling reconciliation.
-- No payment or customer credentials are stored in this table.
CREATE TABLE IF NOT EXISTS refund_reconciliations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    provider VARCHAR(16) NOT NULL,
    provider_event_id VARCHAR(128) NOT NULL,
    source VARCHAR(24) NOT NULL,
    amount_cents BIGINT UNSIGNED NOT NULL,
    verified_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY refund_reconciliations_provider_event_unique (provider, provider_event_id),
    KEY refund_reconciliations_order_provider_index (order_id, provider),
    CONSTRAINT refund_reconciliations_order_fk FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
