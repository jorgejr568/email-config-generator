-- Tables for the email config tutorial generator.
-- Prefix is configurable via DB_TABLE_PREFIX; this file uses CE_ as the legacy default.

CREATE TABLE IF NOT EXISTS `CE_grupos` (
    `id_grupo` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `CE_tutoriais` (
    `id_tutorial` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(160) NOT NULL,
    `grupo` INT UNSIGNED NOT NULL,
    `status` ENUM('OK','VERIFICANDO','EM_DESENVOLVIMENTO','INDISPONIVEL') NOT NULL DEFAULT 'EM_DESENVOLVIMENTO',
    CONSTRAINT `fk_tut_grupo` FOREIGN KEY (`grupo`) REFERENCES `CE_grupos`(`id_grupo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `CE_log` (
    `id_log` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL,
    `tutorial` INT UNSIGNED NOT NULL,
    `data_hora` DATETIME NOT NULL,
    `IP` VARCHAR(64) NOT NULL,
    INDEX `idx_log_tutorial` (`tutorial`),
    CONSTRAINT `fk_log_tutorial` FOREIGN KEY (`tutorial`) REFERENCES `CE_tutoriais`(`id_tutorial`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `CE_analytics` (
    `id_analytic` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `id_log` INT UNSIGNED NOT NULL,
    `funcionou` TINYINT(1) NOT NULL,
    INDEX `idx_an_log` (`id_log`),
    CONSTRAINT `fk_an_log` FOREIGN KEY (`id_log`) REFERENCES `CE_log`(`id_log`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
