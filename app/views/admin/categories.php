<?php
// Inicialização de ambiente caso o ficheiro seja acedido diretamente
if (!defined('ROOT_PATH')) {
    require_once dirname(__DIR__, 2) . '/config/config.php';
    require_once dirname(__DIR__, 2) . '/src/Database.php';
    require_once dirname(__DIR__, 2) . '/src/Auth.php';
    require_once dirname(__DIR__, 2) . '/src/UserService.php';
    require_once dirname(__DIR__, 2) . '/src/CategoryService.php';
    require_once dirname(__DIR__, 2) . '/src/TicketService.php';
    Auth::requireRole('admin');
}

$pageTitle = "Gestão de Categorias";
require ROOT_PATH . '/app/views/layouts/header.php';
require ROOT_PATH . '/app/views/layouts/navbar.php';

$categories = CategoryService::all();
?>

<main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-tags text-indigo-400"></i>
                Gestão de Categorias
            </h1>
            <p class="text-slate-400 text-xs mt-1">
                Classificação temática dos tickets para triagem e relatórios
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Formulário para Criar Nova Categoria -->
        <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-6 shadow-xl h-fit">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-300 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-plus-circle text-indigo-400"></i> Adicionar Categoria
            </h3>

            <form method="POST" action="<?php echo url('index.php?action=admin-category-create'); ?>" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                        Nome da Categoria <span class="text-rose-400">*</span>
                    </label>
                    <input type="text" name="nome" required placeholder="Ex: Telefonia & VoIP"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 text-xs focus:outline-none focus:border-indigo-500 transition">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                        Descrição Breve
                    </label>
                    <textarea name="descricao" rows="3" placeholder="Finalidade ou exemplos de pedidos desta categoria..."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 text-xs focus:outline-none focus:border-indigo-500 transition"></textarea>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-semibold transition shadow-md shadow-indigo-600/30 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-plus"></i>
                    <span>Criar Categoria</span>
                </button>
            </form>
        </div>

        <!-- Tabela de Categorias Existentes -->
        <div class="lg:col-span-2 bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 shadow-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-slate-900/60 text-[11px] text-slate-400 uppercase tracking-wider border-b border-slate-700/70">
                        <tr>
                            <th class="py-3.5 px-4 font-semibold">#ID</th>
                            <th class="py-3.5 px-4 font-semibold">Nome da Categoria</th>
                            <th class="py-3.5 px-4 font-semibold">Descrição</th>
                            <th class="py-3.5 px-4 font-semibold text-right">Ação</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-700/60">
                        <?php foreach ($categories as $cat): ?>
                            <tr class="hover:bg-slate-700/30 transition">
                                <td class="py-3.5 px-4 font-mono font-semibold text-slate-400">
                                    #<?php echo $cat['id']; ?>
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-white">
                                    <?php echo e($cat['nome']); ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-400 max-w-xs">
                                    <?php echo e($cat['descricao'] ?: '-'); ?>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <form method="POST" action="<?php echo url('index.php?action=admin-category-delete'); ?>" onsubmit="return confirm('Tens a certeza que desejas eliminar esta categoria?');" class="inline">
                                        <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                        <button type="submit" class="p-1.5 px-2.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 text-xs transition">
                                            <i class="fa-solid fa-trash-can mr-1"></i> Eliminar
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</main>

<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>

