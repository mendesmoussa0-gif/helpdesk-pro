<?php
/**
 * Serviço de Gestão de Categorias
 */

class CategoryService {
    public static function all(): array {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM categories ORDER BY nome ASC");
        $results = $stmt->fetchAll();

        // Se a tabela de categorias estiver vazia, auto-popular com categorias padrão
        if (empty($results)) {
            self::seedDefaults();
            $stmt = $db->query("SELECT * FROM categories ORDER BY nome ASC");
            $results = $stmt->fetchAll();
        }

        return $results;
    }

    public static function seedDefaults(): void {
        $db = Database::getConnection();
        $defaults = [
            ['Hardware & Equipamentos', 'Problemas com computadores, monitores, teclados, impressoras e periféricos'],
            ['Software & Aplicações', 'Erros em programas, instalação de software, Office 365, antivírus'],
            ['Redes & Conectividade', 'Falhas de Wi-Fi, cabo de rede, VPN corporativa, lentidão na internet'],
            ['Acessos & Permissões', 'Recuperação de credenciais, permissões de pastas partilhadas, novo colaborador'],
            ['Outros Serviços', 'Pedidos gerais não categorizados nas áreas anteriores'],
        ];

        $stmt = $db->prepare("INSERT IGNORE INTO categories (nome, descricao, criado_em) VALUES (?, ?, NOW())");
        foreach ($defaults as $cat) {
            $stmt->execute([$cat[0], $cat[1]]);
        }
    }

    public static function find(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(string $nome, ?string $descricao = null): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT INTO categories (nome, descricao, criado_em) VALUES (?, ?, NOW())");
        $stmt->execute([trim($nome), trim($descricao ?? '')]);
        return (int)$db->lastInsertId();
    }

    public static function update(int $id, string $nome, ?string $descricao = null): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE categories SET nome = ?, descricao = ? WHERE id = ?");
        return $stmt->execute([trim($nome), trim($descricao ?? ''), $id]);
    }

    public static function delete(int $id): bool {
        $db = Database::getConnection();
        // Verificar se existem tickets associados
        $check = $db->prepare("SELECT COUNT(*) FROM tickets WHERE category_id = ?");
        $check->execute([$id]);
        if ($check->fetchColumn() > 0) {
            throw new Exception("Não é possível eliminar esta categoria porque existem tickets associados a ela.");
        }
        $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
        return $stmt->execute([$id]);
    }
}

