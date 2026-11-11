<?php
/**
 * Footer Layout Global
 */
?>
<footer class="mt-auto border-t border-slate-800 bg-slate-900/60 py-6 text-center text-xs text-slate-500">
    <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="font-semibold text-slate-400"><?php echo APP_NAME; ?></span>
            <span>&bull;</span>
            <span>Sistema Integrado de Helpdesk & SLA</span>
        </div>
        <div class="flex items-center gap-4 text-slate-400">
            <span>PHP 8 + MySQL + Python Automation</span>
            <span>&bull;</span>
            <a href="setup.php" class="text-indigo-400 hover:text-indigo-300 transition">
                <i class="fa-solid fa-database mr-1"></i> Reinicializar BD
            </a>
        </div>
    </div>
</footer>
</body>
</html>

