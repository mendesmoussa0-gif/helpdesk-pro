<?php
/**
 * Ponto Central de Entrada e Roteamento da Aplicação
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/src/Database.php';
require_once dirname(__DIR__) . '/src/Auth.php';
require_once dirname(__DIR__) . '/src/UserService.php';
require_once dirname(__DIR__) . '/src/CategoryService.php';
require_once dirname(__DIR__) . '/src/TicketService.php';

$action = $_GET['action'] ?? null;
$page = $_GET['page'] ?? null;

// =====================================================================
// PROCESSAMENTO DE AÇÕES (POST / ACTIONS)
// =====================================================================
if ($action) {
    try {
        switch ($action) {
            case 'login':
                $email = $_POST['email'] ?? '';
                $password = $_POST['password'] ?? '';
                if (Auth::login($email, $password)) {
                    set_flash('success', 'Bem-vindo de volta, ' . Auth::user()['nome'] . '!');
                    $dest = Auth::isAdmin() ? 'index.php?page=admin-dashboard' : 'index.php?page=tickets';
                    redirect($dest);
                } else {
                    set_flash('danger', 'Credenciais inválidas. Por favor verifica o e-mail e a palavra-passe.');
                    redirect('index.php?page=login');
                }
                break;

            case 'quick-login':
                $targetRole = $_GET['role'] ?? 'admin';
                if (Auth::quickLogin($targetRole)) {
                    set_flash('success', 'Entraste com sucesso com privilégios de: ' . strtoupper($targetRole) . '!');
                    $dest = ($targetRole === 'admin') ? 'index.php?page=admin-dashboard' : 'index.php?page=tickets';
                    redirect($dest);
                } else {
                    set_flash('danger', 'Erro ao efetuar login rápido.');
                    redirect('index.php?page=login');
                }
                break;

            case 'switch-role':
                Auth::requireAuth();
                $toRole = $_GET['to'] ?? 'admin';
                Auth::switchMyRole($toRole);
                set_flash('success', 'A tua conta tem agora privilégios de: ' . strtoupper($toRole) . '!');
                $dest = ($toRole === 'admin') ? 'index.php?page=admin-dashboard' : 'index.php?page=tickets';
                redirect($dest);
                break;

            case 'register':
                $nome = $_POST['nome'] ?? '';
                $email = $_POST['email'] ?? '';
                $password = $_POST['password'] ?? '';
                $userId = Auth::register($nome, $email, $password, 'user');
                Auth::login($email, $password);
                set_flash('success', 'Conta criada com sucesso! Bem-vindo ao HelpDesk Pro.');
                redirect('index.php?page=tickets');
                break;

            case 'logout':
                Auth::logout();
                set_flash('info', 'Terminaste a sessão com sucesso.');
                redirect('index.php?page=login');
                break;

            case 'ticket-create':
                Auth::requireAuth();
                $titulo = $_POST['titulo'] ?? '';
                $descricao = $_POST['descricao'] ?? '';
                $categoryId = (int)($_POST['category_id'] ?? 0);
                $prioridade = $_POST['prioridade'] ?? 'Média';
                $file = $_FILES['attachment'] ?? null;

                $newId = TicketService::create($titulo, $descricao, $categoryId, $prioridade, Auth::id(), $file);
                set_flash('success', 'Ticket #' . str_pad($newId, 4, '0', STR_PAD_LEFT) . ' aberto com sucesso!');
                redirect('index.php?page=ticket-show&id=' . $newId);
                break;

            case 'ticket-status':
                Auth::requireRole('tecnico', 'admin');
                $ticketId = (int)($_POST['ticket_id'] ?? 0);
                $estado = $_POST['estado'] ?? '';
                TicketService::updateStatus($ticketId, $estado, Auth::id());
                set_flash('success', 'Estado do ticket atualizado para: ' . $estado);
                redirect('index.php?page=ticket-show&id=' . $ticketId);
                break;

            case 'ticket-assign':
                Auth::requireRole('tecnico', 'admin');
                $ticketId = (int)($_POST['ticket_id'] ?? 0);
                $techId = !empty($_POST['atribuido_a']) ? (int)$_POST['atribuido_a'] : null;
                TicketService::assign($ticketId, $techId, Auth::id());
                set_flash('success', 'Atribuição de técnico atualizada com sucesso.');
                redirect('index.php?page=ticket-show&id=' . $ticketId);
                break;

            case 'comment-create':
                Auth::requireAuth();
                $ticketId = (int)($_POST['ticket_id'] ?? 0);
                $texto = $_POST['texto'] ?? '';
                $interno = (Auth::isTecnico() && !empty($_POST['interno'])) ? true : false;
                TicketService::addComment($ticketId, Auth::id(), $texto, $interno);
                set_flash('success', $interno ? 'Nota interna guardada com sucesso.' : 'Comentário publicado.');
                redirect('index.php?page=ticket-show&id=' . $ticketId);
                break;

            case 'admin-user-role':
                Auth::requireRole('admin');
                $userId = (int)($_POST['user_id'] ?? 0);
                $newRole = $_POST['role'] ?? 'user';
                UserService::updateRole($userId, $newRole);
                set_flash('success', 'Papel do utilizador alterado com sucesso.');
                redirect('index.php?page=admin-users');
                break;

            case 'admin-category-create':
                Auth::requireRole('admin');
                $nome = $_POST['nome'] ?? '';
                $desc = $_POST['descricao'] ?? null;
                CategoryService::create($nome, $desc);
                set_flash('success', 'Categoria "' . e($nome) . '" criada com sucesso.');
                redirect('index.php?page=admin-categories');
                break;

            case 'admin-category-delete':
                Auth::requireRole('admin');
                $catId = (int)($_POST['category_id'] ?? 0);
                CategoryService::delete($catId);
                set_flash('success', 'Categoria eliminada com sucesso.');
                redirect('index.php?page=admin-categories');
                break;

            case 'download-attachment':
                Auth::requireAuth();
                $attId = (int)($_GET['id'] ?? 0);
                $db = Database::getConnection();
                $stmt = $db->prepare("SELECT a.*, t.criado_por FROM attachments a INNER JOIN tickets t ON t.id = a.ticket_id WHERE a.id = ?");
                $stmt->execute([$attId]);
                $att = $stmt->fetch();
                if (!$att) {
                    set_flash('danger', 'Anexo não encontrado.');
                    redirect('index.php?page=tickets');
                }
                // Validação de privacidade para utilizadores normais
                if (Auth::isUser() && $att['criado_por'] != Auth::id()) {
                    http_response_code(403);
                    require ROOT_PATH . '/app/views/errors/403.php';
                    exit;
                }
                $filepath = UPLOAD_DIR . '/' . basename($att['caminho_ficheiro']);
                if (!file_exists($filepath)) {
                    set_flash('danger', 'O ficheiro físico não foi encontrado no servidor.');
                    redirect('index.php?page=ticket-show&id=' . $att['ticket_id']);
                }
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . rawurlencode($att['nome_original']) . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($filepath));
                readfile($filepath);
                exit;

            default:
                redirect('index.php');
                break;
        }
    } catch (Exception $e) {
        set_flash('danger', $e->getMessage());
        $backUrl = $_SERVER['HTTP_REFERER'] ?? 'index.php';
        header("Location: {$backUrl}");
        exit;
    }
}

// =====================================================================
// ROTEAMENTO DE VISUALIZAÇÃO DE PÁGINAS (GET)
// =====================================================================

// Se não houver utilizador autenticado e tentar aceder à raiz, ir para login
if (!$page) {
    $page = Auth::check() ? 'tickets' : 'login';
}

switch ($page) {
    case 'login':
        if (Auth::check()) redirect('index.php?page=tickets');
        require ROOT_PATH . '/app/views/auth/login.php';
        break;

    case 'register':
        if (Auth::check()) redirect('index.php?page=tickets');
        require ROOT_PATH . '/app/views/auth/register.php';
        break;

    case 'tickets':
        Auth::requireAuth();
        $filters = [
            'estado'      => $_GET['estado'] ?? '',
            'prioridade'  => $_GET['prioridade'] ?? '',
            'category_id' => $_GET['category_id'] ?? '',
            'atribuido_a' => $_GET['atribuido_a'] ?? '',
            'search'      => $_GET['search'] ?? '',
        ];
        $tickets = TicketService::all($filters, Auth::id(), Auth::role());
        require ROOT_PATH . '/app/views/tickets/index.php';
        break;

    case 'ticket-create':
        Auth::requireAuth();
        require ROOT_PATH . '/app/views/tickets/create.php';
        break;

    case 'ticket-show':
        Auth::requireAuth();
        $ticketId = (int)($_GET['id'] ?? 0);
        $ticket = TicketService::find($ticketId);

        if (!$ticket) {
            set_flash('danger', 'Ticket não encontrado.');
            redirect('index.php?page=tickets');
        }

        // Restrição de privacidade: utilizador comum não pode aceder aos tickets de outros
        if (Auth::isUser() && $ticket['criado_por'] != Auth::id()) {
            http_response_code(403);
            require ROOT_PATH . '/app/views/errors/403.php';
            exit;
        }

        $comments = TicketService::getComments($ticketId, Auth::role());
        $attachments = TicketService::getAttachments($ticketId);
        $history = TicketService::getHistory($ticketId);
        $technicians = UserService::getTechnicians();

        require ROOT_PATH . '/app/views/tickets/show.php';
        break;

    case 'admin-dashboard':
        Auth::requireRole('admin');
        $metrics = TicketService::getMetrics();
        require ROOT_PATH . '/app/views/admin/dashboard.php';
        break;

    case 'admin-users':
        Auth::requireRole('admin');
        require ROOT_PATH . '/app/views/admin/users.php';
        break;

    case 'admin-categories':
        Auth::requireRole('admin');
        require ROOT_PATH . '/app/views/admin/categories.php';
        break;

    default:
        redirect('index.php?page=tickets');
        break;
}

