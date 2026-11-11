<?php
/**
 * Serviço Principal de Tickets, SLA, Comentários, Anexos e Auditoria
 */

class TicketService {
    // Prazos de SLA recomendados por prioridade (em horas)
    const SLA_HOURS = [
        'Urgente' => 4,
        'Alta'    => 8,
        'Média'   => 24,
        'Baixa'   => 48,
    ];

    /**
     * Obter lista filtrada de tickets
     */
    public static function all(array $filters = [], ?int $userId = null, string $role = 'user'): array {
        $db = Database::getConnection();

        $sql = "SELECT t.*, 
                       c.nome AS categoria_nome, 
                       u_criador.nome AS criador_nome, 
                       u_criador.email AS criador_email,
                       u_tecnico.nome AS tecnico_nome
                FROM tickets t
                INNER JOIN categories c ON c.id = t.category_id
                INNER JOIN users u_criador ON u_criador.id = t.criado_por
                LEFT JOIN users u_tecnico ON u_tecnico.id = t.atribuido_a
                WHERE 1=1";

        $params = [];

        // Regra de perfil: utilizadores normais só veem os seus tickets
        if ($role === 'user' && $userId !== null) {
            $sql .= " AND t.criado_por = ?";
            $params[] = $userId;
        }

        // Filtro por Estado
        if (!empty($filters['estado'])) {
            $sql .= " AND t.estado = ?";
            $params[] = $filters['estado'];
        }

        // Filtro por Prioridade
        if (!empty($filters['prioridade'])) {
            $sql .= " AND t.prioridade = ?";
            $params[] = $filters['prioridade'];
        }

        // Filtro por Categoria
        if (!empty($filters['category_id'])) {
            $sql .= " AND t.category_id = ?";
            $params[] = (int)$filters['category_id'];
        }

        // Filtro por Técnico Atribuído
        if (!empty($filters['atribuido_a'])) {
            if ($filters['atribuido_a'] === 'unassigned') {
                $sql .= " AND t.atribuido_a IS NULL";
            } elseif ($filters['atribuido_a'] === 'me' && $userId !== null) {
                $sql .= " AND t.atribuido_a = ?";
                $params[] = $userId;
            } else {
                $sql .= " AND t.atribuido_a = ?";
                $params[] = (int)$filters['atribuido_a'];
            }
        }

        // Pesquisa de texto livre
        if (!empty($filters['search'])) {
            $searchTerm = '%' . trim($filters['search']) . '%';
            $sql .= " AND (t.titulo LIKE ? OR t.descricao LIKE ? OR u_criador.nome LIKE ?)";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $sql .= " ORDER BY t.criado_em DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Procurar ticket por ID com dados relacionados
     */
    public static function find(int $id): ?array {
        $db = Database::getConnection();
        $sql = "SELECT t.*, 
                       c.nome AS categoria_nome, 
                       u_criador.nome AS criador_nome, 
                       u_criador.email AS criador_email,
                       u_criador.role AS criador_role,
                       u_tecnico.nome AS tecnico_nome,
                       u_tecnico.email AS tecnico_email
                FROM tickets t
                INNER JOIN categories c ON c.id = t.category_id
                INNER JOIN users u_criador ON u_criador.id = t.criado_por
                LEFT JOIN users u_tecnico ON u_tecnico.id = t.atribuido_a
                WHERE t.id = ? LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Criar novo ticket com cálculo de SLA e anexo opcional
     */
    public static function create(string $titulo, string $descricao, int $categoryId, string $prioridade, int $criadoPor, ?array $file = null): int {
        $db = Database::getConnection();

        $validPriorities = ['Baixa', 'Média', 'Alta', 'Urgente'];
        if (!in_array($prioridade, $validPriorities, true)) {
            $prioridade = 'Média';
        }

        // Calcular Prazo SLA automaticamente
        $slaHours = self::SLA_HOURS[$prioridade] ?? 24;
        $prazoSla = date('Y-m-d H:i:s', strtotime("+{$slaHours} hours"));

        $stmt = $db->prepare("INSERT INTO tickets (titulo, descricao, estado, prioridade, category_id, criado_por, prazo_sla, criado_em, atualizado_em) 
                              VALUES (?, ?, 'Aberto', ?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([trim($titulo), trim($descricao), $prioridade, $categoryId, $criadoPor, $prazoSla]);
        $ticketId = (int)$db->lastInsertId();

        // Registar evento no histórico
        self::logHistory($ticketId, $criadoPor, 'criacao', null, 'Ticket aberto com prioridade ' . $prioridade);

        // Processar upload de anexo caso exista
        if ($file && !empty($file['name']) && $file['error'] === UPLOAD_ERR_OK) {
            self::saveAttachment($ticketId, $file);
        }

        return $ticketId;
    }

    /**
     * Atualizar o estado do ticket e gravar no histórico
     */
    public static function updateStatus(int $ticketId, string $newStatus, int $userId): bool {
        $validStatuses = ['Aberto', 'Em curso', 'Aguarda utilizador', 'Resolvido', 'Fechado'];
        if (!in_array($newStatus, $validStatuses, true)) {
            throw new Exception("Estado de ticket inválido.");
        }

        $ticket = self::find($ticketId);
        if (!$ticket) {
            throw new Exception("Ticket não encontrado.");
        }

        $oldStatus = $ticket['estado'];
        if ($oldStatus === $newStatus) {
            return true;
        }

        $db = Database::getConnection();
        $fechadoEm = in_array($newStatus, ['Resolvido', 'Fechado']) ? date('Y-m-d H:i:s') : null;

        if ($fechadoEm) {
            $stmt = $db->prepare("UPDATE tickets SET estado = ?, fechado_em = COALESCE(fechado_em, ?), atualizado_em = NOW() WHERE id = ?");
            $stmt->execute([$newStatus, $fechadoEm, $ticketId]);
        } else {
            $stmt = $db->prepare("UPDATE tickets SET estado = ?, atualizado_em = NOW() WHERE id = ?");
            $stmt->execute([$newStatus, $ticketId]);
        }

        self::logHistory($ticketId, $userId, 'estado', $oldStatus, $newStatus);
        return true;
    }

    /**
     * Atribuir ticket a um técnico
     */
    public static function assign(int $ticketId, ?int $techId, int $userId): bool {
        $ticket = self::find($ticketId);
        if (!$ticket) {
            throw new Exception("Ticket não encontrado.");
        }

        $db = Database::getConnection();
        $oldTechName = $ticket['tecnico_nome'] ?? 'Nenhum';
        $newTechName = 'Nenhum';

        if ($techId) {
            $u = UserService::find($techId);
            if ($u) $newTechName = $u['nome'];
        }

        $stmt = $db->prepare("UPDATE tickets SET atribuido_a = ?, atualizado_em = NOW() WHERE id = ?");
        $stmt->execute([$techId, $ticketId]);

        self::logHistory($ticketId, $userId, 'atribuido_a', $oldTechName, $newTechName);
        return true;
    }

    /**
     * Adicionar comentário público ou nota interna
     */
    public static function addComment(int $ticketId, int $userId, string $texto, bool $interno = false): int {
        if (trim($texto) === '') {
            throw new Exception("O comentário não pode estar vazio.");
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT INTO comments (ticket_id, user_id, texto, interno, criado_em) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$ticketId, $userId, trim($texto), $interno ? 1 : 0]);
        $commentId = (int)$db->lastInsertId();

        // Atualizar carimbo de data no ticket
        $up = $db->prepare("UPDATE tickets SET atualizado_em = NOW() WHERE id = ?");
        $up->execute([$ticketId]);

        return $commentId;
    }

    /**
     * Obter lista de comentários respeitando a permissão de visualização
     */
    public static function getComments(int $ticketId, string $role): array {
        $db = Database::getConnection();

        $sql = "SELECT c.*, u.nome AS autor_nome, u.role AS autor_role, u.email AS autor_email
                FROM comments c
                INNER JOIN users u ON u.id = c.user_id
                WHERE c.ticket_id = ?";

        // Utilizadores simples não podem ver notas internas da equipa técnica
        if ($role === 'user') {
            $sql .= " AND c.interno = 0";
        }

        $sql .= " ORDER BY c.criado_em ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute([$ticketId]);
        return $stmt->fetchAll();
    }

    /**
     * Salvar ficheiro anexo
     */
    public static function saveAttachment(int $ticketId, array $file): int {
        $uploadDir = UPLOAD_DIR;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $originalName = basename($file['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        
        // Extensões permitidas para segurança
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'txt', 'doc', 'docx', 'zip', 'csv', 'log'];
        if (!in_array($extension, $allowed, true)) {
            throw new Exception("Extensão de ficheiro não permitida. Permitidas: " . implode(', ', $allowed));
        }

        $uniqueName = 'ticket_' . $ticketId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        $destPath = $uploadDir . '/' . $uniqueName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            throw new Exception("Erro ao guardar o ficheiro anexo.");
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT INTO attachments (ticket_id, caminho_ficheiro, nome_original, tamanho_bytes, criado_em) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$ticketId, $uniqueName, $originalName, (int)$file['size']]);

        return (int)$db->lastInsertId();
    }

    public static function getAttachments(int $ticketId): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM attachments WHERE ticket_id = ? ORDER BY criado_em ASC");
        $stmt->execute([$ticketId]);
        return $stmt->fetchAll();
    }

    /**
     * Registar evento na tabela de auditoria ticket_history
     */
    public static function logHistory(int $ticketId, int $userId, string $campo, ?string $antigo, ?string $novo): void {
        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT INTO ticket_history (ticket_id, user_id, campo_alterado, valor_antigo, valor_novo, data) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$ticketId, $userId, $campo, $antigo, $novo]);
    }

    public static function getHistory(int $ticketId): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT h.*, u.nome AS autor_nome, u.role AS autor_role 
                              FROM ticket_history h 
                              INNER JOIN users u ON u.id = h.user_id 
                              WHERE h.ticket_id = ? 
                              ORDER BY h.data DESC");
        $stmt->execute([$ticketId]);
        return $stmt->fetchAll();
    }

    /**
     * Métricas completas para o Dashboard do Administrador
     */
    public static function getMetrics(): array {
        $db = Database::getConnection();

        // 1. Totais por estado
        $byStatus = [
            'Aberto'             => 0,
            'Em curso'           => 0,
            'Aguarda utilizador' => 0,
            'Resolvido'          => 0,
            'Fechado'            => 0,
        ];
        $statusRows = $db->query("SELECT estado, COUNT(*) as total FROM tickets GROUP BY estado")->fetchAll();
        foreach ($statusRows as $row) {
            $byStatus[$row['estado']] = (int)$row['total'];
        }

        $totalTickets = array_sum($byStatus);
        $totalAbertos = $byStatus['Aberto'] + $byStatus['Em curso'] + $byStatus['Aguarda utilizador'];
        $totalResolvidos = $byStatus['Resolvido'] + $byStatus['Fechado'];

        // 2. Tempo Médio de Resolução (em horas)
        $avgTimeStmt = $db->query("SELECT AVG(TIMESTAMPDIFF(HOUR, criado_em, fechado_em)) AS tempo_medio FROM tickets WHERE fechado_em IS NOT NULL");
        $tempoMedioHoras = round((float)$avgTimeStmt->fetchColumn(), 1);

        // 3. Tickets por Prioridade
        $byPriority = [
            'Baixa'   => 0,
            'Média'   => 0,
            'Alta'    => 0,
            'Urgente' => 0,
        ];
        $prioRows = $db->query("SELECT prioridade, COUNT(*) as total FROM tickets GROUP BY prioridade")->fetchAll();
        foreach ($prioRows as $row) {
            $byPriority[$row['prioridade']] = (int)$row['total'];
        }

        // 4. Tickets por Técnico
        $techRows = $db->query("SELECT COALESCE(u.nome, 'Não Atribuído') AS tecnico, COUNT(t.id) AS total
                                FROM tickets t
                                LEFT JOIN users u ON u.id = t.atribuido_a
                                GROUP BY t.atribuido_a, u.nome
                                ORDER BY total DESC")->fetchAll();

        // 5. Total de utilizadores e técnicos
        $totalUsers = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $totalTechs = (int)$db->query("SELECT COUNT(*) FROM users WHERE role IN ('tecnico', 'admin')")->fetchColumn();

        // 6. SLA Cumprido vs Violado (para tickets resolvidos ou fechados)
        $slaCumprido = (int)$db->query("SELECT COUNT(*) FROM tickets WHERE fechado_em IS NOT NULL AND fechado_em <= prazo_sla")->fetchColumn();
        $slaViolado = (int)$db->query("SELECT COUNT(*) FROM tickets WHERE (fechado_em IS NOT NULL AND fechado_em > prazo_sla) OR (fechado_em IS NULL AND NOW() > prazo_sla)")->fetchColumn();

        return [
            'total_tickets'     => $totalTickets,
            'abertos'           => $totalAbertos,
            'resolvidos'        => $totalResolvidos,
            'tempo_medio_horas' => $tempoMedioHoras,
            'by_status'         => $byStatus,
            'by_priority'       => $byPriority,
            'by_technician'     => $techRows,
            'total_users'       => $totalUsers,
            'total_techs'       => $totalTechs,
            'sla_cumprido'      => $slaCumprido,
            'sla_violado'       => $slaViolado,
        ];
    }
}

