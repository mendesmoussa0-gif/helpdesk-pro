<?php
/**
 * Barra de Navegação Superior Responsiva com Papéis
 */
$currentUser = Auth::user();
$currentRole = Auth::role();
$currentPage = $_GET['page'] ?? 'tickets';
?>
<header class="bg-slate-800/90 backdrop-blur border-b border-slate-700/80 sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            
            <!-- Logótipo e Marca -->
            <div class="flex items-center gap-8">
                <a href="<?php echo url('index.php'); ?>" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-600 to-indigo-400 flex items-center justify-center text-white shadow-lg shadow-indigo-600/30 group-hover:scale-105 transition">
                        <i class="fa-solid fa-headset text-lg"></i>
                    </div>
                    <div>
                        <span class="text-lg font-bold text-white tracking-tight flex items-center gap-1.5">
                            HelpDesk <span class="text-indigo-400">Pro</span>
                        </span>
                        <span class="block text-[10px] text-slate-400 uppercase tracking-widest font-semibold -mt-1">
                            Suporte TI
                        </span>
                    </div>
                </a>

                <!-- Links de Navegação Principal -->
                <?php if (Auth::check()): ?>
                    <nav class="hidden md:flex items-center space-x-1">
                        <!-- Tickets -->
                        <a href="<?php echo url('index.php?page=tickets'); ?>" class="px-3 py-2 rounded-lg text-sm font-medium transition <?php echo ($currentPage === 'tickets' || $currentPage === 'ticket-show') ? 'bg-indigo-600/20 text-indigo-400 border border-indigo-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-700/50'; ?>">
                            <i class="fa-solid fa-ticket-simple mr-1.5"></i> Tickets
                        </a>

                        <!-- Abrir Ticket (User/Admin/Tecnico) -->
                        <a href="<?php echo url('index.php?page=ticket-create'); ?>" class="px-3 py-2 rounded-lg text-sm font-medium transition <?php echo ($currentPage === 'ticket-create') ? 'bg-indigo-600/20 text-indigo-400 border border-indigo-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-700/50'; ?>">
                            <i class="fa-solid fa-circle-plus mr-1.5"></i> Abrir Ticket
                        </a>

                        <!-- Painel Admin & Categorias (Apenas Admin) -->
                        <?php if (Auth::isAdmin()): ?>
                            <a href="<?php echo url('index.php?page=admin-dashboard'); ?>" class="px-3 py-2 rounded-lg text-sm font-medium transition <?php echo ($currentPage === 'admin-dashboard') ? 'bg-indigo-600/20 text-indigo-400 border border-indigo-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-700/50'; ?>">
                                <i class="fa-solid fa-chart-pie mr-1.5"></i> Métricas
                            </a>
                            <a href="<?php echo url('index.php?page=admin-users'); ?>" class="px-3 py-2 rounded-lg text-sm font-medium transition <?php echo ($currentPage === 'admin-users') ? 'bg-indigo-600/20 text-indigo-400 border border-indigo-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-700/50'; ?>">
                                <i class="fa-solid fa-users-gear mr-1.5"></i> Utilizadores
                            </a>
                            <a href="<?php echo url('index.php?page=admin-categories'); ?>" class="px-3 py-2 rounded-lg text-sm font-medium transition <?php echo ($currentPage === 'admin-categories') ? 'bg-indigo-600/20 text-indigo-400 border border-indigo-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-700/50'; ?>">
                                <i class="fa-solid fa-tags mr-1.5"></i> Categorias
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>

            <!-- Direita: Perfil do Utilizador ou Botões de Autenticação -->
            <div class="flex items-center gap-3">
                <?php if (Auth::check()): ?>
                    <?php
                        $roleBadge = [
                            'admin'   => ['bg' => 'bg-rose-500/15 border-rose-500/30 text-rose-400', 'label' => 'Administrador', 'icon' => 'fa-shield-halved'],
                            'tecnico' => ['bg' => 'bg-amber-500/15 border-amber-500/30 text-amber-400', 'label' => 'Técnico', 'icon' => 'fa-wrench'],
                            'user'    => ['bg' => 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400', 'label' => 'Utilizador', 'icon' => 'fa-user'],
                        ][$currentRole] ?? ['bg' => 'bg-slate-700 text-slate-300', 'label' => ucfirst($currentRole), 'icon' => 'fa-user'];
                    ?>

                    <div class="hidden sm:flex items-center gap-2 pl-3 border-l border-slate-700">
                        <div class="w-8 h-8 rounded-full bg-slate-700 flex items-center justify-center text-xs font-bold text-indigo-300 border border-slate-600">
                            <?php echo strtoupper(substr($currentUser['nome'] ?? 'U', 0, 1)); ?>
                        </div>
                        <div class="text-left text-xs">
                            <span class="block font-semibold text-white leading-tight"><?php echo e($currentUser['nome']); ?></span>
                            <span class="inline-flex items-center gap-1 text-[10px] font-medium px-1.5 py-0.5 rounded border <?php echo $roleBadge['bg']; ?>">
                                <i class="fa-solid <?php echo $roleBadge['icon']; ?>"></i>
                                <?php echo $roleBadge['label']; ?>
                            </span>
                        </div>
                    </div>

                    <!-- Botão Logout -->
                    <a href="<?php echo url('index.php?action=logout'); ?>" title="Terminar Sessão" class="p-2 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 transition border border-transparent hover:border-rose-500/20">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    </a>
                <?php else: ?>
                    <a href="<?php echo url('index.php?page=login'); ?>" class="text-sm font-medium text-slate-300 hover:text-white px-3 py-1.5 rounded-lg transition">
                        Entrar
                    </a>
                    <a href="<?php echo url('index.php?page=register'); ?>" class="text-sm font-medium bg-indigo-600 hover:bg-indigo-500 text-white px-3.5 py-1.5 rounded-lg transition shadow-md shadow-indigo-600/30">
                        Registar
                    </a>
                <?php endif; ?>
            </div>

        </div>
    </div>
</header>

<!-- Notificações Flash Toast/Alert -->
<?php $flash = get_flash(); ?>
<?php if ($flash): ?>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
        <?php
            $alertClasses = [
                'success' => 'bg-emerald-950/70 border-emerald-500/40 text-emerald-300',
                'danger'  => 'bg-rose-950/70 border-rose-500/40 text-rose-300',
                'info'    => 'bg-sky-950/70 border-sky-500/40 text-sky-300',
                'warning' => 'bg-amber-950/70 border-amber-500/40 text-amber-300',
            ][$flash['type']] ?? 'bg-slate-800 border-slate-700 text-slate-200';
        ?>
        <div class="p-3.5 rounded-xl border text-sm flex items-center justify-between <?php echo $alertClasses; ?>">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-circle-info"></i>
                <span><?php echo e($flash['message']); ?></span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-current opacity-70 hover:opacity-100">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    </div>
<?php endif; ?>
