# Log de Revisões — Esportes na TV Web (PHP / Hostinger)

Histórico de releases empacotados e prontos para envio direto ao `public_html/` da Hostinger (ou qualquer servidor PHP 8 + Apache/LiteSpeed).

---

## v1.0.0 — 2026-12-06 08:20
- **Arquivo:** `esportes-na-tv-php-v1.0.0.zip`
- **SHA-256:** `a4136d0b1ea0c62b4d865f4aa7e24fb46f62a92d862d3e744888f7f0e4e9858d`
- **Mudanças:**
  - Versão inicial completa do **Esportes na TV** para hospedagem compartilhada PHP 8 + Apache/LiteSpeed (Hostinger Premium Web Hosting), sem Composer, Python ou Node.
  - Backend PHP 8 em `api/` com coleta paralela (`curl_multi_*`) em `ondeassistir.net.br`, **SporTV 3** (`meuguia.tv`), `futebolnatv.com.br`, `365scores.com`, `football-logos.cc`, fotos de atletas e `@esportesnatv.bsky.social` (Bluesky), com cache JSON automático em `api/cache/` e fallback offline.
  - Frontend SPA + PWA com caminhos relativos (funciona na raiz `public_html/` ou em qualquer subpasta), tema escuro/claro, 5 abas (`Agenda`, `Esportes`, `Ao Vivo`, `Alertas`, `Canais`), modal de detalhes de futebol (lances e classificação) e Web Notifications.
  - Roteamento `.htaccess` com proteção de `api/src/`, `api/cache/`, `tests/` e `releases/`.
