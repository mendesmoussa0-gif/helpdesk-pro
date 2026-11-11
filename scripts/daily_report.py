#!/usr/bin/env python3
"""
HelpDesk Pro - Gerador de Relatório Diário de Atividade
Gera um resumo executivo dos tickets e exporta em formato CSV.

Uso:
    python scripts/daily_report.py
"""

import os
import sys
import csv
from datetime import datetime

try:
    import pymysql
    import pymysql.cursors
except ImportError:
    print("[ERRO] Biblioteca 'pymysql' em falta. Instala com: pip install -r scripts/requirements.txt")
    sys.exit(1)

DB_CONFIG = {
    'host': os.getenv('DB_HOST', '127.0.0.1'),
    'port': int(os.getenv('DB_PORT', 3306)),
    'user': os.getenv('DB_USER', 'root'),
    'password': os.getenv('DB_PASS', ''),
    'database': os.getenv('DB_NAME', 'helpdesk_db_atual'),
    'charset': 'utf8mb4',
    'cursorclass': pymysql.cursors.DictCursor
}

def main():
    hoje = datetime.now().strftime('%Y-%m-%d')
    print("=" * 70)
    print(f"  HelpDesk Pro - Relatório Diário [{hoje}]")
    print("=" * 70)

    try:
        connection = pymysql.connect(**DB_CONFIG)
    except Exception as e:
        print(f"[ERRO DE LIGAÇÃO] Falha ao ligar ao MySQL: {e}")
        sys.exit(1)

    with connection:
        with connection.cursor() as cursor:
            # 1. Contagens gerais
            cursor.execute("SELECT COUNT(*) AS total FROM tickets")
            total_tickets = cursor.fetchone()['total']

            cursor.execute("SELECT COUNT(*) AS total FROM tickets WHERE estado IN ('Aberto', 'Em curso', 'Aguarda utilizador')")
            pendentes = cursor.fetchone()['total']

            cursor.execute("SELECT COUNT(*) AS total FROM tickets WHERE estado IN ('Resolvido', 'Fechado')")
            resolvidos = cursor.fetchone()['total']

            cursor.execute("SELECT estado, COUNT(*) as qtd FROM tickets GROUP BY estado")
            estados = cursor.fetchall()

            # 2. Tickets por técnico
            cursor.execute("""
                SELECT COALESCE(u.nome, 'Não Atribuído') AS tecnico, COUNT(t.id) as qtd
                FROM tickets t
                LEFT JOIN users u ON u.id = t.atribuido_a
                GROUP BY t.atribuido_a, u.nome
            """)
            tecnicos = cursor.fetchall()

            # 3. Exportar lista completa de tickets para CSV
            cursor.execute("""
                SELECT t.id, t.titulo, t.estado, t.prioridade, c.nome AS categoria,
                       u_criador.nome AS criador, COALESCE(u_tec.nome, 'Não Atribuído') AS tecnico,
                       t.criado_em, t.prazo_sla, t.fechado_em
                FROM tickets t
                INNER JOIN categories c ON c.id = t.category_id
                INNER JOIN users u_criador ON u_criador.id = t.criado_por
                LEFT JOIN users u_tec ON u_tec.id = t.atribuido_a
                ORDER BY t.id ASC
            """)
            todos_tickets = cursor.fetchall()

    # Criar pasta de relatórios
    reports_dir = os.path.join(os.path.dirname(__file__), 'reports')
    os.makedirs(reports_dir, exist_ok=True)
    csv_file = os.path.join(reports_dir, f"relatorio_helpdesk_{datetime.now().strftime('%Y%m%d_%H%M%S')}.csv")

    with open(csv_file, mode='w', newline='', encoding='utf-8-sig') as f:
        writer = csv.writer(f, delimiter=';')
        writer.writerow(['ID', 'Título', 'Estado', 'Prioridade', 'Categoria', 'Criador', 'Técnico', 'Criado Em', 'Prazo SLA', 'Fechado Em'])
        for t in todos_tickets:
            writer.writerow([
                t['id'], t['titulo'], t['estado'], t['prioridade'], t['categoria'],
                t['criador'], t['tecnico'], t['criado_em'], t['prazo_sla'], t['fechado_em']
            ])

    print(f"\nResumo Global:")
    print(f"  - Total de Tickets na BD: {total_tickets}")
    print(f"  - Tickets Pendentes:      {pendentes}")
    print(f"  - Tickets Resolvidos:     {resolvidos}")

    print("\nDistribuição por Estado:")
    for e in estados:
        print(f"  - {e['estado']:<20}: {e['qtd']}")

    print("\nCarga por Técnico:")
    for tec in tecnicos:
        print(f"  - {tec['tecnico']:<25}: {tec['qtd']} tickets")

    print(f"\n✓ Relatório CSV exportado com sucesso para:")
    print(f"  {csv_file}")
    print("=" * 70)

if __name__ == '__main__':
    main()

