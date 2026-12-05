<?php
// Inicialização de ambiente caso o ficheiro seja acedido diretamente
if (!defined('ROOT_PATH')) {
    require_once dirname(__DIR__, 2) . '/config/config.php';
    require_once dirname(__DIR__, 2) . '/src/Database.php';
    require_once dirname(__DIR__, 2) . '/src/Auth.php';
    require_once dirname(__DIR__, 2) . '/src/UserService.php';
    require_once dirname(__DIR__, 2) . '/src/CategoryService.php';
    require_once dirname(__DIR__, 2) . '/src/TicketService.php';
    Auth::requireAuth();
    $filters = [
        'estado'      => $_GET['estado'] ?? '',
        'prioridade'  => $_GET['prioridade'] ?? '',
        'category_id' => $_GET['category_id'] ?? '',
        'atribuido_a' => $_GET['atribuido_a'] ?? '',
        'search'      => $_GET['search'] ?? '',
    ];
    $tickets = TicketService::all($filters, Auth::id(), Auth::role());
}

$pageTitle = "Lista de Tickets";
require ROOT_PATH . '/app/views/layouts/header.php';
require ROOT_PATH . '/app/views/layouts/navbar.php';

$currentRole = Auth::role();
$categories = CategoryService::all();
$technicians = UserService::getTechnicians();
?>

<main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <!-- Topo da Página -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-ticket-simple text-indigo-400"></i>
                <?php echo Auth::isUser() ? 'Os Meus Tickets' : 'Fila Geral de Tickets'; ?>
            </h1>
            <p class="text-slate-400 text-xs mt-1">
                <?php echo Auth::isUser() 
                    ? 'Acompanha o progresso e o estado dos teus pedidos de assistência técnica' 
                    : 'Gerir pedidos de suporte, atribuição de técnicos e cumprimento de SLAs'; ?>
            </p>
        </div>

        <a href="<?php echo url('index.php?page=ticket-create'); ?>" class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium rounded-xl transition shadow-lg shadow-indigo-600/30 self-start md:self-auto">
            <i class="fa-solid fa-plus"></i>
            <span>Abrir Novo Ticket</span>
        </a>
    </div>

    <!-- Barra de Filtros e Pesquisa -->
    <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-4 mb-6 shadow-xl">
        <form method="GET" action="<?php echo url('index.php'); ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <input type="hidden" name="page" value="tickets">

            <!-- Pesquisa de Texto -->
            <div class="relative lg:col-span-1">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400 text-xs">
                    <i class="fa-solid fa-search"></i>
                </span>
                <input type="text" name="search" value="<?php echo e($_GET['search'] ?? ''); ?>" placeholder="Pesquisar título..."
                    class="w-full pl-8 pr-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 placeholder-slate-500 text-xs focus:outline-none focus:border-indigo-500 transition">
            </div>

            <!-- Filtro Estado -->
            <div>
                <select name="estado" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 text-xs focus:outline-none focus:border-indigo-500 transition">
                    <option value="">Todos os Estados</option>
                    <?php foreach (['Aberto', 'Em curso', 'Aguarda utilizador', 'Resolvido', 'Fechado'] as $st): ?>
                        <option value="<?php echo $st; ?>" <?php echo (($_GET['estado'] ?? '') === $st) ? 'selected' : ''; ?>>
                            <?php echo $st; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Filtro Prioridade -->
            <div>
                <select name="prioridade" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 text-xs focus:outline-none focus:border-indigo-500 transition">
                    <option value="">Todas as Prioridades</option>
                    <?php foreach (['Baixa', 'Média', 'Alta', 'Urgente'] as $pr): ?>
                        <option value="<?php echo $pr; ?>" <?php echo (($_GET['prioridade'] ?? '') === $pr) ? 'selected' : ''; ?>>
                            <?php echo $pr; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Filtro Categoria -->
            <div>
                <select name="category_id" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 text-xs focus:outline-none focus:border-indigo-500 transition">
                    <option value="">Todas as Categorias</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo (($_GET['category_id'] ?? '') == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo e($cat['nome']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Botões de Filtrar / Limpar -->
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-medium transition flex items-center justify-center gap-1.5 shadow-md">
                    <i class="fa-solid fa-filter"></i>
                    <span>Filtrar</span>
                </button>
                <a href="<?php echo url('index.php?page=tickets'); ?>" title="Limpar Filtros" class="p-2 bg-slate-700 hover:bg-slate-600 text-slate-300 rounded-xl text-xs transition">
                    <i class="fa-solid fa-rotate-right"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Tabela / Lista de Tickets -->
    <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 shadow-2xl overflow-hidden">
        <?php if (empty($tickets)): ?>
            <div class="py-16 text-center text-slate-400">
                <div class="w-16 h-16 rounded-full bg-slate-700/50 flex items-center justify-center mx-auto mb-3 text-2xl text-slate-500">
                    <i class="fa-regular fa-folder-open"></i>
                </div>
                <h3 class="text-base font-semibold text-white">Nenhum ticket encontrado</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Não existem registos correspondentes aos filtros selecionados.</p>
                <a href="<?php echo url('index.php?page=ticket-create'); ?>" class="inline-block mt-4 text-xs font-medium text-indigo-400 hover:text-indigo-300">
                    + Abrir um novo ticket
                </a>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-slate-900/60 text-[11px] text-slate-400 uppercase tracking-wider border-b border-slate-700/70">
                        <tr>
                            <th class="py-3.5 px-4 font-semibold">#ID</th>
                            <th class="py-3.5 px-4 font-semibold">Título & Categoria</th>
                            <th class="py-3.5 px-4 font-semibold">Estado</th>
                            <th class="py-3.5 px-4 font-semibold">Prioridade</th>
                            <?php if (!Auth::isUser()): ?>
                                <th class="py-3.5 px-4 font-semibold">Criado Por</th>
                                <th class="py-3.5 px-4 font-semibold">Atribuído a</th>
                            <?php endif; ?>
                            <th class="py-3.5 px-4 font-semibold">Prazo SLA</th>
                            <th class="py-3.5 px-4 font-semibold text-right">Ação</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-700/60">
                        <?php foreach ($tickets as $t): ?>
                            <?php
                                // Configuração de cores do Estado
                                $statusBadges = [
                                    'Aberto'             => 'bg-sky-500/15 border-sky-500/30 text-sky-400',
                                    'Em curso'           => 'bg-amber-500/15 border-amber-500/30 text-amber-400',
                                    'Aguarda utilizador' => 'bg-purple-500/15 border-purple-500/30 text-purple-400',
                                    'Resolvido'          => 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400',
                                    'Fechado'            => 'bg-slate-600/20 border-slate-500/30 text-slate-400',
                                ];

                                // Configuração de cores da Prioridade
                                $priorityBadges = [
                                    'Baixa'   => 'text-slate-400 bg-slate-700/50',
                                    'Média'   => 'text-blue-400 bg-blue-500/10 border-blue-500/20',
                                    'Alta'    => 'text-amber-400 bg-amber-500/10 border-amber-500/20',
                                    'Urgente' => 'text-rose-400 bg-rose-500/10 border-rose-500/20 font-bold',
                                ];

                                // Verificação do SLA
                                $isOverdue = false;
                                if ($t['prazo_sla']) {
                                    $slaTime = strtotime($t['prazo_sla']);
                                    if (!in_array($t['estado'], ['Resolvido', 'Fechado']) && time() > $slaTime) {
                                        $isOverdue = true;
                                    }
                                }
                            ?>
                            <tr class="hover:bg-slate-700/30 transition group">
                                <!-- ID -->
                                <td class="py-3.5 px-4 font-mono font-semibold text-slate-400">
                                    #<?php echo str_pad($t['id'], 4, '0', STR_PAD_LEFT); ?>
                                </td>

                                <!-- Título & Categoria -->
                                <td class="py-3.5 px-4 max-w-xs">
                                    <a href="<?php echo url('index.php?page=ticket-show&id=' . $t['id']); ?>" class="font-medium text-white hover:text-indigo-400 transition block truncate">
                                        <?php echo e($t['titulo']); ?>
                                    </a>
                                    <span class="text-[11px] text-slate-400 flex items-center gap-1 mt-0.5">
                                        <i class="fa-solid fa-tag text-[9px]"></i>
                                        <?php echo e($t['categoria_nome']); ?>
                                        <span class="text-slate-600">&bull;</span>
                                        <?php echo time_ago($t['criado_em']); ?>
                                    </span>
                                </td>

                                <!-- Estado -->
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium border <?php echo $statusBadges[$t['estado']] ?? 'bg-slate-700 text-slate-300'; ?>">
                                        <?php echo e($t['estado']); ?>
                                    </span>
                                </td>

                                <!-- Prioridade -->
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] border <?php echo $priorityBadges[$t['prioridade']] ?? ''; ?>">
                                        <?php echo e($t['prioridade']); ?>
                                    </span>
                                </td>

                                <!-- Criado Por & Atribuído a (Apenas Técnicos/Admins) -->
                                <?php if (!Auth::isUser()): ?>
                                    <td class="py-3.5 px-4">
                                        <div class="text-slate-200"><?php echo e($t['criador_nome']); ?></div>
                                        <div class="text-[10px] text-slate-500"><?php echo e($t['criador_email']); ?></div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <?php if ($t['tecnico_nome']): ?>
                                            <span class="inline-flex items-center gap-1 text-slate-200">
                                                <i class="fa-solid fa-user-check text-emerald-400 text-[10px]"></i>
                                                <?php echo e($t['tecnico_nome']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-slate-500 italic">Não atribuído</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>

                                <!-- SLA -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <?php if ($isOverdue): ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/20 text-rose-400 border border-rose-500/30">
                                            <i class="fa-solid fa-triangle-exclamation"></i> SLA Expirado
                                        </span>
                                    <?php elseif ($t['prazo_sla']): ?>
                                        <span class="text-[11px] text-slate-400" title="Prazo: <?php echo format_date($t['prazo_sla']); ?>">
                                            <i class="fa-regular fa-clock text-slate-500 mr-1"></i>
                                            <?php echo format_date($t['prazo_sla'], true); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-slate-500">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Ação Detalhe -->
                                <td class="py-3.5 px-4 text-right">
                                    <a href="<?php echo url('index.php?page=ticket-show&id=' . $t['id']); ?>" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-700/80 hover:bg-indigo-600 hover:text-white text-slate-300 transition text-[11px] font-medium">
                                        <span>Ver</span>
                                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="p-3 bg-slate-900/40 border-t border-slate-700/60 text-right text-xs text-slate-400">
                Total de tickets encontrados: <span class="font-bold text-white"><?php echo count($tickets); ?></span>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>

