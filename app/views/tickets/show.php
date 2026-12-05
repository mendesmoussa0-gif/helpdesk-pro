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
    $ticketId = (int)($_GET['id'] ?? 0);
    $ticket = TicketService::find($ticketId);
    if (!$ticket) {
        redirect('index.php?page=tickets');
    }
    $comments = TicketService::getComments($ticketId, Auth::role());
    $attachments = TicketService::getAttachments($ticketId);
    $history = TicketService::getHistory($ticketId);
    $technicians = UserService::getTechnicians();
}

$pageTitle = "Ticket #" . str_pad($ticket['id'] ?? 0, 4, '0', STR_PAD_LEFT);
require ROOT_PATH . '/app/views/layouts/header.php';
require ROOT_PATH . '/app/views/layouts/navbar.php';

$currentRole = Auth::role();
$currentUserId = Auth::id();
$isStaff = Auth::isTecnico(); // Tecnico ou Admin

// Verificação de SLA
$isOverdue = false;
if ($ticket['prazo_sla']) {
    $slaTime = strtotime($ticket['prazo_sla']);
    if (!in_array($ticket['estado'], ['Resolvido', 'Fechado']) && time() > $slaTime) {
        $isOverdue = true;
    }
}

// Configuração de cores do Estado
$statusBadges = [
    'Aberto'             => 'bg-sky-500/15 border-sky-500/30 text-sky-400',
    'Em curso'           => 'bg-amber-500/15 border-amber-500/30 text-amber-400',
    'Aguarda utilizador' => 'bg-purple-500/15 border-purple-500/30 text-purple-400',
    'Resolvido'          => 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400',
    'Fechado'            => 'bg-slate-600/20 border-slate-500/30 text-slate-400',
];
?>

<main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <!-- Topo / Migalhas de Pão -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="<?php echo url('index.php?page=tickets'); ?>" class="inline-flex items-center gap-1.5 text-xs text-slate-400 hover:text-indigo-400 transition mb-2">
                <i class="fa-solid fa-arrow-left"></i> Voltar à lista de tickets
            </a>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-white tracking-tight">
                    #<?php echo str_pad($ticket['id'], 4, '0', STR_PAD_LEFT); ?> &bull; <?php echo e($ticket['titulo']); ?>
                </h1>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-400 mt-2">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-medium border <?php echo $statusBadges[$ticket['estado']] ?? 'bg-slate-700 text-slate-300'; ?>">
                    <?php echo e($ticket['estado']); ?>
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded bg-slate-800 border border-slate-700 text-slate-300">
                    Prioridade: <strong class="ml-1 text-white"><?php echo e($ticket['prioridade']); ?></strong>
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded bg-slate-800 border border-slate-700 text-slate-300">
                    Categoria: <strong class="ml-1 text-white"><?php echo e($ticket['categoria_nome']); ?></strong>
                </span>
                <span class="text-slate-500">&bull;</span>
                <span>Aberto em <?php echo format_date($ticket['criado_em']); ?></span>
            </div>
        </div>

        <?php if ($isOverdue): ?>
            <div class="bg-rose-950/60 border border-rose-500/40 text-rose-300 px-4 py-2 rounded-xl text-xs flex items-center gap-2 self-start sm:self-auto">
                <i class="fa-solid fa-triangle-exclamation text-base"></i>
                <div>
                    <span class="font-bold block">SLA Ultrapassado!</span>
                    <span class="text-[11px] opacity-80">Prazo terminou em <?php echo format_date($ticket['prazo_sla']); ?></span>
                </div>
            </div>
        <?php elseif ($ticket['prazo_sla']): ?>
            <div class="bg-slate-800/80 border border-slate-700 px-3.5 py-2 rounded-xl text-xs text-slate-300 flex items-center gap-2.5 self-start sm:self-auto">
                <i class="fa-regular fa-clock text-indigo-400 text-sm"></i>
                <div>
                    <span class="text-[10px] text-slate-400 block uppercase font-medium">Prazo de Resolução (SLA)</span>
                    <span class="font-semibold text-white"><?php echo format_date($ticket['prazo_sla']); ?></span>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Layout em Grelha (2 Colunas: Conteúdo Principal e Painel Lateral) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Coluna Principal (Descrição, Anexos, Comentários, Histórico) -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Caixa da Descrição Original -->
            <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-700/60 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-full bg-slate-700 flex items-center justify-center text-xs font-bold text-indigo-300 border border-slate-600">
                            <?php echo strtoupper(substr($ticket['criador_nome'], 0, 1)); ?>
                        </div>
                        <div>
                            <span class="text-sm font-semibold text-white block leading-tight"><?php echo e($ticket['criador_nome']); ?></span>
                            <span class="text-[11px] text-slate-400"><?php echo e($ticket['criador_email']); ?></span>
                        </div>
                    </div>
                    <span class="text-xs text-slate-500"><?php echo time_ago($ticket['criado_em']); ?></span>
                </div>

                <div class="text-sm text-slate-200 leading-relaxed whitespace-pre-line">
                    <?php echo nl2br(e($ticket['descricao'])); ?>
                </div>

                <!-- Lista de Anexos -->
                <?php if (!empty($attachments)): ?>
                    <div class="mt-6 pt-4 border-t border-slate-700/60">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-1.5">
                            <i class="fa-solid fa-paperclip"></i> Ficheiros Anexados (<?php echo count($attachments); ?>)
                        </h4>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach ($attachments as $att): ?>
                                <a href="<?php echo url('index.php?action=download-attachment&id=' . $att['id']); ?>" class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-700/80 border border-slate-700 text-xs text-slate-200 transition group">
                                    <i class="fa-regular fa-file text-indigo-400 group-hover:scale-110 transition"></i>
                                    <span class="font-medium max-w-[200px] truncate"><?php echo e($att['nome_original']); ?></span>
                                    <span class="text-[10px] text-slate-500">(<?php echo round($att['tamanho_bytes'] / 1024, 1); ?> KB)</span>
                                    <i class="fa-solid fa-download text-[10px] text-slate-400 ml-1"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Linha do Tempo de Comentários e Respostas -->
            <div class="space-y-4">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                    <i class="fa-regular fa-comments"></i>
                    Comentários e Atualizações (<?php echo count($comments); ?>)
                </h3>

                <?php if (empty($comments)): ?>
                    <div class="bg-slate-800/40 rounded-xl p-6 text-center border border-slate-700/50 text-xs text-slate-500">
                        Ainda não existem comentários neste ticket. Sê o primeiro a responder abaixo.
                    </div>
                <?php else: ?>
                    <?php foreach ($comments as $com): ?>
                        <?php $isInternal = (bool)$com['interno']; ?>
                        <div class="rounded-2xl border p-5 transition shadow-lg <?php echo $isInternal 
                            ? 'bg-amber-950/30 border-amber-500/40' 
                            : 'bg-slate-800/80 border-slate-700/80'; ?>">
                            
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-full bg-slate-700 flex items-center justify-center text-xs font-bold text-white border border-slate-600">
                                        <?php echo strtoupper(substr($com['autor_nome'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-semibold text-white"><?php echo e($com['autor_nome']); ?></span>
                                            <span class="text-[10px] px-1.5 py-0.2 rounded bg-slate-700 text-slate-300">
                                                <?php echo ucfirst($com['autor_role']); ?>
                                            </span>
                                            <?php if ($isInternal): ?>
                                                <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                                    <i class="fa-solid fa-lock text-[9px]"></i> NOTA INTERNA (Equipa Técnica)
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <span class="text-[11px] text-slate-400"><?php echo format_date($com['criado_em']); ?></span>
                            </div>

                            <div class="text-xs sm:text-sm text-slate-200 leading-relaxed pl-9 whitespace-pre-line">
                                <?php echo nl2br(e($com['texto'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Caixa de Submissão de Novo Comentário -->
            <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-5 shadow-xl">
                <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-300 mb-3 flex items-center gap-2">
                    <i class="fa-solid fa-reply text-indigo-400"></i> Adicionar Comentário
                </h4>
                <form method="POST" action="<?php echo url('index.php?action=comment-create'); ?>" class="space-y-3">
                    <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">

                    <textarea name="texto" rows="3" required placeholder="Escreve uma resposta ou atualização..."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 placeholder-slate-500 text-xs sm:text-sm focus:outline-none focus:border-indigo-500 transition"></textarea>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
                        <!-- Opção Nota Interna (apenas para Técnicos e Admins) -->
                        <?php if ($isStaff): ?>
                            <label class="inline-flex items-center gap-2 cursor-pointer text-xs text-amber-300 bg-amber-950/30 px-3 py-1.5 rounded-lg border border-amber-500/30">
                                <input type="checkbox" name="interno" value="1" class="rounded bg-slate-900 border-amber-500 text-amber-500 focus:ring-0">
                                <span class="font-medium flex items-center gap-1">
                                    <i class="fa-solid fa-lock"></i>
                                    Nota Interna (Oculta para o utilizador)
                                </span>
                            </label>
                        <?php else: ?>
                            <div></div>
                        <?php endif; ?>

                        <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-semibold transition shadow-md shadow-indigo-600/30 flex items-center justify-center gap-1.5 self-end sm:self-auto">
                            <i class="fa-solid fa-paper-plane"></i>
                            <span>Publicar Resposta</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Histórico de Alterações / Auditoria (ticket_history) -->
            <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-5 shadow-xl">
                <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3 flex items-center gap-2">
                    <i class="fa-solid fa-timeline text-purple-400"></i>
                    Histórico de Auditoria & Alterações
                </h4>
                <?php if (empty($history)): ?>
                    <p class="text-xs text-slate-500">Sem histórico registado.</p>
                <?php else: ?>
                    <div class="relative pl-4 border-l-2 border-slate-700 space-y-3.5 my-2">
                        <?php foreach ($history as $h): ?>
                            <div class="relative text-xs">
                                <div class="absolute -left-[21px] top-1 w-2.5 h-2.5 rounded-full bg-indigo-500 ring-4 ring-slate-800"></div>
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-white"><?php echo e($h['autor_nome']); ?></span>
                                    <span class="text-slate-500">&bull;</span>
                                    <span class="text-[11px] text-slate-400"><?php echo format_date($h['data']); ?></span>
                                </div>
                                <p class="text-slate-300 mt-0.5">
                                    <?php if ($h['campo_alterado'] === 'criacao'): ?>
                                        <span class="text-emerald-400 font-medium"><?php echo e($h['valor_novo']); ?></span>
                                    <?php elseif ($h['campo_alterado'] === 'estado'): ?>
                                        Alterou o estado de <span class="line-through text-slate-500"><?php echo e($h['valor_antigo']); ?></span> para <strong class="text-indigo-300"><?php echo e($h['valor_novo']); ?></strong>
                                    <?php elseif ($h['campo_alterado'] === 'atribuido_a'): ?>
                                        Atribuiu o ticket a <strong class="text-indigo-300"><?php echo e($h['valor_novo']); ?></strong> (anterior: <?php echo e($h['valor_antigo']); ?>)
                                    <?php else: ?>
                                        Alterou <span class="font-mono"><?php echo e($h['campo_alterado']); ?></span>: <?php echo e($h['valor_antigo']); ?> &rarr; <?php echo e($h['valor_novo']); ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>

        <!-- Coluna Lateral (Ações Rápidas, Atribuição, Metadados) -->
        <div class="space-y-6">
            
            <!-- Painel de Gestão para Equipa Técnica -->
            <?php if ($isStaff): ?>
                <div class="bg-slate-800/90 backdrop-blur rounded-2xl border border-indigo-500/30 p-5 shadow-2xl space-y-5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-indigo-400 flex items-center gap-2">
                        <i class="fa-solid fa-sliders"></i> Ações do Técnico
                    </h3>

                    <!-- Alterar Estado -->
                    <form method="POST" action="<?php echo url('index.php?action=ticket-status'); ?>">
                        <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">Alterar Estado do Ticket:</label>
                        <div class="flex gap-2">
                            <select name="estado" class="flex-1 px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 text-xs focus:outline-none focus:border-indigo-500">
                                <?php foreach (['Aberto', 'Em curso', 'Aguarda utilizador', 'Resolvido', 'Fechado'] as $st): ?>
                                    <option value="<?php echo $st; ?>" <?php echo ($ticket['estado'] === $st) ? 'selected' : ''; ?>>
                                        <?php echo $st; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="px-3 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-semibold transition">
                                Gravar
                            </button>
                        </div>
                    </form>

                    <!-- Atribuir Técnico -->
                    <form method="POST" action="<?php echo url('index.php?action=ticket-assign'); ?>">
                        <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">Atribuir a um Técnico:</label>
                        <div class="flex gap-2">
                            <select name="atribuido_a" class="flex-1 px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 text-xs focus:outline-none focus:border-indigo-500">
                                <option value="">-- Não Atribuído --</option>
                                <?php foreach ($technicians as $tech): ?>
                                    <option value="<?php echo $tech['id']; ?>" <?php echo ($ticket['atribuido_a'] == $tech['id']) ? 'selected' : ''; ?>>
                                        <?php echo e($tech['nome']); ?> (<?php echo ucfirst($tech['role']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="px-3 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-semibold transition">
                                Atribuir
                            </button>
                        </div>

                        <!-- Botão Rápido: Atribuir a Mim -->
                        <?php if ($ticket['atribuido_a'] != $currentUserId): ?>
                            <button type="submit" name="atribuido_a" value="<?php echo $currentUserId; ?>" class="w-full mt-2 py-1.5 px-3 rounded-lg bg-slate-700 hover:bg-slate-600 text-indigo-300 text-xs font-medium transition flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-hand"></i>
                                <span>Atribuir a mim próprio</span>
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Cartão com Informações do Ticket -->
            <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-5 shadow-xl space-y-4 text-xs">
                <h4 class="font-bold uppercase tracking-wider text-slate-400 border-b border-slate-700/60 pb-2">
                    Detalhes do Pedido
                </h4>

                <div>
                    <span class="text-slate-400 block mb-0.5">Autor do Pedido:</span>
                    <span class="font-semibold text-white block"><?php echo e($ticket['criador_nome']); ?></span>
                    <span class="text-slate-400 text-[11px]"><?php echo e($ticket['criador_email']); ?></span>
                </div>

                <div>
                    <span class="text-slate-400 block mb-0.5">Técnico Responsável:</span>
                    <?php if ($ticket['tecnico_nome']): ?>
                        <span class="font-semibold text-emerald-400 flex items-center gap-1.5">
                            <i class="fa-solid fa-user-check"></i> <?php echo e($ticket['tecnico_nome']); ?>
                        </span>
                    <?php else: ?>
                        <span class="text-slate-500 italic">Nenhum técnico atribuído</span>
                    <?php endif; ?>
                </div>

                <div>
                    <span class="text-slate-400 block mb-0.5">Categoria:</span>
                    <span class="font-semibold text-white"><?php echo e($ticket['categoria_nome']); ?></span>
                </div>

                <div>
                    <span class="text-slate-400 block mb-0.5">Data de Criação:</span>
                    <span class="text-slate-200"><?php echo format_date($ticket['criado_em']); ?></span>
                </div>

                <div>
                    <span class="text-slate-400 block mb-0.5">Última Atualização:</span>
                    <span class="text-slate-200"><?php echo format_date($ticket['atualizado_em']); ?></span>
                </div>

                <?php if ($ticket['fechado_em']): ?>
                    <div>
                        <span class="text-slate-400 block mb-0.5">Data de Resolução:</span>
                        <span class="text-emerald-400 font-semibold"><?php echo format_date($ticket['fechado_em']); ?></span>
                    </div>
                <?php endif; ?>
            </div>

        </div>

    </div>
</main>

<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>

