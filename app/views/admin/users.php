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

$pageTitle = "Gestão de Utilizadores & Papéis";
require ROOT_PATH . '/app/views/layouts/header.php';
require ROOT_PATH . '/app/views/layouts/navbar.php';

$users = UserService::all();
?>

<main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-users-gear text-indigo-400"></i>
                Gestão de Utilizadores & Papéis
            </h1>
            <p class="text-slate-400 text-xs mt-1">
                Controlo de permissões de acesso, atribuição de técnicos e ativação de contas
            </p>
        </div>
    </div>

    <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 shadow-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-slate-900/60 text-[11px] text-slate-400 uppercase tracking-wider border-b border-slate-700/70">
                    <tr>
                        <th class="py-3.5 px-4 font-semibold">#ID</th>
                        <th class="py-3.5 px-4 font-semibold">Nome & E-mail</th>
                        <th class="py-3.5 px-4 font-semibold">Papel / Perfil</th>
                        <th class="py-3.5 px-4 font-semibold">Estado</th>
                        <th class="py-3.5 px-4 font-semibold">Criado em</th>
                        <th class="py-3.5 px-4 font-semibold text-right">Alterar Papel</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-700/60">
                    <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-slate-700/30 transition">
                            <td class="py-3.5 px-4 font-mono font-semibold text-slate-400">
                                #<?php echo $u['id']; ?>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-medium text-white block"><?php echo e($u['nome']); ?></span>
                                <span class="text-[11px] text-slate-500"><?php echo e($u['email']); ?></span>
                            </td>
                            <td class="py-3.5 px-4">
                                <?php
                                    $roleBadge = [
                                        'admin'   => 'bg-rose-500/15 border-rose-500/30 text-rose-400',
                                        'tecnico' => 'bg-amber-500/15 border-amber-500/30 text-amber-400',
                                        'user'    => 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400',
                                    ][$u['role']] ?? 'bg-slate-700 text-slate-300';
                                ?>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium border <?php echo $roleBadge; ?>">
                                    <?php echo ucfirst($u['role']); ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <?php if ($u['ativo']): ?>
                                    <span class="inline-flex items-center gap-1 text-[11px] text-emerald-400 font-medium">
                                        <i class="fa-solid fa-circle text-[8px]"></i> Ativo
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 text-[11px] text-rose-400 font-medium">
                                        <i class="fa-solid fa-circle text-[8px]"></i> Inativo
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 px-4 text-slate-400 whitespace-nowrap">
                                <?php echo format_date($u['criado_em'], false); ?>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <form method="POST" action="<?php echo url('index.php?action=admin-user-role'); ?>" class="inline-flex items-center gap-1.5">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <select name="role" class="px-2 py-1 rounded-lg bg-slate-900 border border-slate-700 text-slate-200 text-xs focus:outline-none focus:border-indigo-500">
                                        <option value="user" <?php echo ($u['role'] === 'user') ? 'selected' : ''; ?>>User</option>
                                        <option value="tecnico" <?php echo ($u['role'] === 'tecnico') ? 'selected' : ''; ?>>Técnico</option>
                                        <option value="admin" <?php echo ($u['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                    <button type="submit" class="p-1.5 px-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg text-xs transition">
                                        Atualizar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>

