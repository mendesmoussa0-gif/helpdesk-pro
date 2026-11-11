-- =====================================================================
-- HelpDesk Pro - Dados Iniciais de Demonstração (Seed)
-- Credenciais de teste:
-- Admin:      admin@helpdesk.local    / admin123
-- Técnico 1:  tecnico@helpdesk.local   / tecnico123
-- Técnico 2:  carlos@helpdesk.local    / tecnico123
-- Utilizador: user@helpdesk.local     / user123
-- Utilizador: maria@helpdesk.local    / user123
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `helpdesk_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `helpdesk_db`;

-- Desativar temporariamente verificações de chave estrangeira
SET FOREIGN_KEY_CHECKS = 0;
DELETE FROM `ticket_history`;
DELETE FROM `attachments`;
DELETE FROM `comments`;
DELETE FROM `tickets`;
DELETE FROM `categories`;
DELETE FROM `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Inserir Utilizadores
-- ---------------------------------------------------------------------
INSERT INTO `users` (`id`, `nome`, `email`, `password_hash`, `role`, `ativo`, `criado_em`) VALUES
(1, 'Administrador do Sistema', 'admin@helpdesk.local', '$2y$10$b/q9YgEikyZPxnNB4wVxvuPMMyHAbODmdRGAocIIOdj3xOYR7y1xC', 'admin', 1, NOW() - INTERVAL 30 DAY),
(2, 'Técnico Diogo Silva', 'tecnico@helpdesk.local', '$2y$10$aKHTS9qCNFh.zlGBpolqwOqB0fIe.az4qOHk/emutkam6F.WEkBpa', 'tecnico', 1, NOW() - INTERVAL 25 DAY),
(3, 'Carlos Ferreira (Suporte N2)', 'carlos@helpdesk.local', '$2y$10$aKHTS9qCNFh.zlGBpolqwOqB0fIe.az4qOHk/emutkam6F.WEkBpa', 'tecnico', 1, NOW() - INTERVAL 20 DAY),
(4, 'João Utilizador', 'user@helpdesk.local', '$2y$10$OnqWy3tIsNFOEySC0mWBg.IBzEvqmH4YpAE3F6LvAnyZQBBfzy36G', 'user', 1, NOW() - INTERVAL 15 DAY),
(5, 'Maria Santos', 'maria@helpdesk.local', '$2y$10$OnqWy3tIsNFOEySC0mWBg.IBzEvqmH4YpAE3F6LvAnyZQBBfzy36G', 'user', 1, NOW() - INTERVAL 10 DAY);

-- ---------------------------------------------------------------------
-- Inserir Categorias
-- ---------------------------------------------------------------------
INSERT INTO `categories` (`id`, `nome`, `descricao`, `criado_em`) VALUES
(1, 'Hardware & Equipamentos', 'Problemas com computadores, monitores, teclados, impressoras e periféricos', NOW() - INTERVAL 30 DAY),
(2, 'Software & Aplicações', 'Erros em programas, instalação de software, Office 365, antivírus', NOW() - INTERVAL 30 DAY),
(3, 'Redes & Conectividade', 'Falhas de Wi-Fi, cabo de rede, VPN corporativa, lentidão na internet', NOW() - INTERVAL 30 DAY),
(4, 'Acessos & Permissões', 'Recuperação de credenciais, permissões de pastas partilhadas, novo colaborador', NOW() - INTERVAL 30 DAY),
(5, 'Outros Serviços', 'Pedidos gerais não categorizados nas áreas anteriores', NOW() - INTERVAL 30 DAY);

-- ---------------------------------------------------------------------
-- Inserir Tickets com diferentes estados, prioridades e prazos SLA
-- ---------------------------------------------------------------------
INSERT INTO `tickets` (`id`, `titulo`, `descricao`, `estado`, `prioridade`, `category_id`, `criado_por`, `atribuido_a`, `prazo_sla`, `criado_em`, `atualizado_em`, `fechado_em`) VALUES
(1, 'Monitor principal não liga e pisca luz laranja', 'O ecrã secundário funciona, mas o monitor Dell principal não dá sinal de vídeo após o fim de semana. Já tentei trocar o cabo HDMI.', 'Em curso', 'Alta', 1, 4, 2, NOW() + INTERVAL 4 HOUR, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 3 HOUR, NULL),
(2, 'Acesso bloqueado à pasta partilhada Financeiro', 'Preciso de consultar as faturas do trimestre mas recebo erro de permissão negada no Windows Explorer.', 'Aberto', 'Média', 4, 5, NULL, NOW() + INTERVAL 24 HOUR, NOW() - INTERVAL 5 HOUR, NOW() - INTERVAL 5 HOUR, NULL),
(3, 'VPN corporativa a falhar constantemente', 'A ligação VPN desliga-se a cada 10 minutos quando estou em teletrabalho. O cliente FortiClient apresenta timeout.', 'Aguarda utilizador', 'Alta', 3, 4, 3, NOW() + INTERVAL 8 HOUR, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 2 HOUR, NULL),
(4, 'Portátil com ecrã azul da morte (BSOD) repetitivo', 'O computador reinicia sozinho várias vezes ao dia com o código CRITICAL_PROCESS_DIED. Não consigo trabalhar.', 'Resolvido', 'Urgente', 1, 5, 2, NOW() - INTERVAL 10 HOUR, NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY),
(5, 'Pedido de licença e instalação do Adobe Acrobat Pro', 'Necessito da versão completa para assinar digitalmente e editar minutas contratuais.', 'Fechado', 'Baixa', 2, 4, 3, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY),
(6, 'Internet muito lenta no piso 2 do escritório', 'Vários colegas relatam que as videochamadas congelam quando ligados à rede Wi-Fi Corporativa no 2º andar.', 'Em curso', 'Urgente', 3, 5, 2, NOW() - INTERVAL 1 HOUR, NOW() - INTERVAL 6 HOUR, NOW() - INTERVAL 1 HOUR, NULL);

-- ---------------------------------------------------------------------
-- Inserir Comentários e Notas Internas
-- ---------------------------------------------------------------------
INSERT INTO `comments` (`id`, `ticket_id`, `user_id`, `texto`, `interno`, `criado_em`) VALUES
(1, 1, 2, 'Bom dia João. Já verifiquei o modelo do seu monitor. Vou passar na sua secretária às 15h com um cabo DisplayPort para testar.', 0, NOW() - INTERVAL 1 DAY),
(2, 1, 2, '[NOTA INTERNA] Testámos a fonte de alimentação do monitor. Se for problema da placa do ecrã teremos de substituir por um do stock B.', 1, NOW() - INTERVAL 1 DAY),
(3, 3, 3, 'Olá João, podes enviar-nos a versão do Windows e o ficheiro de log gerado pelo FortiClient?', 0, NOW() - INTERVAL 2 HOUR),
(4, 4, 2, 'Substituição do módulo de memória RAM defeituoso efetuada. Testes de stress concluídos com sucesso durante 2 horas.', 0, NOW() - INTERVAL 1 DAY),
(5, 4, 1, '[NOTA INTERNA] Memória substituída ao abrigo da garantia do fornecedor HP.', 1, NOW() - INTERVAL 1 DAY),
(6, 6, 2, 'Iniciada inspeção física ao Access Point AP-PISO2-A. Detetada sobrecarga no canal 6.', 0, NOW() - INTERVAL 1 HOUR),
(7, 6, 3, '[NOTA INTERNA] Recomendo mudar a frequência para 5GHz ou adicionar mais um AP.', 1, NOW() - INTERVAL 45 MINUTE);

-- ---------------------------------------------------------------------
-- Inserir Histórico de Auditoria (ticket_history)
-- ---------------------------------------------------------------------
INSERT INTO `ticket_history` (`id`, `ticket_id`, `user_id`, `campo_alterado`, `valor_antigo`, `valor_novo`, `data`) VALUES
(1, 1, 2, 'atribuido_a', 'Nenhum', 'Diogo Silva', NOW() - INTERVAL 1 DAY),
(2, 1, 2, 'estado', 'Aberto', 'Em curso', NOW() - INTERVAL 1 DAY),
(3, 3, 3, 'atribuido_a', 'Nenhum', 'Carlos Ferreira', NOW() - INTERVAL 1 DAY),
(4, 3, 3, 'estado', 'Em curso', 'Aguarda utilizador', NOW() - INTERVAL 2 HOUR),
(5, 4, 2, 'estado', 'Em curso', 'Resolvido', NOW() - INTERVAL 1 DAY),
(6, 5, 3, 'estado', 'Resolvido', 'Fechado', NOW() - INTERVAL 2 DAY),
(7, 6, 2, 'prioridade', 'Alta', 'Urgente', NOW() - INTERVAL 3 HOUR);

