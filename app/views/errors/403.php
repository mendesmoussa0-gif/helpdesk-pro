<?php
$pageTitle = "Acesso Negado (403)";
require ROOT_PATH . '/app/views/layouts/header.php';
require ROOT_PATH . '/app/views/layouts/navbar.php';
?>

<main class="flex-1 flex items-center justify-center p-4">
    <div class="max-w-md w-full text-center bg-slate-800/90 rounded-2xl border border-slate-700/80 p-8 shadow-2xl">
        <div class="w-16 h-16 rounded-full bg-rose-500/20 text-rose-400 border border-rose-500/30 flex items-center justify-center mx-auto mb-4 text-2xl">
            <i class="fa-solid fa-ban"></i>
        </div>
        <h1 class="text-2xl font-bold text-white mb-2">Acesso Negado</h1>
        <p class="text-xs text-slate-400 mb-6">
            Não tens permissões suficientes para aceder a esta funcionalidade ou página.
        </p>
        <a href="index.php?page=tickets" class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-semibold transition shadow-lg shadow-indigo-600/30">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Voltar aos Meus Tickets</span>
        </a>
    </div>
</main>

<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>

