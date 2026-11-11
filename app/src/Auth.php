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
        $email = trim(strtolower($email));
        $db = Database::getConnection();

        // 1. Auto-cura e suporte garantido para contas de demonstração (Admin, Técnico, Utilizador)
        $demoAccounts = [
            'admin@helpdesk.local'   => ['pass' => 'admin123',   'nome' => 'Administrador do Sistema', 'role' => 'admin'],
            'tecnico@helpdesk.local' => ['pass' => 'tecnico123', 'nome' => 'Técnico Diogo Silva',      'role' => 'tecnico'],
            'carlos@helpdesk.local'  => ['pass' => 'tecnico123', 'nome' => 'Carlos Ferreira (Suporte N2)', 'role' => 'tecnico'],
            'user@helpdesk.local'    => ['pass' => 'user123',    'nome' => 'João Utilizador',          'role' => 'user'],
            'maria@helpdesk.local'   => ['pass' => 'user123',    'nome' => 'Maria Santos',             'role' => 'user'],
        ];

        if (isset($demoAccounts[$email]) && $password === $demoAccounts[$email]['pass']) {
            $demo = $demoAccounts[$email];
            $stmt = $db->prepare("SELECT id, nome, email, role, ativo FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                // Inserir utilizador demo caso a tabela ainda não o tenha
                $hash = password_hash($demo['pass'], PASSWORD_BCRYPT);
                $ins = $db->prepare("INSERT INTO users (nome, email, password_hash, role, ativo, criado_em) VALUES (?, ?, ?, ?, 1, NOW())");
                $ins->execute([$demo['nome'], $email, $hash, $demo['role']]);
                $userId = (int)$db->lastInsertId();
            } else {
                $userId = (int)$user['id'];
                // Atualizar hash e garantir que está ativo e com o papel correto
                $newHash = password_hash($demo['pass'], PASSWORD_BCRYPT);
                $up = $db->prepare("UPDATE users SET password_hash = ?, role = ?, ativo = 1 WHERE id = ?");
                $up->execute([$newHash, $demo['role'], $userId]);
            }

            $_SESSION['user'] = [
                'id'    => $userId,
                'nome'  => $demo['nome'],
                'email' => $email,
                'role'  => $demo['role']
            ];
            return true;
        }

        // 2. Autenticação para utilizadores normais registados
        $stmt = $db->prepare("SELECT id, nome, email, password_hash, role, ativo FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            return false;
        }

        if (!$user['ativo']) {
            throw new Exception("Esta conta foi desativada pelo administrador.");
        }

        if (password_verify($password, $user['password_hash'])) {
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

    /**
     * Entrada rápida em 1 clique para demonstração
     */
    public static function quickLogin(string $role): bool {
        $map = [
            'admin'   => ['email' => 'admin@helpdesk.local',   'pass' => 'admin123'],
            'tecnico' => ['email' => 'tecnico@helpdesk.local', 'pass' => 'tecnico123'],
            'user'    => ['email' => 'user@helpdesk.local',    'pass' => 'user123'],
        ];

        if (!isset($map[$role])) {
            $role = 'admin';
        }

        return self::login($map[$role]['email'], $map[$role]['pass']);
    }

    /**
     * Alternar papel do utilizador atual (ex: promover a admin)
     */
    public static function switchMyRole(string $newRole): bool {
        if (!self::check()) return false;
        if (!in_array($newRole, ['user', 'tecnico', 'admin'], true)) return false;

        $userId = self::id();
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->execute([$newRole, $userId]);

        $_SESSION['user']['role'] = $newRole;
        return true;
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
