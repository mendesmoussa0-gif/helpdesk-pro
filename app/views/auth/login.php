<?php
// Inicialização de ambiente caso o ficheiro seja acedido diretamente
if (!defined('ROOT_PATH')) {
    require_once dirname(__DIR__, 2) . '/config/config.php';
    require_once dirname(__DIR__, 2) . '/src/Database.php';
    require_once dirname(__DIR__, 2) . '/src/Auth.php';
    require_once dirname(__DIR__, 2) . '/src/UserService.php';
    require_once dirname(__DIR__, 2) . '/src/CategoryService.php';
    require_once dirname(__DIR__, 2) . '/src/TicketService.php';
    if (Auth::check()) {
        redirect('index.php?page=tickets');
    }
}

$pageTitle = "Iniciar Sessão";
require ROOT_PATH . '/app/views/layouts/header.php';
require ROOT_PATH . '/app/views/layouts/navbar.php';
?>

<main class="flex-1 flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-slate-800/90 backdrop-blur rounded-2xl shadow-2xl border border-slate-700/80 p-8">
        
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-indigo-600/20 text-indigo-400 mb-3 border border-indigo-500/30">
                <i class="fa-solid fa-lock text-xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Iniciar Sessão</h1>
            <p class="text-slate-400 text-xs mt-1">Acede ao portal de suporte HelpDesk Pro</p>
        </div>

        <!-- Botões de Demonstração Rápida (Entrada Imediata em 1 Clique) -->
        <div class="bg-slate-900/80 p-3.5 rounded-xl border border-indigo-500/30 mb-5 text-xs">
            <span class="text-indigo-300 font-semibold block mb-2 text-center uppercase tracking-wider text-[10px]">
                <i class="fa-solid fa-bolt text-amber-400 mr-1"></i> Acesso Imediato em 1 Clique (Demo):
            </span>
            <div class="grid grid-cols-3 gap-2 text-center">
                <a href="<?php echo url('index.php?action=quick-login&role=admin'); ?>" class="px-2 py-2 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/40 font-bold transition flex flex-col items-center gap-1 shadow-sm">
                    <i class="fa-solid fa-shield-halved text-rose-400 text-sm"></i>
                    <span>Admin</span>
                </a>
                <a href="<?php echo url('index.php?action=quick-login&role=tecnico'); ?>" class="px-2 py-2 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 border border-amber-500/40 font-bold transition flex flex-col items-center gap-1 shadow-sm">
                    <i class="fa-solid fa-wrench text-amber-400 text-sm"></i>
                    <span>Técnico</span>
                </a>
                <a href="<?php echo url('index.php?action=quick-login&role=user'); ?>" class="px-2 py-2 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 border border-emerald-500/40 font-bold transition flex flex-col items-center gap-1 shadow-sm">
                    <i class="fa-solid fa-user text-emerald-400 text-sm"></i>
                    <span>Utilizador</span>
                </a>
            </div>
            <div class="text-[10px] text-slate-400 text-center mt-2">
                Clica diretamente num botão acima para entrar logo com esse perfil.
            </div>
        </div>

        <form method="POST" action="<?php echo url('index.php?action=login'); ?>" class="space-y-4">
            <div>
                <label for="email" class="block text-xs font-medium text-slate-300 uppercase tracking-wider mb-1.5">
                    Endereço de E-mail
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400 text-sm">
                        <i class="fa-solid fa-envelope"></i>
                    </span>
                    <input type="email" id="email" name="email" required placeholder="exemplo@empresa.com"
                        class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 placeholder-slate-500 text-sm focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
                </div>
            </div>

            <div>
                <label for="password" class="block text-xs font-medium text-slate-300 uppercase tracking-wider mb-1.5">
                    Palavra-passe
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400 text-sm">
                        <i class="fa-solid fa-key"></i>
                    </span>
                    <input type="password" id="password" name="password" required placeholder="••••••••"
                        class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 placeholder-slate-500 text-sm focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
                </div>
            </div>

            <button type="submit" class="w-full mt-2 py-2.5 px-4 bg-indigo-600 hover:bg-indigo-500 text-white font-medium text-sm rounded-xl transition shadow-lg shadow-indigo-600/30 flex items-center justify-center gap-2">
                <i class="fa-solid fa-arrow-right-to-bracket"></i>
                <span>Entrar no Sistema</span>
            </button>
        </form>

        <p class="text-center text-xs text-slate-400 mt-6">
            Ainda não tens conta? 
            <a href="<?php echo url('index.php?page=register'); ?>" class="text-indigo-400 hover:text-indigo-300 font-medium">Registar agora</a>
        </p>
    </div>
</main>

<script>
function fillDemo(email, pass) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = pass;
}
</script>

<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>
