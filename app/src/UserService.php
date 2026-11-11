<?php
/**
 * Serviço de Gestão de Utilizadores
 */

class UserService {
    public static function all(): array {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT id, nome, email, role, ativo, criado_em FROM users ORDER BY criado_em DESC");
        return $stmt->fetchAll();
    }

    public static function getTechnicians(): array {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT id, nome, email, role FROM users WHERE role IN ('tecnico', 'admin') AND ativo = 1 ORDER BY nome ASC");
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, nome, email, role, ativo, criado_em FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function updateRole(int $id, string $newRole): bool {
        $validRoles = ['user', 'tecnico', 'admin'];
        if (!in_array($newRole, $validRoles, true)) {
            throw new Exception("Papel de utilizador inválido.");
        }
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
        return $stmt->execute([$newRole, $id]);
    }

    public static function toggleActive(int $id): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE users SET ativo = NOT ativo WHERE id = ?");
        return $stmt->execute([$id]);
    }
}

