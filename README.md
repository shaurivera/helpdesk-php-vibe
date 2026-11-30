# HelpDesk PHP — Sistema de Gestão de Chamados

Aplicação web para abertura, triagem por área/prioridade e acompanhamento de status de chamados técnicos, desenvolvida em **PHP 8.3 (PDO + SQLite)**, conteinerizada com **Docker** e publicada em **Linux ARM64 na Oracle Cloud Infrastructure (OCI)** com pipeline de sincronização automática via **GitHub + Cron**.

## Demo em Produção
- **URL ao vivo:** `http://129.159.48.90/helpdesk/`
- **Healthcheck JSON:** `http://129.159.48.90/helpdesk/health.php`

## Funcionalidades
- Cadastro de chamados com categorização (*Suporte Remoto N1/N2*, *Linux & Servidores*, *Banco de Dados / Oracle*, *Aplicação Web / PHP*) e nível de prioridade (*Baixa*, *Média*, *Alta*, *Crítica*).
- Dashboard com contadores em tempo real e filtro rápido por status (*Aberto*, *Em andamento*, *Resolvido*).
- Atualização de status, exclusão protegida e padrão **Post/Redirect/Get (PRG)**.
- Persistência em **SQLite** via **PDO** com *Prepared Statements*, proteção XSS (`htmlspecialchars`) e criação automática de schema.

## Arquitetura & Fluxo (Vibe Coding + DevOps)
1. **Desenvolvimento local (Google Antigravity):** prototipagem, revisão e refatoração assistida por agentes de IA.
2. **Versionamento (`Git` / `GitHub`):** controle incremental na branch `main` em `shaurivera/helpdesk-php-vibe`.
3. **Infraestrutura (`Oracle Cloud + Docker + Nginx`):**
   - Container PHP 8.3 + Apache rodando na porta interna `127.0.0.1:8085` com volume persistente (`./database`) e endpoint `/health.php`.
   - Proxy reverso via **Nginx** expondo a rota `/helpdesk/`.
   - Script `deploy.sh` agendado via `cron` no servidor Linux verificando novos commits em `origin/main` e reconstruindo o container automaticamente (`docker compose up -d --build`).

## Estrutura do Projeto
```text
helpdesk-php-vibe/
├── config/database.php      # Conexão PDO SQLite + criação automática da tabela tickets
├── public/index.php         # Interface web, listagem, filtros e operações CRUD
├── public/health.php        # Endpoint JSON para healthcheck do container
├── Dockerfile               # Imagem php:8.3-apache + extensão pdo_sqlite + DocumentRoot
├── docker-compose.yml       # Orquestração, volume persistente e healthcheck
├── docker-entrypoint.sh     # Ajuste de permissões do volume SQLite no startup
└── deploy.sh                # Script de auto-deploy via Git no servidor Oracle
```

## Como executar localmente

### Opção 1 — Com Docker
```bash
git clone https://github.com/shaurivera/helpdesk-php-vibe.git
cd helpdesk-php-vibe
docker compose up -d --build
```
Acesse `http://localhost:8085`.

### Opção 2 — Com PHP embutido (8.1+)
```bash
git clone https://github.com/shaurivera/helpdesk-php-vibe.git
cd helpdesk-php-vibe
php -S localhost:8080 -t public
```
Acesse `http://localhost:8080`.
