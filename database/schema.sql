-- =====================================================================
-- HelpDesk Pro - Esquema da Base de Dados
-- Sistema de Gestão de Tickets de Suporte
-- Compatível com MySQL 5.7+ / 8.0+ / MariaDB 10.4+
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `helpdesk_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `helpdesk_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `ticket_history`;
DROP TABLE IF EXISTS `attachments`;
DROP TABLE IF EXISTS `comments`;
DROP TABLE IF EXISTS `tickets`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. Tabela: users
-- Armazena os utilizadores do sistema e os respetivos papéis
-- Papéis: 'user' (cliente/colaborador), 'tecnico', 'admin'
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(120) NOT NULL,
    `email` VARCHAR(160) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('user', 'tecnico', 'admin') NOT NULL DEFAULT 'user',
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Tabela: categories
-- Categorias para classificação temática dos tickets
-- ---------------------------------------------------------------------
CREATE TABLE `categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(80) NOT NULL UNIQUE,
    `descricao` VARCHAR(255) NULL,
    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Tabela: tickets
-- Núcleo dos pedidos de assistência com estados, prioridades e SLA
-- ---------------------------------------------------------------------
CREATE TABLE `tickets` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `titulo` VARCHAR(200) NOT NULL,
    `descricao` TEXT NOT NULL,
    `estado` ENUM('Aberto', 'Em curso', 'Aguarda utilizador', 'Resolvido', 'Fechado') NOT NULL DEFAULT 'Aberto',
    `prioridade` ENUM('Baixa', 'Média', 'Alta', 'Urgente') NOT NULL DEFAULT 'Média',
    `category_id` INT UNSIGNED NOT NULL,
    `criado_por` INT UNSIGNED NOT NULL,
    `atribuido_a` INT UNSIGNED NULL,
    `prazo_sla` DATETIME NULL,
    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `fechado_em` DATETIME NULL,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`criado_por`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`atribuido_a`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_tickets_estado` (`estado`),
    INDEX `idx_tickets_prioridade` (`prioridade`),
    INDEX `idx_tickets_criado_por` (`criado_por`),
    INDEX `idx_tickets_atribuido_a` (`atribuido_a`),
    INDEX `idx_tickets_prazo_sla` (`prazo_sla`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Tabela: comments
-- Comentários públicos ou notas internas da equipa técnica
-- ---------------------------------------------------------------------
CREATE TABLE `comments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `ticket_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `texto` TEXT NOT NULL,
    `interno` TINYINT(1) NOT NULL DEFAULT 0, -- 1 = nota interna (invisível para 'user')
    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_comments_ticket` (`ticket_id`),
    INDEX `idx_comments_interno` (`interno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Tabela: attachments
-- Anexos (ficheiros/imagens) associados ao ticket
-- ---------------------------------------------------------------------
CREATE TABLE `attachments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `ticket_id` INT UNSIGNED NOT NULL,
    `caminho_ficheiro` VARCHAR(255) NOT NULL,
    `nome_original` VARCHAR(255) NOT NULL,
    `tamanho_bytes` INT UNSIGNED NOT NULL DEFAULT 0,
    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE,
    INDEX `idx_attachments_ticket` (`ticket_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. Tabela: ticket_history
-- Rastreamento de auditoria: quem mudou o quê, valor antigo e novo
-- ---------------------------------------------------------------------
CREATE TABLE `ticket_history` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `ticket_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `campo_alterado` VARCHAR(50) NOT NULL,
    `valor_antigo` VARCHAR(255) NULL,
    `valor_novo` VARCHAR(255) NULL,
    `data` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_history_ticket` (`ticket_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

