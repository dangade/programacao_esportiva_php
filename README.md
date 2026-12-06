# Esportes na TV — Versão PHP (Hostinger Premium Web Hosting)

Versão web 100% compatível com **hospedagem compartilhada PHP 8 + Apache/LiteSpeed** (como o plano **Hostinger Premium Web Hosting**), sem precisar de Node, Python, Composer ou Docker em produção.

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
