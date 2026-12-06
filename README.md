# Esportes na TV — Versão PHP (Hostinger Premium Web Hosting)

Versão web 100% compatível com **hospedagem compartilhada PHP 8 + Apache/LiteSpeed** (como o plano **Hostinger Premium Web Hosting**), sem precisar de Node, Python, Composer ou Docker em produção.

---

## 🚀 Como publicar na Hostinger (Premium Web Hosting)

Funciona tanto na raiz (`https://seudominio.com/`) quanto em subpasta (`https://seudominio.com/esportes/`), pois todos os caminhos de assets e da API são relativos.

### Opção A — Deploy via Git no hPanel (Recomendado)
1. Suba esta pasta (`programacao_esportiva_php`) para um repositório no GitHub.
2. No **hPanel da Hostinger**, vá em **Avançado → Git**.
3. Informe a URL do repositório, branch `main` e o caminho de instalação (deixe em branco para instalar direto em `public_html/`, ou informe ex.: `esportes` para `public_html/esportes/`).
4. Clique em **Criar** e depois em **Implementar (Deploy)**.
5. Confira em **Avançado → Configuração PHP** se a versão está em **PHP 8.1 ou superior** (padrão na Hostinger).

### Opção B — Upload manual pelo Gerenciador de Arquivos (via Release ZIP)
1. Baixe o pacote pronto `esportes-na-tv-php-v*.zip` em [Releases no GitHub](https://github.com/dangade/programacao_esportiva_php/releases) (ou na pasta `releases/`).
2. No hPanel, abra **Arquivos → Gerenciador de Arquivos → `public_html/`** (ou uma subpasta).
3. Envie e extraia o `.zip` (ele já inclui o arquivo oculto `.htaccess`).
4. Garanta que a pasta `api/cache/` tenha permissão de escrita (`755` ou `775`).

### Verificação rápida após subir
- Abra `https://seudominio.com/api/health` → deve retornar `{"status":"ok","runtime":"php-..."}`.
- Abra `https://seudominio.com/` → o guia **Esportes na TV** deve carregar com todas as 5 abas (**Agenda**, **Esportes**, **Ao Vivo**, **Alertas** e **Canais**).

---

## 💻 Como testar localmente (opcional, com Docker)

```bash
docker compose up -d
```

Acesse **http://localhost:8080** (o `docker-compose.yml` usa `php:8.2-apache` com `mod_rewrite` habilitado, simulando o ambiente da Hostinger).

---

## 🗂️ Estrutura do Projeto

```text
├── .htaccess                # Roteamento /api/* -> api/index.php, proteção de src/cache e fallback SPA
├── index.html               # Frontend SPA + PWA
├── styles.css               # Tema Escuro/Claro responsivo
├── icon.svg                 # Ícone vetorial
├── manifest.webmanifest     # Manifesto PWA
├── js/
│   ├── app.js               # 5 abas, modal de detalhes, lightbox e atalhos
│   ├── constants.js         # Esportes, catálogos de canais, bandeiras e escudos
│   ├── store.js             # Persistência em localStorage
│   └── notifications.js     # Web Notification API
├── api/
│   ├── .htaccess            # Proteção extra de api/src/ e api/cache/
│   ├── index.php            # Roteador REST (/api/health, /api/schedule, /api/social, /api/match-details)
│   ├── cache/               # Cache JSON automático (TTL 3 min hoje / 20 min outras datas)
│   └── src/
│       ├── Models.php       # Modalidades, classificador de canais e bandeiras
│       ├── Parsers.php      # OndeAssistir, MeuGuia (SporTV 3), FutebolNaTV, 365Scores e Bluesky
│       ├── Matcher.php      # Cruzamento de placares/escudos
│       ├── HttpClient.php   # Coleta paralela via curl_multi_*
│       ├── Sources.php      # Enriquecimento de escudos (football-logos.cc) e fotos de atletas
│       ├── Repository.php   # Orquestração, merge SporTV 3 e cache em arquivo
│       └── Seed.php         # Grade offline de exemplo
├── tests/
│   └── test_api.php         # Suite de testes unitários em PHP puro
└── docker-compose.yml       # Ambiente local opcional (PHP 8.2 + Apache)
```
