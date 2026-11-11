<?php
/**
 * Serviço de Autenticação e Controlo de Acessos (RBAC)
 */

class Auth {
    public static function check(): bool {
        return isset($_SESSION['user']) && !empty($_SESSION['user']['id']);
    }

    public static function user(): ?array {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int {
        return $_SESSION['user']['id'] ?? null;
    }

    public static function role(): ?string {
        return $_SESSION['user']['role'] ?? null;
    }

    public static function hasRole(string ...$roles): bool {
        if (!self::check()) return false;
        return in_array(self::role(), $roles, true);
    }

    public static function isUser(): bool {
        return self::role() === 'user';
    }

    public static function isTecnico(): bool {
        return self::role() === 'tecnico' || self::role() === 'admin';
    }

    public static function isAdmin(): bool {
        return self::role() === 'admin';
    }

    public static function login(string $email, string $password): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, nome, email, password_hash, role, ativo FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([trim(strtolower($email))]);
        $user = $stmt->fetch();

        if (!$user) {
            return false;
        }

        if (!$user['ativo']) {
            throw new Exception("Esta conta foi desativada pelo administrador.");
        }

        if (password_verify($password, $user['password_hash'])) {
            // Se o hash precisar de re-hash automático
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $update = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $update->execute([$newHash, $user['id']]);
            }

            // Armazenar dados do utilizador na sessão
            $_SESSION['user'] = [
                'id'    => (int)$user['id'],
                'nome'  => $user['nome'],
                'email' => $user['email'],
                'role'  => $user['role']
            ];

            return true;
        }

        return false;
    }

    public static function register(string $nome, string $email, string $password, string $role = 'user'): int {
        $db = Database::getConnection();

        // Validar e-mail duplicado
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([trim(strtolower($email))]);
        if ($stmt->fetch()) {
            throw new Exception("O e-mail indicado já se encontra registado no sistema.");
        }

        if (strlen($password) < 6) {
            throw new Exception("A palavra-passe deve conter pelo menos 6 caracteres.");
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $role = in_array($role, ['user', 'tecnico', 'admin'], true) ? $role : 'user';

        $insert = $db->prepare("INSERT INTO users (nome, email, password_hash, role, ativo, criado_em) VALUES (?, ?, ?, ?, 1, NOW())");
        $insert->execute([trim($nome), trim(strtolower($email)), $hash, $role]);

        return (int)$db->lastInsertId();
    }

    public static function logout(): void {
        unset($_SESSION['user']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function requireAuth(): void {
        if (!self::check()) {
            set_flash('danger', 'Tens de iniciar sessão para aceder a esta página.');
            redirect('index.php?page=login');
        }
    }

    public static function requireRole(string ...$roles): void {
        self::requireAuth();
        if (!self::hasRole(...$roles)) {
            http_response_code(403);
            require ROOT_PATH . '/app/views/errors/403.php';
            exit;
        }
    }
}

