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
    $metrics = TicketService::getMetrics();
}

$pageTitle = "Painel de Métricas & Desempenho";
require ROOT_PATH . '/app/views/layouts/header.php';
require ROOT_PATH . '/app/views/layouts/navbar.php';
?>

<main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-2">
            <i class="fa-solid fa-chart-pie text-indigo-400"></i>
            Painel Executivo de Métricas & SLA
        </h1>
        <p class="text-slate-400 text-xs mt-1">
            Indicadores de desempenho operacional, volumetria por técnico e conformidade de SLAs
        </p>
    </div>

    <!-- 4 Cartões KPI de Topo -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        
        <!-- Total de Tickets -->
        <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-5 shadow-xl flex items-center justify-between">
            <div>
                <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider block">Total de Tickets</span>
                <span class="text-3xl font-extrabold text-white mt-1 block"><?php echo $metrics['total_tickets']; ?></span>
                <span class="text-[11px] text-slate-500 mt-1 block">Desde a inicialização</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-indigo-600/20 text-indigo-400 flex items-center justify-center text-xl border border-indigo-500/30">
                <i class="fa-solid fa-ticket"></i>
            </div>
        </div>

        <!-- Em Resolução / Abertos -->
        <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-5 shadow-xl flex items-center justify-between">
            <div>
                <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider block">Pendentes / Abertos</span>
                <span class="text-3xl font-extrabold text-amber-400 mt-1 block"><?php echo $metrics['abertos']; ?></span>
                <span class="text-[11px] text-amber-500/80 mt-1 block">Necessitam de atenção</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/20 text-amber-400 flex items-center justify-center text-xl border border-amber-500/30">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
        </div>

        <!-- Resolvidos -->
        <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-5 shadow-xl flex items-center justify-between">
            <div>
                <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider block">Resolvidos & Fechados</span>
                <span class="text-3xl font-extrabold text-emerald-400 mt-1 block"><?php echo $metrics['resolvidos']; ?></span>
                <span class="text-[11px] text-emerald-500/80 mt-1 block">Casos com sucesso</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xl border border-emerald-500/30">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <!-- Tempo Médio de Resolução -->
        <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-5 shadow-xl flex items-center justify-between">
            <div>
                <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider block">Tempo Médio (MTTR)</span>
                <span class="text-3xl font-extrabold text-sky-400 mt-1 block"><?php echo $metrics['tempo_medio_horas']; ?>h</span>
                <span class="text-[11px] text-sky-500/80 mt-1 block">Horas até resolução</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-sky-500/20 text-sky-400 flex items-center justify-center text-xl border border-sky-500/30">
                <i class="fa-solid fa-stopwatch"></i>
            </div>
        </div>

    </div>

    <!-- 2 Gráficos: Estados e Prioridades -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        
        <!-- Gráfico 1: Tickets por Estado -->
        <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-6 shadow-xl">
            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-300 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-chart-pie text-indigo-400"></i> Distribuição por Estado
            </h3>
            <div class="h-64 flex items-center justify-center">
                <canvas id="chartStatus"></canvas>
            </div>
        </div>

        <!-- Gráfico 2: Tickets por Prioridade -->
        <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-6 shadow-xl">
            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-300 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-signal text-amber-400"></i> Distribuição por Prioridade
            </h3>
            <div class="h-64 flex items-center justify-center">
                <canvas id="chartPriority"></canvas>
            </div>
        </div>

    </div>

    <!-- Tabela de Produtividade por Técnico e SLA -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Produtividade por Técnico -->
        <div class="lg:col-span-2 bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-6 shadow-xl">
            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-300 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-users text-emerald-400"></i> Carga de Trabalho por Técnico
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-slate-900/60 text-[11px] text-slate-400 uppercase tracking-wider border-b border-slate-700/70">
                        <tr>
                            <th class="py-3 px-4 font-semibold">Técnico / Responsável</th>
                            <th class="py-3 px-4 font-semibold text-center">Tickets Atribuídos</th>
                            <th class="py-3 px-4 font-semibold text-right">Percentagem</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-700/60">
                        <?php foreach ($metrics['by_technician'] as $tech): ?>
                            <?php 
                                $pct = ($metrics['total_tickets'] > 0) 
                                    ? round(($tech['total'] / $metrics['total_tickets']) * 100, 1) 
                                    : 0;
                            ?>
                            <tr class="hover:bg-slate-700/30 transition">
                                <td class="py-3 px-4 font-medium text-white flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-slate-700 flex items-center justify-center text-[10px] font-bold text-indigo-300">
                                        <?php echo strtoupper(substr($tech['tecnico'], 0, 1)); ?>
                                    </div>
                                    <?php echo e($tech['tecnico']); ?>
                                </td>
                                <td class="py-3 px-4 text-center font-bold text-indigo-300">
                                    <?php echo $tech['total']; ?>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <div class="w-20 bg-slate-700 rounded-full h-1.5 overflow-hidden">
                                            <div class="bg-indigo-500 h-1.5 rounded-full" style="width: <?php echo $pct; ?>%"></div>
                                        </div>
                                        <span class="text-slate-400 text-[11px] w-9"><?php echo $pct; ?>%</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Indicador de Cumprimento de SLA -->
        <div class="bg-slate-800/80 backdrop-blur rounded-2xl border border-slate-700/80 p-6 shadow-xl flex flex-col justify-between">
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-300 mb-3 flex items-center gap-2">
                    <i class="fa-solid fa-shield-virus text-indigo-400"></i> Cumprimento de SLA
                </h3>
                <p class="text-xs text-slate-400 mb-6">Métrica de resolução dentro do prazo limite estipulado pela prioridade.</p>
                
                <div class="space-y-4">
                    <div class="p-3.5 rounded-xl bg-emerald-950/40 border border-emerald-500/30 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <i class="fa-solid fa-circle-check text-emerald-400 text-lg"></i>
                            <div>
                                <span class="text-xs font-semibold text-white block">SLA Cumprido</span>
                                <span class="text-[11px] text-slate-400">Resolvidos a tempo</span>
                            </div>
                        </div>
                        <span class="text-xl font-bold text-emerald-400"><?php echo $metrics['sla_cumprido']; ?></span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-rose-950/40 border border-rose-500/30 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <i class="fa-solid fa-triangle-exclamation text-rose-400 text-lg"></i>
                            <div>
                                <span class="text-xs font-semibold text-white block">SLA Violado / Em Risco</span>
                                <span class="text-[11px] text-slate-400">Prazo ultrapassado</span>
                            </div>
                        </div>
                        <span class="text-xl font-bold text-rose-400"><?php echo $metrics['sla_violado']; ?></span>
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-700/60 text-center">
                <span class="text-xs text-slate-500">Automações Python monitorizam prazos a cada 15 min.</span>
            </div>
        </div>

    </div>

</main>

<!-- Renderização dos Gráficos com Chart.js -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Gráfico de Estados
    const statusCtx = document.getElementById('chartStatus').getContext('2d');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Aberto', 'Em curso', 'Aguarda utilizador', 'Resolvido', 'Fechado'],
            datasets: [{
                data: [
                    <?php echo (int)($metrics['by_status']['Aberto'] ?? 0); ?>,
                    <?php echo (int)($metrics['by_status']['Em curso'] ?? 0); ?>,
                    <?php echo (int)($metrics['by_status']['Aguarda utilizador'] ?? 0); ?>,
                    <?php echo (int)($metrics['by_status']['Resolvido'] ?? 0); ?>,
                    <?php echo (int)($metrics['by_status']['Fechado'] ?? 0); ?>
                ],
                backgroundColor: ['#38bdf8', '#f59e0b', '#c084fc', '#34d399', '#64748b'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { color: '#94a3b8', font: { size: 11 } }
                }
            }
        }
    });

    // 2. Gráfico de Prioridades
    const prioCtx = document.getElementById('chartPriority').getContext('2d');
    new Chart(prioCtx, {
        type: 'bar',
        data: {
            labels: ['Baixa', 'Média', 'Alta', 'Urgente'],
            datasets: [{
                label: 'Tickets',
                data: [
                    <?php echo (int)($metrics['by_priority']['Baixa'] ?? 0); ?>,
                    <?php echo (int)($metrics['by_priority']['Média'] ?? 0); ?>,
                    <?php echo (int)($metrics['by_priority']['Alta'] ?? 0); ?>,
                    <?php echo (int)($metrics['by_priority']['Urgente'] ?? 0); ?>
                ],
                backgroundColor: ['#64748b', '#38bdf8', '#f59e0b', '#f43f5e'],
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { color: '#94a3b8', stepSize: 1 },
                    grid: { color: '#334155' }
                },
                x: {
                    ticks: { color: '#94a3b8' },
                    grid: { display: false }
                }
            }
        }
    });
});
</script>

<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>

