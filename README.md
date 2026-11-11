# 🎧 HelpDesk Pro - Sistema de Gestão de Tickets & Suporte TI

> Uma solução completa de Helpdesk e Gestão de Incidentes com controlo de acessos por papéis (RBAC), cálculo e monitorização de SLA, notas internas confidenciais, histórico de auditoria e automações em Python.

---

## 🌟 Funcionalidades Implementadas

### 👤 Utilizador (Colaborador)
- **Autenticação Segura**: Registo e login com encriptação `password_hash()` (Bcrypt).
- **Abertura de Tickets**: Título, categoria, nível de prioridade (Baixa, Média, Alta, Urgente), descrição detalhada e upload de anexo.
- **Acompanhamento Pessoal**: Vista filtrada apenas dos próprios tickets, com estados em tempo real.
- **Interação**: Adição de comentários públicos na linha do tempo do ticket.

### 🛠️ Técnico de Suporte
- **Fila Geral de Triagem**: Acesso a todos os tickets com filtros avançados (estado, prioridade, categoria, técnico atribuído e pesquisa textual).
- **Atribuição**: Atribuir tickets a si próprio com um clique ou reencaminhar para outro colega técnico.
- **Transição de Estados**: Gestão do ciclo de vida (*Aberto*, *Em curso*, *Aguarda utilizador*, *Resolvido*, *Fechado*).
- **Notas Internas**: Comentários confidenciais visíveis exclusivamente pela equipa técnica e administradores.
- **Auditoria**: Visualização do histórico completo de alterações do ticket.

### 👑 Administrador do Sistema
- **Painel Executivo de Métricas**: Indicadores KPI em tempo real (Total de tickets, Pendentes, Resolvidos, MTTR - Tempo Médio de Resolução).
- **Gráficos Interativos (Chart.js)**: Distribuição por estado, volume por prioridade e produtividade/carga de trabalho por técnico.
- **Gestão de Utilizadores & Papéis**: Alteração dinâmica de papéis (`user`, `tecnico`, `admin`) e ativação/desativação de contas.
- **Gestão de Categorias**: Criação e remoção de categorias de suporte com validação de integridade referencial.

### 🐍 Automações em Python
- **`scripts/sla_check.py`**: Monitoriza a base de dados MySQL em busca de tickets cujo prazo SLA expirou ou está prestes a expirar (< 2h).
- **`scripts/daily_report.py`**: Compila as métricas do dia e exporta automaticamente um ficheiro CSV estruturado em `scripts/reports/`.

---

## 🔑 Credenciais de Demonstração

Para testares imediatamente todos os papéis do sistema (ou demonstrares a recrutadores), podes usar os botões de **preenchimento rápido** na página de login ou as credenciais abaixo:

| Papel | E-mail | Palavra-passe | Permissões |
| :--- | :--- | :--- | :--- |
| **Administrador** | `admin@helpdesk.local` | `admin123` | Acesso total, métricas, gestão de utilizadores e categorias |
| **Técnico** | `tecnico@helpdesk.local` | `tecnico123` | Fila geral, alteração de estados, notas internas, atribuição |
| **Técnico N2** | `carlos@helpdesk.local` | `tecnico123` | Suporte de segundo nível |
| **Utilizador** | `user@helpdesk.local` | `user123` | Abrir tickets, comentar e acompanhar os seus pedidos |
| **Utilizador 2** | `maria@helpdesk.local` | `user123` | Utilizadora colaboradora |

---

## 🚀 Como Executar no XAMPP (Passo a Passo)

### 1. Iniciar os Serviços no XAMPP
1. Abre o **XAMPP Control Panel**.
2. Clica em **Start** no módulo **Apache**.
3. Clica em **Start** no módulo **MySQL** (certifica-te que fica a verde na porta 3306).

### 2. Inicializar a Base de Dados (Duas opções fáceis)

#### Opção A (Recomendada - 1 Clique via Navegador):
Abre no teu navegador:
```
http://localhost/projeto%20completo/setup.php
```
Clica no botão **"Criar Base de Dados e Inserir Dados Agora"**. O assistente criará a base de dados `helpdesk_db`, as 6 tabelas e todos os dados de demonstração automaticamente!

#### Opção B (Via phpMyAdmin):
1. Acede a `http://localhost/phpmyadmin`.
2. Clica no menu **Importar** (Import).
3. Seleciona o ficheiro `database/install.sql` (que já inclui o schema e os dados juntos).
4. Clica em **Executar**.

### 3. Aceder à Aplicação
No teu navegador, abre:
```
http://localhost/projeto%20completo/
```

---

## 🐍 Executar os Scripts Python de Automação

No terminal (PowerShell ou CMD):

```powershell
# 1. Instalar a biblioteca de conexão MySQL
pip install -r scripts/requirements.txt

# 2. Executar o verificador de SLAs
python scripts/sla_check.py

# 3. Gerar e exportar o relatório diário em CSV
python scripts/daily_report.py
```

---

## 📊 Ciclo de Vida do Ticket (Workflow de Estados)

```
       [ Utilizador abre ticket ]
                   │
                   ▼
               [ Aberto ]
                   │
         (Técnico inicia análise)
                   │
                   ▼
              [ Em curso ] ◄──────────────┐
                   │                      │
       ┌───────────┴───────────┐          │
       ▼                       ▼          │
[ Aguarda utilizador ]    [ Resolvido ]   │
       │                       │          │
 (Utilizador responde)         │          │
       └───────────────────────┼──────────┘
                               ▼
                           [ Fechado ]
```

---

## 📁 Estrutura do Projeto

```
projeto completo/
├── app/
│   ├── config/
│   │   ├── config.php          # Constantes, Base URL, helpers e sessões
│   │   └── database.php        # Credenciais PDO (MySQL / MariaDB)
│   ├── public/
│   │   ├── index.php           # Router central (controlador e views)
│   │   └── uploads/            # Pasta para ficheiros anexados aos tickets
│   ├── src/
│   │   ├── Auth.php            # Autenticação, encriptação e controlo RBAC
│   │   ├── CategoryService.php # Lógica de categorias
│   │   ├── Database.php        # Conexão Singleton PDO
│   │   ├── TicketService.php   # Núcleo de tickets, SLA, comentários e histórico
│   │   └── UserService.php     # Gestão de utilizadores e papéis
│   └── views/
│       ├── admin/              # Dashboard de métricas, gestão de users e categorias
│       ├── auth/               # Páginas de Login e Registo com botões demo
│       ├── errors/             # Página de Acesso Negado (403)
│       ├── layouts/            # Header, Navbar e Footer reutilizáveis
│       └── tickets/            # Listagem filtrada, abertura e detalhe do ticket
├── database/
│   ├── install.sql             # Script único completo (cria BD, tabelas e dados)
│   ├── schema.sql              # Esquema DDL das 6 tabelas
│   └── seed.sql                # Dados de demonstração isolados
├── scripts/
│   ├── daily_report.py         # Script Python de relatório e exportação CSV
│   ├── sla_check.py            # Script Python de verificação periódica de SLA
│   ├── requirements.txt        # Dependências Python (pymysql)
│   └── reports/                # Pasta de destino dos CSVs gerados
├── index.php                   # Ponto de entrada raiz para Apache/XAMPP
├── setup.php                   # Assistente visual de instalação em 1 clique
└── README.md                   # Documentação completa
```

---

## 💡 Dicas para Apresentação em Portefólio e Deploy

1. **Repositório GitHub**:
   - Faz commit com mensagens descritivas (`feat: add ticket SLA tracking`, `feat: add admin metrics dashboard`).
   - Adiciona screenshots da página de tickets, da vista de detalhe com notas internas e do dashboard de métricas com gráficos no topo deste README.
2. **Deploy Online (Render / Railway)**:
   - Configura uma base de dados MySQL no Railway ou PlanetScale.
   - Aponta as variáveis de ambiente `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` e `DB_PORT`.
   - O código deteta automaticamente as variáveis de ambiente sem necessidade de alterar código!

