<?php
declare(strict_types=1);

/**
 * File-cached schedule repository orchestrating parallel fetching from public sources,
 * merging with SporTV 3, matching scores, enriching logos/photos, and serving match details.
 */

namespace EsportesNaTv;

final class ScheduleRepository
{
    private const CACHE_SCHEMA_VERSION = 2;

    private string $cacheDir;
    private FootballLogosSource $footballLogos;
    private AthletePhotoSource $athletePhotos;

    public function __construct(string $cacheDir)
    {
        $this->cacheDir = rtrim($cacheDir, '/');
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0775, true);
        }
        $this->footballLogos = new FootballLogosSource($this->cacheDir);
        $this->athletePhotos = new AthletePhotoSource($this->cacheDir);
    }

    /** @return array<string, mixed> */
    public function getSchedule(string $dateIso, bool $force = false): array
    {
        $tz = new \DateTimeZone('America/Sao_Paulo');
        $today = new \DateTimeImmutable('today', $tz);
        $targetDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateIso, $tz);
        if ($targetDate === false) {
            $targetDate = $today;
            $dateIso = $today->format('Y-m-d');
        }

        $todayIso = $today->format('Y-m-d');
        $isTodayOrPast = $targetDate <= $today;
        $isPastDate = $targetDate < $today;
        $ttlSeconds = ($dateIso === $todayIso) ? 180 : 1200; // 3 min today, 20 min other dates
        $nowMillis = (int) round(microtime(true) * 1000);

        $cached = $this->readJsonCache("schedule_{$dateIso}.json");
        $existingRealEvents = [];
        if (is_array($cached) && empty($cached['isUsingOfflineSeed']) && is_array($cached['events'] ?? null)) {
            foreach ($cached['events'] as $ev) {
                if (is_array($ev) && ($ev['source'] ?? '') !== 'offline_seed' && ($ev['dateIso'] ?? '') === $dateIso) {
                    $existingRealEvents[] = $ev;
                }
            }
        }

        if (!$force && count($existingRealEvents) > 0 && ((int) ($cached['schemaVersion'] ?? 0)) >= self::CACHE_SCHEMA_VERSION) {
            $ageSec = ($nowMillis - (int) ($cached['lastUpdatedMillis'] ?? 0)) / 1000.0;
            if ($ageSec < $ttlSeconds) {
                $cached['events'] = $existingRealEvents;
                return $cached;
            }
        }

        // Build parallel request batch
        // ondeassistir.net.br não mantém histórico de datas passadas (retorna os jogos de hoje)
        $requests = [
            'sportv3' => [
                'url' => 'https://meuguia.tv/programacao/canal/SP3',
                'accept' => 'text/html,application/xhtml+xml',
                'timeout' => 12,
            ],
        ];
        if (!$isPastDate) {
            $requests['ondeassistir'] = [
                'url' => 'https://ondeassistir.net.br/?oa_dia=' . rawurlencode($dateIso),
                'accept' => 'text/html,application/xhtml+xml',
                'timeout' => 14,
            ];
        }

        $futebolPath = null;
        if ($dateIso === $todayIso) {
            $futebolPath = 'jogos-hoje';
        } elseif ($dateIso === $today->modify('-1 day')->format('Y-m-d')) {
            $futebolPath = 'jogos-ontem';
        } elseif ($dateIso === $today->modify('+1 day')->format('Y-m-d')) {
            $futebolPath = 'jogos-amanha';
        }
        if ($futebolPath !== null) {
            $requests['futebolnatv'] = [
                'url' => "https://www.futebolnatv.com.br/{$futebolPath}/",
                'accept' => 'text/html,application/xhtml+xml',
                'timeout' => 12,
            ];
        }

        if ($isTodayOrPast) {
            $brDate = rawurlencode($targetDate->format('d/m/Y'));
            $requests['scores365'] = [
                'url' => "https://webws.365scores.com/web/games/allscores/?appTypeId=5&langId=31&timezoneName=America/Sao_Paulo&userCountryId=21&startDate={$brDate}&endDate={$brDate}&sports=1,2,3,4,6,8",
                'accept' => 'application/json',
                'timeout' => 12,
            ];
        }

        $responses = HttpClient::getMulti($requests);

        $primaryEvents = [];
        $primaryErr = null;
        if (!$isPastDate) {
            if (($responses['ondeassistir']['ok'] ?? false) && is_string($responses['ondeassistir']['body'])) {
                $parsed = OndeAssistirParser::parseHtml($responses['ondeassistir']['body'], $dateIso);
                $primaryEvents = array_values(array_filter(
                    $parsed,
                    static fn(array $ev): bool => ($ev['dateIso'] ?? '') === $dateIso
                ));
            } else {
                $primaryErr = $responses['ondeassistir']['error'] ?? 'Falha ao consultar programação';
            }
        }

        $sportv3Events = [];
        if (($responses['sportv3']['ok'] ?? false) && is_string($responses['sportv3']['body'])) {
            $parsedSp3 = MeuGuiaParser::parseChannelSchedule($responses['sportv3']['body'], $dateIso, 'SporTV 3');
            $sportv3Events = array_values(array_filter(
                $parsedSp3,
                static fn(array $ev): bool => ($ev['dateIso'] ?? '') === $dateIso
            ));
        }

        $futebolScores = [];
        $futebolEvents = [];
        if (($responses['futebolnatv']['ok'] ?? false) && is_string($responses['futebolnatv']['body'])) {
            $futebolScores = FutebolNaTvParser::parseHtml($responses['futebolnatv']['body']);
            $futebolEvents = FutebolNaTvParser::parseEventsForDate($responses['futebolnatv']['body'], $dateIso);
        }

        $scores365 = [];
        if (($responses['scores365']['ok'] ?? false) && is_string($responses['scores365']['body'])) {
            $scores365 = Scores365Parser::parseAllScores($responses['scores365']['body']);
            if (count($scores365) > 0) {
                $this->writeJsonCache("scores365_{$dateIso}.json", [
                    'ts' => time(),
                    'scores' => $scores365,
                ]);
            }
        }

        $combinedScores = array_merge($futebolScores, $scores365);

        // Monta base real do dia:
        // - Hoje/futuras: OndeAssistir + SporTV 3 (fallback: cache real / FutebolNaTV)
        // - Passadas (ONTEM): preserva eventos reais em cache + complementa com FutebolNaTV (/jogos-ontem/) e SporTV 3
        $baseEvents = [];
        if (count($primaryEvents) > 0) {
            $baseEvents = self::mergeEventsWithSportv3($primaryEvents, $sportv3Events);
        } elseif (count($existingRealEvents) > 0) {
            $withSp3 = self::mergeEventsWithSportv3($existingRealEvents, $sportv3Events);
            $baseEvents = self::mergeMissingEvents($withSp3, $futebolEvents);
        } elseif (count($futebolEvents) > 0 || count($sportv3Events) > 0) {
            $baseEvents = self::mergeEventsWithSportv3($futebolEvents, $sportv3Events);
        }

        if (count($baseEvents) > 0) {
            $withScores = ScoreMatcher::applyScores($baseEvents, $combinedScores);
            $withLogos = $this->footballLogos->enrichFootballLogos($withScores);
            $enriched = array_values(array_filter(
                $this->athletePhotos->enrichIndividualAthletes($withLogos),
                static fn(array $ev): bool => ($ev['dateIso'] ?? '') === $dateIso
            ));

            if (count($enriched) > 0) {
                $payload = [
                    'schemaVersion' => self::CACHE_SCHEMA_VERSION,
                    'dateIso' => $dateIso,
                    'events' => $enriched,
                    'isUsingOfflineSeed' => false,
                    'lastUpdatedMillis' => $nowMillis,
                    'error' => null,
                ];
                $this->writeJsonCache("schedule_{$dateIso}.json", $payload);
                return $payload;
            }
        }

        if ($isPastDate) {
            return [
                'dateIso' => $dateIso,
                'events' => [],
                'isUsingOfflineSeed' => false,
                'lastUpdatedMillis' => $nowMillis,
                'error' => null,
            ];
        }

        if (is_array($cached) && !empty($cached['events'])) {
            $cached['error'] = $primaryErr !== null ? "Usando dados salvos ({$primaryErr})" : null;
            return $cached;
        }

        $seedPayload = [
            'dateIso' => $dateIso,
            'events' => SampleScheduleSeed::forDate($dateIso),
            'isUsingOfflineSeed' => true,
            'lastUpdatedMillis' => $nowMillis,
            'error' => $primaryErr !== null ? "Sem conexão com fontes públicas ({$primaryErr})" : null,
        ];
        $this->writeJsonCache("schedule_{$dateIso}.json", $seedPayload);
        return $seedPayload;
    }

    /** @return array<string, mixed> */
    public function getSocialPosts(bool $force = false): array
    {
        $cached = $this->readJsonCache('social_bsky.json');
        if (!$force && is_array($cached) && isset($cached['ts']) && (time() - (int) $cached['ts']) < 300 && !empty($cached['posts'])) {
            return ['posts' => $cached['posts'], 'error' => null];
        }

        $url = 'https://public.api.bsky.app/xrpc/app.bsky.feed.getAuthorFeed?actor=esportesnatv.bsky.social&limit=7';
        $body = HttpClient::get($url, 'application/json', 10);
        if ($body !== null) {
            $posts = BlueskyAgendaParser::parseAuthorFeed($body);
            $this->writeJsonCache('social_bsky.json', ['ts' => time(), 'posts' => $posts]);
            return ['posts' => $posts, 'error' => null];
        }

        if (is_array($cached) && !empty($cached['posts'])) {
            return ['posts' => $cached['posts'], 'error' => null];
        }
        return ['posts' => [], 'error' => 'Não foi possível carregar @esportesnatv agora.'];
    }

    /** @return array{keyEvents:array<int,mixed>,standings:?array<string,mixed>} */
    public function getMatchDetails(
        ?string $eventId,
        ?string $dateIso,
        ?string $homeTeam,
        ?string $awayTeam,
        bool $isLive = false,
        bool $isFinished = false
    ): array {
        $event = null;
        if ($eventId !== null && $eventId !== '' && $dateIso !== null && $dateIso !== '') {
            $cachedSched = $this->readJsonCache("schedule_{$dateIso}.json");
            if (is_array($cachedSched) && is_array($cachedSched['events'] ?? null)) {
                foreach ($cachedSched['events'] as $ev) {
                    if (($ev['id'] ?? '') === $eventId) {
                        $event = $ev;
                        break;
                    }
                }
            }
        }

        if ($event === null && $dateIso && $homeTeam && $awayTeam) {
            $event = [
                'id' => $eventId ?: 'adhoc',
                'dateIso' => $dateIso,
                'sport' => 'FUTEBOL',
                'homeTeam' => $homeTeam,
                'awayTeam' => $awayTeam,
                'homeScore' => null,
                'awayScore' => null,
                'isLiveConfirmed' => $isLive,
                'isFinishedConfirmed' => $isFinished,
            ];
        }

        if ($event === null || ($event['sport'] ?? '') !== 'FUTEBOL' || empty($event['homeTeam']) || empty($event['awayTeam'])) {
            return ['keyEvents' => [], 'standings' => null];
        }

        $targetDateIso = (string) $event['dateIso'];
        $scores = $this->loadOrFetchScores365($targetDateIso);
        $found = ScoreMatcher::findBestScoreMatch($event, $scores);
        if ($found === null) {
            return ['keyEvents' => [], 'standings' => null];
        }

        [$match, $swapped] = $found;
        $hasScore = !empty($event['homeScore']) && !empty($event['awayScore']);
        $shouldFetchEvents = (
            !empty($event['isLiveConfirmed'])
            || !empty($event['isFinishedConfirmed'])
            || $hasScore
            || !empty($match['isLive'])
            || !empty($match['isFinished'])
        ) && !empty($match['gameId']);

        $reqs = [];
        if ($shouldFetchEvents) {
            $gid = (int) $match['gameId'];
            $reqs['game'] = [
                'url' => "https://webws.365scores.com/web/game/?appTypeId=5&langId=31&gameId={$gid}",
                'accept' => 'application/json',
                'timeout' => 10,
            ];
        }

        $compId = isset($match['competitionId']) && is_int($match['competitionId']) ? $match['competitionId'] : null;
        $cachedStandingsRaw = null;
        if ($compId !== null) {
            $stCache = $this->readJsonCache("standings_{$compId}.json");
            if (is_array($stCache) && isset($stCache['ts']) && (time() - (int) $stCache['ts']) < 600 && is_string($stCache['raw'] ?? null)) {
                $cachedStandingsRaw = $stCache['raw'];
            } else {
                $reqs['standings'] = [
                    'url' => "https://webws.365scores.com/web/standings/?appTypeId=5&langId=31&competitions={$compId}",
                    'accept' => 'application/json',
                    'timeout' => 10,
                ];
            }
        }

        $responses = count($reqs) > 0 ? HttpClient::getMulti($reqs) : [];

        $keyEvents = [];
        if (($responses['game']['ok'] ?? false) && is_string($responses['game']['body'])) {
            $keyEvents = Scores365Parser::parseGameKeyEvents($responses['game']['body'], $swapped);
        }

        $standingsRaw = $cachedStandingsRaw;
        if ($standingsRaw === null && ($responses['standings']['ok'] ?? false) && is_string($responses['standings']['body'])) {
            $standingsRaw = $responses['standings']['body'];
            if ($compId !== null) {
                $this->writeJsonCache("standings_{$compId}.json", ['ts' => time(), 'raw' => $standingsRaw]);
            }
        }

        $standings = null;
        if ($standingsRaw !== null) {
            $standings = Scores365Parser::parseStandings(
                $standingsRaw,
                isset($match['homeCompetitorId']) && is_int($match['homeCompetitorId']) ? $match['homeCompetitorId'] : null,
                isset($match['awayCompetitorId']) && is_int($match['awayCompetitorId']) ? $match['awayCompetitorId'] : null,
                (string) $event['homeTeam'],
                (string) $event['awayTeam']
            );
        }

        return ['keyEvents' => $keyEvents, 'standings' => $standings];
    }

    /** @return array<int, array<string, mixed>> */
    private function loadOrFetchScores365(string $dateIso): array
    {
        $cached = $this->readJsonCache("scores365_{$dateIso}.json");
        if (is_array($cached) && isset($cached['ts']) && (time() - (int) $cached['ts']) < 300 && is_array($cached['scores'] ?? null)) {
            return $cached['scores'];
        }
        $tz = new \DateTimeZone('America/Sao_Paulo');
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateIso, $tz);
        if ($d === false) {
            return [];
        }
        $brDate = rawurlencode($d->format('d/m/Y'));
        $url = "https://webws.365scores.com/web/games/allscores/?appTypeId=5&langId=31&timezoneName=America/Sao_Paulo&userCountryId=21&startDate={$brDate}&endDate={$brDate}&sports=1,2,3,4,6,8";
        $body = HttpClient::get($url, 'application/json', 10);
        if ($body === null) {
            return [];
        }
        $parsed = Scores365Parser::parseAllScores($body);
        $this->writeJsonCache("scores365_{$dateIso}.json", ['ts' => time(), 'scores' => $parsed]);
        return $parsed;
    }

    /**
     * @param array<int, array<string, mixed>> $primaryEvents
     * @param array<int, array<string, mixed>> $sportv3Events
     * @return array<int, array<string, mixed>>
     */
    public static function mergeEventsWithSportv3(array $primaryEvents, array $sportv3Events): array
    {
        if (count($sportv3Events) === 0) {
            return $primaryEvents;
        }
        if (count($primaryEvents) === 0) {
            return $sportv3Events;
        }

        $mutable = $primaryEvents;
        $extras = [];

        foreach ($sportv3Events as $sp3Ev) {
            $matchIdx = -1;
            foreach ($mutable as $idx => $existing) {
                $sameSport = $existing['sport'] === $sp3Ev['sport'];
                $closeInTime = abs((int) $existing['startEpochMillis'] - (int) $sp3Ev['startEpochMillis']) <= 45 * 60000;
                $alreadyHasSp3 = false;
                foreach (($existing['channels'] ?? []) as $c) {
                    $ln = strtolower((string) ($c['name'] ?? ''));
                    if ($ln === 'sportv 3' || $ln === 'sportv3') {
                        $alreadyHasSp3 = true;
                        break;
                    }
                }
                if ($sameSport && $closeInTime && ($alreadyHasSp3 || self::titlesOverlap($existing, $sp3Ev))) {
                    $matchIdx = $idx;
                    break;
                }
            }

            if ($matchIdx >= 0) {
                $hasSp3 = false;
                foreach (($mutable[$matchIdx]['channels'] ?? []) as $c) {
                    if (strtolower((string) ($c['name'] ?? '')) === 'sportv 3') {
                        $hasSp3 = true;
                        break;
                    }
                }
                if (!$hasSp3) {
                    $mutable[$matchIdx]['channels'] = array_merge($mutable[$matchIdx]['channels'] ?? [], $sp3Ev['channels'] ?? []);
                }
            } else {
                $extras[] = $sp3Ev;
            }
        }

        $seen = [];
        $merged = [];
        foreach (array_merge($mutable, $extras) as $ev) {
            if (!isset($seen[$ev['id']])) {
                $seen[$ev['id']] = true;
                $merged[] = $ev;
            }
        }

        usort($merged, static function (array $a, array $b): int {
            $cmp = $a['startEpochMillis'] <=> $b['startEpochMillis'];
            if ($cmp !== 0) {
                return $cmp;
            }
            return SportCategory::ordinal($a['sport']) <=> SportCategory::ordinal($b['sport']);
        });

        return $merged;
    }

    /**
     * @param array<int, array<string, mixed>> $baseEvents
     * @param array<int, array<string, mixed>> $candidateEvents
     * @return array<int, array<string, mixed>>
     */
    public static function mergeMissingEvents(array $baseEvents, array $candidateEvents): array
    {
        if (count($candidateEvents) === 0) {
            return $baseEvents;
        }
        if (count($baseEvents) === 0) {
            return $candidateEvents;
        }

        $result = $baseEvents;
        foreach ($candidateEvents as $cand) {
            $alreadyExists = false;
            foreach ($result as $existing) {
                if (($existing['id'] ?? '') === ($cand['id'] ?? '')) {
                    $alreadyExists = true;
                    break;
                }
                if (
                    ($existing['sport'] ?? '') === ($cand['sport'] ?? '')
                    && abs((int) ($existing['startEpochMillis'] ?? 0) - (int) ($cand['startEpochMillis'] ?? 0)) <= 60 * 60000
                    && self::matchupsOverlap($existing, $cand)
                ) {
                    $alreadyExists = true;
                    break;
                }
            }
            if (!$alreadyExists) {
                $result[] = $cand;
            }
        }

        $seen = [];
        $deduped = [];
        foreach ($result as $ev) {
            if (!isset($seen[$ev['id']])) {
                $seen[$ev['id']] = true;
                $deduped[] = $ev;
            }
        }

        usort($deduped, static function (array $a, array $b): int {
            $cmp = $a['startEpochMillis'] <=> $b['startEpochMillis'];
            if ($cmp !== 0) {
                return $cmp;
            }
            return SportCategory::ordinal($a['sport']) <=> SportCategory::ordinal($b['sport']);
        });

        return $deduped;
    }

    /**
     * @param array<string, mixed> $a
     * @param array<string, mixed> $b
     */
    private static function matchupsOverlap(array $a, array $b): bool
    {
        $h1 = trim((string) ($a['homeTeam'] ?? ''));
        $a1 = trim((string) ($a['awayTeam'] ?? ''));
        $h2 = trim((string) ($b['homeTeam'] ?? ''));
        $a2 = trim((string) ($b['awayTeam'] ?? ''));

        if ($h1 !== '' && $a1 !== '' && $h2 !== '' && $a2 !== '') {
            $direct = ScoreMatcher::teamSimilarity($h1, $h2) >= 0.75
                && ScoreMatcher::teamSimilarity($a1, $a2) >= 0.75;
            $reverse = ScoreMatcher::teamSimilarity($h1, $a2) >= 0.75
                && ScoreMatcher::teamSimilarity($a1, $h2) >= 0.75;
            return $direct || $reverse;
        }
        return self::titlesOverlap($a, $b);
    }

    /**
     * @param array<string, mixed> $a
     * @param array<string, mixed> $b
     */
    private static function titlesOverlap(array $a, array $b): bool
    {
        $toksA = array_filter(preg_split('/[^a-z0-9]+/', strtolower(($a['competition'] ?? '') . ' ' . ($a['title'] ?? ''))) ?: [], static fn(string $t): bool => strlen($t) >= 4);
        $toksB = array_filter(preg_split('/[^a-z0-9]+/', strtolower(($b['competition'] ?? '') . ' ' . ($b['title'] ?? ''))) ?: [], static fn(string $t): bool => strlen($t) >= 4);
        return count(array_intersect($toksA, $toksB)) > 0;
    }

    /** @return ?array<string, mixed> */
    private function readJsonCache(string $filename): ?array
    {
        $path = $this->cacheDir . '/' . basename($filename);
        if (!is_file($path)) {
            return null;
        }
        $raw = @file_get_contents($path);
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    /** @param array<string, mixed> $data */
    private function writeJsonCache(string $filename, array $data): void
    {
        $path = $this->cacheDir . '/' . basename($filename);
        @file_put_contents($path, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
}
