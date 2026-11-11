<?php
/**
 * Utilitário de Reposição / Correção de Palavras-passe de Demonstração
 * Pode ser executado no navegador: http://localhost/projeto%20completo/fix_passwords.php
 */

require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/src/Database.php';
require_once __DIR__ . '/app/src/CategoryService.php';

try {
    $db = Database::getConnection();

    // Garantir que as categorias padrão existem
    CategoryService::seedDefaults();

    $accounts = [
        'admin@helpdesk.local'   => password_hash('admin123', PASSWORD_BCRYPT),
        'tecnico@helpdesk.local' => password_hash('tecnico123', PASSWORD_BCRYPT),
        'carlos@helpdesk.local'  => password_hash('tecnico123', PASSWORD_BCRYPT),
        'user@helpdesk.local'    => password_hash('user123', PASSWORD_BCRYPT),
        'maria@helpdesk.local'   => password_hash('user123', PASSWORD_BCRYPT),
    ];

    $updated = 0;
    foreach ($accounts as $email => $hash) {
        $stmt = $db->prepare("UPDATE users SET password_hash = ?, ativo = 1 WHERE email = ?");
        $stmt->execute([$hash, $email]);
        if ($stmt->rowCount() > 0) {
            $updated++;
        }
    }

    if ($updated === 0) {
        // Se nenhum utilizador foi atualizado, é porque os utilizadores ainda não existem na BD.
        // Executar o install.sql completo
        $sqlContent = file_get_contents(__DIR__ . '/database/install.sql');
        $db->exec($sqlContent);
        set_flash('success', 'Base de dados e utilizadores de demonstração instalados com sucesso!');
    } else {
        set_flash('success', 'Credenciais atualizadas com sucesso! Podes agora entrar com admin123 ou tecnico123.');
    }

    redirect('index.php?page=login');
} catch (Exception $e) {
    echo "<h1>Erro ao atualizar credenciais:</h1>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><a href='setup.php'>Ir para o Assistente de Instalação (setup.php)</a></p>";
}

