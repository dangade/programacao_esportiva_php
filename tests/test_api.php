<?php
declare(strict_types=1);

/**
 * Self-contained PHP unit tests for Esportes na TV (Hostinger PHP backend).
 * Run with: php tests/test_api.php
 */

require_once __DIR__ . '/../api/src/Models.php';
require_once __DIR__ . '/../api/src/Matcher.php';
require_once __DIR__ . '/../api/src/Parsers.php';
require_once __DIR__ . '/../api/src/Seed.php';
require_once __DIR__ . '/../api/src/HttpClient.php';
require_once __DIR__ . '/../api/src/Sources.php';
require_once __DIR__ . '/../api/src/Repository.php';

use EsportesNaTv\BlueskyAgendaParser;
use EsportesNaTv\ChannelClassifier;
use EsportesNaTv\FootballLogosSource;
use EsportesNaTv\FutebolNaTvParser;
use EsportesNaTv\MeuGuiaParser;
use EsportesNaTv\NationalTeamFlags;
use EsportesNaTv\OndeAssistirParser;
use EsportesNaTv\SampleScheduleSeed;
use EsportesNaTv\ScheduleRepository;
use EsportesNaTv\ScoreMatcher;
use EsportesNaTv\Scores365Parser;
use EsportesNaTv\SportCategory;

$passed = 0;
$failed = 0;

function assertEq(mixed $expected, mixed $actual, string $label): void
{
    global $passed, $failed;
    if ($expected === $actual) {
        $passed++;
    } else {
        $failed++;
        fwrite(STDERR, "[FAIL] {$label}: expected " . json_encode($expected) . ", got " . json_encode($actual) . "\n");
    }
}

// 1. ChannelClassifier
$ch1 = ChannelClassifier::classify('TV Globo');
assertEq('Globo', $ch1['name'], 'Globo canonical');
assertEq('TV_ABERTA', $ch1['type'], 'Globo type');

$ch2 = ChannelClassifier::classify('sportv3');
assertEq('SporTV 3', $ch2['name'], 'SporTV 3 canonical');
assertEq('TV_FECHADA', $ch2['type'], 'SporTV 3 type');

$ch3 = ChannelClassifier::classify('Caze TV', 'https://www.youtube.com/@CazeTV');
assertEq('CazéTV', $ch3['name'], 'CazéTV canonical');
assertEq('YOUTUBE', $ch3['type'], 'CazéTV type');

$disneyStd = ChannelClassifier::classify('Disney+');
$disneyPrem = ChannelClassifier::classify('Disney+ Premium');
assertEq('Disney+', $disneyStd['name'], 'Disney+ standard');
assertEq('Disney+ Premium', $disneyPrem['name'], 'Disney+ Premium');

$split = ChannelClassifier::splitAndClassify('Globo, sportv2 e CazéTV');
assertEq(['Globo', 'SporTV 2', 'CazéTV'], array_column($split, 'name'), 'splitAndClassify names');

// 2. OndeAssistirParser
$oaHtml = <<<'HTML'
<html><body>
  <section data-oa-modality="Futebol">
    <div class="oa2-competition">
      <h4>Brasileirão Série A</h4>
      <article class="oa2-event" data-start="2026-12-06T16:00:00">
        <span class="oa2-time">16h00</span>
        <a class="oa2-event-name" href="/jogo/fla-pal">Brasileirão: Flamengo x Palmeiras</a>
        <div class="oa2-broadcast">Globo, Premiere e <a href="https://www.youtube.com/@CazeTV">CazéTV</a></div>
      </article>
    </div>
  </section>
  <section data-oa-modality="Vôlei">
    <div class="oa2-competition">
      <h4>Superliga Feminina</h4>
      <article class="oa2-event" data-start="2026-12-06T18:30:00">
        <span class="oa2-time">18:30</span>
        <a class="oa2-event-name" href="https://ondeassistir.net.br/volei">Superliga Feminina: Praia Clube x Minas</a>
        <div class="oa2-broadcast">sportv2 e Ge TV</div>
      </article>
    </div>
  </section>
</body></html>
HTML;

$oaEvents = OndeAssistirParser::parseHtml($oaHtml, '2026-12-06');
assertEq(2, count($oaEvents), 'OndeAssistir event count');
assertEq('FUTEBOL', $oaEvents[0]['sport'], 'OndeAssistir sport');
assertEq('Flamengo', $oaEvents[0]['homeTeam'], 'OndeAssistir homeTeam');
assertEq('Palmeiras', $oaEvents[0]['awayTeam'], 'OndeAssistir awayTeam');
assertEq(3, count($oaEvents[0]['channels']), 'OndeAssistir channels count');
assertEq(true, $oaEvents[1]['isWomen'], 'OndeAssistir women detection');

// 3. MeuGuiaParser
$mgHtml = <<<'HTML'
<ul class="mw">
  <li class="subheader">Domingo, 06/12</li>
  <li><div class="time">11:00</div><div class="licontent"><h2>Fórmula 1: GP de Abu Dhabi - Corrida - Ao Vivo</h2><h3>Automobilismo</h3></div></li>
  <li><div class="time">11:45</div><div class="licontent"><h2>Fórmula 1: GP de Abu Dhabi - Corrida - Ao Vivo</h2><h3>Automobilismo</h3></div></li>
  <li><div class="time">14:00</div><div class="licontent"><h2>Melhores Momentos - Ao Vivo</h2><h3>Futebol</h3></div></li>
</ul>
HTML;
$mgEvents = MeuGuiaParser::parseChannelSchedule($mgHtml, '2026-12-06', 'SporTV 3');
assertEq(1, count($mgEvents), 'MeuGuia dedup + live filter');
assertEq('MOTOR', $mgEvents[0]['sport'], 'MeuGuia sport');

// 4. FutebolNaTvParser + ScoreMatcher (reversed teams) + parseEventsForDate
$fntvHtml = <<<'HTML'
<article class="match" data-status="final" data-ts="1765047600">
  <div class="m-head"><p><b>Premier League</b> - Rodada 15</p></div>
  <div class="m-time"><strong>16:00</strong><small>FIM</small></div>
  <div class="m-teams">
    <div class="m-team"><img class="m-crest" src="https://example.com/chelsea.png" /><span class="m-name">Chelsea FC</span><span class="m-score">3</span></div>
    <div class="m-team"><img class="m-crest" src="https://example.com/liverpool.png" /><span class="m-name">Liverpool</span><span class="m-score">1</span></div>
  </div>
  <div class="m-channels"><span><b>ESPN</b></span><span><b>DISNEY+</b></span></div>
  <a class="m-link" href="/jogo/chelsea-liverpool"></a>
</article>
HTML;
$scores = FutebolNaTvParser::parseHtml($fntvHtml);
assertEq(1, count($scores), 'FutebolNaTv parsed count');
assertEq('FIM', $scores[0]['statusText'], 'FutebolNaTv statusText prefers small');

$fntvEvents = FutebolNaTvParser::parseEventsForDate($fntvHtml, '2026-12-06');
assertEq(1, count($fntvEvents), 'FutebolNaTv parseEventsForDate count');
assertEq('2026-12-06', $fntvEvents[0]['dateIso'], 'FutebolNaTv event dateIso');
assertEq('Chelsea FC', $fntvEvents[0]['homeTeam'], 'FutebolNaTv event homeTeam');
assertEq('Liverpool', $fntvEvents[0]['awayTeam'], 'FutebolNaTv event awayTeam');
assertEq('3', $fntvEvents[0]['homeScore'], 'FutebolNaTv event homeScore');
assertEq('1', $fntvEvents[0]['awayScore'], 'FutebolNaTv event awayScore');
assertEq(true, $fntvEvents[0]['isFinishedConfirmed'], 'FutebolNaTv event finished');
assertEq(['ESPN', 'Disney+'], array_column($fntvEvents[0]['channels'], 'name'), 'FutebolNaTv event channels');
assertEq('https://www.futebolnatv.com.br/jogo/chelsea-liverpool', $fntvEvents[0]['detailsUrl'], 'FutebolNaTv event link');

$matched = ScoreMatcher::applyScores([[
    'id' => 'e1', 'dateIso' => '2026-12-06', 'startEpochMillis' => 1000, 'timeDisplay' => '12:00',
    'sport' => 'FUTEBOL', 'competition' => 'Premier League', 'title' => 'Liverpool x Chelsea',
    'homeTeam' => 'Liverpool', 'awayTeam' => 'Chelsea', 'channels' => [],
    'homeScore' => null, 'awayScore' => null, 'matchStatusText' => null,
    'isFinishedConfirmed' => false, 'isLiveConfirmed' => false,
    'homeLogoUrl' => null, 'awayLogoUrl' => null, 'isWomen' => false,
]], $scores);
assertEq('1', $matched[0]['homeScore'], 'ScoreMatcher swapped homeScore');
assertEq('3', $matched[0]['awayScore'], 'ScoreMatcher swapped awayScore');
assertEq('https://example.com/liverpool.png', $matched[0]['homeLogoUrl'], 'ScoreMatcher swapped homeLogoUrl');

$mergedMissing = ScheduleRepository::mergeMissingEvents(
    [[
        'id' => 'base1', 'dateIso' => '2026-12-06', 'startEpochMillis' => 1765047600000,
        'sport' => 'FUTEBOL', 'competition' => 'Premier League', 'title' => 'Chelsea x Liverpool',
        'homeTeam' => 'Chelsea', 'awayTeam' => 'Liverpool', 'channels' => [],
    ]],
    [
        $fntvEvents[0],
        [
            'id' => 'extra2', 'dateIso' => '2026-12-06', 'startEpochMillis' => 1765054800000,
            'sport' => 'FUTEBOL', 'competition' => 'La Liga', 'title' => 'Real Madrid x Barcelona',
            'homeTeam' => 'Real Madrid', 'awayTeam' => 'Barcelona', 'channels' => [],
        ],
    ]
);
assertEq(2, count($mergedMissing), 'mergeMissingEvents deduplicates same matchup and adds missing');

// 5. Scores365Parser key events & standings
$gameJson = json_encode([
    'game' => [
        'homeCompetitor' => ['id' => 10],
        'awayCompetitor' => ['id' => 20],
        'members' => [['id' => 100, 'name' => 'Pedro'], ['id' => 200, 'name' => 'Gomez']],
        'events' => [
            ['eventType' => ['id' => 1, 'subTypeId' => 3, 'subTypeName' => 'Penalty'], 'competitorId' => 10, 'playerId' => 100, 'gameTime' => 45, 'addedTime' => 2],
            ['eventType' => ['id' => 3, 'name' => 'Cartão Vermelho'], 'competitorId' => 20, 'playerId' => 200, 'gameTime' => 78],
        ],
    ],
]);
$keyEvents = Scores365Parser::parseGameKeyEvents((string) $gameJson, false);
assertEq(2, count($keyEvents), '365Scores keyEvents count');
assertEq("45+2'", $keyEvents[0]['minuteDisplay'], '365Scores addedTime');
assertEq('PENALTY_GOAL', $keyEvents[0]['type'], '365Scores penalty');
assertEq('RED_CARD', $keyEvents[1]['type'], '365Scores red card');

// 6. Bluesky + Flags + Slug + Merge + Seed
$bskyJson = json_encode([
    'feed' => [[
        'post' => [
            'uri' => 'at://did:plc:123/app.bsky.feed.post/xyz',
            'author' => ['handle' => 'esportesnatv.bsky.social'],
            'record' => ['text' => 'Agenda de domingo', 'createdAt' => '2026-12-06T10:00:00Z'],
            'embed' => ['images' => [['thumb' => 'https://cdn.bsky.app/t.jpg', 'fullsize' => 'https://cdn.bsky.app/f.jpg', 'alt' => 'Card']]],
        ],
    ]],
]);
$posts = BlueskyAgendaParser::parseAuthorFeed((string) $bskyJson);
assertEq(1, count($posts), 'Bluesky count');
assertEq('🇧🇷', NationalTeamFlags::flagFor('Brasil (F)'), 'NationalTeamFlags');
assertEq('flamengo', FootballLogosSource::toSlug('Flamengo (F)'), 'FootballLogos toSlug');
assertEq('MOTOR', SportCategory::fromRaw('Automobilismo', 'Fórmula 1: GP'), 'SportCategory F1');

$merged = ScheduleRepository::mergeEventsWithSportv3(
    [['id' => 'p1', 'sport' => 'MOTOR', 'startEpochMillis' => 1700000000000, 'competition' => 'Fórmula 1', 'title' => 'GP de Abu Dhabi', 'channels' => [['name' => 'Band', 'type' => 'TV_ABERTA', 'url' => null]]]],
    [['id' => 's1', 'sport' => 'MOTOR', 'startEpochMillis' => 1700000000000, 'competition' => 'Fórmula 1', 'title' => 'GP de Abu Dhabi', 'channels' => [['name' => 'SporTV 3', 'type' => 'TV_FECHADA', 'url' => null]]]]
);
assertEq(1, count($merged), 'mergeEventsWithSportv3 count');
assertEq(['Band', 'SporTV 3'], array_column($merged[0]['channels'], 'name'), 'mergeEventsWithSportv3 channels');

assertEq(10, count(SampleScheduleSeed::forDate('2026-12-06')), 'SampleScheduleSeed count');

echo "PHP Tests: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
