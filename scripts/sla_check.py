#!/usr/bin/env python3
"""
HelpDesk Pro - Verificador Automático de Cumprimento de SLA
Este script monitoriza a base de dados MySQL em busca de tickets cujo prazo
de resolução (SLA) tenha expirado ou esteja prestes a expirar.

Uso:
    python scripts/sla_check.py
"""

import os
import sys
from datetime import datetime

try:
    import pymysql
    import pymysql.cursors
except ImportError:
    print("[ERRO] Biblioteca 'pymysql' em falta. Instala com: pip install -r scripts/requirements.txt")
    sys.exit(1)

# Configurações da Base de Dados (compatível com XAMPP padrão)
DB_CONFIG = {
    'host': os.getenv('DB_HOST', '127.0.0.1'),
    'port': int(os.getenv('DB_PORT', 3306)),
    'user': os.getenv('DB_USER', 'root'),
    'password': os.getenv('DB_PASS', ''),
    'database': os.getenv('DB_NAME', 'helpdesk_db'),
    'charset': 'utf8mb4',
    'cursorclass': pymysql.cursors.DictCursor
}

def main():
    print("=" * 70)
    print("  HelpDesk Pro - Verificador de SLA de Tickets")
    print(f"  Executado em: {datetime.now().strftime('%d/%m/%Y %H:%M:%S')}")
    print("=" * 70)

    try:
        connection = pymysql.connect(**DB_CONFIG)
    except Exception as e:
        print(f"[ERRO DE LIGAÇÃO] Não foi possível ligar ao MySQL: {e}")
        print("Garante que o MySQL está iniciado no XAMPP Control Panel.")
        sys.exit(1)

    with connection:
        with connection.cursor() as cursor:
            # 1. Procurar tickets abertos ou em curso cujo prazo SLA já expirou
            sql_overdue = """
                SELECT t.id, t.titulo, t.prioridade, t.estado, t.prazo_sla,
                       u_tec.nome AS tecnico, u_criador.nome AS criador,
                       TIMESTAMPDIFF(MINUTE, t.prazo_sla, NOW()) AS minutos_atraso
                FROM tickets t
                LEFT JOIN users u_tec ON u_tec.id = t.atribuido_a
                LEFT JOIN users u_criador ON u_criador.id = t.criado_por
                WHERE t.estado IN ('Aberto', 'Em curso', 'Aguarda utilizador')
                  AND t.prazo_sla IS NOT NULL
                  AND t.prazo_sla < NOW()
                ORDER BY t.prazo_sla ASC
            """
            cursor.execute(sql_overdue)
            overdue_tickets = cursor.fetchall()

            # 2. Procurar tickets críticos que expiram nas próximas 2 horas
            sql_warning = """
                SELECT t.id, t.titulo, t.prioridade, t.estado, t.prazo_sla,
                       u_tec.nome AS tecnico,
                       TIMESTAMPDIFF(MINUTE, NOW(), t.prazo_sla) AS minutos_restantes
                FROM tickets t
                LEFT JOIN users u_tec ON u_tec.id = t.atribuido_a
                WHERE t.estado IN ('Aberto', 'Em curso')
                  AND t.prazo_sla IS NOT NULL
                  AND t.prazo_sla >= NOW()
                  AND t.prazo_sla <= DATE_ADD(NOW(), INTERVAL 2 HOUR)
                ORDER BY t.prazo_sla ASC
            """
            cursor.execute(sql_warning)
            warning_tickets = cursor.fetchall()

        print("\n[1] TICKETS COM SLA VIOLADO (Atrasados):")
        if not overdue_tickets:
            print("  ✓ Excelente! Não existem tickets em atraso no momento.")
        else:
            for t in overdue_tickets:
                horas = t['minutos_atraso'] // 60
                mins = t['minutos_atraso'] % 60
                tecnico = t['tecnico'] if t['tecnico'] else "[NÃO ATRIBUÍDO]"
                print(f"  ❌ #{t['id']:04d} | Prio: {t['prioridade']:<7} | Atraso: +{horas}h{mins}m | Técnico: {tecnico} | Título: {t['titulo']}")

        print("\n[2] ALERTA DE SLA PRÓXIMO DO FIM (< 2 HORAS):")
        if not warning_tickets:
            print("  ✓ Nenhum ticket em risco imediato nas próximas 2 horas.")
        else:
            for t in warning_tickets:
                tecnico = t['tecnico'] if t['tecnico'] else "[NÃO ATRIBUÍDO]"
                print(f"  ⚠️  #{t['id']:04d} | Prio: {t['prioridade']:<7} | Restam: {t['minutos_restantes']} min | Técnico: {tecnico} | Título: {t['titulo']}")

        print("\n" + "=" * 70)
        print("Verificação concluída com sucesso.")

if __name__ == '__main__':
    main()

