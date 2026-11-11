<?php
/**
 * Configuração Geral da Aplicação e Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Detetar dinamicamente o Base URL para suportar XAMPP, subpastas ou VirtualHost
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

// Extrair subpasta base mesmo se chamado dentro de /app/views/... ou /app/public/...
if (strpos($scriptName, '/app/') !== false) {
    $subDir = explode('/app/', $scriptName)[0];
} else {
    $subDir = rtrim(dirname($scriptName), '/\\');
}

$baseUrl = $protocol . $host . ($subDir ? '/' . ltrim($subDir, '/') : '');

define('APP_NAME', 'HelpDesk Pro');
define('BASE_URL', rtrim($baseUrl, '/'));
define('ROOT_PATH', dirname(__DIR__, 2));
define('APP_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/app/public/uploads');

// Assegurar que a pasta de uploads existe
if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0777, true);
}

// Helper para construir URLs absolutas para a raiz do projeto
function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

// Helpers de Sessão e Mensagens Flash
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Helper para redirecionar de forma consistente
function redirect($path) {
    if (strpos($path, 'http') === 0) {
        header("Location: {$path}");
    } else {
        header("Location: " . url($path));
    }
    exit;
}

// Helper para sanitizar strings de saída HTML
function e($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

// Formatação amigável de datas
function format_date($datetime, $withTime = true) {
    if (!$datetime) return '-';
    $time = strtotime($datetime);
    return date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $time);
}

// Helper de tempo relativo ("há 5 minutos", "há 2 horas")
function time_ago($datetime) {
    if (!$datetime) return '-';
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60) return "agora mesmo";
    if ($diff < 3600) return "há " . floor($diff / 60) . " min";
    if ($diff < 86400) return "há " . floor($diff / 3600) . "h";
    if ($diff < 604800) return "há " . floor($diff / 86400) . " dias";
    return date('d/m/Y', $time);
}
