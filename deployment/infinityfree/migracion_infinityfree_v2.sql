-- Migración para la versión pública funcional de PREVERIX.
-- Ejecutar dentro de if0_43657642_preverix_demo.

CREATE TABLE IF NOT EXISTS gemini_usage (
    usage_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usage_date DATE NOT NULL,
    usage_key VARCHAR(64) NOT NULL,
    request_count INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (usage_id),
    UNIQUE KEY uq_gemini_usage_date_key (usage_date, usage_key),
    CONSTRAINT chk_gemini_usage_request_count CHECK (request_count >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
