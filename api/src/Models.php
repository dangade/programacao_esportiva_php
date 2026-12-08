<?php
declare(strict_types=1);

/**
 * Domain models, sport categories, channel classifier, national team flags,
 * and Brazilian/NBA/NHL club logo catalogs for Esportes na TV (PHP / Hostinger).
 */

namespace EsportesNaTv;

final class TextUtil
{
    private const ACCENT_MAP = [
        'À'=>'A','Á'=>'A','Â'=>'A','Ã'=>'A','Ä'=>'A','Å'=>'A',
        'à'=>'a','á'=>'a','â'=>'a','ã'=>'a','ä'=>'a','å'=>'a',
        'Ç'=>'C','ç'=>'c',
        'È'=>'E','É'=>'E','Ê'=>'E','Ë'=>'E',
        'è'=>'e','é'=>'e','ê'=>'e','ë'=>'e',
        'Ì'=>'I','Í'=>'I','Î'=>'I','Ï'=>'I',
        'ì'=>'i','í'=>'i','î'=>'i','ï'=>'i',
        'Ñ'=>'N','ñ'=>'n',
        'Ò'=>'O','Ó'=>'O','Ô'=>'O','Õ'=>'O','Ö'=>'O','Ø'=>'O',
        'ò'=>'o','ó'=>'o','ô'=>'o','õ'=>'o','ö'=>'o','ø'=>'o',
        'Ù'=>'U','Ú'=>'U','Û'=>'U','Ü'=>'U',
        'ù'=>'u','ú'=>'u','û'=>'u','ü'=>'u',
        'Ý'=>'Y','ý'=>'y','ÿ'=>'y',
        'Š'=>'S','š'=>'s','Ž'=>'Z','ž'=>'z','Č'=>'C','č'=>'c',
        'Ć'=>'C','ć'=>'c','Đ'=>'D','đ'=>'d','Ł'=>'L','ł'=>'l',
        'Ń'=>'N','ń'=>'n','Ś'=>'S','ś'=>'s','Ź'=>'Z','ź'=>'z','Ż'=>'Z','ż'=>'z',
        'Ř'=>'R','ř'=>'r','Ě'=>'E','ě'=>'e','Ů'=>'U','ů'=>'u','Ť'=>'T','ť'=>'t','Ď'=>'D','ď'=>'d',
        'Ă'=>'A','ă'=>'a','Ş'=>'S','ş'=>'s','Ţ'=>'T','ţ'=>'t','Ğ'=>'G','ğ'=>'g','İ'=>'I','ı'=>'i',
    ];

    public static function lower(string $text): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    }

    public static function stripDiacritics(string $text): string
    {
        if (class_exists(\Normalizer::class)) {
            $nfd = \Normalizer::normalize($text, \Normalizer::FORM_D);
            if (is_string($nfd)) {
                $stripped = preg_replace('/\p{Mn}+/u', '', $nfd);
                if (is_string($stripped)) {
                    return $stripped;
                }
            }
        }
        return strtr($text, self::ACCENT_MAP);
    }

    public static function normalize(string $text): string
    {
        $clean = self::stripDiacritics(self::lower($text));
        return trim((string) preg_replace('/\s+/u', ' ', $clean));
    }
}

final class SportCategory
{
    public const CATEGORIES = [
        'FUTEBOL'           => ['key' => 'FUTEBOL', 'displayName' => 'Futebol', 'emoji' => '⚽', 'accentColor' => '#00C164', 'duration' => 120, 'ordinal' => 0],
        'VOLEI'             => ['key' => 'VOLEI', 'displayName' => 'Vôlei', 'emoji' => '🏐', 'accentColor' => '#FACC15', 'duration' => 120, 'ordinal' => 1],
        'BASQUETE'          => ['key' => 'BASQUETE', 'displayName' => 'Basquete', 'emoji' => '🏀', 'accentColor' => '#F97316', 'duration' => 135, 'ordinal' => 2],
        'MOTOR'             => ['key' => 'MOTOR', 'displayName' => 'Motor', 'emoji' => '🏎️', 'accentColor' => '#EF4444', 'duration' => 120, 'ordinal' => 3],
        'FUTSAL'            => ['key' => 'FUTSAL', 'displayName' => 'Futsal', 'emoji' => '🥅', 'accentColor' => '#22C55E', 'duration' => 90, 'ordinal' => 4],
        'VOLEI_DE_PRAIA'    => ['key' => 'VOLEI_DE_PRAIA', 'displayName' => 'Vôlei de Praia', 'emoji' => '🏖️', 'accentColor' => '#EAB308', 'duration' => 75, 'ordinal' => 5],
        'FUTEVOLEI'         => ['key' => 'FUTEVOLEI', 'displayName' => 'Futevôlei', 'emoji' => '🌴', 'accentColor' => '#14B8A6', 'duration' => 75, 'ordinal' => 6],
        'LUTAS'             => ['key' => 'LUTAS', 'displayName' => 'Lutas', 'emoji' => '🥊', 'accentColor' => '#E11D48', 'duration' => 180, 'ordinal' => 7],
        'TENIS'             => ['key' => 'TENIS', 'displayName' => 'Tênis', 'emoji' => '🎾', 'accentColor' => '#A3E635', 'duration' => 150, 'ordinal' => 8],
        'FUTEBOL_AMERICANO' => ['key' => 'FUTEBOL_AMERICANO', 'displayName' => 'Futebol Americano', 'emoji' => '🏈', 'accentColor' => '#D97706', 'duration' => 200, 'ordinal' => 9],
        'HOQUEI'            => ['key' => 'HOQUEI', 'displayName' => 'Hóquei', 'emoji' => '🏒', 'accentColor' => '#38BDF8', 'duration' => 150, 'ordinal' => 10],
        'NATACAO'           => ['key' => 'NATACAO', 'displayName' => 'Natação', 'emoji' => '🏊', 'accentColor' => '#06B6D4', 'duration' => 90, 'ordinal' => 11],
        'TENIS_DE_MESA'     => ['key' => 'TENIS_DE_MESA', 'displayName' => 'Tênis de Mesa', 'emoji' => '🏓', 'accentColor' => '#3B82F6', 'duration' => 90, 'ordinal' => 12],
        'SKATE'             => ['key' => 'SKATE', 'displayName' => 'Skate', 'emoji' => '🛹', 'accentColor' => '#A855F7', 'duration' => 120, 'ordinal' => 13],
        'GOLFE'             => ['key' => 'GOLFE', 'displayName' => 'Golfe', 'emoji' => '⛳', 'accentColor' => '#10B981', 'duration' => 240, 'ordinal' => 14],
        'OUTROS'            => ['key' => 'OUTROS', 'displayName' => 'Outros Esportes', 'emoji' => '🏅', 'accentColor' => '#8B5CF6', 'duration' => 120, 'ordinal' => 15],
    ];

    public static function fromRaw(string $modality, string $eventTitle = ''): string
    {
        $normTitle = TextUtil::normalize($eventTitle);
        if (
            str_contains($normTitle, 'formula 1')
            || str_contains($normTitle, 'formula 2')
            || str_contains($normTitle, 'formula 3')
            || preg_match('/\bf1\b/', $normTitle) === 1
        ) {
            return 'MOTOR';
        }

        $map = [
            'futebol' => 'FUTEBOL',
            'volei' => 'VOLEI',
            'voleibol' => 'VOLEI',
            'basquete' => 'BASQUETE',
            'basquetebol' => 'BASQUETE',
            'formula 1' => 'MOTOR',
            'f1' => 'MOTOR',
            'motor' => 'MOTOR',
            'automobilismo' => 'MOTOR',
            'motovelocidade' => 'MOTOR',
            'futsal' => 'FUTSAL',
            'volei de praia' => 'VOLEI_DE_PRAIA',
            'futevolei' => 'FUTEVOLEI',
            'lutas' => 'LUTAS',
            'mma' => 'LUTAS',
            'ufc' => 'LUTAS',
            'boxe' => 'LUTAS',
            'judo' => 'LUTAS',
            'tenis' => 'TENIS',
            'futebol americano' => 'FUTEBOL_AMERICANO',
            'hoquei' => 'HOQUEI',
            'natacao' => 'NATACAO',
            'tenis de mesa' => 'TENIS_DE_MESA',
            'skate' => 'SKATE',
            'golfe' => 'GOLFE',
        ];
        return $map[TextUtil::normalize($modality)] ?? 'OUTROS';
    }

    public static function ordinal(string $key): int
    {
        return self::CATEGORIES[$key]['ordinal'] ?? 15;
    }

    public static function displayName(string $key): string
    {
        return self::CATEGORIES[$key]['displayName'] ?? 'Outros Esportes';
    }
}

final class ChannelClassifier
{
    private const CANONICAL_NAMES = [
        'sportv' => 'SporTV',
        'sportv 1' => 'SporTV',
        'sportv1' => 'SporTV',
        'sportv2' => 'SporTV 2',
        'sportv 2' => 'SporTV 2',
        'sportv3' => 'SporTV 3',
        'sportv 3' => 'SporTV 3',
        'sportv4' => 'SporTV 4',
        'sportv 4' => 'SporTV 4',
        'espn' => 'ESPN',
        'espn2' => 'ESPN 2',
        'espn 2' => 'ESPN 2',
        'espn3' => 'ESPN 3',
        'espn 3' => 'ESPN 3',
        'espn4' => 'ESPN 4',
        'espn 4' => 'ESPN 4',
        'espn5' => 'ESPN 5',
        'espn 5' => 'ESPN 5',
        'bandsports' => 'BandSports',
        'band sports' => 'BandSports',
        'cazetv' => 'CazéTV',
        'caze tv' => 'CazéTV',
        'ge tv' => 'Ge TV',
        'getv' => 'Ge TV',
        'globo' => 'Globo',
        'tv globo' => 'Globo',
        'band' => 'Band',
        'sbt' => 'SBT',
        'record' => 'Record',
        'premiere' => 'Premiere',
        'premiere fc' => 'Premiere',
        'combate' => 'Combate',
        'xsports' => 'XSports',
        'sportynet' => 'SportyNet',
        'tnt' => 'TNT',
        'space' => 'Space',
        'nosso futebol' => 'Nosso Futebol',
        'tv cultura' => 'TV Cultura',
        'tv brasil' => 'TV Brasil',
        'redetv' => 'RedeTV!',
        'redetv!' => 'RedeTV!',
        'canal goat' => 'Canal GOAT',
        'prime video' => 'Prime Video',
        'amazon prime' => 'Prime Video',
        'paramount+' => 'Paramount+',
        'globoplay' => 'Globoplay',
        'max' => 'Max',
        'hbo max' => 'Max',
        'onefootball' => 'Onefootball',
        'disney+' => 'Disney+',
        'disney plus' => 'Disney+',
        'disney+ padrao' => 'Disney+',
        'disney+ premium' => 'Disney+ Premium',
        'disney plus premium' => 'Disney+ Premium',
    ];

    private const TV_ABERTA_EXACT = [
        'globo', 'tv globo', 'band', 'sbt', 'record', 'redetv', 'redetv!',
        'tv cultura', 'cultura', 'tv brasil', 'xsports', 'gazeta', 'tv gazeta',
        'tve', 'tv aparecida', 'record news', 'bandeirantes',
    ];

    private const TV_FECHADA_KEYWORDS = [
        'sportv', 'espn', 'bandsports', 'band sports', 'premiere', 'combate',
        'tnt', 'space', 'sportynet', 'nosso futebol', 'fox sports', 'eurosport',
        'nba tv', 'nfl network', 'canal brasil', 'off', 'cnn brasil',
    ];

    private const YOUTUBE_BR_CHANNELS = [
        'cazetv', 'caze tv', 'canal goat', 'goat', 'ge tv', 'getv', 'ge',
        'nbb', 'basquetetv', 'basquete tv', 'volei brasil', 'nsports', 'n sports',
        'lnf tv', 'lff tv', 'cariocao tv', 'metropoles esportes', 'desimpedidos',
        'paulistao', 'moto1000gpoficial', 'tv sfb', 'canal do benja',
        'jovem pan esportes', 'tv fpf', 'fcf tv', 'cbv', 'cbb', 'fba',
        'german football', 'twitch do gaules', 'tv brasilia', 'tv bahia',
        'sportynet (youtube)', 'esporte na band', 'youtube',
    ];

    private const STREAMING_KEYWORDS = [
        'disney+', 'disney', 'globoplay', 'prime video', 'amazon prime',
        'paramount+', 'paramount', 'max', 'hbo max', 'apple tv', 'dazn',
        'onefootball', 'fifa+', 'ufc fight pass', 'nba league pass',
        'f1 tv', 'f1tv', 'star+', 'crunchyroll', 'zapping', 'claro tv+',
    ];

    public static function canonicalizeName(string $rawName): string
    {
        $trimmed = trim($rawName);
        if ($trimmed === '') {
            $trimmed = 'Canal não informado';
        }
        $norm = TextUtil::normalize($trimmed);
        return self::CANONICAL_NAMES[$norm] ?? $trimmed;
    }

    /** @return array{name:string,type:string,url:?string} */
    public static function classify(string $rawName, ?string $url = null): array
    {
        $cleanName = self::canonicalizeName($rawName);
        $norm = TextUtil::normalize($cleanName);
        $normUrl = $url !== null ? strtolower(trim($url)) : null;

        if (($normUrl !== null && (str_contains($normUrl, 'youtube.com') || str_contains($normUrl, 'youtu.be'))) || str_contains($norm, 'youtube')) {
            return ['name' => $cleanName, 'type' => 'YOUTUBE', 'url' => $url];
        }

        foreach (self::YOUTUBE_BR_CHANNELS as $ch) {
            if ($ch === $norm || str_starts_with($norm, $ch . ' ')) {
                return ['name' => $cleanName, 'type' => 'YOUTUBE', 'url' => $url];
            }
        }

        foreach (self::TV_ABERTA_EXACT as $ch) {
            if ($ch === $norm || str_starts_with($norm, $ch . ' ')) {
                return ['name' => $cleanName, 'type' => 'TV_ABERTA', 'url' => $url];
            }
        }

        foreach (self::STREAMING_KEYWORDS as $kw) {
            if (str_contains($norm, $kw)) {
                return ['name' => $cleanName, 'type' => 'STREAMING', 'url' => $url];
            }
        }

        foreach (self::TV_FECHADA_KEYWORDS as $kw) {
            if (str_contains($norm, $kw)) {
                return ['name' => $cleanName, 'type' => 'TV_FECHADA', 'url' => $url];
            }
        }

        if (str_ends_with($norm, ' tv') || str_starts_with($norm, 'tv ')) {
            return ['name' => $cleanName, 'type' => 'YOUTUBE', 'url' => $url];
        }

        return ['name' => $cleanName, 'type' => 'STREAMING', 'url' => $url];
    }

    /**
     * @param array<int, array{0:string,1:string}> $linkedAnchors
     * @return array<int, array{name:string,type:string,url:?string}>
     */
    public static function splitAndClassify(string $rawText, array $linkedAnchors = []): array
    {
        $anchorMap = [];
        foreach ($linkedAnchors as $pair) {
            $anchorMap[TextUtil::normalize($pair[0])] = $pair[1];
        }

        $text = (string) preg_replace('/\s*,\s*/u', '|', $rawText);
        $text = (string) preg_replace('/\s+e\s+(?=[A-ZÁÉÍÓÚÂÊÔÃÕÇ0-9a-z])/u', '|', $text);
        $parts = array_filter(
            array_map(static fn(string $p): string => rtrim(trim($p), '.;'), explode('|', $text)),
            static fn(string $p): bool => $p !== ''
        );

        $seen = [];
        $result = [];
        foreach ($parts as $part) {
            $matchedUrl = $anchorMap[TextUtil::normalize($part)] ?? null;
            $ch = self::classify($part, $matchedUrl);
            $dedupKey = TextUtil::normalize($ch['name']) . '_' . $ch['type'];
            if (!isset($seen[$dedupKey])) {
                $seen[$dedupKey] = true;
                $result[] = $ch;
            }
        }
        return $result;
    }
}

final class NationalTeamFlags
{
    private const FLAGS = [
        'brasil' => '🇧🇷', 'brazil' => '🇧🇷',
        'argentina' => '🇦🇷', 'uruguai' => '🇺🇾', 'uruguay' => '🇺🇾',
        'paraguai' => '🇵🇾', 'paraguay' => '🇵🇾', 'colombia' => '🇨🇴',
        'chile' => '🇨🇱', 'peru' => '🇵🇪', 'equador' => '🇪🇨', 'ecuador' => '🇪🇨',
        'venezuela' => '🇻🇪', 'bolivia' => '🇧🇴', 'japao' => '🇯🇵', 'japan' => '🇯🇵',
        'alemanha' => '🇩🇪', 'germany' => '🇩🇪', 'espanha' => '🇪🇸', 'spain' => '🇪🇸',
        'franca' => '🇫🇷', 'france' => '🇫🇷', 'italia' => '🇮🇹', 'italy' => '🇮🇹',
        'portugal' => '🇵🇹', 'inglaterra' => '🏴󠁧󠁢󠁥󠁮󠁧󠁿', 'england' => '🏴󠁧󠁢󠁥󠁮󠁧󠁿',
        'escocia' => '🏴󠁧󠁢󠁳󠁣󠁴󠁿', 'scotland' => '🏴󠁧󠁢󠁳󠁣󠁴󠁿',
        'pais de gales' => '🏴󠁧󠁢󠁷󠁬󠁳󠁿', 'gales' => '🏴󠁧󠁢󠁷󠁬󠁳󠁿', 'wales' => '🏴󠁧󠁢󠁷󠁬󠁳󠁿',
        'irlanda' => '🇮🇪', 'ireland' => '🇮🇪', 'irlanda do norte' => '🇬🇧',
        'holanda' => '🇳🇱', 'paises baixos' => '🇳🇱', 'netherlands' => '🇳🇱',
        'belgica' => '🇧🇪', 'belgium' => '🇧🇪', 'suica' => '🇨🇭', 'switzerland' => '🇨🇭',
        'austria' => '🇦🇹', 'croacia' => '🇭🇷', 'croatia' => '🇭🇷',
        'servia' => '🇷🇸', 'serbia' => '🇷🇸', 'polonia' => '🇵🇱', 'poland' => '🇵🇱',
        'dinamarca' => '🇩🇰', 'denmark' => '🇩🇰', 'suecia' => '🇸🇪', 'sweden' => '🇸🇪',
        'noruega' => '🇳🇴', 'norway' => '🇳🇴', 'finlandia' => '🇫🇮', 'finland' => '🇫🇮',
        'ucrania' => '🇺🇦', 'ukraine' => '🇺🇦', 'russia' => '🇷🇺',
        'turquia' => '🇹🇷', 'turkey' => '🇹🇷', 'grecia' => '🇬🇷', 'greece' => '🇬🇷',
        'republica tcheca' => '🇨🇿', 'tchequia' => '🇨🇿', 'hungria' => '🇭🇺', 'hungary' => '🇭🇺',
        'romenia' => '🇷🇴', 'romania' => '🇷🇴', 'bulgaria' => '🇧🇬',
        'montenegro' => '🇲🇪', 'moldavia' => '🇲🇩', 'moldova' => '🇲🇩',
        'azerbaijao' => '🇦🇿', 'azerbaijan' => '🇦🇿',
        'estados unidos' => '🇺🇸', 'eua' => '🇺🇸', 'usa' => '🇺🇸',
        'mexico' => '🇲🇽', 'canada' => '🇨🇦', 'jamaica' => '🇯🇲',
        'costa rica' => '🇨🇷', 'panama' => '🇵🇦', 'honduras' => '🇭🇳', 'cuba' => '🇨🇺',
        'coreia do sul' => '🇰🇷', 'south korea' => '🇰🇷', 'china' => '🇨🇳',
        'australia' => '🇦🇺', 'nova zelandia' => '🇳🇿',
        'arabia saudita' => '🇸🇦', 'saudi arabia' => '🇸🇦',
        'catar' => '🇶🇦', 'qatar' => '🇶🇦', 'ira' => '🇮🇷', 'iran' => '🇮🇷',
        'singapura' => '🇸🇬', 'singapore' => '🇸🇬', 'bangladesh' => '🇧🇩',
        'marrocos' => '🇲🇦', 'morocco' => '🇲🇦', 'nigeria' => '🇳🇬', 'senegal' => '🇸🇳',
        'egito' => '🇪🇬', 'egypt' => '🇪🇬', 'camaroes' => '🇨🇲', 'cameroon' => '🇨🇲',
        'gana' => '🇬🇭', 'ghana' => '🇬🇭', 'zambia' => '🇿🇲',
        'africa do sul' => '🇿🇦', 'south africa' => '🇿🇦',
        'costa do marfim' => '🇨🇮', 'tunisia' => '🇹🇳', 'argelia' => '🇩🇿', 'algeria' => '🇩🇿',
    ];

    public static function flagFor(string $teamName): ?string
    {
        $norm = trim(TextUtil::stripDiacritics(TextUtil::lower($teamName)));
        for ($i = 0; $i < 2; $i++) {
            $norm = trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $norm));
            $norm = trim((string) preg_replace('/\s*(?:\([fm]\)|\b(?:fem\.?|masc\.?|sub-?\d+|u-?\d+|s\d+|f|m)\b)\s*$/i', '', $norm));
        }
        return self::FLAGS[$norm] ?? null;
    }
}
