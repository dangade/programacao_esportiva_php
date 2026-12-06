/**
 * Domain constants, sport categories, channel catalogs, national flags, and club logos.
 */

export const SPORT_CATEGORIES = [
  { key: "FUTEBOL", displayName: "Futebol", emoji: "⚽", accentColor: "#00C164", estimatedDurationMinutes: 120, ordinal: 0 },
  { key: "VOLEI", displayName: "Vôlei", emoji: "🏐", accentColor: "#FACC15", estimatedDurationMinutes: 120, ordinal: 1 },
  { key: "BASQUETE", displayName: "Basquete", emoji: "🏀", accentColor: "#F97316", estimatedDurationMinutes: 135, ordinal: 2 },
  { key: "MOTOR", displayName: "Motor", emoji: "🏎️", accentColor: "#EF4444", estimatedDurationMinutes: 120, ordinal: 3 },
  { key: "FUTSAL", displayName: "Futsal", emoji: "🥅", accentColor: "#22C55E", estimatedDurationMinutes: 90, ordinal: 4 },
  { key: "VOLEI_DE_PRAIA", displayName: "Vôlei de Praia", emoji: "🏖️", accentColor: "#EAB308", estimatedDurationMinutes: 75, ordinal: 5 },
  { key: "FUTEVOLEI", displayName: "Futevôlei", emoji: "🌴", accentColor: "#14B8A6", estimatedDurationMinutes: 75, ordinal: 6 },
  { key: "LUTAS", displayName: "Lutas", emoji: "🥊", accentColor: "#E11D48", estimatedDurationMinutes: 180, ordinal: 7 },
  { key: "TENIS", displayName: "Tênis", emoji: "🎾", accentColor: "#A3E635", estimatedDurationMinutes: 150, ordinal: 8 },
  { key: "FUTEBOL_AMERICANO", displayName: "Futebol Americano", emoji: "🏈", accentColor: "#D97706", estimatedDurationMinutes: 200, ordinal: 9 },
  { key: "HOQUEI", displayName: "Hóquei", emoji: "🏒", accentColor: "#38BDF8", estimatedDurationMinutes: 150, ordinal: 10 },
  { key: "NATACAO", displayName: "Natação", emoji: "🏊", accentColor: "#06B6D4", estimatedDurationMinutes: 90, ordinal: 11 },
  { key: "TENIS_DE_MESA", displayName: "Tênis de Mesa", emoji: "🏓", accentColor: "#3B82F6", estimatedDurationMinutes: 90, ordinal: 12 },
  { key: "SKATE", displayName: "Skate", emoji: "🛹", accentColor: "#A855F7", estimatedDurationMinutes: 120, ordinal: 13 },
  { key: "GOLFE", displayName: "Golfe", emoji: "⛳", accentColor: "#10B981", estimatedDurationMinutes: 240, ordinal: 14 },
  { key: "OUTROS", displayName: "Outros Esportes", emoji: "🏅", accentColor: "#8B5CF6", estimatedDurationMinutes: 120, ordinal: 15 },
];

export const SPORT_BY_KEY = Object.fromEntries(SPORT_CATEGORIES.map((s) => [s.key, s]));

export const PRIORITY_SPORT_KEYS = ["FUTEBOL", "MOTOR", "VOLEI", "BASQUETE", "LUTAS", "TENIS"];

export const INDIVIDUAL_SPORTS = new Set(["TENIS", "LUTAS", "TENIS_DE_MESA", "GOLFE"]);

export const BROADCAST_TYPES = [
  { key: "TV_ABERTA", label: "TV Aberta", accentVar: "var(--tv-aberta-blue)", ordinal: 0 },
  { key: "TV_FECHADA", label: "TV Fechada", accentVar: "var(--tv-fechada-amber)", ordinal: 1 },
  { key: "YOUTUBE", label: "YouTube BR", accentVar: "var(--youtube-red)", ordinal: 2 },
  { key: "STREAMING", label: "Streaming", accentVar: "var(--streaming-purple)", ordinal: 3 },
];

export const BROADCAST_TYPE_BY_KEY = Object.fromEntries(BROADCAST_TYPES.map((t) => [t.key, t]));

export const BROADCAST_FILTER_MODES = [
  { key: "CUSTOM_CHANNELS", label: "Meus Canais" },
  { key: "TV_BR_AND_YOUTUBE", label: "TV BR + YouTube" },
  { key: "ONLY_TV_ABERTA", label: "Só TV Aberta" },
  { key: "ONLY_YOUTUBE", label: "Só YouTube" },
  { key: "ALL_INCLUDING_STREAMING", label: "Tudo (+Streaming)" },
];

export const DEFAULT_CHANNEL_CATALOGS = {
  TV_ABERTA: ["Globo", "Band", "SBT", "Record", "TV Cultura", "TV Brasil", "RedeTV!", "XSports"],
  YOUTUBE: [
    "CazéTV", "Canal GOAT", "Ge TV", "NBB", "BasqueteTV", "Vôlei Brasil",
    "NSports", "SportyNet (YouTube)", "LNF TV", "Metrópoles Esportes", "Esporte na Band", "Desimpedidos",
  ],
  TV_FECHADA: [
    "SporTV", "SporTV 2", "SporTV 3", "ESPN", "ESPN 2", "ESPN 3", "ESPN 4",
    "BandSports", "Premiere", "Combate", "SportyNet", "TNT",
  ],
  STREAMING: ["Disney+", "Disney+ Premium", "Prime Video", "Paramount+", "Globoplay", "Max", "Onefootball"],
};

export const LEAD_OPTIONS = [0, 5, 15, 30, 60];

export function sportFromKey(key) {
  if (key === "FORMULA_1") return SPORT_BY_KEY.MOTOR;
  return SPORT_BY_KEY[key] || SPORT_BY_KEY.OUTROS;
}

export function stripDiacritics(str) {
  return String(str || "")
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "");
}

const FLAG_SUFFIX_RE = /\s*(?:\([fm]\)|\b(?:fem\.?|masc\.?|sub-?\d+|u-?\d+|s\d+|f|m)\b)\s*$/i;
const PARENS_END_RE = /\s*\([^)]*\)\s*$/;
const CLUB_SUFFIX_RE = /\s*(?:\b(?:feminino|feminina|masculino|masculina|women|woman|femeni|fem\.?|masc\.?|sub-?\d+|u-?\d+|s\d+|fc|ec|sc|ac|f|m|w)\b)\s*$/i;

const NATIONAL_FLAGS = {
  brasil: "🇧🇷", brazil: "🇧🇷", argentina: "🇦🇷", uruguai: "🇺🇾", uruguay: "🇺🇾",
  paraguai: "🇵🇾", paraguay: "🇵🇾", colombia: "🇨🇴", chile: "🇨🇱", peru: "🇵🇪",
  equador: "🇪🇨", ecuador: "🇪🇨", venezuela: "🇻🇪", bolivia: "🇧🇴",
  japao: "🇯🇵", japan: "🇯🇵", alemanha: "🇩🇪", germany: "🇩🇪", espanha: "🇪🇸", spain: "🇪🇸",
  franca: "🇫🇷", france: "🇫🇷", italia: "🇮🇹", italy: "🇮🇹", portugal: "🇵🇹",
  inglaterra: "🏴󠁧󠁢󠁥󠁮󠁧󠁿", england: "🏴󠁧󠁢󠁥󠁮󠁧󠁿", escocia: "🏴󠁧󠁢󠁳󠁣󠁴󠁿", scotland: "🏴󠁧󠁢󠁳󠁣󠁴󠁿",
  "pais de gales": "🏴󠁧󠁢󠁷󠁬󠁳󠁿", gales: "🏴󠁧󠁢󠁷󠁬󠁳󠁿", wales: "🏴󠁧󠁢󠁷󠁬󠁳󠁿",
  irlanda: "🇮🇪", ireland: "🇮🇪", "irlanda do norte": "🇬🇧",
  holanda: "🇳🇱", "paises baixos": "🇳🇱", netherlands: "🇳🇱",
  belgica: "🇧🇪", belgium: "🇧🇪", suica: "🇨🇭", switzerland: "🇨🇭", austria: "🇦🇹",
  croacia: "🇭🇷", croatia: "🇭🇷", servia: "🇷🇸", serbia: "🇷🇸", polonia: "🇵🇱", poland: "🇵🇱",
  dinamarca: "🇩🇰", denmark: "🇩🇰", suecia: "🇸🇪", sweden: "🇸🇪", noruega: "🇳🇴", norway: "🇳🇴",
  finlandia: "🇫🇮", finland: "🇫🇮", ucrania: "🇺🇦", ukraine: "🇺🇦", russia: "🇷🇺",
  turquia: "🇹🇷", turkey: "🇹🇷", grecia: "🇬🇷", greece: "🇬🇷",
  "republica tcheca": "🇨🇿", tchequia: "🇨🇿", hungria: "🇭🇺", hungary: "🇭🇺",
  romenia: "🇷🇴", romania: "🇷🇴", bulgaria: "🇧🇬", montenegro: "🇲🇪",
  moldavia: "🇲🇩", moldova: "🇲🇩", azerbaijao: "🇦🇿", azerbaijan: "🇦🇿",
  "estados unidos": "🇺🇸", eua: "🇺🇸", usa: "🇺🇸", mexico: "🇲🇽", canada: "🇨🇦",
  jamaica: "🇯🇲", "costa rica": "🇨🇷", panama: "🇵🇦", honduras: "🇭🇳", cuba: "🇨🇺",
  "coreia do sul": "🇰🇷", "south korea": "🇰🇷", china: "🇨🇳", australia: "🇦🇺",
  "nova zelandia": "🇳🇿", "arabia saudita": "🇸🇦", "saudi arabia": "🇸🇦",
  catar: "🇶🇦", qatar: "🇶🇦", ira: "🇮🇷", iran: "🇮🇷", singapura: "🇸🇬", singapore: "🇸🇬",
  bangladesh: "🇧🇩", marrocos: "🇲🇦", morocco: "🇲🇦", nigeria: "🇳🇬", senegal: "🇸🇳",
  egito: "🇪🇬", egypt: "🇪🇬", camaroes: "🇨🇲", cameroon: "🇨🇲", gana: "🇬🇭", ghana: "🇬🇭",
  zambia: "🇿🇲", "africa do sul": "🇿🇦", "south africa": "🇿🇦",
  "costa do marfim": "🇨🇮", tunisia: "🇹🇳", argelia: "🇩🇿", algeria: "🇩🇿",
};

const ESPN_SOCCER = "https://a.espncdn.com/i/teamlogos/soccer/500";
const ESPN_NBA = "https://a.espncdn.com/i/teamlogos/nba/500";
const ESPN_NHL = "https://a.espncdn.com/i/teamlogos/nhl/500";
const S365_BASE = "https://imagecache.365scores.com/image/upload/f_png,w_48,h_48,c_limit,q_auto:eco,dpr_2";

const CLUB_LOGOS = {
  "athletico pr": `${ESPN_SOCCER}/3458.png`, athletico: `${ESPN_SOCCER}/3458.png`,
  "atletico mg": `${ESPN_SOCCER}/7632.png`, "atletico mineiro": `${ESPN_SOCCER}/7632.png`,
  bahia: `${ESPN_SOCCER}/9967.png`, botafogo: `${ESPN_SOCCER}/6086.png`,
  chapecoense: `${ESPN_SOCCER}/9318.png`, corinthians: `${ESPN_SOCCER}/874.png`,
  coritiba: `${ESPN_SOCCER}/3456.png`, cruzeiro: `${ESPN_SOCCER}/2022.png`,
  flamengo: `${ESPN_SOCCER}/819.png`, fluminense: `${ESPN_SOCCER}/3445.png`,
  gremio: `${ESPN_SOCCER}/6273.png`, internacional: `${ESPN_SOCCER}/1936.png`, inter: `${ESPN_SOCCER}/1936.png`,
  mirassol: `${ESPN_SOCCER}/9169.png`, palmeiras: `${ESPN_SOCCER}/2029.png`,
  "red bull bragantino": `${ESPN_SOCCER}/6079.png`, "rb bragantino": `${ESPN_SOCCER}/6079.png`, bragantino: `${ESPN_SOCCER}/6079.png`,
  remo: `${ESPN_SOCCER}/4936.png`, santos: `${ESPN_SOCCER}/2674.png`,
  "sao paulo": `${ESPN_SOCCER}/2026.png`, "vasco da gama": `${ESPN_SOCCER}/3454.png`, vasco: `${ESPN_SOCCER}/3454.png`,
  vitoria: `${ESPN_SOCCER}/3457.png`,
  "america mineiro": `${ESPN_SOCCER}/6154.png`, "america mg": `${ESPN_SOCCER}/6154.png`,
  athletic: `${ESPN_SOCCER}/20851.png`, "atletico goianiense": `${ESPN_SOCCER}/10357.png`, "atletico go": `${ESPN_SOCCER}/10357.png`,
  avai: `${ESPN_SOCCER}/9966.png`, "botafogo sp": `${ESPN_SOCCER}/10281.png`, crb: `${ESPN_SOCCER}/9970.png`,
  ceara: `${ESPN_SOCCER}/9969.png`, criciuma: `${ESPN_SOCCER}/9971.png`, cuiaba: `${ESPN_SOCCER}/17313.png`,
  fortaleza: `${ESPN_SOCCER}/6272.png`, goias: `${ESPN_SOCCER}/3395.png`, juventude: `${ESPN_SOCCER}/6270.png`,
  londrina: `${ESPN_SOCCER}/17333.png`, novorizontino: `${ESPN_SOCCER}/18127.png`, nautico: `${ESPN_SOCCER}/7633.png`,
  "operario pr": `${ESPN_SOCCER}/18187.png`, operario: `${ESPN_SOCCER}/18187.png`, "ponte preta": `${ESPN_SOCCER}/3459.png`,
  sport: `${ESPN_SOCCER}/7635.png`, "sport recife": `${ESPN_SOCCER}/7635.png`, "sao bernardo": `${ESPN_SOCCER}/11268.png`,
  "vila nova": `${ESPN_SOCCER}/9973.png`,
  abc: `${ESPN_SOCCER}/9965.png`, asa: `${ESPN_SOCCER}/6196.png`, amazonas: `${ESPN_SOCCER}/21888.png`,
  "america rn": `${ESPN_SOCCER}/7634.png`, "america de natal": `${ESPN_SOCCER}/7634.png`, anapolis: `${ESPN_SOCCER}/18424.png`,
  boavista: `${ESPN_SOCCER}/900.png`, "botafogo pb": `${ESPN_SOCCER}/17317.png`, csa: `${ESPN_SOCCER}/7531.png`,
  "caxias do sul": `${ESPN_SOCCER}/17131.png`, caxias: `${ESPN_SOCCER}/17131.png`, ceilandia: `${ESPN_SOCCER}/6219.png`,
  cianorte: `${ESPN_SOCCER}/4909.png`, confianca: `${ESPN_SOCCER}/4875.png`, figueirense: `${ESPN_SOCCER}/3461.png`,
  guarani: `${ESPN_SOCCER}/3448.png`, itabaiana: `${ESPN_SOCCER}/6214.png`, joinville: `${ESPN_SOCCER}/13143.png`,
  juazeirense: `${ESPN_SOCCER}/18191.png`, madureira: `${ESPN_SOCCER}/4786.png`, manaus: `${ESPN_SOCCER}/18959.png`,
  "nacional de manaus": `${ESPN_SOCCER}/17325.png`, "nova iguacu": `${ESPN_SOCCER}/6087.png`, paysandu: `${ESPN_SOCCER}/15424.png`,
  portuguesa: `${ESPN_SOCCER}/4773.png`, "portuguesa rj": `${ESPN_SOCCER}/18134.png`, "santa cruz": `${ESPN_SOCCER}/4929.png`,
  "sao luiz": `${ESPN_SOCCER}/7391.png`, "sao luiz rs": `${ESPN_SOCCER}/7391.png`, tombense: `${ESPN_SOCCER}/17339.png`,
  uberlandia: `${ESPN_SOCCER}/9460.png`, "volta redonda": `${ESPN_SOCCER}/4806.png`, ypiranga: `${ESPN_SOCCER}/4935.png`,
  paulistano: `${S365_BASE}/v2/Competitors/16031`, pinheiros: `${S365_BASE}/v1/Competitors/15645`,
  mogi: `${S365_BASE}/v1/Competitors/15646`, "mogi das cruzes": `${S365_BASE}/v1/Competitors/15646`,
  brasilia: `${S365_BASE}/v3/Competitors/15635`, pato: `${S365_BASE}/v1/Competitors/57222`,
  "pato basquete": `${S365_BASE}/v1/Competitors/57222`, franca: `${S365_BASE}/v3/Competitors/15650`,
  "sesi franca": `${S365_BASE}/v3/Competitors/15650`, minas: `${S365_BASE}/v9/Competitors/16032`,
  "sao jose": `${S365_BASE}/v2/Competitors/15644`, "sao jose sp": `${S365_BASE}/v2/Competitors/15644`,
  maringa: `${S365_BASE}/v5/Competitors/69013`, "sancor/londrina": `${S365_BASE}/v5/Competitors/69013`,
  barueri: `${S365_BASE}/v3/Competitors/16075`, "paulistano barueri": `${S365_BASE}/v3/Competitors/16075`,
  brusque: `${S365_BASE}/v3/Competitors/72342`, "abel moda volei": `${S365_BASE}/v3/Competitors/72342`,
  // NBA
  "atlanta hawks": `${ESPN_NBA}/atl.png`, hawks: `${ESPN_NBA}/atl.png`,
  "boston celtics": `${ESPN_NBA}/bos.png`, celtics: `${ESPN_NBA}/bos.png`,
  "brooklyn nets": `${ESPN_NBA}/bkn.png`, nets: `${ESPN_NBA}/bkn.png`,
  "charlotte hornets": `${ESPN_NBA}/cha.png`, hornets: `${ESPN_NBA}/cha.png`,
  "chicago bulls": `${ESPN_NBA}/chi.png`, bulls: `${ESPN_NBA}/chi.png`,
  "cleveland cavaliers": `${ESPN_NBA}/cle.png`, cavaliers: `${ESPN_NBA}/cle.png`, cavs: `${ESPN_NBA}/cle.png`,
  "dallas mavericks": `${ESPN_NBA}/dal.png`, mavericks: `${ESPN_NBA}/dal.png`, mavs: `${ESPN_NBA}/dal.png`,
  "denver nuggets": `${ESPN_NBA}/den.png`, nuggets: `${ESPN_NBA}/den.png`,
  "detroit pistons": `${ESPN_NBA}/det.png`, "detr. pistons": `${ESPN_NBA}/det.png`, pistons: `${ESPN_NBA}/det.png`,
  "golden state warriors": `${ESPN_NBA}/gs.png`, warriors: `${ESPN_NBA}/gs.png`,
  "houston rockets": `${ESPN_NBA}/hou.png`, rockets: `${ESPN_NBA}/hou.png`,
  "indiana pacers": `${ESPN_NBA}/ind.png`, pacers: `${ESPN_NBA}/ind.png`,
  "la clippers": `${ESPN_NBA}/lac.png`, "los angeles clippers": `${ESPN_NBA}/lac.png`, clippers: `${ESPN_NBA}/lac.png`,
  "los angeles lakers": `${ESPN_NBA}/lal.png`, "la lakers": `${ESPN_NBA}/lal.png`, lakers: `${ESPN_NBA}/lal.png`,
  "memphis grizzlies": `${ESPN_NBA}/mem.png`, "m. grizzlies": `${ESPN_NBA}/mem.png`, grizzlies: `${ESPN_NBA}/mem.png`,
  "miami heat": `${ESPN_NBA}/mia.png`, heat: `${ESPN_NBA}/mia.png`,
  "milwaukee bucks": `${ESPN_NBA}/mil.png`, bucks: `${ESPN_NBA}/mil.png`,
  "minnesota timberwolves": `${ESPN_NBA}/min.png`, timberwolves: `${ESPN_NBA}/min.png`, wolves: `${ESPN_NBA}/min.png`,
  "new orleans pelicans": `${ESPN_NBA}/no.png`, pelicans: `${ESPN_NBA}/no.png`,
  "new york knicks": `${ESPN_NBA}/ny.png`, "ny knicks": `${ESPN_NBA}/ny.png`, knicks: `${ESPN_NBA}/ny.png`,
  "oklahoma city thunder": `${ESPN_NBA}/okc.png`, "okc thunder": `${ESPN_NBA}/okc.png`, thunder: `${ESPN_NBA}/okc.png`,
  "orlando magic": `${ESPN_NBA}/orl.png`, magic: `${ESPN_NBA}/orl.png`,
  "philadelphia 76ers": `${ESPN_NBA}/phi.png`, "76ers": `${ESPN_NBA}/phi.png`, sixers: `${ESPN_NBA}/phi.png`,
  "phoenix suns": `${ESPN_NBA}/phx.png`, suns: `${ESPN_NBA}/phx.png`,
  "portland trail blazers": `${ESPN_NBA}/por.png`, "port. tr blazers": `${ESPN_NBA}/por.png`, "trail blazers": `${ESPN_NBA}/por.png`, blazers: `${ESPN_NBA}/por.png`,
  "sacramento kings": `${ESPN_NBA}/sac.png`, kings: `${ESPN_NBA}/sac.png`,
  "san antonio spurs": `${ESPN_NBA}/sa.png`, spurs: `${ESPN_NBA}/sa.png`,
  "toronto raptors": `${ESPN_NBA}/tor.png`, raptors: `${ESPN_NBA}/tor.png`,
  "utah jazz": `${ESPN_NBA}/utah.png`, jazz: `${ESPN_NBA}/utah.png`,
  "washington wizards": `${ESPN_NBA}/wsh.png`, wizards: `${ESPN_NBA}/wsh.png`,
  // NHL
  "anaheim ducks": `${ESPN_NHL}/ana.png`, ducks: `${ESPN_NHL}/ana.png`,
  "boston bruins": `${ESPN_NHL}/bos.png`, bruins: `${ESPN_NHL}/bos.png`,
  "buffalo sabres": `${ESPN_NHL}/buf.png`, sabres: `${ESPN_NHL}/buf.png`,
  "calgary flames": `${ESPN_NHL}/cgy.png`, flames: `${ESPN_NHL}/cgy.png`,
  "carolina hurricanes": `${ESPN_NHL}/car.png`, hurricanes: `${ESPN_NHL}/car.png`,
  "chicago blackhawks": `${ESPN_NHL}/chi.png`, blackhawks: `${ESPN_NHL}/chi.png`,
  "colorado avalanche": `${ESPN_NHL}/col.png`, avalanche: `${ESPN_NHL}/col.png`,
  "columbus blue jackets": `${ESPN_NHL}/cbj.png`, "blue jackets": `${ESPN_NHL}/cbj.png`,
  "dallas stars": `${ESPN_NHL}/dal.png`, stars: `${ESPN_NHL}/dal.png`,
  "detroit red wings": `${ESPN_NHL}/det.png`, "red wings": `${ESPN_NHL}/det.png`,
  "edmonton oilers": `${ESPN_NHL}/edm.png`, oilers: `${ESPN_NHL}/edm.png`,
  "florida panthers": `${ESPN_NHL}/fla.png`, panthers: `${ESPN_NHL}/fla.png`,
  "los angeles kings": `${ESPN_NHL}/la.png`, "la kings": `${ESPN_NHL}/la.png`,
  "minnesota wild": `${ESPN_NHL}/min.png`, wild: `${ESPN_NHL}/min.png`,
  "montreal canadiens": `${ESPN_NHL}/mtl.png`, canadiens: `${ESPN_NHL}/mtl.png`,
  "nashville predators": `${ESPN_NHL}/nsh.png`, predators: `${ESPN_NHL}/nsh.png`,
  "new jersey devils": `${ESPN_NHL}/nj.png`, devils: `${ESPN_NHL}/nj.png`,
  "new york islanders": `${ESPN_NHL}/nyi.png`, "ny islanders": `${ESPN_NHL}/nyi.png`, islanders: `${ESPN_NHL}/nyi.png`,
  "new york rangers": `${ESPN_NHL}/nyr.png`, "ny rangers": `${ESPN_NHL}/nyr.png`, rangers: `${ESPN_NHL}/nyr.png`,
  "ottawa senators": `${ESPN_NHL}/ott.png`, senators: `${ESPN_NHL}/ott.png`,
  "philadelphia flyers": `${ESPN_NHL}/phi.png`, flyers: `${ESPN_NHL}/phi.png`,
  "pittsburgh penguins": `${ESPN_NHL}/pit.png`, penguins: `${ESPN_NHL}/pit.png`,
  "san jose sharks": `${ESPN_NHL}/sj.png`, "sj sharks": `${ESPN_NHL}/sj.png`, sharks: `${ESPN_NHL}/sj.png`,
  "seattle kraken": `${ESPN_NHL}/sea.png`, kraken: `${ESPN_NHL}/sea.png`,
  "st louis blues": `${ESPN_NHL}/stl.png`, "st. louis blues": `${ESPN_NHL}/stl.png`, blues: `${ESPN_NHL}/stl.png`,
  "tampa bay lightning": `${ESPN_NHL}/tb.png`, "tb lightning": `${ESPN_NHL}/tb.png`, lightning: `${ESPN_NHL}/tb.png`,
  "toronto maple leafs": `${ESPN_NHL}/tor.png`, "maple leafs": `${ESPN_NHL}/tor.png`,
  "utah mammoth": `${ESPN_NHL}/utah.png`, "utah hockey club": `${ESPN_NHL}/utah.png`, mammoth: `${ESPN_NHL}/utah.png`,
  "vancouver canucks": `${ESPN_NHL}/van.png`, canucks: `${ESPN_NHL}/van.png`,
  "vegas golden knights": `${ESPN_NHL}/vgk.png`, "golden knights": `${ESPN_NHL}/vgk.png`,
  "washington capitals": `${ESPN_NHL}/wsh.png`, capitals: `${ESPN_NHL}/wsh.png`,
  "winnipeg jets": `${ESPN_NHL}/wpg.png`, jets: `${ESPN_NHL}/wpg.png`,
};

export function flagFor(teamName) {
  let norm = stripDiacritics(String(teamName || "").toLowerCase()).trim();
  for (let i = 0; i < 2; i++) {
    norm = norm.replace(PARENS_END_RE, "").trim();
    norm = norm.replace(FLAG_SUFFIX_RE, "").trim();
  }
  return NATIONAL_FLAGS[norm] || null;
}

export function clubLogoFor(teamName) {
  let norm = stripDiacritics(String(teamName || "").toLowerCase())
    .replace(/-/g, " ")
    .replace(/\s+/g, " ")
    .trim();
  if (CLUB_LOGOS[norm]) return CLUB_LOGOS[norm];
  for (let i = 0; i < 4; i++) {
    const before = norm;
    norm = norm.replace(PARENS_END_RE, "").trim();
    norm = norm.replace(CLUB_SUFFIX_RE, "").trim();
    if (norm === before) return CLUB_LOGOS[norm] || null;
    if (CLUB_LOGOS[norm]) return CLUB_LOGOS[norm];
  }
  return CLUB_LOGOS[norm] || null;
}

export function eventStatus(event, nowMillis) {
  if (event.isFinishedConfirmed) return "FINISHED";
  if (event.isLiveConfirmed) return "LIVE";
  const sport = sportFromKey(event.sport);
  const durationMs = sport.estimatedDurationMinutes * 60_000;
  if (nowMillis < event.startEpochMillis) return "UPCOMING";
  if (nowMillis <= event.startEpochMillis + durationMs) return "LIVE";
  return "FINISHED";
}

export function sportDisplayName(event) {
  const sport = sportFromKey(event.sport);
  if (event.isWomen && !sport.displayName.toLowerCase().includes("feminino")) {
    return `${sport.displayName} Feminino`;
  }
  return sport.displayName;
}

export function hasScore(event) {
  return Boolean(event.homeScore && event.awayScore);
}

export function isMatchup(event) {
  return Boolean(event.homeTeam && event.awayTeam);
}

export function channelsSummary(event) {
  if (!event.channels || event.channels.length === 0) return "A confirmar";
  return event.channels
    .map((ch) =>
      ch.type === "YOUTUBE" && !ch.name.toLowerCase().includes("youtube")
        ? `${ch.name} (YouTube)`
        : ch.name
    )
    .join(" • ");
}

export function primaryYouTubeUrl(event) {
  const found = (event.channels || []).find((ch) => ch.type === "YOUTUBE" && ch.url);
  return found ? found.url : null;
}

export function monogramColor(name) {
  const palette = ["#4ADE80", "#38BDF8", "#FBBF24", "#F87171", "#A78BFA", "#FB923C", "#2DD4BF"];
  let hash = 0;
  for (let i = 0; i < name.length; i++) {
    hash = ((hash << 5) - hash + name.charCodeAt(i)) | 0;
  }
  return palette[Math.abs(hash) % palette.length];
}

export function getSaoPauloTodayIso() {
  const parts = new Intl.DateTimeFormat("en-CA", {
    timeZone: "America/Sao_Paulo",
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
  }).formatToParts(new Date());
  const y = parts.find((p) => p.type === "year")?.value;
  const m = parts.find((p) => p.type === "month")?.value;
  const d = parts.find((p) => p.type === "day")?.value;
  return `${y}-${m}-${d}`;
}

export function buildDateTabs(todayIso) {
  const [y, m, d] = todayIso.split("-").map(Number);
  const baseUtc = Date.UTC(y, m - 1, d, 12, 0, 0);

  const fmtIso = (offset) => {
    const dt = new Date(baseUtc + offset * 86_400_000);
    return dt.toISOString().slice(0, 10);
  };
  const fmtBr = (offset) => {
    const dt = new Date(baseUtc + offset * 86_400_000);
    return `${String(dt.getUTCDate()).padStart(2, "0")}/${String(dt.getUTCMonth() + 1).padStart(2, "0")}`;
  };
  const dowLabels = ["DOM", "SEG", "TER", "QUA", "QUI", "SEX", "SÁB"];

  const tabs = [
    { id: "live", label: "AGORA", subLabel: "Ao vivo", dateIso: todayIso, kind: "LIVE_NOW" },
    { id: "yesterday", label: "ONTEM", subLabel: fmtBr(-1), dateIso: fmtIso(-1), kind: "DAY" },
    { id: "today", label: "HOJE", subLabel: fmtBr(0), dateIso: todayIso, kind: "DAY" },
    { id: "tomorrow", label: "AMANHÃ", subLabel: fmtBr(1), dateIso: fmtIso(1), kind: "DAY" },
  ];

  for (let offset = 2; offset <= 5; offset++) {
    const dt = new Date(baseUtc + offset * 86_400_000);
    tabs.push({
      id: `plus_${offset}`,
      label: dowLabels[dt.getUTCDay()],
      subLabel: fmtBr(offset),
      dateIso: fmtIso(offset),
      kind: "DAY",
    });
  }
  return tabs;
}
