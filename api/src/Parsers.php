<?php
declare(strict_types=1);

/**
 * HTML & JSON parsers for OndeAssistir, MeuGuia (SporTV 3), FutebolNaTV, 365Scores, and Bluesky.
 */

namespace EsportesNaTv;

final class HtmlDomHelper
{
    public static function loadHtml(string $html): \DOMDocument
    {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        // Inject UTF-8 XML hint so DOMDocument decodes UTF-8 without deprecated mb_convert_encoding
        $doc->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        return $doc;
    }

    public static function cleanText(?\DOMNode $node): string
    {
        if ($node === null) {
            return '';
        }
        return trim((string) preg_replace('/\s+/u', ' ', $node->textContent));
    }

    public static function attr(\DOMElement $el, string $name): string
    {
        return trim($el->getAttribute($name));
    }

    public static function hasClass(\DOMElement $el, string $className): bool
    {
        $classes = preg_split('/\s+/', trim($el->getAttribute('class'))) ?: [];
        return in_array($className, $classes, true);
    }

    public static function firstByXpath(\DOMXPath $xpath, string $query, ?\DOMNode $context = null): ?\DOMElement
    {
        $nodes = $xpath->query($query, $context);
        if ($nodes === false || $nodes->length === 0) {
            return null;
        }
        $item = $nodes->item(0);
        return $item instanceof \DOMElement ? $item : null;
    }
}

final class OndeAssistirParser
{
    /** @return array<int, array<string, mixed>> */
    public static function parseHtml(string $html, string $targetDateIso): array
    {
        $doc = HtmlDomHelper::loadHtml($html);
        $xpath = new \DOMXPath($doc);
        $sections = $xpath->query('//section[@data-oa-modality]');
        if ($sections === false) {
            return [];
        }

        $events = [];
        foreach ($sections as $section) {
            if (!$section instanceof \DOMElement) {
                continue;
            }
            $modality = HtmlDomHelper::attr($section, 'data-oa-modality');
            $compBlocks = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " oa2-competition ")]', $section);

            if ($compBlocks === false || $compBlocks->length === 0) {
                $articles = $xpath->query('.//article[contains(concat(" ", normalize-space(@class), " "), " oa2-event ")]', $section);
                if ($articles !== false) {
                    foreach ($articles as $article) {
                        if ($article instanceof \DOMElement) {
                            $ev = self::parseArticle($xpath, $article, $modality, '', $targetDateIso);
                            if ($ev !== null) {
                                $events[] = $ev;
                            }
                        }
                    }
                }
            } else {
                foreach ($compBlocks as $block) {
                    if (!$block instanceof \DOMElement) {
                        continue;
                    }
                    $h4 = HtmlDomHelper::firstByXpath($xpath, './/h4', $block);
                    $heading = HtmlDomHelper::cleanText($h4);
                    $articles = $xpath->query('.//article[contains(concat(" ", normalize-space(@class), " "), " oa2-event ")]', $block);
                    if ($articles !== false) {
                        foreach ($articles as $article) {
                            if ($article instanceof \DOMElement) {
                                $ev = self::parseArticle($xpath, $article, $modality, $heading, $targetDateIso);
                                if ($ev !== null) {
                                    $events[] = $ev;
                                }
                            }
                        }
                    }
                }
            }
        }

        $seen = [];
        $unique = [];
        foreach ($events as $ev) {
            if (!isset($seen[$ev['id']])) {
                $seen[$ev['id']] = true;
                $unique[] = $ev;
            }
        }

        usort($unique, static function (array $a, array $b): int {
            $cmp = $a['startEpochMillis'] <=> $b['startEpochMillis'];
            if ($cmp !== 0) {
                return $cmp;
            }
            return SportCategory::ordinal($a['sport']) <=> SportCategory::ordinal($b['sport']);
        });

        return $unique;
    }

    /** @return ?array<string, mixed> */
    private static function parseArticle(
        \DOMXPath $xpath,
        \DOMElement $article,
        string $modality,
        string $sectionHeading,
        string $fallbackDateIso
    ): ?array {
        $nameEl = HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " oa2-event-name ")]', $article);
        if ($nameEl === null) {
            return null;
        }
        $rawEventName = HtmlDomHelper::cleanText($nameEl);
        if ($rawEventName === '') {
            return null;
        }

        $href = HtmlDomHelper::attr($nameEl, 'href');
        $detailsUrl = null;
        if ($href !== '') {
            $detailsUrl = str_starts_with($href, 'http')
                ? $href
                : 'https://ondeassistir.net.br/' . ltrim($href, '/');
        }

        $timeEl = HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " oa2-time ")]', $article);
        $rawTime = HtmlDomHelper::cleanText($timeEl);
        $dataStart = HtmlDomHelper::attr($article, 'data-start');

        [$dateIso, $timeDisplay, $startMillis] = self::resolveDateTime($dataStart, $rawTime, $fallbackDateIso);
        [$competition, $eventTitle] = self::splitCompetitionAndTitle($rawEventName, $sectionHeading !== '' ? $sectionHeading : $modality);
        [$homeTeam, $awayTeam] = self::splitMatchup($eventTitle);

        $sport = SportCategory::fromRaw($modality, $rawEventName);
        $broadcastEl = HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " oa2-broadcast ")]', $article);
        $channels = self::parseBroadcastChannels($broadcastEl);

        $id = self::buildDeterministicId($dateIso, $timeDisplay, $rawEventName);
        $isWomen = self::detectWomen($rawEventName . ' ' . $sectionHeading . ' ' . ($detailsUrl ?? ''));

        return [
            'id' => $id,
            'dateIso' => $dateIso,
            'startEpochMillis' => $startMillis,
            'timeDisplay' => $timeDisplay,
            'sport' => $sport,
            'competition' => $competition,
            'title' => $eventTitle,
            'homeTeam' => $homeTeam,
            'awayTeam' => $awayTeam,
            'channels' => $channels,
            'detailsUrl' => $detailsUrl,
            'source' => 'ondeassistir',
            'homeScore' => null,
            'awayScore' => null,
            'matchStatusText' => null,
            'isFinishedConfirmed' => false,
            'isLiveConfirmed' => false,
            'homeLogoUrl' => null,
            'awayLogoUrl' => null,
            'isWomen' => $isWomen,
        ];
    }

    private static function detectWomen(string $text): bool
    {
        $lower = TextUtil::lower($text);
        return str_contains($lower, 'feminina')
            || str_contains($lower, 'feminino')
            || str_contains($lower, 'women')
            || str_contains($lower, '(f)')
            || preg_match('/\b(fem\.?|lff|wta|wnba|s20f|u20f)\b/i', $lower) === 1;
    }

    /** @return array<int, array{name:string,type:string,url:?string}> */
    public static function parseBroadcastChannels(?\DOMElement $broadcastEl): array
    {
        if ($broadcastEl === null) {
            return [];
        }

        $result = [];
        foreach ($broadcastEl->childNodes as $node) {
            if ($node instanceof \DOMElement) {
                if (strtolower($node->tagName) === 'a') {
                    $name = HtmlDomHelper::cleanText($node);
                    $href = HtmlDomHelper::attr($node, 'href');
                    if ($name !== '') {
                        $result[] = ChannelClassifier::classify($name, $href !== '' ? $href : null);
                    }
                } else {
                    $text = HtmlDomHelper::cleanText($node);
                    if ($text !== '') {
                        foreach (ChannelClassifier::splitAndClassify($text) as $ch) {
                            $result[] = $ch;
                        }
                    }
                }
            } elseif ($node instanceof \DOMText) {
                $cleaned = self::cleanJoinerTokens($node->wholeText);
                if ($cleaned !== '') {
                    foreach (ChannelClassifier::splitAndClassify($cleaned) as $ch) {
                        $result[] = $ch;
                    }
                }
            }
        }

        $seen = [];
        $deduped = [];
        foreach ($result as $ch) {
            $k = TextUtil::lower($ch['name']) . '_' . $ch['type'];
            if (!isset($seen[$k])) {
                $seen[$k] = true;
                $deduped[] = $ch;
            }
        }
        return $deduped;
    }

    private static function cleanJoinerTokens(string $raw): string
    {
        $text = trim($raw);
        $text = trim(ltrim($text, ','));
        $text = trim(rtrim($text, ','));
        if (strtolower($text) === 'e') {
            return '';
        }
        if (str_starts_with(strtolower($text), 'e ')) {
            $text = trim(substr($text, 2));
        }
        if (str_ends_with(strtolower($text), ' e')) {
            $text = trim(substr($text, 0, -2));
        }
        return $text;
    }

    /** @return array{0:string,1:string,2:int} */
    private static function resolveDateTime(string $dataStart, string $rawTime, string $fallbackDateIso): array
    {
        $tz = new \DateTimeZone('America/Sao_Paulo');
        if ($dataStart !== '') {
            $isoPart = substr($dataStart, 0, 19);
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s', $isoPart, $tz);
            if ($dt !== false) {
                return [$dt->format('Y-m-d'), $dt->format('H:i'), $dt->getTimestamp() * 1000];
            }
        }

        $hour = 12;
        $minute = 0;
        if (preg_match('/(\d{1,2})[h:](\d{2})/', $rawTime, $m) === 1) {
            $hour = max(0, min(23, (int) $m[1]));
            $minute = max(0, min(59, (int) $m[2]));
        }

        $dateObj = \DateTimeImmutable::createFromFormat('!Y-m-d', $fallbackDateIso, $tz);
        if ($dateObj === false) {
            $dateObj = new \DateTimeImmutable('today', $tz);
        }
        $dt = $dateObj->setTime($hour, $minute, 0);
        return [$dt->format('Y-m-d'), $dt->format('H:i'), $dt->getTimestamp() * 1000];
    }

    /** @return array{0:string,1:string} */
    public static function splitCompetitionAndTitle(string $rawEventName, string $fallbackCompetition): array
    {
        $colonIdx = strpos($rawEventName, ':');
        if ($colonIdx !== false && $colonIdx >= 2 && $colonIdx <= 48) {
            $left = trim(substr($rawEventName, 0, $colonIdx));
            $right = trim(substr($rawEventName, $colonIdx + 1));
            if ($right !== '' && !str_contains(strtolower($left), ' x ')) {
                return [$left, $right];
            }
        }

        $fb = trim(TextUtil::lower($fallbackCompetition));
        if ($fb === '') {
            $fb = 'Esportes';
        } else {
            $fb = function_exists('mb_strtoupper')
                ? mb_strtoupper(mb_substr($fb, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($fb, 1, null, 'UTF-8')
                : ucfirst($fb);
        }
        return [$fb, $rawEventName];
    }

    /** @return array{0:?string,1:?string} */
    public static function splitMatchup(string $title): array
    {
        if (preg_match('/^(.+?)\s+(?:x|vs\.?)\s+(.+)$/iu', trim($title), $m) !== 1) {
            return [null, null];
        }
        $home = trim($m[1]);
        $away = trim($m[2]);
        return ($home !== '' && $away !== '') ? [$home, $away] : [null, null];
    }

    private static function buildDeterministicId(string $dateIso, string $timeDisplay, string $rawTitle): string
    {
        $normalized = trim(TextUtil::stripDiacritics($dateIso . '|' . $timeDisplay . '|' . TextUtil::lower($rawTitle)));
        return substr(hash('sha256', $normalized), 0, 24);
    }
}

final class MeuGuiaParser
{
    private const IGNORED_KEYWORDS = [
        'melhores momentos', 'vt -', 'vt:', 'bau do esporte', 'documentario',
        'jornalismo', 'lendas', 'herois do futuro', 'replay', 'a onda',
        'meu nome', 'redacao', 'ta na area', 'selecao sportv',
        'troca de passes', 'sportv news',
    ];

    /** @return array<int, array<string, mixed>> */
    public static function parseChannelSchedule(string $html, string $targetDateIso, string $channelName = 'SporTV 3'): array
    {
        $tz = new \DateTimeZone('America/Sao_Paulo');
        $targetDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $targetDateIso, $tz);
        if ($targetDate === false) {
            return [];
        }

        $doc = HtmlDomHelper::loadHtml($html);
        $xpath = new \DOMXPath($doc);
        $items = $xpath->query('//ul[contains(concat(" ", normalize-space(@class), " "), " mw ")]/li');
        if ($items === false || $items->length === 0) {
            return [];
        }

        $currentDateIso = null;
        $events = [];

        foreach ($items as $li) {
            if (!$li instanceof \DOMElement) {
                continue;
            }
            if (HtmlDomHelper::hasClass($li, 'subheader')) {
                if (preg_match('/(\d{1,2})\/(\d{1,2})/', HtmlDomHelper::cleanText($li), $m) === 1) {
                    $day = (int) $m[1];
                    $month = (int) $m[2];
                    $year = self::resolveYear($targetDate, $month);
                    if (checkdate($month, $day, $year)) {
                        $currentDateIso = sprintf('%04d-%02d-%02d', $year, $month, $day);
                    } else {
                        $currentDateIso = null;
                    }
                }
                continue;
            }

            if ($currentDateIso !== $targetDateIso) {
                continue;
            }

            $timeEl = HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " time ")]', $li);
            $h2El = HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " licontent ")]//h2', $li);
            $h3El = HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " licontent ")]//h3', $li);

            $timeText = HtmlDomHelper::cleanText($timeEl);
            $rawTitle = HtmlDomHelper::cleanText($h2El);
            $categoryText = HtmlDomHelper::cleanText($h3El);
            if ($timeText === '' || $rawTitle === '') {
                continue;
            }

            if (!self::isLiveSportsBroadcast($rawTitle, $categoryText)) {
                continue;
            }

            if (preg_match('/(\d{1,2}):(\d{2})/', $timeText, $tm) !== 1) {
                continue;
            }
            $hour = max(0, min(23, (int) $tm[1]));
            $minute = max(0, min(59, (int) $tm[2]));

            $cleanTitle = trim((string) preg_replace('/\s*-\s*Ao Vivo\s*$/iu', '', $rawTitle));
            $cleanTitle = trim((string) preg_replace('/\s*\(Ao Vivo\)\s*$/iu', '', $cleanTitle));

            $sport = self::inferSport($cleanTitle, $categoryText);
            [$competition, $eventTitle] = self::extractCompetitionAndTitle($cleanTitle, $sport);
            [$homeTeam, $awayTeam] = OndeAssistirParser::splitMatchup($eventTitle);

            $timeDisplay = sprintf('%02d:%02d', $hour, $minute);
            $startMillis = $targetDate->setTime($hour, $minute, 0)->getTimestamp() * 1000;
            $id = substr(hash('sha256', "mg|{$targetDateIso}|{$timeDisplay}|" . TextUtil::normalize($channelName) . '|' . TextUtil::normalize($cleanTitle)), 0, 24);

            $events[] = [
                'id' => $id,
                'dateIso' => $targetDateIso,
                'startEpochMillis' => $startMillis,
                'timeDisplay' => $timeDisplay,
                'sport' => $sport,
                'competition' => $competition,
                'title' => $eventTitle,
                'homeTeam' => $homeTeam,
                'awayTeam' => $awayTeam,
                'channels' => [['name' => $channelName, 'type' => 'TV_FECHADA', 'url' => null]],
                'detailsUrl' => 'https://meuguia.tv/programacao/canal/SP3',
                'source' => 'meuguia_sportv3',
                'homeScore' => null,
                'awayScore' => null,
                'matchStatusText' => null,
                'isFinishedConfirmed' => false,
                'isLiveConfirmed' => false,
                'homeLogoUrl' => null,
                'awayLogoUrl' => null,
                'isWomen' => false,
            ];
        }

        return self::deduplicateAdjacentBlocks($events);
    }

    private static function isLiveSportsBroadcast(string $rawTitle, string $categoryText): bool
    {
        $nt = TextUtil::normalize($rawTitle);
        $nc = TextUtil::normalize($categoryText);
        foreach (self::IGNORED_KEYWORDS as $kw) {
            if (str_contains($nt, $kw)) {
                return false;
            }
        }
        if (str_contains($nc, 'documentario') || str_contains($nc, 'jornalismo') || str_contains($nc, 'variedades')) {
            return false;
        }
        return str_contains($nt, 'ao vivo');
    }

    private static function inferSport(string $title, string $category): string
    {
        $nt = TextUtil::normalize($title);
        $nc = TextUtil::normalize($category);
        if (str_contains($nt, 'formula 1') || preg_match('/\bf1\b/', $nt) === 1) return 'MOTOR';
        if (str_contains($nt, 'formula 2') || str_contains($nt, 'formula 3') || str_contains($nt, 'stock car') || str_contains($nt, 'motogp') || str_contains($nc, 'automobilismo')) return 'MOTOR';
        if (str_contains($nt, 'volei de praia')) return 'VOLEI_DE_PRAIA';
        if (str_contains($nt, 'volei') || str_contains($nt, 'superliga') || str_contains($nc, 'volei')) return 'VOLEI';
        if (str_contains($nt, 'basquete') || str_contains($nt, 'nbb') || str_contains($nt, 'nba') || str_contains($nc, 'basquete')) return 'BASQUETE';
        if (str_contains($nt, 'tenis de mesa') || str_contains($nc, 'tenis de mesa')) return 'TENIS_DE_MESA';
        if (str_contains($nt, 'tenis') || str_contains($nc, 'tenis')) return 'TENIS';
        if (str_contains($nt, 'nfl') || str_contains($nt, 'futebol americano') || str_contains($nc, 'futebol americano')) return 'FUTEBOL_AMERICANO';
        if (str_contains($nt, 'futsal')) return 'FUTSAL';
        if (str_contains($nt, 'futebol') || str_contains($nc, 'futebol')) return 'FUTEBOL';
        if (str_contains($nt, 'natacao') || str_contains($nc, 'natacao')) return 'NATACAO';
        if (str_contains($nt, 'ufc') || str_contains($nt, 'boxe') || str_contains($nt, 'judo') || str_contains($nt, 'mma') || str_contains($nc, 'luta')) return 'LUTAS';
        if (str_contains($nt, 'skate')) return 'SKATE';
        if (str_contains($nt, 'golfe')) return 'GOLFE';
        return 'OUTROS';
    }

    /** @return array{0:string,1:string} */
    private static function extractCompetitionAndTitle(string $cleanTitle, string $sportKey): array
    {
        $colonIdx = strpos($cleanTitle, ':');
        if ($colonIdx !== false && $colonIdx >= 2 && $colonIdx <= 36) {
            $left = trim(substr($cleanTitle, 0, $colonIdx));
            $right = trim(substr($cleanTitle, $colonIdx + 1));
            if ($right !== '' && !str_contains(strtolower($left), ' x ')) {
                return [$left, $right];
            }
        }
        $dashIdx = strpos($cleanTitle, ' - ');
        if ($dashIdx !== false && $dashIdx >= 2 && $dashIdx <= 30) {
            $left = trim(substr($cleanTitle, 0, $dashIdx));
            $right = trim(substr($cleanTitle, $dashIdx + 3));
            if ($right !== '' && !str_contains(strtolower($left), ' x ')) {
                return [$left, $right];
            }
        }
        return [SportCategory::displayName($sportKey), $cleanTitle];
    }

    /**
     * @param array<int, array<string, mixed>> $events
     * @return array<int, array<string, mixed>>
     */
    private static function deduplicateAdjacentBlocks(array $events): array
    {
        usort($events, static fn(array $a, array $b): int => $a['startEpochMillis'] <=> $b['startEpochMillis']);
        $result = [];
        foreach ($events as $ev) {
            $count = count($result);
            if ($count > 0) {
                $prev = $result[$count - 1];
                $same = $prev['sport'] === $ev['sport']
                    && TextUtil::normalize($prev['title']) === TextUtil::normalize($ev['title'])
                    && ($ev['startEpochMillis'] - $prev['startEpochMillis']) <= 90 * 60000;
                if ($same) {
                    continue;
                }
            }
            $result[] = $ev;
        }
        return $result;
    }

    private static function resolveYear(\DateTimeImmutable $targetDate, int $month): int
    {
        $targetMonth = (int) $targetDate->format('n');
        $targetYear = (int) $targetDate->format('Y');
        if ($targetMonth === 12 && $month === 1) {
            return $targetYear + 1;
        }
        if ($targetMonth === 1 && $month === 12) {
            return $targetYear - 1;
        }
        return $targetYear;
    }
}

final class FutebolNaTvParser
{
    /** @return array<int, array<string, mixed>> */
    public static function parseHtml(string $html): array
    {
        $doc = HtmlDomHelper::loadHtml($html);
        $xpath = new \DOMXPath($doc);
        $articles = $xpath->query('//article[contains(concat(" ", normalize-space(@class), " "), " match ")]');
        if ($articles === false) {
            return [];
        }

        $results = [];
        foreach ($articles as $article) {
            if (!$article instanceof \DOMElement) {
                continue;
            }
            $statusAttr = strtolower(HtmlDomHelper::attr($article, 'data-status'));
            $isFinished = $statusAttr === 'final' || $statusAttr === 'finished';
            $isLive = $statusAttr === 'live';

            $headEl = HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-head ")]', $article);
            $headText = HtmlDomHelper::cleanText($headEl);
            $statusText = self::resolveStatusText($xpath, $article, $isFinished, $isLive);

            $teamEls = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " m-teams ")]//*[contains(concat(" ", normalize-space(@class), " "), " m-team ")]', $article);
            if ($teamEls === false || $teamEls->length < 2) {
                continue;
            }

            $homeEl = $teamEls->item(0);
            $awayEl = $teamEls->item(1);
            if (!$homeEl instanceof \DOMElement || !$awayEl instanceof \DOMElement) {
                continue;
            }

            $homeName = HtmlDomHelper::cleanText(HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-name ")]', $homeEl));
            $awayName = HtmlDomHelper::cleanText(HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-name ")]', $awayEl));
            if ($homeName === '' || $awayName === '') {
                continue;
            }

            $homeImg = HtmlDomHelper::firstByXpath($xpath, './/img[contains(concat(" ", normalize-space(@class), " "), " m-crest ")]', $homeEl);
            $awayImg = HtmlDomHelper::firstByXpath($xpath, './/img[contains(concat(" ", normalize-space(@class), " "), " m-crest ")]', $awayEl);
            $homeLogo = $homeImg !== null ? (HtmlDomHelper::attr($homeImg, 'src') ?: null) : null;
            $awayLogo = $awayImg !== null ? (HtmlDomHelper::attr($awayImg, 'src') ?: null) : null;

            $rawHomeScore = HtmlDomHelper::cleanText(HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-score ")]', $homeEl));
            $rawAwayScore = HtmlDomHelper::cleanText(HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-score ")]', $awayEl));

            $validScore = ($isFinished || $isLive)
                && $rawHomeScore !== ''
                && $rawAwayScore !== ''
                && ctype_digit($rawHomeScore)
                && ctype_digit($rawAwayScore);

            $tsRaw = HtmlDomHelper::attr($article, 'data-ts');
            $startEpochMillis = ($tsRaw !== '' && ctype_digit($tsRaw) && (int) $tsRaw > 0)
                ? ((int) $tsRaw) * 1000
                : null;

            $results[] = [
                'sport' => 'FUTEBOL',
                'homeName' => $homeName,
                'homeShortName' => '',
                'awayName' => $awayName,
                'awayShortName' => '',
                'homeScore' => $validScore ? $rawHomeScore : null,
                'awayScore' => $validScore ? $rawAwayScore : null,
                'isFinished' => $isFinished,
                'isLive' => $isLive,
                'statusText' => $statusText,
                'homeLogoUrl' => $homeLogo,
                'awayLogoUrl' => $awayLogo,
                'isWomen' => self::detectWomen($headText . ' ' . $homeName . ' ' . $awayName),
                'gameId' => null,
                'competitionId' => null,
                'homeCompetitorId' => null,
                'awayCompetitorId' => null,
                'startEpochMillis' => $startEpochMillis,
                'competitionName' => $headText,
            ];
        }

        return $results;
    }

    /**
     * Converte os jogos do FutebolNaTV (ex.: /jogos-ontem/) em eventos completos,
     * permitindo exibir a programação do dia anterior quando a fonte primária não mantém histórico.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function parseEventsForDate(string $html, string $targetDateIso): array
    {
        $tz = new \DateTimeZone('America/Sao_Paulo');
        $targetDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $targetDateIso, $tz);
        if ($targetDate === false) {
            $targetDate = new \DateTimeImmutable('today', $tz);
            $targetDateIso = $targetDate->format('Y-m-d');
        }

        $doc = HtmlDomHelper::loadHtml($html);
        $xpath = new \DOMXPath($doc);
        $articles = $xpath->query('//article[contains(concat(" ", normalize-space(@class), " "), " match ")]');
        if ($articles === false) {
            return [];
        }

        $events = [];
        foreach ($articles as $article) {
            if (!$article instanceof \DOMElement) {
                continue;
            }
            $statusAttr = strtolower(HtmlDomHelper::attr($article, 'data-status'));
            $isFinished = $statusAttr === 'final' || $statusAttr === 'finished';
            $isLive = $statusAttr === 'live';

            $teamEls = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " m-teams ")]//*[contains(concat(" ", normalize-space(@class), " "), " m-team ")]', $article);
            if ($teamEls === false || $teamEls->length < 2) {
                continue;
            }

            $homeEl = $teamEls->item(0);
            $awayEl = $teamEls->item(1);
            if (!$homeEl instanceof \DOMElement || !$awayEl instanceof \DOMElement) {
                continue;
            }

            $homeName = HtmlDomHelper::cleanText(HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-name ")]', $homeEl));
            $awayName = HtmlDomHelper::cleanText(HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-name ")]', $awayEl));
            if ($homeName === '' || $awayName === '') {
                continue;
            }

            $headComp = HtmlDomHelper::cleanText(HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-head ")]//p', $article));
            if ($headComp === '') {
                $headComp = HtmlDomHelper::cleanText(HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-head ")]//b', $article));
            }
            if ($headComp === '') {
                $headComp = HtmlDomHelper::cleanText(HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-head ")]', $article));
            }
            $competition = $headComp !== '' ? trim((string) preg_replace('/\s+/u', ' ', $headComp)) : 'Futebol';

            [$timeDisplay, $startMillis] = self::resolveEventTime($xpath, $article, $targetDate, $tz);
            $statusText = self::resolveStatusText($xpath, $article, $isFinished, $isLive);

            $homeImg = HtmlDomHelper::firstByXpath($xpath, './/img[contains(concat(" ", normalize-space(@class), " "), " m-crest ")]', $homeEl);
            $awayImg = HtmlDomHelper::firstByXpath($xpath, './/img[contains(concat(" ", normalize-space(@class), " "), " m-crest ")]', $awayEl);
            $homeLogo = $homeImg !== null ? (HtmlDomHelper::attr($homeImg, 'src') ?: null) : null;
            $awayLogo = $awayImg !== null ? (HtmlDomHelper::attr($awayImg, 'src') ?: null) : null;

            $rawHomeScore = HtmlDomHelper::cleanText(HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-score ")]', $homeEl));
            $rawAwayScore = HtmlDomHelper::cleanText(HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-score ")]', $awayEl));
            $validScore = ($isFinished || $isLive)
                && $rawHomeScore !== ''
                && $rawAwayScore !== ''
                && ctype_digit($rawHomeScore)
                && ctype_digit($rawAwayScore);

            $channels = self::parseChannels($xpath, $article);
            $linkEl = HtmlDomHelper::firstByXpath($xpath, './/a[contains(concat(" ", normalize-space(@class), " "), " m-link ")]', $article);
            $linkHref = $linkEl !== null ? HtmlDomHelper::attr($linkEl, 'href') : '';
            $detailsUrl = null;
            if (str_starts_with($linkHref, 'http')) {
                $detailsUrl = $linkHref;
            } elseif (str_starts_with($linkHref, '/')) {
                $detailsUrl = 'https://www.futebolnatv.com.br' . $linkHref;
            }

            $title = "{$homeName} x {$awayName}";
            $isWomen = self::detectWomen("{$competition} {$homeName} {$awayName}");
            $id = self::buildDeterministicId($targetDateIso, $timeDisplay, "{$competition}|{$title}");

            $events[] = [
                'id' => $id,
                'dateIso' => $targetDateIso,
                'startEpochMillis' => $startMillis,
                'timeDisplay' => $timeDisplay,
                'sport' => 'FUTEBOL',
                'competition' => $competition,
                'title' => $title,
                'homeTeam' => $homeName,
                'awayTeam' => $awayName,
                'channels' => $channels,
                'detailsUrl' => $detailsUrl,
                'source' => 'futebolnatv',
                'homeScore' => $validScore ? $rawHomeScore : null,
                'awayScore' => $validScore ? $rawAwayScore : null,
                'matchStatusText' => $statusText !== '' ? $statusText : null,
                'isFinishedConfirmed' => $isFinished,
                'isLiveConfirmed' => $isLive,
                'homeLogoUrl' => $homeLogo,
                'awayLogoUrl' => $awayLogo,
                'isWomen' => $isWomen,
            ];
        }

        $seen = [];
        $unique = [];
        foreach ($events as $ev) {
            if (!isset($seen[$ev['id']])) {
                $seen[$ev['id']] = true;
                $unique[] = $ev;
            }
        }
        usort($unique, static fn(array $a, array $b): int => $a['startEpochMillis'] <=> $b['startEpochMillis']);
        return $unique;
    }

    /** @return array<int, array{name:string,type:string,url:?string}> */
    private static function parseChannels(\DOMXPath $xpath, \DOMElement $article): array
    {
        $rawNames = [];
        $boldNodes = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " m-channels ")]//b', $article);
        if ($boldNodes !== false) {
            foreach ($boldNodes as $n) {
                $t = HtmlDomHelper::cleanText($n);
                if ($t !== '') {
                    $rawNames[] = $t;
                }
            }
        }
        if (count($rawNames) === 0) {
            $spanNodes = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " m-channels ")]//span', $article);
            if ($spanNodes !== false) {
                foreach ($spanNodes as $n) {
                    $t = HtmlDomHelper::cleanText($n);
                    if ($t !== '') {
                        $rawNames[] = $t;
                    }
                }
            }
        }

        $seen = [];
        $result = [];
        foreach ($rawNames as $raw) {
            $ch = ChannelClassifier::classify($raw);
            $k = TextUtil::lower($ch['name']) . '_' . $ch['type'];
            if (!isset($seen[$k])) {
                $seen[$k] = true;
                $result[] = $ch;
            }
        }
        return $result;
    }

    private static function resolveStatusText(\DOMXPath $xpath, \DOMElement $article, bool $isFinished, bool $isLive): string
    {
        $smallEl = HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-time ")]//small', $article);
        $smallText = HtmlDomHelper::cleanText($smallEl);
        if ($smallText !== '') {
            return $smallText;
        }

        $strongEl = HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-time ")]//strong', $article);
        $strongText = HtmlDomHelper::cleanText($strongEl);
        if ($strongText !== '' && preg_match('/^\d{1,2}[h:]\d{2}$/', $strongText) !== 1) {
            return $strongText;
        }

        return $isFinished ? 'FIM' : ($isLive ? 'VIVO' : '');
    }

    /** @return array{0:string,1:int} */
    private static function resolveEventTime(\DOMXPath $xpath, \DOMElement $article, \DateTimeImmutable $targetDate, \DateTimeZone $tz): array
    {
        $tsRaw = HtmlDomHelper::attr($article, 'data-ts');
        if ($tsRaw !== '' && ctype_digit($tsRaw)) {
            $tsSeconds = (int) $tsRaw;
            if ($tsSeconds > 0) {
                $dt = (new \DateTimeImmutable('@' . $tsSeconds))->setTimezone($tz);
                return [$dt->format('H:i'), $tsSeconds * 1000];
            }
        }

        $strongEl = HtmlDomHelper::firstByXpath($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " m-time ")]//strong', $article);
        $strongText = HtmlDomHelper::cleanText($strongEl);
        $hour = 12;
        $minute = 0;
        if (preg_match('/(\d{1,2})[h:](\d{2})/', $strongText, $m) === 1) {
            $hour = max(0, min(23, (int) $m[1]));
            $minute = max(0, min(59, (int) $m[2]));
        }
        $dt = $targetDate->setTime($hour, $minute, 0);
        return [$dt->format('H:i'), $dt->getTimestamp() * 1000];
    }

    private static function buildDeterministicId(string $dateIso, string $timeDisplay, string $rawTitle): string
    {
        $normalized = trim(TextUtil::stripDiacritics("fntv|{$dateIso}|{$timeDisplay}|" . TextUtil::lower($rawTitle)));
        return substr(hash('sha256', $normalized), 0, 24);
    }

    public static function detectWomen(string $text): bool
    {
        $lower = TextUtil::lower($text);
        return str_contains($lower, '(f)')
            || str_contains($lower, 'feminino')
            || str_contains($lower, 'feminina')
            || str_contains($lower, 'women')
            || preg_match('/\bfem\.?\b/i', $lower) === 1;
    }
}

final class Scores365Parser
{
    private const SPORT_MAP = [
        1 => 'FUTEBOL',
        2 => 'BASQUETE',
        3 => 'TENIS',
        4 => 'HOQUEI',
        6 => 'FUTEBOL_AMERICANO',
        8 => 'VOLEI',
    ];

    /** @return array<int, array<string, mixed>> */
    public static function parseAllScores(string $rawJson): array
    {
        $root = json_decode($rawJson, true);
        if (!is_array($root) || !isset($root['games']) || !is_array($root['games'])) {
            return [];
        }

        $results = [];
        foreach ($root['games'] as $game) {
            if (!is_array($game)) {
                continue;
            }
            $statusGroup = $game['statusGroup'] ?? null;
            if (!in_array($statusGroup, [2, 3, 4], true)) {
                continue;
            }

            $sportId = $game['sportId'] ?? null;
            if (!is_int($sportId) || !isset(self::SPORT_MAP[$sportId])) {
                continue;
            }
            $sport = self::SPORT_MAP[$sportId];

            $homeObj = $game['homeCompetitor'] ?? null;
            $awayObj = $game['awayCompetitor'] ?? null;
            if (!is_array($homeObj) || !is_array($awayObj)) {
                continue;
            }

            $homeName = trim((string) ($homeObj['name'] ?? ''));
            $awayName = trim((string) ($awayObj['name'] ?? ''));
            if ($homeName === '' || $awayName === '') {
                continue;
            }

            $hsFloat = is_numeric($homeObj['score'] ?? null) ? (float) $homeObj['score'] : -1.0;
            $asFloat = is_numeric($awayObj['score'] ?? null) ? (float) $awayObj['score'] : -1.0;
            $hasValidScores = ($statusGroup === 3 || $statusGroup === 4) && $hsFloat >= 0.0 && $asFloat >= 0.0;

            $shortStatus = trim((string) ($game['shortStatusText'] ?? ''));
            $fullStatus = trim((string) ($game['statusText'] ?? ''));
            $statusText = $shortStatus !== '' ? $shortStatus : ($fullStatus !== '' ? $fullStatus : ($statusGroup === 4 ? 'FIM' : ($statusGroup === 3 ? 'VIVO' : '')));

            $competitionName = trim((string) ($game['competitionDisplayName'] ?? ''));
            $startEpochMillis = null;
            $rawStartTime = trim((string) ($game['startTime'] ?? ''));
            if ($rawStartTime !== '') {
                try {
                    $startEpochMillis = (new \DateTimeImmutable($rawStartTime))->getTimestamp() * 1000;
                } catch (\Throwable) {
                    $startEpochMillis = null;
                }
            }

            $isWomen = ($homeObj['gender'] ?? null) === 2
                || ($awayObj['gender'] ?? null) === 2
                || FutebolNaTvParser::detectWomen($competitionName . ' ' . $homeName . ' ' . $awayName);

            $results[] = [
                'sport' => $sport,
                'homeName' => $homeName,
                'homeShortName' => trim((string) ($homeObj['shortName'] ?? '')),
                'awayName' => $awayName,
                'awayShortName' => trim((string) ($awayObj['shortName'] ?? '')),
                'homeScore' => $hasValidScores ? self::formatScore($hsFloat) : null,
                'awayScore' => $hasValidScores ? self::formatScore($asFloat) : null,
                'isFinished' => $statusGroup === 4,
                'isLive' => $statusGroup === 3,
                'statusText' => $statusText,
                'homeLogoUrl' => self::buildLogoUrl($homeObj),
                'awayLogoUrl' => self::buildLogoUrl($awayObj),
                'isWomen' => $isWomen,
                'gameId' => is_int($game['id'] ?? null) ? $game['id'] : null,
                'competitionId' => is_int($game['competitionId'] ?? null) ? $game['competitionId'] : null,
                'homeCompetitorId' => is_int($homeObj['id'] ?? null) ? $homeObj['id'] : null,
                'awayCompetitorId' => is_int($awayObj['id'] ?? null) ? $awayObj['id'] : null,
                'startEpochMillis' => $startEpochMillis,
                'competitionName' => $competitionName,
            ];
        }

        return $results;
    }

    /** @return array<int, array<string, mixed>> */
    public static function parseGameKeyEvents(string $rawJson, bool $swapped = false): array
    {
        $root = json_decode($rawJson, true);
        if (!is_array($root) || !isset($root['game']) || !is_array($root['game'])) {
            return [];
        }
        $game = $root['game'];
        $homeId = $game['homeCompetitor']['id'] ?? null;
        $awayId = $game['awayCompetitor']['id'] ?? null;

        $members = [];
        foreach (($game['members'] ?? []) as $item) {
            if (!is_array($item) || !is_int($item['id'] ?? null)) {
                continue;
            }
            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '') {
                $name = trim((string) ($item['shortName'] ?? ''));
            }
            if ($name !== '') {
                $members[$item['id']] = $name;
            }
        }

        $parsed = [];
        foreach (($game['events'] ?? []) as $ev) {
            if (!is_array($ev) || !isset($ev['eventType']) || !is_array($ev['eventType'])) {
                continue;
            }
            $et = $ev['eventType'];
            $typeId = $et['id'] ?? null;
            if (!is_int($typeId)) {
                continue;
            }
            $subTypeId = is_int($et['subTypeId'] ?? null) ? $et['subTypeId'] : -1;
            $typeName = strtolower((string) ($et['name'] ?? ''));
            $subTypeName = strtolower((string) ($et['subTypeName'] ?? ''));

            if ($typeId === 1) {
                if ($subTypeId === 2 || str_contains($subTypeName, 'own') || str_contains($subTypeName, 'contra')) {
                    $keyType = 'OWN_GOAL';
                } elseif ($subTypeId === 3 || str_contains($subTypeName, 'pen')) {
                    $keyType = 'PENALTY_GOAL';
                } else {
                    $keyType = 'GOAL';
                }
            } elseif ($typeId === 3 || $typeId === 4 || str_contains($typeName, 'vermelho') || str_contains($typeName, 'red')) {
                $keyType = 'RED_CARD';
            } else {
                continue;
            }

            $compId = $ev['competitorId'] ?? null;
            if ($homeId !== null && $compId === $homeId) {
                $isRawHome = true;
            } elseif ($awayId !== null && $compId === $awayId) {
                $isRawHome = false;
            } else {
                $isRawHome = true;
            }
            $isHomeTeam = $swapped ? !$isRawHome : $isRawHome;

            $playerId = $ev['playerId'] ?? null;
            $playerName = (is_int($playerId) && isset($members[$playerId])) ? $members[$playerId] : 'Jogador';

            $baseMin = (int) ($ev['gameTime'] ?? 0);
            $addedMin = (int) ($ev['addedTime'] ?? 0);
            $rawDisplay = trim((string) ($ev['gameTimeDisplay'] ?? ''));
            if ($addedMin > 0 && $baseMin > 0) {
                $minuteDisplay = "{$baseMin}+{$addedMin}'";
            } elseif ($rawDisplay !== '') {
                $minuteDisplay = $rawDisplay;
            } elseif ($baseMin > 0) {
                $minuteDisplay = "{$baseMin}'";
            } else {
                $minuteDisplay = '';
            }

            $parsed[] = [
                'minuteDisplay' => $minuteDisplay,
                'sortMinute' => $baseMin * 100 + $addedMin,
                'playerName' => $playerName,
                'type' => $keyType,
                'isHomeTeam' => $isHomeTeam,
            ];
        }

        usort($parsed, static fn(array $a, array $b): int => $a['sortMinute'] <=> $b['sortMinute']);
        return $parsed;
    }

    /** @return ?array<string, mixed> */
    public static function parseStandings(
        string $rawJson,
        ?int $homeCompetitorId,
        ?int $awayCompetitorId,
        ?string $homeTeamName,
        ?string $awayTeamName
    ): ?array {
        $root = json_decode($rawJson, true);
        if (!is_array($root) || empty($root['standings']) || !is_array($root['standings'][0] ?? null)) {
            return null;
        }
        $first = $root['standings'][0];
        $allRows = $first['rows'] ?? null;
        if (!is_array($allRows) || count($allRows) === 0) {
            return null;
        }

        $compName = trim((string) ($first['displayName'] ?? ''));
        $groupNamesByNum = [];
        foreach (($first['groups'] ?? []) as $g) {
            if (is_array($g) && is_int($g['num'] ?? null)) {
                $gn = trim((string) ($g['name'] ?? ''));
                if ($gn !== '') {
                    $groupNamesByNum[$g['num']] = $gn;
                }
            }
        }

        $rowObjects = array_values(array_filter($allRows, 'is_array'));
        $matchesTeam = static function (array $rowObj) use ($homeCompetitorId, $awayCompetitorId, $homeTeamName, $awayTeamName): bool {
            $comp = $rowObj['competitor'] ?? null;
            if (!is_array($comp)) {
                return false;
            }
            $cid = $comp['id'] ?? null;
            $cname = trim((string) ($comp['name'] ?? ''));
            if ($cid !== null && ($cid === $homeCompetitorId || $cid === $awayCompetitorId)) {
                return true;
            }
            if ($homeTeamName !== null && $homeTeamName !== '' && ScoreMatcher::teamSimilarity($cname, $homeTeamName) >= 0.80) {
                return true;
            }
            if ($awayTeamName !== null && $awayTeamName !== '' && ScoreMatcher::teamSimilarity($cname, $awayTeamName) >= 0.80) {
                return true;
            }
            return false;
        };

        $distinctGroups = [];
        foreach ($rowObjects as $r) {
            if (is_int($r['groupNum'] ?? null)) {
                $distinctGroups[$r['groupNum']] = true;
            }
        }

        $selectedGroupName = null;
        $filteredRows = $rowObjects;
        if (count($distinctGroups) > 1) {
            $targetGroup = null;
            foreach ($rowObjects as $r) {
                if ($matchesTeam($r) && is_int($r['groupNum'] ?? null)) {
                    $targetGroup = $r['groupNum'];
                    break;
                }
            }
            if ($targetGroup !== null) {
                $selectedGroupName = $groupNamesByNum[$targetGroup] ?? null;
                $filteredRows = array_values(array_filter($rowObjects, static fn(array $r): bool => ($r['groupNum'] ?? null) === $targetGroup));
            }
        }

        $parsedRows = [];
        foreach ($filteredRows as $rowObj) {
            $comp = $rowObj['competitor'] ?? null;
            if (!is_array($comp)) {
                continue;
            }
            $compId = $comp['id'] ?? null;
            $name = trim((string) ($comp['name'] ?? ''));
            if (!is_int($compId) || $name === '') {
                continue;
            }
            $parsedRows[] = [
                'position' => (int) ($rowObj['position'] ?? 0),
                'competitorId' => $compId,
                'teamName' => $name,
                'played' => (int) ($rowObj['gamePlayed'] ?? 0),
                'won' => (int) ($rowObj['gamesWon'] ?? 0),
                'drawn' => (int) ($rowObj['gamesEven'] ?? 0),
                'lost' => (int) ($rowObj['gamesLost'] ?? 0),
                'goalDiff' => (int) ((float) ($rowObj['ratio'] ?? 0)),
                'points' => (int) ((float) ($rowObj['points'] ?? 0)),
                'isHighlighted' => $matchesTeam($rowObj),
            ];
        }

        if (count($parsedRows) === 0) {
            return null;
        }
        usort($parsedRows, static fn(array $a, array $b): int => $a['position'] <=> $b['position']);

        return [
            'competitionName' => $compName,
            'groupName' => $selectedGroupName,
            'rows' => $parsedRows,
        ];
    }

    /** @param array<string, mixed> $compObj */
    private static function buildLogoUrl(array $compObj): ?string
    {
        $id = $compObj['id'] ?? null;
        if (!is_int($id)) {
            return null;
        }
        $version = is_int($compObj['imageVersion'] ?? null) ? $compObj['imageVersion'] : 1;
        return "https://imagecache.365scores.com/image/upload/f_png,w_48,h_48,c_limit,q_auto:eco,dpr_2,d_Competitors:default1.png/v{$version}/Competitors/{$id}";
    }

    private static function formatScore(float $val): string
    {
        $intVal = (int) $val;
        return ($val === (float) $intVal) ? (string) $intVal : (string) $val;
    }
}

final class BlueskyAgendaParser
{
    /** @return array<int, array<string, mixed>> */
    public static function parseAuthorFeed(string $rawJson): array
    {
        $root = json_decode($rawJson, true);
        if (!is_array($root) || !isset($root['feed']) || !is_array($root['feed'])) {
            return [];
        }

        $posts = [];
        foreach ($root['feed'] as $item) {
            if (!is_array($item) || !is_array($item['post'] ?? null)) {
                continue;
            }
            $postObj = $item['post'];
            $uri = (string) ($postObj['uri'] ?? '');
            if ($uri === '') {
                continue;
            }
            $authorHandle = (string) ($postObj['author']['handle'] ?? 'esportesnatv.bsky.social');
            $record = $postObj['record'] ?? null;
            if (!is_array($record)) {
                continue;
            }
            $text = trim((string) ($record['text'] ?? ''));
            $createdAt = (string) ($record['createdAt'] ?? '');
            $parts = explode('/', $uri);
            $rkey = end($parts) ?: '';
            $postUrl = "https://bsky.app/profile/{$authorHandle}/post/{$rkey}";
            $images = self::extractImages($postObj['embed'] ?? null);

            if ($text === '' && count($images) === 0) {
                continue;
            }

            $posts[] = [
                'id' => $uri,
                'text' => $text,
                'createdAtIso' => $createdAt,
                'postUrl' => $postUrl,
                'images' => $images,
            ];
        }

        return $posts;
    }

    /**
     * @param mixed $embedObj
     * @return array<int, array{thumbUrl:string,fullsizeUrl:string,alt:string}>
     */
    private static function extractImages(mixed $embedObj): array
    {
        if (!is_array($embedObj)) {
            return [];
        }
        $imagesArr = $embedObj['images'] ?? ($embedObj['media']['images'] ?? null);
        if (!is_array($imagesArr)) {
            return [];
        }
        $out = [];
        foreach ($imagesArr as $img) {
            if (!is_array($img)) {
                continue;
            }
            $fullsize = (string) ($img['fullsize'] ?? '');
            if ($fullsize === '') {
                continue;
            }
            $thumb = (string) ($img['thumb'] ?? $fullsize);
            $alt = (string) ($img['alt'] ?? '');
            $out[] = ['thumbUrl' => $thumb, 'fullsizeUrl' => $fullsize, 'alt' => $alt];
        }
        return $out;
    }
}
