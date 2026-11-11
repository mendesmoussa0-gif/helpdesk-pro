<?php
/**
 * HelpDesk Pro - Instalador e Inicializador da Base de Dados
 * Pode ser executado via navegador: http://localhost/projeto%20completo/setup.php
 * Ou via linha de comandos: php setup.php
 */

header('Content-Type: text/html; charset=utf-8');

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$dbName = 'helpdesk_db';

$messages = [];
$status = 'pending';
$counts = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' || php_sapi_name() === 'cli' || isset($_GET['auto'])) {
    try {
        // 1. Tentar ligar ao servidor MySQL (sem base de dados selecionada primeiro)
        $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $messages[] = ["tipo" => "success", "texto" => "Ligação ao servidor MySQL estabelecida com sucesso ({$host}:{$port})."];

        // 2. Ler o ficheiro install.sql
        $sqlFile = __DIR__ . '/database/install.sql';
        if (!file_exists($sqlFile)) {
            throw new Exception("Ficheiro SQL não encontrado: {$sqlFile}");
        }

        $sqlContent = file_get_contents($sqlFile);
        $messages[] = ["tipo" => "info", "texto" => "A ler ficheiro de instalação database/install.sql..."];

        // 3. Executar o script SQL
        $pdo->exec($sqlContent);
        $messages[] = ["tipo" => "success", "texto" => "Esquema e dados inseridos com sucesso na base de dados `{$dbName}`!"];

        // 4. Ligar especificamente à base de dados para verificar contagens
        $pdo->exec("USE `{$dbName}`");
        $counts['users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $counts['categories'] = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
        $counts['tickets'] = $pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn();
        $counts['comments'] = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
        $counts['ticket_history'] = $pdo->query("SELECT COUNT(*) FROM ticket_history")->fetchColumn();

        $status = 'success';
    } catch (PDOException $e) {
        $status = 'error';
        $errorMsg = $e->getMessage();
        if (strpos($errorMsg, 'Connection refused') !== false || strpos($errorMsg, '2002') !== false) {
            $messages[] = [
                "tipo" => "danger",
                "texto" => "<strong>Erro de Conexão:</strong> O MySQL parece estar desligado no XAMPP.<br>Por favor abre o <strong>XAMPP Control Panel</strong> e clica em <strong>Start</strong> ao lado de <strong>MySQL</strong>."
            ];
        } else {
            $messages[] = ["tipo" => "danger", "texto" => "<strong>Erro de Base de Dados:</strong> " . htmlspecialchars($errorMsg)];
        }
    } catch (Exception $e) {
        $status = 'error';
        $messages[] = ["tipo" => "danger", "texto" => "<strong>Erro:</strong> " . htmlspecialchars($e->getMessage())];
    }
}

// Se for CLI, imprimir e sair
if (php_sapi_name() === 'cli') {
    foreach ($messages as $m) {
        echo "[" . strtoupper($m['tipo']) . "] " . strip_tags($m['texto']) . PHP_EOL;
    }
    if ($status === 'success') {
        echo "Contadores: Users: {$counts['users']}, Categories: {$counts['categories']}, Tickets: {$counts['tickets']}, Comments: {$counts['comments']}\n";
    }
    exit($status === 'success' ? 0 : 1);
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalação do HelpDesk Pro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-2xl w-full bg-slate-800 rounded-2xl shadow-2xl border border-slate-700 p-8">
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-indigo-600/20 text-indigo-400 mb-4 border border-indigo-500/30">
                <i class="fa-solid fa-database text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-white">Configuração da Base de Dados</h1>
            <p class="text-slate-400 text-sm mt-1">HelpDesk Pro &bull; Assistente de Inicialização</p>
        </div>

        <?php if (!empty($messages)): ?>
            <div class="space-y-3 mb-6">
                <?php foreach ($messages as $msg): ?>
                    <?php
                        $colors = [
                            'success' => 'bg-emerald-950/60 border-emerald-500/40 text-emerald-300',
                            'danger'  => 'bg-rose-950/60 border-rose-500/40 text-rose-300',
                            'info'    => 'bg-sky-950/60 border-sky-500/40 text-sky-300',
                        ][$msg['tipo']] ?? 'bg-slate-700 border-slate-600 text-slate-200';
                    ?>
                    <div class="p-4 rounded-xl border text-sm <?php echo $colors; ?>">
                        <?php echo $msg['texto']; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($status === 'success'): ?>
            <div class="bg-slate-900/80 rounded-xl p-5 border border-slate-700/60 mb-6">
                <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3">Resumo da Inserção de Dados</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-center">
                    <div class="bg-slate-800/80 p-3 rounded-lg border border-slate-700">
                        <div class="text-2xl font-bold text-indigo-400"><?php echo $counts['users']; ?></div>
                        <div class="text-xs text-slate-400">Utilizadores</div>
                    </div>
                    <div class="bg-slate-800/80 p-3 rounded-lg border border-slate-700">
                        <div class="text-2xl font-bold text-emerald-400"><?php echo $counts['categories']; ?></div>
                        <div class="text-xs text-slate-400">Categorias</div>
                    </div>
                    <div class="bg-slate-800/80 p-3 rounded-lg border border-slate-700">
                        <div class="text-2xl font-bold text-amber-400"><?php echo $counts['tickets']; ?></div>
                        <div class="text-xs text-slate-400">Tickets de Exemplo</div>
                    </div>
                    <div class="bg-slate-800/80 p-3 rounded-lg border border-slate-700">
                        <div class="text-2xl font-bold text-sky-400"><?php echo $counts['comments']; ?></div>
                        <div class="text-xs text-slate-400">Comentários / Notas</div>
                    </div>
                    <div class="bg-slate-800/80 p-3 rounded-lg border border-slate-700">
                        <div class="text-2xl font-bold text-purple-400"><?php echo $counts['ticket_history']; ?></div>
                        <div class="text-xs text-slate-400">Registos Histórico</div>
                    </div>
                </div>
            </div>

            <div class="bg-indigo-950/40 border border-indigo-500/30 rounded-xl p-4 mb-6 text-xs text-slate-300">
                <p class="font-semibold text-indigo-300 mb-1"><i class="fa-solid fa-key mr-1"></i> Credenciais de Teste Prontas:</p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mt-2">
                    <div class="bg-slate-800/80 p-2 rounded border border-slate-700">
                        <span class="text-rose-400 font-bold block">Admin:</span>
                        admin@helpdesk.local<br><span class="text-slate-400">admin123</span>
                    </div>
                    <div class="bg-slate-800/80 p-2 rounded border border-slate-700">
                        <span class="text-amber-400 font-bold block">Técnico:</span>
                        tecnico@helpdesk.local<br><span class="text-slate-400">tecnico123</span>
                    </div>
                    <div class="bg-slate-800/80 p-2 rounded border border-slate-700">
                        <span class="text-emerald-400 font-bold block">Utilizador:</span>
                        user@helpdesk.local<br><span class="text-slate-400">user123</span>
                    </div>
                </div>
            </div>

            <a href="index.php" class="w-full inline-flex items-center justify-center gap-2 py-3 px-4 bg-indigo-600 hover:bg-indigo-500 text-white font-medium rounded-xl transition shadow-lg shadow-indigo-600/30">
                <span>Aceder à Aplicação</span>
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        <?php else: ?>
            <div class="bg-slate-900/60 p-5 rounded-xl border border-slate-700/80 mb-6 text-sm text-slate-300 space-y-3">
                <p class="font-semibold text-white flex items-center gap-2">
                    <i class="fa-solid fa-circle-info text-indigo-400"></i>
                    Antes de inicializar:
                </p>
                <ol class="list-decimal list-inside space-y-1 text-slate-300 text-xs sm:text-sm pl-1">
                    <li>Abre o <strong>XAMPP Control Panel</strong>.</li>
                    <li>Garante que o módulo <strong>MySQL</strong> está com status verde (clica em <strong>Start</strong>).</li>
                    <li>Garante também que o <strong>Apache</strong> está ativo se estiveres a usar o navegador.</li>
                </ol>
            </div>

            <form method="POST" action="setup.php">
                <button type="submit" class="w-full py-3 px-4 bg-indigo-600 hover:bg-indigo-500 text-white font-semibold rounded-xl transition shadow-lg shadow-indigo-600/30 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-play"></i>
                    <span>Criar Base de Dados e Inserir Dados Agora</span>
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>

