<?php
declare(strict_types=1);

/**
 * Cross-matching between TV schedule events and external live/final scores.
 */

namespace EsportesNaTv;

final class ScoreMatcher
{
    private const MAX_START_TIME_DIFF_MILLIS = 90 * 60000;

    private const STOP_WORDS = [
        'fc' => true, 'sc' => true, 'ec' => true, 'ac' => true, 'cf' => true, 'cd' => true,
        'rc' => true, 'rcd' => true, 'sv' => true, 'tsg' => true, 'vfl' => true, 'vfb' => true,
        'fsv' => true, 'rb' => true, 'spvgg' => true, 'ss' => true, 'us' => true, 'as' => true,
        'de' => true, 'da' => true, 'do' => true, 'dos' => true, 'das' => true, 'la' => true,
        'el' => true, 'st' => true, 'club' => true, 'clube' => true, 'sport' => true,
        'esporte' => true, 'atletico' => true, 'atl' => true, 'united' => true, 'city' => true,
        'real' => true, 'f' => true, 'm' => true, 'fem' => true, 'masc' => true,
        'sub' => true, 'u17' => true, 'u19' => true, 'u20' => true, 'u21' => true, 'u23' => true,
        's17' => true, 's19' => true, 's20' => true, '17' => true, '19' => true, '20' => true,
        '21' => true, '23' => true, 'ii' => true, '1899' => true, '05' => true, '04' => true,
    ];

    private const WORD_ALIASES = [
        'colonia' => 'koln',
        'hamburgo' => 'hamburger',
        'bremen' => 'werder',
        'frankfurt' => 'eintracht',
        'coruna' => 'deportivo',
        'mgladbach' => 'monchengladbach',
        'inter' => 'internazionale',
        'brusque' => 'abel',
        'maringa' => 'londrina',
        'japao' => 'japan',
        'brasil' => 'brazil',
        'alemanha' => 'germany',
        'espanha' => 'spain',
        'franca' => 'france',
        'inglaterra' => 'england',
    ];

    private const PHRASE_ALIASES = [
        'a coruna' => 'deportivo',
        'man utd' => 'manchester',
        'abel moda' => 'abel',
    ];

    /** @return array{norm:string,tokens:array<int,string>} */
    public static function prepareTeam(string $raw): array
    {
        $norm = TextUtil::stripDiacritics(TextUtil::lower($raw));
        $norm = (string) preg_replace('/[^a-z0-9\s]/', ' ', $norm);
        $norm = trim((string) preg_replace('/\s+/', ' ', $norm));

        if (isset(self::PHRASE_ALIASES[$norm])) {
            $norm = self::PHRASE_ALIASES[$norm];
        }

        $words = array_values(array_filter(explode(' ', $norm), static fn(string $w): bool => $w !== ''));
        $mapped = array_map(static fn(string $w): string => self::WORD_ALIASES[$w] ?? $w, $words);
        $canonical = implode(' ', $mapped);

        $sig = [];
        $fallback = [];
        foreach ($mapped as $w) {
            if (strlen($w) >= 2) {
                $fallback[$w] = $w;
                if (!isset(self::STOP_WORDS[$w])) {
                    $sig[$w] = $w;
                }
            }
        }
        $tokens = count($sig) > 0 ? array_values($sig) : array_values($fallback);
        return ['norm' => $canonical, 'tokens' => $tokens];
    }

    /**
     * @param array{norm:string,tokens:array<int,string>} $a
     * @param array{norm:string,tokens:array<int,string>} $b
     */
    public static function preparedSimilarity(array $a, array $b): float
    {
        if ($a['norm'] === '' || $b['norm'] === '') {
            return 0.0;
        }
        if ($a['norm'] === $b['norm']) {
            return 1.0;
        }
        if (str_contains($a['norm'], $b['norm']) || str_contains($b['norm'], $a['norm'])) {
            if (min(strlen($a['norm']), strlen($b['norm'])) >= 4) {
                return 0.9;
            }
        }
        if (count($a['tokens']) === 0 || count($b['tokens']) === 0) {
            return 0.0;
        }

        $bSet = array_flip($b['tokens']);
        $exactOverlap = 0;
        foreach ($a['tokens'] as $ta) {
            if (isset($bSet[$ta])) {
                $exactOverlap++;
                continue;
            }
            if (strlen($ta) >= 4) {
                foreach ($b['tokens'] as $tb) {
                    if (strlen($tb) >= 4 && (str_starts_with($ta, $tb) || str_starts_with($tb, $ta))) {
                        $exactOverlap++;
                        break;
                    }
                }
            }
        }

        if ($exactOverlap === 0) {
            return 0.0;
        }

        $union = max(count($a['tokens']), count($b['tokens']));
        $ratio = min($exactOverlap / $union, 0.95);
        if ($exactOverlap === min(count($a['tokens']), count($b['tokens']))) {
            return max($ratio, 0.85);
        }
        return $ratio;
    }

    public static function teamSimilarity(string $aRaw, string $bRaw): float
    {
        return self::preparedSimilarity(self::prepareTeam($aRaw), self::prepareTeam($bRaw));
    }

    /**
     * @param array{norm:string,tokens:array<int,string>} $home
     * @param array{norm:string,tokens:array<int,string>} $away
     * @param array<string, mixed> $cand
     */
    private static function pairSimilarity(array $home, array $away, array $cand): float
    {
        $hSim = max(
            self::preparedSimilarity($home, $cand['home']),
            $cand['homeShort'] !== null ? self::preparedSimilarity($home, $cand['homeShort']) : 0.0
        );
        if ($hSim < 0.55) {
            return 0.0;
        }
        $aSim = max(
            self::preparedSimilarity($away, $cand['away']),
            $cand['awayShort'] !== null ? self::preparedSimilarity($away, $cand['awayShort']) : 0.0
        );
        if ($aSim < 0.55) {
            return 0.0;
        }
        return ($hSim + $aSim) / 2.0;
    }

    /** @return array{isYouth:bool,ageGroup:?string,isReserve:bool} */
    private static function extractCategoryProfile(string $competitionText, string $homeName, string $awayName): array
    {
        $combined = TextUtil::normalize($competitionText . ' ' . $homeName . ' ' . $awayName);
        $ageGroup = null;
        if (preg_match('/\b(?:sub[\s-]?(\d{2})|u[\s-]?(\d{2})|s(\d{2})f?)\b/', $combined, $m) === 1) {
            $ageGroup = ($m[1] ?? '') !== '' ? $m[1] : (($m[2] ?? '') !== '' ? $m[2] : (($m[3] ?? '') !== '' ? $m[3] : null));
        }
        $isYouth = $ageGroup !== null
            || preg_match('/\b(?:youth|juniores|junior|juvenil|copinha|primavera|aspirantes)\b/', $combined) === 1;
        $isReserve = self::isReserveTeamName($homeName) || self::isReserveTeamName($awayName);
        return [
            'isYouth' => $isYouth,
            'ageGroup' => $ageGroup,
            'isReserve' => $isReserve,
        ];
    }

    private static function isReserveTeamName(string $teamName): bool
    {
        $clean = trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $teamName));
        $norm = TextUtil::normalize($clean);
        return $norm !== '' && preg_match('/(?:^|\s)(?:b|ii|reserves?)$/', $norm) === 1;
    }

    /**
     * @param array{isYouth:bool,ageGroup:?string,isReserve:bool} $eventCat
     * @param array{isYouth:bool,ageGroup:?string,isReserve:bool} $candCat
     */
    private static function isCategoryCompatible(array $eventCat, array $candCat): bool
    {
        if ($eventCat['isYouth'] !== $candCat['isYouth']) {
            return false;
        }
        if ($eventCat['ageGroup'] !== null && $candCat['ageGroup'] !== null && $eventCat['ageGroup'] !== $candCat['ageGroup']) {
            return false;
        }
        if ($eventCat['isReserve'] !== $candCat['isReserve']) {
            return false;
        }
        return true;
    }

    private static function isExplicitlyMen(string $text): bool
    {
        $norm = TextUtil::normalize($text);
        return preg_match('/\b(?:masculino|masculina|masc\.?|men)\b|\(m\)/', $norm) === 1;
    }

    private static function isTimeCompatible(int $eventStartMillis, ?int $candStartMillis): bool
    {
        if ($eventStartMillis <= 0 || $candStartMillis === null || $candStartMillis <= 0) {
            return true;
        }
        return abs($eventStartMillis - $candStartMillis) <= self::MAX_START_TIME_DIFF_MILLIS;
    }

    private static function startTimeDiff(int $eventStartMillis, ?int $candStartMillis): int
    {
        if ($eventStartMillis <= 0 || $candStartMillis === null || $candStartMillis <= 0) {
            return (int) (PHP_INT_MAX / 2);
        }
        return abs($eventStartMillis - $candStartMillis);
    }

    private static function isBetterMatch(float $quality, int $timeDiff, float $bestQuality, int $bestTimeDiff): bool
    {
        if ($quality > $bestQuality + 0.02) {
            return true;
        }
        if ($bestQuality > $quality + 0.02) {
            return false;
        }
        if ($timeDiff !== $bestTimeDiff) {
            return $timeDiff < $bestTimeDiff;
        }
        return $quality > $bestQuality;
    }

    /**
     * @param array<int, array<string, mixed>> $events
     * @param array<int, array<string, mixed>> $scores
     * @return array<int, array<string, mixed>>
     */
    public static function applyScores(array $events, array $scores): array
    {
        if (count($scores) === 0) {
            return $events;
        }

        $preparedBySport = [];
        foreach ($scores as $s) {
            $preparedBySport[$s['sport']][] = [
                'raw' => $s,
                'home' => self::prepareTeam((string) $s['homeName']),
                'homeShort' => trim((string) ($s['homeShortName'] ?? '')) !== '' ? self::prepareTeam((string) $s['homeShortName']) : null,
                'away' => self::prepareTeam((string) $s['awayName']),
                'awayShort' => trim((string) ($s['awayShortName'] ?? '')) !== '' ? self::prepareTeam((string) $s['awayShortName']) : null,
                'category' => self::extractCategoryProfile(
                    (string) ($s['competitionName'] ?? ''),
                    (string) $s['homeName'],
                    (string) $s['awayName']
                ),
            ];
        }

        $out = [];
        foreach ($events as $event) {
            $homeRaw = (string) ($event['homeTeam'] ?? '');
            $awayRaw = (string) ($event['awayTeam'] ?? '');
            if ($homeRaw === '' || $awayRaw === '') {
                $out[] = $event;
                continue;
            }
            $candidates = $preparedBySport[$event['sport']] ?? [];
            if (count($candidates) === 0) {
                $out[] = $event;
                continue;
            }

            $cleanHome = self::prepareTeam(trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $homeRaw)));
            $cleanAway = self::prepareTeam(trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $awayRaw)));
            $eventStartMillis = (int) ($event['startEpochMillis'] ?? 0);
            $eventIsWomen = (bool) ($event['isWomen'] ?? false);
            $eventCompTitle = ((string) ($event['competition'] ?? '')) . ' ' . ((string) ($event['title'] ?? ''));
            $eventCategory = self::extractCategoryProfile($eventCompTitle, $homeRaw, $awayRaw);
            $eventExplicitlyMen = self::isExplicitlyMen($eventCompTitle . ' ' . $homeRaw . ' ' . $awayRaw);

            $compatible = [];
            $hasNonWomen = false;
            foreach ($candidates as $cand) {
                $raw = $cand['raw'];
                $candStartMillis = isset($raw['startEpochMillis']) && is_int($raw['startEpochMillis']) ? $raw['startEpochMillis'] : null;
                $candIsWomen = (bool) ($raw['isWomen'] ?? false);

                if (!self::isTimeCompatible($eventStartMillis, $candStartMillis)) {
                    continue;
                }
                if (!self::isCategoryCompatible($eventCategory, $cand['category'])) {
                    continue;
                }
                if ($eventIsWomen && !$candIsWomen) {
                    continue;
                }
                if (!$eventIsWomen && $candIsWomen && $eventExplicitlyMen) {
                    continue;
                }

                $direct = self::pairSimilarity($cleanHome, $cleanAway, $cand);
                $reverse = $direct < 0.99 ? self::pairSimilarity($cleanAway, $cleanHome, $cand) : 0.0;
                $quality = max($direct, $reverse);
                if ($quality < 0.70) {
                    continue;
                }

                if (!$candIsWomen) {
                    $hasNonWomen = true;
                }
                $compatible[] = [
                    'raw' => $raw,
                    'quality' => $quality,
                    'swapped' => $reverse > $direct,
                    'timeDiff' => self::startTimeDiff($eventStartMillis, $candStartMillis),
                ];
            }

            if (count($compatible) === 0) {
                $out[] = $event;
                continue;
            }

            // Se o evento não indica feminino e existe candidato masculino/neutro compatível,
            // não permite que um jogo feminino roube o placar.
            if (!$eventIsWomen && $hasNonWomen) {
                $compatible = array_values(array_filter(
                    $compatible,
                    static fn(array $c): bool => empty($c['raw']['isWomen'])
                ));
            }

            $bestScoreMatch = null;
            $bestScoreQuality = 0.0;
            $bestScoreTimeDiff = PHP_INT_MAX;
            $scoreSwapped = false;

            $bestMetaMatch = null;
            $bestMetaQuality = 0.0;
            $bestMetaTimeDiff = PHP_INT_MAX;
            $metaSwapped = false;

            foreach ($compatible as $item) {
                $raw = $item['raw'];
                $quality = $item['quality'];
                $timeDiff = $item['timeDiff'];
                $swapped = $item['swapped'];

                if (self::isBetterMatch($quality, $timeDiff, $bestMetaQuality, $bestMetaTimeDiff)) {
                    $bestMetaQuality = $quality;
                    $bestMetaTimeDiff = $timeDiff;
                    $bestMetaMatch = $raw;
                    $metaSwapped = $swapped;
                }

                $hasScoreOrState = ($raw['homeScore'] !== null && $raw['awayScore'] !== null) || $raw['isFinished'] || $raw['isLive'];
                if ($hasScoreOrState && self::isBetterMatch($quality, $timeDiff, $bestScoreQuality, $bestScoreTimeDiff)) {
                    $bestScoreQuality = $quality;
                    $bestScoreTimeDiff = $timeDiff;
                    $bestScoreMatch = $raw;
                    $scoreSwapped = $swapped;
                }
            }

            $logoMatch = $bestScoreMatch ?? $bestMetaMatch;
            $logoSwap = $bestScoreMatch !== null ? $scoreSwapped : $metaSwapped;

            if ($bestScoreMatch === null && $logoMatch === null) {
                $out[] = $event;
                continue;
            }

            $resolvedHomeLogo = $logoMatch !== null ? ($logoSwap ? $logoMatch['awayLogoUrl'] : $logoMatch['homeLogoUrl']) : null;
            $resolvedAwayLogo = $logoMatch !== null ? ($logoSwap ? $logoMatch['homeLogoUrl'] : $logoMatch['awayLogoUrl']) : null;

            if ($bestScoreMatch !== null) {
                $hs = $scoreSwapped ? $bestScoreMatch['awayScore'] : $bestScoreMatch['homeScore'];
                $as = $scoreSwapped ? $bestScoreMatch['homeScore'] : $bestScoreMatch['awayScore'];
                if ($hs !== null) $event['homeScore'] = $hs;
                if ($as !== null) $event['awayScore'] = $as;
                $event['matchStatusText'] = $bestScoreMatch['statusText'];
                $event['isFinishedConfirmed'] = (bool) $bestScoreMatch['isFinished'];
                $event['isLiveConfirmed'] = (bool) $bestScoreMatch['isLive'];
            }

            $event['homeLogoUrl'] = $event['homeLogoUrl'] ?? $resolvedHomeLogo;
            $event['awayLogoUrl'] = $event['awayLogoUrl'] ?? $resolvedAwayLogo;
            $event['isWomen'] = $eventIsWomen
                || (bool) ($bestScoreMatch['isWomen'] ?? false)
                || (bool) ($logoMatch['isWomen'] ?? false);

            $out[] = $event;
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $event
     * @param array<int, array<string, mixed>> $scores
     * @return ?array{0:array<string,mixed>,1:bool}
     */
    public static function findBestScoreMatch(array $event, array $scores): ?array
    {
        $homeRaw = (string) ($event['homeTeam'] ?? '');
        $awayRaw = (string) ($event['awayTeam'] ?? '');
        if ($homeRaw === '' || $awayRaw === '' || count($scores) === 0) {
            return null;
        }

        $cleanHome = self::prepareTeam(trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $homeRaw)));
        $cleanAway = self::prepareTeam(trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $awayRaw)));
        $eventStartMillis = (int) ($event['startEpochMillis'] ?? 0);
        $eventIsWomen = (bool) ($event['isWomen'] ?? false);
        $eventCompTitle = ((string) ($event['competition'] ?? '')) . ' ' . ((string) ($event['title'] ?? ''));
        $eventCategory = self::extractCategoryProfile($eventCompTitle, $homeRaw, $awayRaw);
        $eventExplicitlyMen = self::isExplicitlyMen($eventCompTitle . ' ' . $homeRaw . ' ' . $awayRaw);

        $compatible = [];
        $hasNonWomen = false;
        foreach ($scores as $raw) {
            if (($raw['sport'] ?? '') !== ($event['sport'] ?? '')) {
                continue;
            }
            $candStartMillis = isset($raw['startEpochMillis']) && is_int($raw['startEpochMillis']) ? $raw['startEpochMillis'] : null;
            $candIsWomen = (bool) ($raw['isWomen'] ?? false);
            if (!self::isTimeCompatible($eventStartMillis, $candStartMillis)) {
                continue;
            }
            $candCategory = self::extractCategoryProfile(
                (string) ($raw['competitionName'] ?? ''),
                (string) $raw['homeName'],
                (string) $raw['awayName']
            );
            if (!self::isCategoryCompatible($eventCategory, $candCategory)) {
                continue;
            }
            if ($eventIsWomen && !$candIsWomen) {
                continue;
            }
            if (!$eventIsWomen && $candIsWomen && $eventExplicitlyMen) {
                continue;
            }

            $cand = [
                'raw' => $raw,
                'home' => self::prepareTeam((string) $raw['homeName']),
                'homeShort' => trim((string) ($raw['homeShortName'] ?? '')) !== '' ? self::prepareTeam((string) $raw['homeShortName']) : null,
                'away' => self::prepareTeam((string) $raw['awayName']),
                'awayShort' => trim((string) ($raw['awayShortName'] ?? '')) !== '' ? self::prepareTeam((string) $raw['awayShortName']) : null,
            ];
            $direct = self::pairSimilarity($cleanHome, $cleanAway, $cand);
            $reverse = $direct < 0.99 ? self::pairSimilarity($cleanAway, $cleanHome, $cand) : 0.0;
            $quality = max($direct, $reverse);
            if ($quality >= 0.70) {
                if (!$candIsWomen) {
                    $hasNonWomen = true;
                }
                $compatible[] = [
                    'raw' => $raw,
                    'quality' => $quality,
                    'swapped' => $reverse > $direct,
                    'timeDiff' => self::startTimeDiff($eventStartMillis, $candStartMillis),
                ];
            }
        }

        if (count($compatible) === 0) {
            return null;
        }
        if (!$eventIsWomen && $hasNonWomen) {
            $compatible = array_values(array_filter(
                $compatible,
                static fn(array $c): bool => empty($c['raw']['isWomen'])
            ));
        }

        $bestMatch = null;
        $bestQuality = 0.0;
        $bestTimeDiff = PHP_INT_MAX;
        $bestSwapped = false;

        foreach ($compatible as $item) {
            if (self::isBetterMatch($item['quality'], $item['timeDiff'], $bestQuality, $bestTimeDiff)) {
                $bestQuality = $item['quality'];
                $bestTimeDiff = $item['timeDiff'];
                $bestMatch = $item['raw'];
                $bestSwapped = $item['swapped'];
            }
        }

        return $bestMatch !== null ? [$bestMatch, $bestSwapped] : null;
    }
}
