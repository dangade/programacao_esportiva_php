<?php
declare(strict_types=1);

/**
 * Offline fallback schedule seed matching SampleScheduleSeed.kt.
 */

namespace EsportesNaTv;

final class SampleScheduleSeed
{
    /** @return array<int, array<string, mixed>> */
    public static function forDate(string $dateIso): array
    {
        $tz = new \DateTimeZone('America/Sao_Paulo');
        $dateObj = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateIso, $tz);
        if ($dateObj === false) {
            $dateObj = new \DateTimeImmutable('today', $tz);
            $dateIso = $dateObj->format('Y-m-d');
        }

        $mk = static function (
            string $suffix,
            int $h,
            int $m,
            string $sport,
            string $comp,
            string $title,
            array $channels,
            ?string $home = null,
            ?string $away = null,
            ?string $hScore = null,
            ?string $aScore = null,
            ?string $status = null,
            bool $finished = false,
            bool $women = false
        ) use ($dateObj, $dateIso): array {
            return [
                'id' => "seed_{$dateIso}_{$suffix}",
                'dateIso' => $dateIso,
                'startEpochMillis' => $dateObj->setTime($h, $m, 0)->getTimestamp() * 1000,
                'timeDisplay' => sprintf('%02d:%02d', $h, $m),
                'sport' => $sport,
                'competition' => $comp,
                'title' => $title,
                'homeTeam' => $home,
                'awayTeam' => $away,
                'channels' => $channels,
                'detailsUrl' => null,
                'source' => 'offline_seed',
                'homeScore' => $hScore,
                'awayScore' => $aScore,
                'matchStatusText' => $status,
                'isFinishedConfirmed' => $finished,
                'isLiveConfirmed' => false,
                'homeLogoUrl' => null,
                'awayLogoUrl' => null,
                'isWomen' => $women,
            ];
        };

        $ch = static fn(string $name, string $type, ?string $url = null): array => [
            'name' => $name, 'type' => $type, 'url' => $url,
        ];

        return [
            $mk('f1_tl', 7, 30, 'MOTOR', 'Fórmula 1', 'GP de Abu Dhabi — Treino Livre 3', [$ch('SporTV 3', 'TV_FECHADA')]),
            $mk('f2', 9, 15, 'MOTOR', 'Fórmula 2', 'GP de Abu Dhabi — Corrida Sprint', [$ch('SporTV 3', 'TV_FECHADA')]),
            $mk('fut0', 9, 30, 'FUTEBOL', 'Premier League', 'Chelsea x Liverpool', [$ch('ESPN', 'TV_FECHADA')], 'Chelsea', 'Liverpool', '3', '0', 'FIM', true),
            $mk('f1', 11, 0, 'MOTOR', 'Fórmula 1', 'GP de Abu Dhabi — Classificação', [$ch('SporTV 3', 'TV_FECHADA')]),
            $mk('fut1', 16, 0, 'FUTEBOL', 'Brasileirão Série A', 'Flamengo x Palmeiras', [$ch('Globo', 'TV_ABERTA'), $ch('Premiere', 'TV_FECHADA')], 'Flamengo', 'Palmeiras'),
            $mk('fut2', 17, 0, 'FUTEBOL', 'LaLiga', 'Barcelona x Real Madrid', [$ch('ESPN', 'TV_FECHADA'), $ch('CazéTV', 'YOUTUBE', 'https://www.youtube.com/@CazeTV')], 'Barcelona', 'Real Madrid'),
            $mk('volei1', 18, 30, 'VOLEI', 'Superliga Feminina', 'Praia Clube x Minas', [$ch('SporTV 2', 'TV_FECHADA'), $ch('Ge TV', 'YOUTUBE', 'https://www.youtube.com/@ge')], 'Praia Clube', 'Minas', null, null, null, false, true),
            $mk('basq1', 19, 30, 'BASQUETE', 'NBB', 'Franca x Flamengo', [$ch('TV Cultura', 'TV_ABERTA'), $ch('NBB', 'YOUTUBE', 'https://www.youtube.com/@NBBOficial')], 'Franca', 'Flamengo'),
            $mk('tenis1', 20, 0, 'TENIS', 'ATP Tour', 'João Fonseca x Carlos Alcaraz', [$ch('ESPN 3', 'TV_FECHADA')], 'João Fonseca', 'Carlos Alcaraz'),
            $mk('lutas1', 22, 0, 'LUTAS', 'UFC Fight Night', 'Card Principal', [$ch('Combate', 'TV_FECHADA')]),
        ];
    }
}
