#!/usr/bin/env python3
"""
HelpDesk Pro - Importador de Tickets a partir de ficheiro CSV
Importa pedidos em lote para a base de dados MySQL.

Uso:
    python scripts/import_tickets.py scripts/tickets_sample.csv
"""

import os
import sys
import csv
from datetime import datetime, timedelta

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
    'database': os.getenv('DB_NAME', 'helpdesk_db'),
    'charset': 'utf8mb4',
    'cursorclass': pymysql.cursors.DictCursor
}

SLA_HOURS = {
    'Urgente': 4,
    'Alta': 8,
    'Média': 24,
    'Baixa': 48,
}

def main():
    if len(sys.argv) < 2:
        csv_file = os.path.join(os.path.dirname(__file__), 'tickets_sample.csv')
    else:
        csv_file = sys.argv[1]

    if not os.path.exists(csv_file):
        print(f"[ERRO] Ficheiro CSV não encontrado: {csv_file}")
        sys.exit(1)

    print("=" * 70)
    print("  HelpDesk Pro - Importador de Tickets via CSV")
    print(f"  A processar ficheiro: {csv_file}")
    print("=" * 70)

    try:
        connection = pymysql.connect(**DB_CONFIG)
    except Exception as e:
        print(f"[ERRO DE LIGAÇÃO] Falha ao ligar ao MySQL: {e}")
        sys.exit(1)

    imported_count = 0

    with connection:
        with connection.cursor() as cursor:
            # Carregar categorias para mapeamento
            cursor.execute("SELECT id, nome FROM categories")
            categories = {row['nome'].lower().strip(): row['id'] for row in cursor.fetchall()}
            default_category_id = list(categories.values())[0] if categories else 1

            # Carregar utilizadores para mapeamento
            cursor.execute("SELECT id, email FROM users")
            users = {row['email'].lower().strip(): row['id'] for row in cursor.fetchall()}
            default_user_id = list(users.values())[0] if users else 1

            with open(csv_file, mode='r', encoding='utf-8') as f:
                reader = csv.DictReader(f, delimiter=';')
                
                for row in reader:
                    titulo = row.get('titulo', '').strip()
                    descricao = row.get('descricao', '').strip()
                    categoria_nome = row.get('categoria', '').strip().lower()
                    prioridade = row.get('prioridade', 'Média').strip()
                    email_criador = row.get('email_criador', '').strip().lower()

                    if not titulo:
                        continue

                    if prioridade not in SLA_HOURS:
                        prioridade = 'Média'

                    category_id = categories.get(categoria_nome, default_category_id)
                    criado_por = users.get(email_criador, default_user_id)

                    # Calcular SLA
                    sla_hours = SLA_HOURS.get(prioridade, 24)
                    prazo_sla = datetime.now() + timedelta(hours=sla_hours)

                    # Inserir Ticket
                    insert_sql = """
                        INSERT INTO tickets (titulo, descricao, estado, prioridade, category_id, criado_por, prazo_sla, criado_em, atualizado_em)
                        VALUES (%s, %s, 'Aberto', %s, %s, %s, %s, NOW(), NOW())
                    """
                    cursor.execute(insert_sql, (titulo, descricao, prioridade, category_id, criado_por, prazo_sla))
                    ticket_id = cursor.lastrowid

                    # Registar evento no histórico
                    history_sql = """
                        INSERT INTO ticket_history (ticket_id, user_id, campo_alterado, valor_antigo, valor_novo, data)
                        VALUES (%s, %s, 'criacao', NULL, %s, NOW())
                    """
                    cursor.execute(history_sql, (ticket_id, criado_por, f"Importado via CSV com prioridade {prioridade}"))

                    imported_count += 1
                    print(f"  ✓ Ticket #{ticket_id:04d} importado: '{titulo}' ({prioridade})")

            connection.commit()

    print("\n" + "=" * 70)
    print(f"Importação concluída com sucesso! Total de tickets inseridos: {imported_count}")
    print("=" * 70)

if __name__ == '__main__':
    main()

