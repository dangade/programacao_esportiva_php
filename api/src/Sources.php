<?php
declare(strict_types=1);

/**
 * Remote public data sources + logo & athlete photo enrichment (with file caching).
 */

namespace EsportesNaTv;

final class FootballLogosSource
{
    private const COUNTRY_PAGES = [
        'brazil', 'england', 'spain', 'germany', 'italy', 'france',
        'portugal', 'argentina', 'netherlands', 'mexico',
        'saudi-arabia', 'turkey', 'russia',
    ];

    private const SLUG_ALIASES = [
        'atletico-mg' => 'atletico-mineiro',
        'athletico-pr' => 'athletico-paranaense',
        'athletico' => 'athletico-paranaense',
        'america-mg' => 'america-mineiro',
        'atletico-go' => 'atletico-goianiense',
        'bragantino' => 'red-bull-bragantino',
        'rb-bragantino' => 'red-bull-bragantino',
        'inter' => 'internacional',
        'vasco' => 'vasco-da-gama',
        'sport' => 'sport-recife',
        'bayern' => 'bayern-munchen',
        'psg' => 'paris-saint-germain',
        'man-utd' => 'manchester-united',
        'man-city' => 'manchester-city',
        'colonia' => 'fc-koln',
        'hamburgo' => 'hamburger-sv',
        'bremen' => 'werder-bremen',
        'frankfurt' => 'eintracht-frankfurt',
        'monchengladbach' => 'borussia-monchengladbach',
        'a-coruna' => 'deportivo-la-coruna',
        'leverkusen' => 'bayer-leverkusen',
    ];

    private string $cacheFile;

    public function __construct(string $cacheDir)
    {
        $this->cacheFile = rtrim($cacheDir, '/') . '/football_logos_catalog.json';
    }

    /**
     * @param array<int, array<string, mixed>> $events
     * @return array<int, array<string, mixed>>
     */
    public function enrichFootballLogos(array $events): array
    {
        $hasFootball = false;
        foreach ($events as $ev) {
            if (($ev['sport'] === 'FUTEBOL' || $ev['sport'] === 'FUTSAL') && !empty($ev['homeTeam']) && !empty($ev['awayTeam'])) {
                $hasFootball = true;
                break;
            }
        }
        if (!$hasFootball) {
            return $events;
        }

        $catalog = $this->loadCatalog();
        if (count($catalog) === 0) {
            return $events;
        }

        foreach ($events as &$ev) {
            if (($ev['sport'] !== 'FUTEBOL' && $ev['sport'] !== 'FUTSAL') || empty($ev['homeTeam']) || empty($ev['awayTeam'])) {
                continue;
            }
            $home = (string) $ev['homeTeam'];
            $away = (string) $ev['awayTeam'];

            if (NationalTeamFlags::flagFor($home) === null) {
                $resolved = self::resolveLogoUrl($home, $catalog);
                if ($resolved !== null) {
                    $ev['homeLogoUrl'] = $resolved;
                }
            }
            if (NationalTeamFlags::flagFor($away) === null) {
                $resolved = self::resolveLogoUrl($away, $catalog);
                if ($resolved !== null) {
                    $ev['awayLogoUrl'] = $resolved;
                }
            }
        }
        unset($ev);

        return $events;
    }

    /** @return array<string, string> */
    private function loadCatalog(): array
    {
        // Cache catalog for 7 days on disk (saves 13 HTTP requests on shared hosting!)
        if (is_file($this->cacheFile) && (time() - (int) filemtime($this->cacheFile)) < 7 * 86400) {
            $decoded = json_decode((string) @file_get_contents($this->cacheFile), true);
            if (is_array($decoded) && count($decoded) > 0) {
                return $decoded;
            }
        }

        $reqs = [];
        foreach (self::COUNTRY_PAGES as $country) {
            $reqs[$country] = [
                'url' => "https://football-logos.cc/{$country}/",
                'accept' => 'text/html',
                'timeout' => 8,
            ];
        }
        $responses = HttpClient::getMulti($reqs);
        $catalog = [];
        foreach ($responses as $resp) {
            if ($resp['ok'] && is_string($resp['body'])) {
                foreach (self::parseCountryHtml($resp['body']) as $slug => $url) {
                    $catalog[$slug] ??= $url;
                }
            }
        }

        if (count($catalog) > 0) {
            @file_put_contents($this->cacheFile, json_encode($catalog, JSON_UNESCAPED_SLASHES), LOCK_EX);
        }
        return $catalog;
    }

    /** @return array<string, string> */
    public static function parseCountryHtml(string $html): array
    {
        $out = [];
        if (preg_match_all('#https://assets\.football-logos\.cc/logos/[a-z0-9-]+/256x256/([a-z0-9-]+)\.[a-f0-9]+\.png#', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $out[$m[1]] ??= $m[0];
            }
        }
        return $out;
    }

    /** @param array<string, string> $catalog */
    public static function resolveLogoUrl(string $teamName, array $catalog): ?string
    {
        if (count($catalog) === 0) {
            return null;
        }
        $slug = self::toSlug($teamName);
        if ($slug === '') {
            return null;
        }
        if (isset($catalog[$slug])) {
            return $catalog[$slug];
        }
        $aliased = self::SLUG_ALIASES[$slug] ?? null;
        if ($aliased !== null && isset($catalog[$aliased])) {
            return $catalog[$aliased];
        }
        if (strlen($slug) >= 4) {
            foreach ($catalog as $k => $v) {
                if ($k === $slug || str_ends_with($k, '-' . $slug) || str_starts_with($k, $slug . '-')) {
                    return $v;
                }
            }
        }
        return null;
    }

    public static function toSlug(string $teamName): string
    {
        $norm = trim(str_replace("'", '', TextUtil::stripDiacritics(TextUtil::lower($teamName))));
        for ($i = 0; $i < 4; $i++) {
            $before = $norm;
            $norm = trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $norm));
            $norm = trim((string) preg_replace('/\s*(?:\b(?:feminino|feminina|masculino|masculina|women|woman|femeni|fem\.?|masc\.?|sub-?\d+|u-?\d+|s\d+|fc|ec|sc|ac|cf|cd|rc|sv|vfl|vfb|fsv|rb|f|m|w)\b)\s*$/i', '', $norm));
            if ($norm === $before) {
                break;
            }
        }
        return trim((string) preg_replace('/[^a-z0-9]+/', '-', $norm), '-');
    }
}

final class AthletePhotoSource
{
    private const INDIVIDUAL_SPORTS = ['TENIS' => true, 'LUTAS' => true, 'TENIS_DE_MESA' => true, 'GOLFE' => true];
    private const TENNIS_ALIASES = [
        'bia haddad' => 'Beatriz Haddad Maia',
        'bia haddad maia' => 'Beatriz Haddad Maia',
        'laura pigossi' => 'Laura Pigossi',
        'luisa stefani' => 'Luisa Stefani',
        'thiago wild' => 'Thiago Seyboth Wild',
        'thiago monteiro' => 'Thiago Monteiro',
        'felipe meligeni' => 'Felipe Meligeni Alves',
        'joao fonseca' => 'João Fonseca',
    ];

    private string $cacheFile;

    public function __construct(string $cacheDir)
    {
        $this->cacheFile = rtrim($cacheDir, '/') . '/athlete_photos_cache.json';
    }

    /**
     * @param array<int, array<string, mixed>> $events
     * @return array<int, array<string, mixed>>
     */
    public function enrichIndividualAthletes(array $events): array
    {
        $cache = [];
        if (is_file($this->cacheFile)) {
            $decoded = json_decode((string) @file_get_contents($this->cacheFile), true);
            if (is_array($decoded)) {
                $cache = $decoded;
            }
        }

        $toFetch = [];
        foreach ($events as $ev) {
            if (!isset(self::INDIVIDUAL_SPORTS[$ev['sport']]) || empty($ev['homeTeam']) || empty($ev['awayTeam'])) {
                continue;
            }
            $isWomen = self::isWomenEvent($ev);
            foreach ([['homeTeam', 'homeLogoUrl'], ['awayTeam', 'awayLogoUrl']] as [$tKey, $lKey]) {
                $name = self::cleanName((string) $ev[$tKey]);
                if (empty($ev[$lKey]) && self::isSingleAthlete($name)) {
                    $ck = $ev['sport'] . '_' . ($isWomen ? 'W' : 'M') . '_' . self::norm($name);
                    if (!array_key_exists($ck, $cache) && !isset($toFetch[$ck])) {
                        $toFetch[$ck] = ['name' => $name, 'sport' => $ev['sport'], 'isWomen' => $isWomen];
                    }
                }
            }
        }

        if (count($toFetch) > 0) {
            $slice = array_slice($toFetch, 0, 12, true);
            $reqs = [];
            foreach ($slice as $ck => $info) {
                if ($info['sport'] === 'TENIS') {
                    $canonical = self::TENNIS_ALIASES[self::norm($info['name'])] ?? $info['name'];
                    $reqs[$ck] = [
                        'url' => 'https://webws.365scores.com/web/search/?appTypeId=5&langId=31&query=' . rawurlencode($canonical) . '&filter=competitors',
                        'accept' => 'application/json',
                        'timeout' => 6,
                    ];
                } else {
                    $slug = rawurlencode(str_replace(' ', '_', $info['name']));
                    $reqs[$ck] = [
                        'url' => "https://en.wikipedia.org/api/rest_v1/page/summary/{$slug}",
                        'accept' => 'application/json',
                        'timeout' => 6,
                        'ua' => 'EsportesNaTVWeb/1.0 (https://github.com/dangade/programacao_esportiva_web)',
                    ];
                }
            }

            $responses = HttpClient::getMulti($reqs);
            foreach ($slice as $ck => $info) {
                $resp = $responses[$ck] ?? null;
                $url = null;
                if ($resp && $resp['ok'] && is_string($resp['body'])) {
                    if ($info['sport'] === 'TENIS') {
                        $canonical = self::TENNIS_ALIASES[self::norm($info['name'])] ?? $info['name'];
                        $url = self::extractScores365TennisHeadshot($resp['body'], $canonical);
                    } else {
                        $url = self::extractWikipediaThumb($resp['body']);
                    }
                }
                $cache[$ck] = $url; // null caches negative hits too
            }
            @file_put_contents($this->cacheFile, json_encode($cache, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
        }

        foreach ($events as &$ev) {
            if (!isset(self::INDIVIDUAL_SPORTS[$ev['sport']]) || empty($ev['homeTeam']) || empty($ev['awayTeam'])) {
                continue;
            }
            $isWomen = self::isWomenEvent($ev);
            $hCk = $ev['sport'] . '_' . ($isWomen ? 'W' : 'M') . '_' . self::norm(self::cleanName((string) $ev['homeTeam']));
            $aCk = $ev['sport'] . '_' . ($isWomen ? 'W' : 'M') . '_' . self::norm(self::cleanName((string) $ev['awayTeam']));
            if (empty($ev['homeLogoUrl']) && !empty($cache[$hCk])) {
                $ev['homeLogoUrl'] = $cache[$hCk];
            }
            if (empty($ev['awayLogoUrl']) && !empty($cache[$aCk])) {
                $ev['awayLogoUrl'] = $cache[$aCk];
            }
        }
        unset($ev);

        return $events;
    }

    /** @param array<string, mixed> $ev */
    private static function isWomenEvent(array $ev): bool
    {
        if (!empty($ev['isWomen'])) {
            return true;
        }
        $combined = self::norm(((string) ($ev['competition'] ?? '')) . ' ' . ((string) ($ev['title'] ?? '')));
        return preg_match('/\b(wta|feminino|feminina|women|billie\s+jean|bjk)\b/', $combined) === 1;
    }

    private static function cleanName(string $raw): string
    {
        return trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', trim($raw)));
    }

    private static function isSingleAthlete(string $name): bool
    {
        return $name !== '' && !str_contains($name, '/') && !str_contains($name, '&');
    }

    private static function norm(string $text): string
    {
        $clean = TextUtil::stripDiacritics(TextUtil::lower($text));
        return trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^a-z0-9\s]+/', ' ', $clean)));
    }

    public static function extractScores365TennisHeadshot(string $rawJson, string $targetName): ?string
    {
        $root = json_decode($rawJson, true);
        if (!is_array($root) || !is_array($root['competitors'] ?? null)) {
            return null;
        }
        $targetNorm = self::norm($targetName);
        $targetTokens = array_values(array_filter(explode(' ', $targetNorm)));
        $targetLast = end($targetTokens) ?: '';

        $bestId = null;
        $bestVer = 1;
        $bestScore = 0;

        foreach ($root['competitors'] as $obj) {
            if (!is_array($obj) || ($obj['sportId'] ?? null) !== 3) {
                continue;
            }
            $cid = $obj['id'] ?? null;
            $ver = (int) ($obj['imageVersion'] ?? 0);
            if (!is_int($cid) || $ver <= 0) {
                continue;
            }
            $nn = self::norm((string) ($obj['name'] ?? ''));
            $toks = array_values(array_filter(explode(' ', $nn)));

            $score = 0;
            if ($nn === $targetNorm) {
                $score = 100;
            } elseif (count($targetTokens) >= 2) {
                $allMatch = true;
                foreach ($targetTokens as $tok) {
                    $found = false;
                    foreach ($toks as $x) {
                        if ($x === $tok || str_starts_with($x, $tok)) {
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) {
                        $allMatch = false;
                        break;
                    }
                }
                if ($allMatch) {
                    $score = 85;
                }
            }
            if ($score === 0 && strlen($targetLast) >= 3 && in_array($targetLast, $toks, true)) {
                $score = 60;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestId = $cid;
                $bestVer = $ver;
            }
        }

        if ($bestId === null) {
            return null;
        }
        return "https://imagecache.365scores.com/image/upload/f_png,w_128,h_128,c_limit,q_auto:eco,dpr_2,d_Competitors:default1.png/v{$bestVer}/Competitors/{$bestId}";
    }

    public static function extractWikipediaThumb(string $rawJson): ?string
    {
        $root = json_decode($rawJson, true);
        if (!is_array($root) || ($root['type'] ?? '') === 'disambiguation') {
            return null;
        }
        $src = trim((string) ($root['thumbnail']['source'] ?? ''));
        return $src !== '' ? $src : null;
    }
}
