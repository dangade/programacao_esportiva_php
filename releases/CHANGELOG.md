# Log de Revisões — Esportes na TV Web (PHP / Hostinger)

Histórico de releases empacotados e prontos para envio direto ao `public_html/` da Hostinger (ou qualquer servidor PHP 8 + Apache/LiteSpeed).

---

## v1.0.5 — 2026-12-08 15:32
- **Arquivo:** `esportes-na-tv-php-v1.0.5.zip`
- **SHA-256:** `82c075bb669f6d651f381d1cee0c65715394eca530e0c3660c8c2aef318d0922`
- **Mudanças:**
  - **Correção no cruzamento de placares (`ScoreMatcher`):** adicionadas validação de horário de início (tolerância de 90 min), separação de categorias de base e times B (`Sub-17`/`Sub-19`/`Sub-20`/`U19`/`Youth`/`B`/`II` vs profissional) e separação de gênero (`Feminino` vs `Masculino`) tanto em `applyScores()` quanto em `findBestScoreMatch()`, evitando que jogos futuros (ex.: Champions League às 17h) herdem o placar/status `FIM` de partidas da UEFA Youth League Sub-19 disputadas mais cedo.
  - Extraídos `startEpochMillis` e `competitionName` em `Scores365Parser::parseAllScores()` (`startTime` + `competitionDisplayName`) e `FutebolNaTvParser::parseHtml()` (`data-ts` + `.m-head`).
  - Versionamento de cache (`CACHE_SCHEMA_VERSION = 2`) em `ScheduleRepository` para invalidar automaticamente arquivos de cache antigos logo após o deploy, além de novos testes unitários em `tests/test_api.php`.

## v1.0.4 — 2026-12-07 21:20
- **Arquivo:** `esportes-na-tv-php-v1.0.4.zip`
- **SHA-256:** `0c54e3dc868425d9547dd0d3266ce811ba9adb0f75c765c5c15612cf4c7768e4`
- **Mudanças:**
  - **Remoção automática de alertas encerrados:** notificações agendadas passam a ser removidas automaticamente assim que o evento termina (seja por confirmação de `FIM`/placar ou pela duração estimada da modalidade), com limpeza ao abrir o app, ao sincronizar a programação e nos ciclos periódicos de 10s/30s; tentativas de agendar alerta em eventos já encerrados exibem aviso amigável.
  - **Correção da aba `ONTEM`:** `ScheduleRepository` deixa de consultar `ondeassistir.net.br` para datas passadas (que retornava jogos de hoje), filtra estritamente eventos por `dateIso`, preserva eventos reais salvos em cache e complementa a grade do dia anterior com `FutebolNaTvParser::parseEventsForDate()` (`/jogos-ontem/`), `MeuGuiaParser` (`SporTV 3`) e placares do `365Scores`.
  - Adicionados nomes canônicos adicionais em `ChannelClassifier` (`Premiere`, `Prime Video`, `Canal GOAT`, `Paramount+`, `Globoplay`, `Max`, `TNT`, `Space`, `Nosso Futebol`, `TV Cultura`, `TV Brasil`, `RedeTV!`, `Onefootball`), correção do `statusText` em `FutebolNaTvParser` (priorizando `.m-time small`) e novos testes em `tests/test_api.php`.

## v1.0.3 — 2026-12-06 11:19
- **Arquivo:** `esportes-na-tv-php-v1.0.3.zip`
- **SHA-256:** `b1b2cb89266793e39befc4898f0ae66b02855d3777bfa971d4390a344d39df13`
- **Mudanças:**
  - Adicionado botão **App Android** no cabeçalho, link no rodapé e seção de download em `sobre.html` apontando para o link permanente do APK mais recente no GitHub Releases (`releases/latest/download/Programacao.Esportiva.apk`).

## v1.0.2 — 2026-12-06 10:56
- **Arquivo:** `esportes-na-tv-php-v1.0.2.zip`
- **SHA-256:** `898620434d7082b2e3b7db23be0d523f3592d525afa42b1765dca88d2fd4673f`
- **Mudanças:**
  - Melhorias de SEO para mecanismos de busca: `robots.txt` (com `Sitemap`, `Content-Signal: search=yes, ai-train=no` e bloqueio de crawlers de treinamento de IA), `sitemap.xml` e `404.html` com retorno HTTP 404 real no `.htaccess`.
  - Substituído `index.html` por `index.php` com metatags canônica/Open Graph/Twitter, dados estruturados JSON-LD (Schema.org: `Organization`, `WebSite`, `WebApplication` e `ItemList`/`SportsEvent`) e renderização inicial da programação em cache no HTML bruto.
  - Adicionadas páginas institucionais (`sobre.html`, `termos.html`, `contato.html`) e rodapé discreto respeitando o tema escuro/claro.

## v1.0.1 — 2026-12-06 08:41
- **Arquivo:** `esportes-na-tv-php-v1.0.1.zip`
- **SHA-256:** `1197d8aed46a3baa5baab0dd13aa5f50960dd16cf67f9feda7647a4639431e66`
- **Mudanças:**
  - Corrigido roteamento das rotas `/api/*` no LiteSpeed/Apache da Hostinger adicionando a regra `RewriteRule ^(.*)$ index.php?route=$1 [QSA,L]` diretamente em `api/.htaccess` (antes o `RewriteEngine On` da subpasta sobrescrevia a regra do `.htaccess` raiz, causando `404` em `/api/schedule` e `/api/health`).

## v1.0.0 — 2026-12-06 08:20
- **Arquivo:** `esportes-na-tv-php-v1.0.0.zip`
- **SHA-256:** `a4136d0b1ea0c62b4d865f4aa7e24fb46f62a92d862d3e744888f7f0e4e9858d`
- **Mudanças:**
  - Versão inicial completa do **Esportes na TV** para hospedagem compartilhada PHP 8 + Apache/LiteSpeed (Hostinger Premium Web Hosting), sem Composer, Python ou Node.
  - Backend PHP 8 em `api/` com coleta paralela (`curl_multi_*`) em `ondeassistir.net.br`, **SporTV 3** (`meuguia.tv`), `futebolnatv.com.br`, `365scores.com`, `football-logos.cc`, fotos de atletas e `@esportesnatv.bsky.social` (Bluesky), com cache JSON automático em `api/cache/` e fallback offline.
  - Frontend SPA + PWA com caminhos relativos (funciona na raiz `public_html/` ou em qualquer subpasta), tema escuro/claro, 5 abas (`Agenda`, `Esportes`, `Ao Vivo`, `Alertas`, `Canais`), modal de detalhes de futebol (lances e classificação) e Web Notifications.
  - Roteamento `.htaccess` com proteção de `api/src/`, `api/cache/`, `tests/` e `releases/`.
