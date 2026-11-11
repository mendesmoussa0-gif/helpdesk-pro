-- =====================================================================
-- HelpDesk Pro - Instalação Completa (Schema + Seed)
-- Importa a base de dados completa de uma só vez no phpMyAdmin ou MySQL
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `helpdesk_db_atual` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `helpdesk_db_atual`;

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
-- ---------------------------------------------------------------------
CREATE TABLE `categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(80) NOT NULL UNIQUE,
    `descricao` VARCHAR(255) NULL,
    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Tabela: tickets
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
-- ---------------------------------------------------------------------
CREATE TABLE `comments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `ticket_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `texto` TEXT NOT NULL,
    `interno` TINYINT(1) NOT NULL DEFAULT 0,
    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_comments_ticket` (`ticket_id`),
    INDEX `idx_comments_interno` (`interno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Tabela: attachments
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

-- =====================================================================
-- INSERÇÃO DE DADOS DE DEMONSTRAÇÃO
-- =====================================================================

-- Utilizadores (Senhas: admin123, tecnico123, user123)
INSERT INTO `users` (`id`, `nome`, `email`, `password_hash`, `role`, `ativo`, `criado_em`) VALUES
(1, 'Administrador do Sistema', 'admin@helpdesk.local', '$2y$10$P8Cge114DIk/KO3PFZ/qjuAZFsKR7QbuQrmQQfd4ad6M9Sdzd9hk6', 'admin', 1, NOW() - INTERVAL 30 DAY),
(2, 'Técnico Diogo Silva', 'tecnico@helpdesk.local', '$2y$10$VMscFQ0wxMlr1jXN7zUoi.KiTuGH0M0zHCJ838/cKQqvRDWXi8SYe', 'tecnico', 1, NOW() - INTERVAL 25 DAY),
(3, 'Carlos Ferreira (Suporte N2)', 'carlos@helpdesk.local', '$2y$10$VMscFQ0wxMlr1jXN7zUoi.KiTuGH0M0zHCJ838/cKQqvRDWXi8SYe', 'tecnico', 1, NOW() - INTERVAL 20 DAY),
(4, 'João Utilizador', 'user@helpdesk.local', '$2y$10$I.gnCBIICgbS7IA6v2AU9uZqtRBp7qY233333dhgc0nMD6qaiHoHW', 'user', 1, NOW() - INTERVAL 15 DAY),
(5, 'Maria Santos', 'maria@helpdesk.local', '$2y$10$I.gnCBIICgbS7IA6v2AU9uZqtRBp7qY233333dhgc0nMD6qaiHoHW', 'user', 1, NOW() - INTERVAL 10 DAY);

-- Categorias
INSERT INTO `categories` (`id`, `nome`, `descricao`, `criado_em`) VALUES
(1, 'Hardware & Equipamentos', 'Problemas com computadores, monitores, teclados, impressoras e periféricos', NOW() - INTERVAL 30 DAY),
(2, 'Software & Aplicações', 'Erros em programas, instalação de software, Office 365, antivírus', NOW() - INTERVAL 30 DAY),
(3, 'Redes & Conectividade', 'Falhas de Wi-Fi, cabo de rede, VPN corporativa, lentidão na internet', NOW() - INTERVAL 30 DAY),
(4, 'Acessos & Permissões', 'Recuperação de credenciais, permissões de pastas partilhadas, novo colaborador', NOW() - INTERVAL 30 DAY),
(5, 'Outros Serviços', 'Pedidos gerais não categorizados nas áreas anteriores', NOW() - INTERVAL 30 DAY);

-- Tickets
INSERT INTO `tickets` (`id`, `titulo`, `descricao`, `estado`, `prioridade`, `category_id`, `criado_por`, `atribuido_a`, `prazo_sla`, `criado_em`, `atualizado_em`, `fechado_em`) VALUES
(1, 'Monitor principal não liga e pisca luz laranja', 'O ecrã secundário funciona, mas o monitor Dell principal não dá sinal de vídeo após o fim de semana. Já tentei trocar o cabo HDMI.', 'Em curso', 'Alta', 1, 4, 2, NOW() + INTERVAL 4 HOUR, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 3 HOUR, NULL),
(2, 'Acesso bloqueado à pasta partilhada Financeiro', 'Preciso de consultar as faturas do trimestre mas recebo erro de permissão negada no Windows Explorer.', 'Aberto', 'Média', 4, 5, NULL, NOW() + INTERVAL 24 HOUR, NOW() - INTERVAL 5 HOUR, NOW() - INTERVAL 5 HOUR, NULL),
(3, 'VPN corporativa a falhar constantemente', 'A ligação VPN desliga-se a cada 10 minutos quando estou em teletrabalho. O cliente FortiClient apresenta timeout.', 'Aguarda utilizador', 'Alta', 3, 4, 3, NOW() + INTERVAL 8 HOUR, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 2 HOUR, NULL),
(4, 'Portátil com ecrã azul da morte (BSOD) repetitivo', 'O computador reinicia sozinho várias vezes ao dia com o código CRITICAL_PROCESS_DIED. Não consigo trabalhar.', 'Resolvido', 'Urgente', 1, 5, 2, NOW() - INTERVAL 10 HOUR, NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY),
(5, 'Pedido de licença e instalação do Adobe Acrobat Pro', 'Necessito da versão completa para assinar digitalmente e editar minutas contratuais.', 'Fechado', 'Baixa', 2, 4, 3, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY),
(6, 'Internet muito lenta no piso 2 do escritório', 'Vários colegas relatam que as videochamadas congelam quando ligados à rede Wi-Fi Corporativa no 2º andar.', 'Em curso', 'Urgente', 3, 5, 2, NOW() - INTERVAL 1 HOUR, NOW() - INTERVAL 6 HOUR, NOW() - INTERVAL 1 HOUR, NULL);

-- Comentários
INSERT INTO `comments` (`id`, `ticket_id`, `user_id`, `texto`, `interno`, `criado_em`) VALUES
(1, 1, 2, 'Bom dia João. Já verifiquei o modelo do seu monitor. Vou passar na sua secretária às 15h com um cabo DisplayPort para testar.', 0, NOW() - INTERVAL 1 DAY),
(2, 1, 2, '[NOTA INTERNA] Testámos a fonte de alimentação do monitor. Se for problema da placa do ecrã teremos de substituir por um do stock B.', 1, NOW() - INTERVAL 1 DAY),
(3, 3, 3, 'Olá João, podes enviar-nos a versão do Windows e o ficheiro de log gerado pelo FortiClient?', 0, NOW() - INTERVAL 2 HOUR),
(4, 4, 2, 'Substituição do módulo de memória RAM defeituoso efetuada. Testes de stress concluídos com sucesso durante 2 horas.', 0, NOW() - INTERVAL 1 DAY),
(5, 4, 1, '[NOTA INTERNA] Memória substituída ao abrigo da garantia do fornecedor HP.', 1, NOW() - INTERVAL 1 DAY),
(6, 6, 2, 'Iniciada inspeção física ao Access Point AP-PISO2-A. Detetada sobrecarga no canal 6.', 0, NOW() - INTERVAL 1 HOUR),
(7, 6, 3, '[NOTA INTERNA] Recomendo mudar a frequência para 5GHz ou adicionar mais um AP.', 1, NOW() - INTERVAL 45 MINUTE);

-- Histórico de Auditoria
INSERT INTO `ticket_history` (`id`, `ticket_id`, `user_id`, `campo_alterado`, `valor_antigo`, `valor_novo`, `data`) VALUES
(1, 1, 2, 'atribuido_a', 'Nenhum', 'Diogo Silva', NOW() - INTERVAL 1 DAY),
(2, 1, 2, 'estado', 'Aberto', 'Em curso', NOW() - INTERVAL 1 DAY),
(3, 3, 3, 'atribuido_a', 'Nenhum', 'Carlos Ferreira', NOW() - INTERVAL 1 DAY),
(4, 3, 3, 'estado', 'Em curso', 'Aguarda utilizador', NOW() - INTERVAL 2 HOUR),
(5, 4, 2, 'estado', 'Em curso', 'Resolvido', NOW() - INTERVAL 1 DAY),
(6, 5, 3, 'estado', 'Resolvido', 'Fechado', NOW() - INTERVAL 2 DAY),
(7, 6, 2, 'prioridade', 'Alta', 'Urgente', NOW() - INTERVAL 3 HOUR);

