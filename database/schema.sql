-- Tables for the email config tutorial generator (MySQL/MariaDB).
-- Prefix is configurable via DB_TABLE_PREFIX; this file uses CE_ as the legacy default.
-- The tutorial catalog (templates/tutorials/*.html.twig) is the source of truth for
-- which tutorials exist; only the log + analytics tables are persisted.

CREATE TABLE IF NOT EXISTS `CE_log` (
    `id_log` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL,
    `tutorial` VARCHAR(64) NOT NULL,
    `data_hora` DATETIME NOT NULL,
    `IP` VARCHAR(64) NOT NULL,
    INDEX `idx_log_tutorial` (`tutorial`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `CE_analytics` (
    `id_analytic` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `id_log` INT UNSIGNED NOT NULL,
    `funcionou` TINYINT(1) NOT NULL,
    INDEX `idx_an_log` (`id_log`),
    CONSTRAINT `fk_an_log` FOREIGN KEY (`id_log`) REFERENCES `CE_log`(`id_log`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
