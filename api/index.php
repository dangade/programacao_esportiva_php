<?php
declare(strict_types=1);

/**
 * Esportes na TV — REST API entry point for Hostinger (PHP 8 + Apache/LiteSpeed).
 * Routes:
 *   GET /api/health
 *   GET /api/schedule?date=YYYY-MM-DD&force=0|1
 *   GET /api/social?force=0|1
 *   GET /api/match-details?eventId=...&date=...&home=...&away=...&isLive=0|1&isFinished=0|1
 */

require_once __DIR__ . '/src/Models.php';
require_once __DIR__ . '/src/Matcher.php';
require_once __DIR__ . '/src/Parsers.php';
require_once __DIR__ . '/src/Seed.php';
require_once __DIR__ . '/src/HttpClient.php';
require_once __DIR__ . '/src/Sources.php';
require_once __DIR__ . '/src/Repository.php';

use EsportesNaTv\ScheduleRepository;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Access-Control-Allow-Origin: *');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$route = trim((string) ($_GET['route'] ?? ''), '/');
if ($route === '') {
    $uriPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (preg_match('#/api/([^/?]+)#', $uriPath, $m) === 1) {
        $route = trim($m[1], '/');
    }
}

$tz = new DateTimeZone('America/Sao_Paulo');
$todayIso = (new DateTimeImmutable('today', $tz))->format('Y-m-d');
$repo = new ScheduleRepository(__DIR__ . '/cache');

try {
    switch ($route) {
        case 'health':
            echo json_encode([
                'status' => 'ok',
                'runtime' => 'php-' . PHP_VERSION,
                'serverTimeMillis' => (int) round(microtime(true) * 1000),
                'todayIso' => $todayIso,
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            break;

        case 'schedule':
            $dateIso = trim((string) ($_GET['date'] ?? $todayIso));
            if ($dateIso === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateIso) !== 1) {
                $dateIso = $todayIso;
            }
            $force = in_array(strtolower((string) ($_GET['force'] ?? '0')), ['1', 'true', 'yes'], true);
            echo json_encode($repo->getSchedule($dateIso, $force), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            break;

        case 'social':
            $force = in_array(strtolower((string) ($_GET['force'] ?? '0')), ['1', 'true', 'yes'], true);
            echo json_encode($repo->getSocialPosts($force), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            break;

        case 'match-details':
            $eventId = trim((string) ($_GET['eventId'] ?? '')) ?: null;
            $dateIso = trim((string) ($_GET['date'] ?? '')) ?: null;
            $home = trim((string) ($_GET['home'] ?? '')) ?: null;
            $away = trim((string) ($_GET['away'] ?? '')) ?: null;
            $isLive = in_array(strtolower((string) ($_GET['isLive'] ?? '0')), ['1', 'true'], true);
            $isFinished = in_array(strtolower((string) ($_GET['isFinished'] ?? '0')), ['1', 'true'], true);
            echo json_encode(
                $repo->getMatchDetails($eventId, $dateIso, $home, $away, $isLive, $isFinished),
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
            break;

        default:
            http_response_code(404);
            echo json_encode(['error' => 'Rota da API não encontrada', 'route' => $route], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Erro interno ao processar requisição',
        'detail' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
