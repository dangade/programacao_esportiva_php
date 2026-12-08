<?php
declare(strict_types=1);

$tz = new DateTimeZone('America/Sao_Paulo');
$today = new DateTimeImmutable('today', $tz);
$todayIso = $today->format('Y-m-d');
$todayBr = $today->format('d/m/Y');

// Lê apenas o cache local já salvo (instantâneo, sem atrasar o carregamento da página)
$cachedEvents = [];
$cachePath = __DIR__ . "/api/cache/schedule_{$todayIso}.json";
if (is_file($cachePath)) {
    $raw = @file_get_contents($cachePath);
    if (is_string($raw) && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded) && is_array($decoded['events'] ?? null)) {
            $cachedEvents = $decoded['events'];
        }
    }
}

$eventCount = count($cachedEvents);
$canonicalUrl = 'https://progesportiva.com/';

// Monta JSON-LD (Schema.org) para mecanismos de busca (Google/Bing)
$graph = [
    [
        '@type' => 'Organization',
        '@id' => $canonicalUrl . '#organization',
        'name' => 'Esportes na TV — ProgEsportiva',
        'url' => $canonicalUrl,
        'logo' => $canonicalUrl . 'icon.svg',
        'sameAs' => [
            'https://github.com/dangade/programacao_esportiva_php',
            'https://github.com/dangade/programacao_esportiva_web',
        ],
    ],
    [
        '@type' => 'WebSite',
        '@id' => $canonicalUrl . '#website',
        'name' => 'Esportes na TV — ProgEsportiva',
        'alternateName' => 'Programação Esportiva na TV',
        'url' => $canonicalUrl,
        'inLanguage' => 'pt-BR',
        'publisher' => ['@id' => $canonicalUrl . '#organization'],
        'description' => 'Guia diário da programação esportiva exibida no Brasil: futebol, vôlei, basquete, Fórmula 1, lutas, tênis e mais na TV aberta, TV fechada e YouTube.',
    ],
    [
        '@type' => 'WebApplication',
        '@id' => $canonicalUrl . '#webapp',
        'name' => 'Esportes na TV',
        'url' => $canonicalUrl,
        'applicationCategory' => 'SportsApplication',
        'operatingSystem' => 'All',
        'inLanguage' => 'pt-BR',
        'isAccessibleForFree' => true,
        'description' => 'Consulte onde assistir jogos de hoje ao vivo no Brasil na Globo, SporTV, ESPN, Band, Premiere, CazéTV, Canal GOAT, Ge TV e outros canais.',
        'offers' => [
            '@type' => 'Offer',
            'price' => '0',
            'priceCurrency' => 'BRL',
        ],
    ],
];

if ($eventCount > 0) {
    $itemListElements = [];
    $pos = 1;
    foreach (array_slice($cachedEvents, 0, 20) as $ev) {
        $evTitle = trim((string) ($ev['title'] ?? ''));
        $evComp = trim((string) ($ev['competition'] ?? ''));
        $evTime = trim((string) ($ev['timeDisplay'] ?? '00:00'));
        if ($evTitle === '') {
            continue;
        }
        $chNames = array_values(array_filter(array_map(
            static fn(array $c): string => trim((string) ($c['name'] ?? '')),
            is_array($ev['channels'] ?? null) ? $ev['channels'] : []
        )));
        $itemListElements[] = [
            '@type' => 'ListItem',
            'position' => $pos++,
            'item' => [
                '@type' => 'SportsEvent',
                'name' => $evComp !== '' ? "{$evComp}: {$evTitle}" : $evTitle,
                'startDate' => "{$todayIso}T{$evTime}:00-03:00",
                'location' => [
                    '@type' => 'VirtualLocation',
                    'name' => count($chNames) > 0 ? implode(', ', $chNames) : 'TV Brasileira e YouTube',
                    'url' => $canonicalUrl,
                ],
            ],
        ];
    }
    if (count($itemListElements) > 0) {
        $graph[] = [
            '@type' => 'ItemList',
            'name' => "Programação esportiva de hoje ({$todayBr})",
            'numberOfItems' => count($itemListElements),
            'itemListElement' => $itemListElements,
        ];
    }
}

$jsonLd = json_encode(
    ['@context' => 'https://schema.org', '@graph' => $graph],
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
);

$h = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR" data-theme="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <meta name="theme-color" content="#09090B" />
  <meta name="robots" content="index, follow, noai, noimageai" />
  <title>Esportes na TV — Programação Esportiva Hoje na TV e YouTube | ProgEsportiva</title>
  <meta name="description" content="Veja onde assistir aos jogos de hoje ao vivo no Brasil: futebol, vôlei, basquete, Fórmula 1, lutas e tênis na TV aberta (Globo, Band, SBT, Record), TV fechada (SporTV, ESPN, Premiere) e YouTube (CazéTV, Ge TV, Canal GOAT)." />
  <link rel="canonical" href="<?= $h($canonicalUrl) ?>" />

  <!-- Open Graph / Redes Sociais -->
  <meta property="og:type" content="website" />
  <meta property="og:locale" content="pt_BR" />
  <meta property="og:site_name" content="Esportes na TV — ProgEsportiva" />
  <meta property="og:title" content="Esportes na TV — Programação Esportiva Hoje no Brasil" />
  <meta property="og:description" content="Descubra horários, placares e onde assistir futebol, vôlei, basquete, Fórmula 1, lutas e tênis hoje na TV brasileira e no YouTube ao vivo." />
  <meta property="og:url" content="<?= $h($canonicalUrl) ?>" />
  <meta name="twitter:card" content="summary" />
  <meta name="twitter:title" content="Esportes na TV — Programação Esportiva Hoje" />
  <meta name="twitter:description" content="Guia multi-esporte diário: onde assistir jogos de hoje na TV aberta, TV fechada e YouTube Brasil." />

  <link rel="icon" type="image/svg+xml" href="./icon.svg" />
  <link rel="manifest" href="./manifest.webmanifest" />
  <link rel="stylesheet" href="./styles.css" />

  <script type="application/ld+json"><?= $jsonLd ?></script>
</head>
<body>
  <div id="app" class="app-shell">
    <!-- Top Header -->
    <header class="top-header">
      <div class="header-inner">
        <div class="brand-cluster" id="brand-home" role="button" tabindex="0" title="Voltar à Agenda">
          <img src="./icon.svg" alt="Esportes na TV" class="brand-icon" width="36" height="36" />
          <div class="brand-text">
            <h1 class="brand-title">Esportes <span class="brand-accent">na TV</span></h1>
            <p class="brand-subtitle" id="header-subtitle">
              <?= $eventCount > 0 ? "{$eventCount} transmissões no guia" : 'Guia multi-esporte — TV Brasileira e YouTube' ?>
            </p>
          </div>
        </div>

        <!-- Desktop Top Navigation -->
        <nav class="desktop-nav" aria-label="Navegação principal" id="desktop-nav"></nav>

        <!-- Header Actions -->
        <div class="header-actions">
          <a
            href="https://github.com/dangade/programacao_esportiva/releases/latest/download/Programacao.Esportiva.apk"
            class="apk-download-btn"
            title="Baixar aplicativo Android (.apk)"
            aria-label="Baixar aplicativo Android"
          >
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            <span class="apk-download-label">App Android</span>
          </a>
          <button type="button" class="icon-btn" id="btn-search-toggle" title="Buscar (atalho: /)" aria-label="Buscar">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          </button>
          <button type="button" class="icon-btn" id="btn-refresh" title="Atualizar programação (atalho: r)" aria-label="Atualizar programação">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
          </button>
          <button type="button" class="icon-btn" id="btn-theme-toggle" title="Alternar tema claro/escuro" aria-label="Alternar tema">
            <span id="theme-icon"></span>
          </button>
        </div>
      </div>

      <!-- Inline Search Bar -->
      <div class="search-drawer" id="search-drawer" hidden>
        <div class="search-inner">
          <svg class="search-prefix-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <input
            type="search"
            id="search-input"
            class="search-input"
            placeholder="Buscar time, esporte, campeonato ou canal..."
            autocomplete="off"
          />
          <button type="button" class="search-clear-btn" id="btn-search-clear" hidden aria-label="Limpar busca">✕</button>
        </div>
      </div>
    </header>

    <!-- Main Scrollable Viewport (conteúdo inicial renderizado no servidor para buscadores e carregamento rápido) -->
    <main class="main-content" id="main-content" aria-live="polite">
      <section class="card-panel" aria-label="Programação esportiva de hoje">
        <h2 class="screen-title" style="font-size:18px;margin-bottom:6px;">
          Programação Esportiva de Hoje (<?= $h($todayBr) ?>) — Onde Assistir ao Vivo no Brasil
        </h2>
        <p class="screen-desc" style="margin-bottom:12px;">
          Acompanhe horários (Brasília), placares e canais oficiais para assistir futebol, vôlei, basquete, Fórmula 1, automobilismo, lutas, tênis, futsal e outros esportes na TV aberta (Globo, Band, SBT, Record, TV Cultura), TV fechada (SporTV, ESPN, BandSports, Premiere, Combate) e canais brasileiros no YouTube (CazéTV, Canal GOAT, Ge TV, NBB, Vôlei Brasil).
        </p>
        <?php if ($eventCount > 0): ?>
          <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:6px;">
            <?php foreach (array_slice($cachedEvents, 0, 30) as $ev):
              $evTime = (string) ($ev['timeDisplay'] ?? '');
              $evComp = (string) ($ev['competition'] ?? '');
              $evTitle = (string) ($ev['title'] ?? '');
              $chList = array_map(
                  static fn(array $c): string => (string) ($c['name'] ?? ''),
                  is_array($ev['channels'] ?? null) ? $ev['channels'] : []
              );
              $chText = implode(', ', array_filter($chList));
            ?>
              <li style="font-size:13px;padding:6px 0;border-top:1px solid var(--line);">
                <strong><?= $h($evTime) ?></strong> —
                <span><?= $h($evComp) ?>:</span>
                <strong><?= $h($evTitle) ?></strong>
                <?php if ($chText !== ''): ?>
                  <span style="color:var(--text-muted);"> • Onde assistir: <?= $h($chText) ?></span>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p style="font-size:13px;color:var(--text-muted);margin:0;">
            Carregando a programação atualizada de hoje...
          </p>
        <?php endif; ?>
      </section>
    </main>

    <!-- Discreet Institutional Footer -->
    <footer class="site-footer site-footer-app">
      <div class="site-footer-inner">
        <nav class="site-footer-links" aria-label="Links institucionais">
          <a href="https://github.com/dangade/programacao_esportiva/releases/latest/download/Programacao.Esportiva.apk">Baixar App Android (.apk)</a>
          <a href="./sobre.html">Sobre</a>
          <a href="./termos.html">Termos e Privacidade</a>
          <a href="./contato.html">Contato</a>
        </nav>
        <p class="site-footer-note">Guia informativo de programação esportiva — não transmite sinais de vídeo.</p>
      </div>
    </footer>

    <!-- Mobile Bottom Navigation Bar (5 Tabs) -->
    <nav class="bottom-nav" aria-label="Abas inferiores" id="bottom-nav"></nav>
  </div>

  <!-- Event Detail Modal Sheet -->
  <div class="modal-backdrop" id="detail-modal" hidden role="dialog" aria-modal="true" aria-labelledby="detail-modal-title">
    <div class="modal-sheet" id="detail-modal-sheet"></div>
  </div>

  <!-- Fullscreen Image Lightbox -->
  <div class="lightbox-backdrop" id="lightbox-modal" hidden role="dialog" aria-modal="true" aria-label="Agenda visual em tela cheia">
    <button type="button" class="lightbox-close" id="lightbox-close" aria-label="Fechar imagem">✕</button>
    <img id="lightbox-img" src="" alt="Agenda completa @esportesnatv" />
  </div>

  <!-- Toast / Snackbar Host -->
  <div class="toast-stack" id="toast-stack" aria-live="polite"></div>

  <script type="module" src="./js/app.js?v=1.0.4"></script>
</body>
</html>
