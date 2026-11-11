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
}

$pageTitle = "Abrir Novo Ticket";
require ROOT_PATH . '/app/views/layouts/header.php';
require ROOT_PATH . '/app/views/layouts/navbar.php';

$categories = CategoryService::all();
?>

<main class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <div class="mb-6 flex items-center justify-between">
        <div>
            <a href="<?php echo url('index.php?page=tickets'); ?>" class="inline-flex items-center gap-1.5 text-xs text-slate-400 hover:text-indigo-400 transition mb-2">
                <i class="fa-solid fa-arrow-left"></i> Voltar à lista de tickets
            </a>
            <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-circle-plus text-indigo-400"></i>
                Abrir Pedido de Suporte
            </h1>
            <p class="text-slate-400 text-xs mt-1">Preenche os campos abaixo para que a nossa equipa possa analisar e resolver o teu pedido.</p>
        </div>
    </div>

    <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-6 sm:p-8 shadow-2xl">
        <form method="POST" action="<?php echo url('index.php?action=ticket-create'); ?>" enctype="multipart/form-data" class="space-y-6">
            
            <!-- Título do Pedido -->
            <div>
                <label for="titulo" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                    Título Resumido do Problema <span class="text-rose-400">*</span>
                </label>
                <input type="text" id="titulo" name="titulo" required placeholder="Ex: Impressora do piso 1 não imprime a cores"
                    class="w-full px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 placeholder-slate-500 text-sm focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
            </div>

            <!-- Categoria e Prioridade em 2 Colunas -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label for="category_id" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider">
                            Categoria do Pedido <span class="text-rose-400">*</span>
                        </label>
                        <?php if (Auth::isAdmin()): ?>
                            <a href="<?php echo url('index.php?page=admin-categories'); ?>" class="text-[11px] text-indigo-400 hover:text-indigo-300 font-medium">
                                + Gerir Categorias
                            </a>
                        <?php endif; ?>
                    </div>
                    <select id="category_id" name="category_id" required
                        class="w-full px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 text-sm focus:outline-none focus:border-indigo-500 transition">
                        <option value="">Selecione uma categoria...</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>">
                                <?php echo e($cat['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="prioridade" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                        Nível de Prioridade / Urgência <span class="text-rose-400">*</span>
                    </label>
                    <select id="prioridade" name="prioridade" required
                        class="w-full px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 text-sm focus:outline-none focus:border-indigo-500 transition">
                        <option value="Baixa">Baixa (Prazo SLA: até 48 horas)</option>
                        <option value="Média" selected>Média (Prazo SLA: até 24 horas)</option>
                        <option value="Alta">Alta (Prazo SLA: até 8 horas)</option>
                        <option value="Urgente">Urgente (Prazo SLA: até 4 horas)</option>
                    </select>
                </div>
            </div>

            <!-- Descrição Detalhada -->
            <div>
                <label for="descricao" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                    Descrição Detalhada do Problema <span class="text-rose-400">*</span>
                </label>
                <textarea id="descricao" name="descricao" rows="5" required placeholder="Explica em detalhe o que acontece, que passos já realizaste e que mensagem de erro surge..."
                    class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 placeholder-slate-500 text-sm focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition"></textarea>
            </div>

            <!-- Upload de Anexo Opcional -->
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                    Ficheiro Anexo (Opcional)
                </label>
                <div class="flex items-center gap-3">
                    <input type="file" name="attachment" id="attachment"
                        class="block w-full text-xs text-slate-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-700 file:text-slate-200 hover:file:bg-indigo-600 file:cursor-pointer transition">
                </div>
                <p class="text-[11px] text-slate-500 mt-1.5">
                    Formatos permitidos: JPG, PNG, PDF, DOCX, ZIP, TXT, CSV, LOG (máx. 10MB)
                </p>
            </div>

            <!-- Botões de Ação -->
            <div class="pt-4 border-t border-slate-700/60 flex items-center justify-end gap-3">
                <a href="<?php echo url('index.php?page=tickets'); ?>" class="px-4 py-2.5 rounded-xl border border-slate-700 text-slate-300 hover:bg-slate-700 text-sm font-medium transition">
                    Cancelar
                </a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition shadow-lg shadow-indigo-600/30 flex items-center gap-2">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>Submeter Ticket</span>
                </button>
            </div>

        </form>
    </div>
</main>

<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>
