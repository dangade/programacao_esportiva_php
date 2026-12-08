/**
 * Esportes na TV Web — Main SPA Application
 * Faithful browser port of the Android app (5 tabs, real-time status, scores, crests,
 * football match details & standings, YouTube links, @esportesnatv Bluesky feed, and Web Notifications).
 */

import {
  BROADCAST_FILTER_MODES,
  BROADCAST_TYPES,
  BROADCAST_TYPE_BY_KEY,
  DEFAULT_CHANNEL_CATALOGS,
  INDIVIDUAL_SPORTS,
  LEAD_OPTIONS,
  PRIORITY_SPORT_KEYS,
  SPORT_CATEGORIES,
  buildDateTabs,
  channelsSummary,
  clubLogoFor,
  eventStatus,
  flagFor,
  getSaoPauloTodayIso,
  hasScore,
  isMatchup,
  monogramColor,
  primaryYouTubeUrl,
  sportDisplayName,
  sportFromKey,
} from "./constants.js";
import {
  allSportsEnabled,
  isAlertEventFinished,
  isChannelCheckedInDirectory,
  isChannelEnabled,
  isSportEnabled,
  loadAlerts,
  loadCachedSchedule,
  loadPinnedGroups,
  loadPreferences,
  pruneFinishedAlertsList,
  saveAlerts,
  saveCachedSchedule,
  savePinnedGroups,
  savePreferences,
  setAllSportsPref,
  toggleDisabledChannelPref,
  toggleSportPref,
  toggleStreamingChannelPref,
} from "./store.js?v=1.0.4";
import {
  dispatchWebNotification,
  requestBrowserNotificationPermission,
  sendTestNotification,
} from "./notifications.js";

// ---------------------------------------------------------------------------
// Icons (inline crisp SVGs)
// ---------------------------------------------------------------------------
const ICONS = {
  calendar: `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>`,
  trophy: `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>`,
  playCircle: `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8" fill="currentColor" stroke="none"/></svg>`,
  bell: `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>`,
  bellActive: `<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 22a2 2 0 0 0 2-2h-4a2 2 0 0 0 2 2Zm6-6v-5a6 6 0 0 0-4.5-5.8V4.5a1.5 1.5 0 0 0-3 0v.7A6 6 0 0 0 6 11v5l-2 2v1h16v-1l-2-2Z"/></svg>`,
  tv: `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="15" rx="2"/><polyline points="17 2 12 7 7 2"/></svg>`,
  clock: `<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>`,
  sun: `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>`,
  moon: `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>`,
  playSmall: `<svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>`,
  tvSmall: `<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.3"><rect x="2" y="6" width="20" height="14" rx="2"/><path d="m16 2-4 4-4-4"/></svg>`,
  liveTvSmall: `<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.3"><rect x="2" y="6" width="20" height="14" rx="2"/><polygon points="10 10 15 13 10 16 10 10" fill="currentColor" stroke="none"/></svg>`,
  globeSmall: `<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>`,
  pin: `<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M16 3v2l-1 1v4l2 2v2h-4v6l-1 2-1-2v-6H7v-2l2-2V6L8 5V3h8Z"/></svg>`,
  trash: `<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>`,
  share: `<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>`,
  external: `<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>`,
};

const NAV_TABS = [
  { id: "AGENDA", label: "Agenda", icon: ICONS.calendar },
  { id: "ESPORTES", label: "Esportes", icon: ICONS.trophy },
  { id: "AO_VIVO", label: "Ao Vivo", icon: ICONS.playCircle },
  { id: "ALERTAS", label: "Alertas", icon: ICONS.bell },
  { id: "CANAIS", label: "Canais", icon: ICONS.tv },
];

// ---------------------------------------------------------------------------
// Application State
// ---------------------------------------------------------------------------
const todayIso = getSaoPauloTodayIso();
const dateTabs = buildDateTabs(todayIso);

const state = {
  currentTab: "AGENDA",
  todayIso,
  dateTabs,
  selectedDateTabId: "today",
  selectedSport: null,
  selectedChannelFilter: null,
  searchQuery: "",
  isSearchOpen: false,
  collapsedGroups: new Set(),
  eventsByDate: {}, // dateIso -> { events, isUsingOfflineSeed, error }
  loadingDates: new Set(),
  socialPosts: [],
  isLoadingSocial: false,
  socialError: null,
  preferences: loadPreferences(),
  alerts: loadAlerts(),
  pinnedGroups: loadPinnedGroups(),
  selectedEventForSheet: null,
  sheetChosenLead: 15,
  selectedEventDetails: null,
  isLoadingEventDetails: false,
  nowMillis: Date.now(),
  hasAutoScrolledKey: null,
};

// Seed state from localStorage cache immediately for instant first paint
for (const tab of dateTabs) {
  const cached = loadCachedSchedule(tab.dateIso);
  if (cached && Array.isArray(cached.events)) {
    state.eventsByDate[tab.dateIso] = cached;
  }
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------
function esc(str) {
  return String(str ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

function getActiveDateTab() {
  return state.dateTabs.find((t) => t.id === state.selectedDateTabId) || state.dateTabs.find((t) => t.id === "today");
}

function getDayData(dateIso) {
  return state.eventsByDate[dateIso] || { events: [], isUsingOfflineSeed: false, error: null };
}

function matchesBroadcastFilter(event) {
  if (!event.channels || event.channels.length === 0) return false;
  return event.channels.some((ch) => isChannelEnabled(state.preferences, ch));
}

function computeDerived() {
  const tab = getActiveDateTab();
  const dayData = getDayData(tab.dateIso);
  const todayData = getDayData(state.todayIso);
  const dayEvents = dayData.events || [];
  const todayEvents = todayData.events || [];
  const now = state.nowMillis;
  const prefs = state.preferences;

  const channelModeFiltered = dayEvents.filter(
    (ev) => isSportEnabled(prefs, ev.sport) && matchesBroadcastFilter(ev)
  );

  // Sport counts sorted by priority
  const countMap = new Map();
  for (const ev of channelModeFiltered) {
    countMap.set(ev.sport, (countMap.get(ev.sport) || 0) + 1);
  }
  const availableSports = Array.from(countMap.entries()).sort(([sa, ca], [sb, cb]) => {
    const ia = PRIORITY_SPORT_KEYS.indexOf(sa);
    const ib = PRIORITY_SPORT_KEYS.indexOf(sb);
    const pa = ia >= 0 ? ia : 100;
    const pb = ib >= 0 ? ib : 100;
    if (pa !== pb) return pa - pb;
    if (cb !== ca) return cb - ca;
    return sportFromKey(sa).ordinal - sportFromKey(sb).ordinal;
  });

  const q = state.searchQuery.trim().toLowerCase();
  const finalEvents = channelModeFiltered.filter((ev) => {
    if (tab.kind === "LIVE_NOW" && eventStatus(ev, now) !== "LIVE") return false;
    if (state.selectedSport && ev.sport !== state.selectedSport) return false;
    if (
      state.selectedChannelFilter &&
      !(ev.channels || []).some((ch) => ch.name.toLowerCase() === state.selectedChannelFilter.toLowerCase())
    ) {
      return false;
    }
    if (q) {
      const sportName = sportFromKey(ev.sport).displayName.toLowerCase();
      const matchQ =
        (ev.title || "").toLowerCase().includes(q) ||
        (ev.competition || "").toLowerCase().includes(q) ||
        sportName.includes(q) ||
        (ev.channels || []).some((c) => (c.name || "").toLowerCase().includes(q));
      if (!matchQ) return false;
    }
    return true;
  });

  const chronologicalEvents = [...finalEvents].sort((a, b) => {
    if (a.startEpochMillis !== b.startEpochMillis) return a.startEpochMillis - b.startEpochMillis;
    const oa = sportFromKey(a.sport).ordinal;
    const ob = sportFromKey(b.sport).ordinal;
    if (oa !== ob) return oa - ob;
    return (a.competition || "").localeCompare(b.competition || "");
  });

  // Groups for Esporte / Liga mode
  const groupMap = new Map();
  for (const ev of finalEvents) {
    const key = `${ev.sport}::${ev.competition}`;
    if (!groupMap.has(key)) groupMap.set(key, []);
    groupMap.get(key).push(ev);
  }
  const groups = Array.from(groupMap.entries())
    .map(([key, list]) => {
      const sorted = list.sort((a, b) => a.startEpochMillis - b.startEpochMillis);
      const first = sorted[0];
      const sp = sportFromKey(first.sport);
      const liveCount = sorted.filter((ev) => eventStatus(ev, now) === "LIVE").length;
      return {
        key,
        title: first.competition,
        subtitle: sp.displayName,
        sport: sp,
        liveCount,
        isPinned: state.pinnedGroups.has(key),
        events: sorted,
      };
    })
    .sort((a, b) => {
      if (a.isPinned !== b.isPinned) return a.isPinned ? -1 : 1;
      const aLive = a.liveCount > 0 ? 1 : 0;
      const bLive = b.liveCount > 0 ? 1 : 0;
      if (aLive !== bLive) return bLive - aLive;
      const minA = a.events[0]?.startEpochMillis || 0;
      const minB = b.events[0]?.startEpochMillis || 0;
      if (minA !== minB) return minA - minB;
      return a.sport.ordinal - b.sport.ordinal;
    });

  const todayFiltered = todayEvents.filter(
    (ev) => isSportEnabled(prefs, ev.sport) && matchesBroadcastFilter(ev)
  );
  const liveEvents = todayFiltered.filter((ev) => eventStatus(ev, now) === "LIVE");
  const youtubeLiveEvents = todayFiltered
    .filter((ev) => (ev.channels || []).some((ch) => ch.type === "YOUTUBE"))
    .sort((a, b) => a.startEpochMillis - b.startEpochMillis);

  // Today channels summary
  const chMap = new Map();
  for (const ev of todayEvents) {
    for (const ch of ev.channels || []) {
      const name = String(ch.name || "").trim();
      if (!name) continue;
      const existing = chMap.get(name);
      if (!existing) {
        chMap.set(name, { name, type: ch.type, eventCount: 1, sampleYouTubeUrl: ch.url || null });
      } else {
        existing.eventCount += 1;
        if (!existing.sampleYouTubeUrl && ch.url) existing.sampleYouTubeUrl = ch.url;
      }
    }
  }
  const todayChannels = Array.from(chMap.values()).sort((a, b) => {
    const oa = BROADCAST_TYPE_BY_KEY[a.type]?.ordinal ?? 9;
    const ob = BROADCAST_TYPE_BY_KEY[b.type]?.ordinal ?? 9;
    if (oa !== ob) return oa - ob;
    if (b.eventCount !== a.eventCount) return b.eventCount - a.eventCount;
    return a.name.localeCompare(b.name);
  });

  const allCollapsed = groups.length > 0 && groups.every((g) => state.collapsedGroups.has(g.key));
  const alertIds = new Set(state.alerts.map((a) => a.eventId));

  // Build quick event lookup map for click handling
  const eventIndex = new Map();
  for (const ev of dayEvents) eventIndex.set(ev.id, ev);
  for (const ev of todayEvents) eventIndex.set(ev.id, ev);

  return {
    tab,
    dayData,
    isLoading: state.loadingDates.has(tab.dateIso),
    isUsingOfflineSeed: dayEvents.length > 0 && dayEvents.every((e) => e.source === "offline_seed"),
    totalEventsForDay: channelModeFiltered.length,
    availableSports,
    chronologicalEvents,
    groups,
    allCollapsed,
    liveEvents,
    liveCountToday: liveEvents.length,
    youtubeLiveEvents,
    todayChannels,
    alertIds,
    eventIndex,
  };
}

let lastDerived = null;

// ---------------------------------------------------------------------------
// Toast / Snackbar
// ---------------------------------------------------------------------------
function showToast(message) {
  const stack = document.getElementById("toast-stack");
  if (!stack) return;
  const item = document.createElement("div");
  item.className = "toast-item";
  item.innerHTML = `<span>${esc(message)}</span>`;
  stack.appendChild(item);
  setTimeout(() => {
    item.style.opacity = "0";
    item.style.transition = "opacity 0.2s ease";
    setTimeout(() => item.remove(), 220);
  }, 3600);
}

// ---------------------------------------------------------------------------
// API Fetching
// ---------------------------------------------------------------------------
async function fetchSchedule(dateIso, force = false) {
  state.loadingDates.add(dateIso);
  updateHeaderSpin();
  if (!state.eventsByDate[dateIso]) render();

  try {
    const res = await fetch(`./api/schedule?date=${encodeURIComponent(dateIso)}&force=${force ? "1" : "0"}`);
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const data = await res.json();
    state.eventsByDate[dateIso] = data;
    saveCachedSchedule(dateIso, data);
    syncActiveAlertsWithSchedule(data.events || []);
    if (force && !data.error) {
      showToast(`Programação atualizada (${(data.events || []).length} eventos)`);
    }
  } catch (err) {
    if (!state.eventsByDate[dateIso]) {
      state.eventsByDate[dateIso] = {
        events: [],
        isUsingOfflineSeed: false,
        error: `Não foi possível atualizar online (${err.message}).`,
      };
    }
    if (force) showToast("Não foi possível atualizar online agora.");
  } finally {
    state.loadingDates.delete(dateIso);
    render();
  }
}

async function fetchSocialAgenda(force = false) {
  state.isLoadingSocial = true;
  state.socialError = null;
  if (state.currentTab === "AO_VIVO") render();

  try {
    const res = await fetch(`./api/social?force=${force ? "1" : "0"}`);
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const data = await res.json();
    state.socialPosts = data.posts || [];
    state.socialError = data.error || null;
  } catch {
    state.socialError = "Não foi possível carregar @esportesnatv agora.";
  } finally {
    state.isLoadingSocial = false;
    if (state.currentTab === "AO_VIVO") render();
  }
}

async function fetchMatchDetails(event) {
  state.selectedEventDetails = null;
  if (event.sport !== "FUTEBOL" || !isMatchup(event)) {
    state.isLoadingEventDetails = false;
    renderDetailModal();
    return;
  }

  state.isLoadingEventDetails = true;
  renderDetailModal();

  try {
    const params = new URLSearchParams({
      eventId: event.id,
      date: event.dateIso,
      home: event.homeTeam || "",
      away: event.awayTeam || "",
      isLive: event.isLiveConfirmed ? "1" : "0",
      isFinished: event.isFinishedConfirmed ? "1" : "0",
    });
    const res = await fetch(`./api/match-details?${params.toString()}`);
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const details = await res.json();
    if (state.selectedEventForSheet?.id === event.id) {
      state.selectedEventDetails = details;
    }
  } catch {
    // Graceful silent fallback
  } finally {
    if (state.selectedEventForSheet?.id === event.id) {
      state.isLoadingEventDetails = false;
      renderDetailModal();
    }
  }
}

// ---------------------------------------------------------------------------
// Alerts Management & Scheduler
// ---------------------------------------------------------------------------
function buildAllLoadedEventsIndex(extraEvents = []) {
  const byId = new Map();
  for (const day of Object.values(state.eventsByDate)) {
    for (const ev of day?.events || []) {
      byId.set(ev.id, ev);
    }
  }
  for (const ev of extraEvents) {
    byId.set(ev.id, ev);
  }
  return byId;
}

function pruneFinishedAlerts(extraEvents = []) {
  const now = Date.now();
  const byId = buildAllLoadedEventsIndex(extraEvents);
  const next = pruneFinishedAlertsList(state.alerts, now, byId);
  if (next.length !== state.alerts.length) {
    state.alerts = next;
    saveAlerts(state.alerts);
    return true;
  }
  return false;
}

function syncActiveAlertsWithSchedule(events) {
  const now = Date.now();
  const byId = buildAllLoadedEventsIndex(events);
  const activeAlerts = pruneFinishedAlertsList(state.alerts, now, byId);
  let changed = activeAlerts.length !== state.alerts.length;

  state.alerts = activeAlerts.map((alert) => {
    const ev = byId.get(alert.eventId);
    if (!ev || alert.isFired || ev.startEpochMillis <= now) return alert;
    const updatedChannels = channelsSummary(ev);
    const newTrigger = ev.startEpochMillis - alert.leadMinutes * 60_000;
    if (alert.startEpochMillis !== ev.startEpochMillis || alert.channelsSummary !== updatedChannels) {
      changed = true;
      return {
        ...alert,
        startEpochMillis: ev.startEpochMillis,
        timeDisplay: ev.timeDisplay,
        channelsSummary: updatedChannels,
        youtubeUrl: primaryYouTubeUrl(ev),
        triggerEpochMillis: newTrigger,
      };
    }
    return alert;
  });
  if (changed) saveAlerts(state.alerts);
}

async function scheduleAlertForEvent(event, leadMinutes) {
  const now = Date.now();
  if (eventStatus(event, now) === "FINISHED") {
    const hadAlert = state.alerts.some((a) => a.eventId === event.id);
    if (hadAlert) {
      state.alerts = state.alerts.filter((a) => a.eventId !== event.id);
      saveAlerts(state.alerts);
    }
    showToast("Este evento já foi encerrado.");
    render();
    return false;
  }

  await requestBrowserNotificationPermission();
  const rawTrigger = event.startEpochMillis - leadMinutes * 60_000;
  const triggerMillis =
    rawTrigger <= now && event.startEpochMillis > now
      ? Math.min(now + 5_000, event.startEpochMillis)
      : rawTrigger;

  const title =
    event.competition && !event.title.toLowerCase().includes(event.competition.toLowerCase())
      ? `${event.competition}: ${event.title}`
      : event.title;

  const entry = {
    eventId: event.id,
    title,
    competition: event.competition,
    sportName: event.sport,
    timeDisplay: event.timeDisplay,
    dateIso: event.dateIso,
    channelsSummary: channelsSummary(event),
    youtubeUrl: primaryYouTubeUrl(event),
    startEpochMillis: event.startEpochMillis,
    leadMinutes,
    triggerEpochMillis: triggerMillis,
    isFired: false,
  };

  state.alerts = [...state.alerts.filter((a) => a.eventId !== event.id), entry].sort(
    (a, b) => a.startEpochMillis - b.startEpochMillis
  );
  saveAlerts(state.alerts);
  render();
  return true;
}

function cancelAlertById(eventId) {
  state.alerts = state.alerts.filter((a) => a.eventId !== eventId);
  saveAlerts(state.alerts);
  showToast("Alerta cancelado");
  render();
}

async function toggleAlertForEvent(event) {
  const exists = state.alerts.some((a) => a.eventId === event.id);
  if (exists) {
    state.alerts = state.alerts.filter((a) => a.eventId !== event.id);
    saveAlerts(state.alerts);
    showToast(`Alerta removido: ${event.title}`);
    render();
  } else {
    if (eventStatus(event, Date.now()) === "FINISHED") {
      showToast("Este evento já foi encerrado.");
      return;
    }
    const lead = state.preferences.defaultLeadMinutes;
    const saved = await scheduleAlertForEvent(event, lead);
    if (saved) {
      showToast(`Alerta ativado (${lead} min antes) • Onde assistir: ${channelsSummary(event)}`);
    }
  }
}

function checkDueAlerts() {
  const now = Date.now();
  const byId = buildAllLoadedEventsIndex();
  const pruned = pruneFinishedAlerts();
  let changed = false;
  for (const alert of state.alerts) {
    const matchedEvent = byId.get(alert.eventId) || null;
    if (isAlertEventFinished(alert, now, matchedEvent)) continue;
    if (!alert.isFired && alert.triggerEpochMillis <= now && now <= alert.startEpochMillis + 30 * 60_000) {
      alert.isFired = true;
      changed = true;
      dispatchWebNotification(alert, showToast);
    }
  }
  if (changed) saveAlerts(state.alerts);
  if (pruned) render();
}

// ---------------------------------------------------------------------------
// Component Renderers
// ---------------------------------------------------------------------------
function renderTeamBadgeHtml(teamName, logoUrl, isIndividual, large = false, showMonogram = true) {
  const lgClass = large ? "team-badge-lg" : "";
  const flag = isIndividual ? null : flagFor(teamName);
  if (flag) {
    return `<span class="team-badge-flag ${lgClass}" aria-hidden="true">${flag}</span>`;
  }

  const effectiveLogo = logoUrl || (isIndividual ? null : clubLogoFor(teamName));
  if (effectiveLogo) {
    const initials = getInitials(teamName);
    const monoColor = monogramColor(teamName);
    const wrapClass = isIndividual ? "team-badge-athlete" : "team-badge-crest";
    return `<span class="${wrapClass} ${lgClass}" data-fallback-initials="${esc(initials)}" data-fallback-color="${monoColor}" data-show-mono="${showMonogram ? "1" : "0"}"><img src="${esc(effectiveLogo)}" alt="${esc(teamName)}" loading="lazy" referrerpolicy="no-referrer" /></span>`;
  }

  if (!showMonogram) return "";
  const initials = getInitials(teamName);
  const color = monogramColor(teamName);
  return `<span class="team-badge-mono ${lgClass}" style="background:${color}33;color:${color}">${esc(initials)}</span>`;
}

function getInitials(name) {
  const parts = String(name || "")
    .trim()
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2);
  return parts.map((p) => p[0].toUpperCase()).join("") || "•";
}

function channelIconHtml(type) {
  if (type === "TV_ABERTA") return ICONS.tvSmall;
  if (type === "TV_FECHADA") return ICONS.liveTvSmall;
  if (type === "YOUTUBE") return ICONS.playSmall;
  return ICONS.globeSmall;
}

function renderChannelBadgesHtml(channels) {
  if (!channels || channels.length === 0) {
    return `<span style="font-size:11px;color:var(--text-muted)">Transmissão a confirmar</span>`;
  }
  return `<div class="channel-badges-row">${channels
    .map((ch) => {
      const label =
        ch.type === "YOUTUBE" && !ch.name.toLowerCase().includes("youtube")
          ? `${ch.name} • YT`
          : ch.name;
      const inner = `<span class="channel-badge-icon">${channelIconHtml(ch.type)}</span><span>${esc(label)}</span>`;
      if (ch.url) {
        return `<a class="channel-badge type-${esc(ch.type)}" href="${esc(ch.url)}" target="_blank" rel="noopener noreferrer" data-stop-card="1" title="Abrir ${esc(ch.name)}">${inner}</a>`;
      }
      return `<span class="channel-badge type-${esc(ch.type)}">${inner}</span>`;
    })
    .join("")}</div>`;
}

function renderEventCardHtml(ev, derived, showSportBadge = true, indexAttr = "") {
  const sport = sportFromKey(ev.sport);
  const status = eventStatus(ev, state.nowMillis);
  const showScores = hasScore(ev) && (status === "FINISHED" || status === "LIVE");
  const isLive = status === "LIVE";
  const isIndividual = INDIVIDUAL_SPORTS.has(ev.sport);
  const isAlert = derived.alertIds.has(ev.id);

  const hNum = ev.homeScore != null && /^\d+$/.test(String(ev.homeScore)) ? Number(ev.homeScore) : null;
  const aNum = ev.awayScore != null && /^\d+$/.test(String(ev.awayScore)) ? Number(ev.awayScore) : null;
  const homeWon = status === "FINISHED" && hNum !== null && aNum !== null && hNum > aNum;
  const awayWon = status === "FINISHED" && hNum !== null && aNum !== null && aNum > hNum;

  let timeColHtml = "";
  if (isLive) {
    const liveLabel = (ev.matchStatusText || "VIVO").slice(0, 6) || "VIVO";
    timeColHtml = `
      <span class="status-live-pill"><span class="live-dot"></span>${esc(liveLabel)}</span>
      <span class="time-sub">${esc(ev.timeDisplay)}</span>
    `;
  } else if (status === "FINISHED") {
    timeColHtml = `
      <span class="status-fin-pill ${showScores ? "has-score" : ""}">FIM</span>
      <span class="time-sub">${esc(ev.timeDisplay)}</span>
    `;
  } else {
    timeColHtml = `<span class="time-main">${esc(ev.timeDisplay)}</span>`;
  }

  let bodyCenterHtml = "";
  if (isMatchup(ev)) {
    const renderScore = (score, won) =>
      showScores
        ? `<span class="score-box ${isLive ? "live" : won ? "winner" : ""}">${esc(score)}</span>`
        : "";
    bodyCenterHtml = `
      <div class="team-row">
        ${renderTeamBadgeHtml(ev.homeTeam, ev.homeLogoUrl, isIndividual)}
        <span class="team-name ${homeWon ? "winner" : ""}">${esc(ev.homeTeam)}</span>
        ${renderScore(ev.homeScore, homeWon)}
      </div>
      <div class="team-row">
        ${renderTeamBadgeHtml(ev.awayTeam, ev.awayLogoUrl, isIndividual)}
        <span class="team-name ${awayWon ? "winner" : ""}">${esc(ev.awayTeam)}</span>
        ${renderScore(ev.awayScore, awayWon)}
      </div>
    `;
  } else {
    bodyCenterHtml = `<div class="event-single-title">${esc(ev.title)}</div>`;
  }

  return `
    <article class="event-card ${isLive ? "is-live" : ""}" data-event-id="${esc(ev.id)}" ${indexAttr}>
      <div class="event-card-top">
        ${
          showSportBadge
            ? `<span class="event-sport-tag" style="color:${sport.accentColor}">${sport.emoji} ${esc(sportDisplayName(ev))}</span><span class="event-dot-sep">•</span>`
            : ""
        }
        <span class="event-competition">${esc(ev.competition)}</span>
      </div>
      <div class="event-card-body">
        <div class="event-time-col">${timeColHtml}</div>
        <div class="event-teams-col">${bodyCenterHtml}</div>
        <button type="button" class="alert-bell-btn ${isAlert ? "active" : ""}" data-toggle-alert="${esc(ev.id)}" title="${isAlert ? "Remover notificação" : "Ativar notificação"}" aria-label="${isAlert ? "Remover notificação" : "Ativar notificação"}">
          ${isAlert ? ICONS.bellActive : ICONS.bell}
        </button>
      </div>
      ${renderChannelBadgesHtml(ev.channels)}
    </article>
  `;
}

// ---------------------------------------------------------------------------
// Screen Renderers (All 5 Tabs)
// ---------------------------------------------------------------------------
function renderScheduleScreen(d) {
  const isTimeMode = state.preferences.sortByTime;

  const offlineBanner = d.isUsingOfflineSeed
    ? `<button type="button" class="offline-banner" data-action="refresh">
         <span>⚠️</span>
         <span>Programação offline de exemplo • Clique para tentar atualizar</span>
       </button>`
    : "";

  const datePillsHtml = state.dateTabs
    .map((tab) => {
      const active = tab.id === state.selectedDateTabId;
      const sub = tab.kind === "LIVE_NOW" ? String(d.liveCountToday) : tab.subLabel;
      return `
        <button type="button" class="date-pill ${active ? "active" : ""}" data-date-tab="${tab.id}">
          <span class="date-pill-top">
            ${tab.kind === "LIVE_NOW" ? `<span class="live-dot"></span>` : ""}
            ${esc(tab.label)}
          </span>
          <span class="date-pill-sub">${esc(sub)}</span>
        </button>
      `;
    })
    .join("");

  const activeChannelHtml = state.selectedChannelFilter
    ? `<div class="active-filter-row">
         <button type="button" class="active-channel-chip" data-action="clear-channel">
           <span>Canal: ${esc(state.selectedChannelFilter)}</span>
           <span>✕</span>
         </button>
       </div>`
    : "";

  const sportChipsHtml = d.availableSports.length
    ? `<div class="sport-chips-row">
         <button type="button" class="sport-chip ${state.selectedSport === null ? "active" : ""}" style="--chip-accent:var(--brand)" data-sport-filter="">
           Todos (${d.totalEventsForDay})
         </button>
         ${d.availableSports
           .map(([spKey, count]) => {
             const sp = sportFromKey(spKey);
             const selected = state.selectedSport === spKey;
             return `<button type="button" class="sport-chip ${selected ? "active" : ""}" style="--chip-accent:${sp.accentColor}" data-sport-filter="${spKey}">
               ${sp.emoji} ${esc(sp.displayName)} (${count})
             </button>`;
           })
           .join("")}
       </div>`
    : "";

  let contentHtml = "";
  const isEmpty = isTimeMode ? d.chronologicalEvents.length === 0 : d.groups.length === 0;

  if (d.isLoading && isEmpty) {
    contentHtml = `<div class="loading-state"><span class="spinner"></span><span>Buscando programação atualizada...</span></div>`;
  } else if (isEmpty) {
    const hasFilter = Boolean(
      state.selectedSport || state.selectedChannelFilter || state.searchQuery.trim() || state.selectedDateTabId === "live"
    );
    contentHtml = `
      <div class="empty-state">
        <div class="empty-state-icon">📺</div>
        <div class="empty-state-title">${
          hasFilter
            ? "Nenhum evento encontrado com os filtros atuais"
            : "Nenhuma transmissão carregada para esta data"
        }</div>
        <div class="empty-state-desc">${
          hasFilter
            ? "Clique abaixo para limpar os filtros e ver toda a programação."
            : "Clique no botão de atualizar no topo para recarregar o guia."
        }</div>
        ${
          hasFilter
            ? `<button type="button" class="btn-primary" data-action="clear-all-filters">Limpar filtros</button>`
            : `<button type="button" class="btn-primary" data-action="refresh">Atualizar agora</button>`
        }
      </div>
    `;
  } else if (isTimeMode) {
    contentHtml = `<div class="events-list chrono-grid" id="chrono-list">
      ${d.chronologicalEvents
        .map((ev, idx) => renderEventCardHtml(ev, d, true, `data-chrono-idx="${idx}"`))
        .join("")}
    </div>`;
  } else {
    contentHtml = d.groups
      .map((group) => {
        const collapsed = state.collapsedGroups.has(group.key);
        return `
          <section class="group-block">
            <div class="group-header" data-toggle-group="${esc(group.key)}">
              <div class="group-emoji-box" style="background:${group.sport.accentColor}29">${group.sport.emoji}</div>
              <div class="group-title-col">
                <div class="group-title">${esc(group.title)}</div>
                <div class="group-subtitle">${esc(group.subtitle)} • ${group.events.length} evento(s)</div>
              </div>
              ${group.liveCount > 0 ? `<span class="group-live-pill">${group.liveCount} ao vivo</span>` : ""}
              <button type="button" class="group-pin-btn ${group.isPinned ? "pinned" : ""}" data-pin-group="${esc(group.key)}" title="${group.isPinned ? "Desafixar" : "Fixar no topo"}">
                ${ICONS.pin}
              </button>
              <span style="color:var(--text-muted);font-size:12px">${collapsed ? "▼" : "▲"}</span>
            </div>
            ${
              collapsed
                ? ""
                : `<div class="events-list chrono-grid">
                    ${group.events.map((ev) => renderEventCardHtml(ev, d, state.selectedSport === null)).join("")}
                  </div>`
            }
          </section>
        `;
      })
      .join("");
  }

  return `
    ${offlineBanner}
    <div class="control-panel">
      <div class="date-tabs-row">${datePillsHtml}</div>
      <div class="panel-divider"></div>
      <div class="sort-toolbar">
        <div class="segmented-control" role="tablist">
          <button type="button" class="segmented-btn ${isTimeMode ? "active" : ""}" data-sort-mode="TIME">
            ${ICONS.clock}<span>Por Horário</span>
          </button>
          <button type="button" class="segmented-btn ${!isTimeMode ? "active" : ""}" data-sort-mode="SPORT">
            ${ICONS.trophy}<span>Esporte / Liga</span>
          </button>
        </div>
        ${
          !isTimeMode
            ? `<button type="button" class="collapse-all-btn" data-action="toggle-collapse-all" title="Recolher ou expandir tudo">
                 ${d.allCollapsed ? "Expandir" : "Recolher"}
               </button>`
            : ""
        }
      </div>
    </div>
    ${activeChannelHtml}
    ${sportChipsHtml}
    ${contentHtml}
  `;
}

function renderSportsDirectoryScreen(d) {
  const prefs = state.preferences;
  const countBySport = Object.fromEntries(d.availableSports);
  const allOn = allSportsEnabled(prefs);
  const enabledCount = SPORT_CATEGORIES.filter((s) => isSportEnabled(prefs, s.key)).length;

  const ordered = [...SPORT_CATEGORIES].sort((a, b) => {
    const ea = isSportEnabled(prefs, a.key) ? 1 : 0;
    const eb = isSportEnabled(prefs, b.key) ? 1 : 0;
    if (ea !== eb) return eb - ea;
    const ca = countBySport[a.key] || 0;
    const cb = countBySport[b.key] || 0;
    if (ca !== cb) return cb - ca;
    return a.ordinal - b.ordinal;
  });

  return `
    <div class="screen-header">
      <h2 class="screen-title">Modalidades Esportivas</h2>
      <p class="screen-desc">Selecione quais esportes devem aparecer na Agenda ou ative Todos. Clique em um card para filtrar diretamente na Agenda.</p>
    </div>

    <div class="card-panel ${allOn ? "highlight-brand" : ""}">
      <div class="master-switch-row">
        <div>
          <div style="font-size:15px;font-weight:700">Todos os esportes</div>
          <div style="font-size:12px;color:${allOn ? "var(--brand-strong)" : "var(--text-muted)"}">
            ${allOn ? "Todas as modalidades visíveis na Agenda" : `${enabledCount} modalidade(s) selecionada(s)`}
          </div>
        </div>
        <label class="switch">
          <input type="checkbox" ${allOn ? "checked" : ""} data-toggle-all-sports="1" />
          <span class="switch-slider"></span>
        </label>
      </div>
    </div>

    <div class="sports-grid">
      ${ordered
        .map((sport) => {
          const count = countBySport[sport.key] || 0;
          const enabled = isSportEnabled(prefs, sport.key);
          const badgeText = !enabled
            ? "Oculto na Agenda"
            : count > 0
            ? `${count} hoje`
            : "Sem eventos hoje";
          return `
            <div class="sport-dir-card" style="border-color:${enabled ? `${sport.accentColor}80` : "var(--line)"}" data-open-sport="${sport.key}">
              <div class="sport-dir-top">
                <div class="group-emoji-box" style="background:${sport.accentColor}29">${sport.emoji}</div>
                <input type="checkbox" class="custom-checkbox" ${enabled ? "checked" : ""} data-toggle-sport="${sport.key}" aria-label="Habilitar ${esc(sport.displayName)}" />
              </div>
              <div class="sport-dir-name" style="color:${enabled ? "var(--text-primary)" : "var(--text-muted)"}">${esc(sport.displayName)}</div>
              <span class="sport-dir-pill ${count > 0 && enabled ? "active" : ""}">${esc(badgeText)}</span>
            </div>
          `;
        })
        .join("")}
    </div>
  `;
}

function renderLiveAndSocialScreen(d) {
  const liveHtml =
    d.liveEvents.length === 0
      ? `<div class="card-panel" style="color:var(--text-muted);font-size:13px">Nenhum evento esportivo em andamento neste momento.</div>`
      : `<div class="events-list chrono-grid">${d.liveEvents.map((ev) => renderEventCardHtml(ev, d, true)).join("")}</div>`;

  const ytHtml =
    d.youtubeLiveEvents.length === 0
      ? `<div class="card-panel" style="color:var(--text-muted);font-size:13px">Sem transmissões no YouTube listadas para hoje.</div>`
      : `<div class="events-list chrono-grid">${d.youtubeLiveEvents.slice(0, 15).map((ev) => renderEventCardHtml(ev, d, true)).join("")}</div>`;

  let socialHtml = "";
  if (state.isLoadingSocial && state.socialPosts.length === 0) {
    socialHtml = `<div class="loading-state"><span class="spinner"></span><span>Carregando @esportesnatv...</span></div>`;
  } else if (state.socialError && state.socialPosts.length === 0) {
    socialHtml = `<div class="card-panel" style="color:var(--text-muted);font-size:13px">${esc(state.socialError)}</div>`;
  } else {
    socialHtml = `<div class="social-posts-list">${state.socialPosts
      .map(
        (post) => `
        <article class="social-post-card">
          <div class="social-post-head">
            <div class="social-post-text">${esc(post.text || "Agenda Esportiva @esportesnatv")}</div>
            <a href="${esc(post.postUrl)}" target="_blank" rel="noopener noreferrer" class="icon-btn" title="Abrir post no Bluesky" style="width:32px;height:32px">${ICONS.external}</a>
          </div>
          ${
            post.images && post.images.length
              ? `<div class="social-gallery">
                  ${post.images
                    .map(
                      (img) =>
                        `<img class="social-thumb" src="${esc(img.thumbUrl)}" alt="${esc(img.alt || post.text)}" loading="lazy" data-lightbox-src="${esc(img.fullsizeUrl)}" />`
                    )
                    .join("")}
                </div>`
              : ""
          }
        </article>
      `
      )
      .join("")}</div>`;
  }

  return `
    <div class="section-heading-row">
      <div class="section-heading-left">
        <span class="live-dot lg"></span>
        <h2 class="section-heading-title">Acontecendo Agora (${d.liveEvents.length})</h2>
      </div>
    </div>
    ${liveHtml}

    <div class="section-heading-row">
      <div class="section-heading-left">
        <span class="yt-badge-sq">${ICONS.playSmall}</span>
        <div>
          <h2 class="section-heading-title">Ao Vivo no YouTube Brasil (${d.youtubeLiveEvents.length})</h2>
          <p class="section-heading-sub">CazéTV, Canal GOAT, Ge TV, NBB, Vôlei Brasil e mais</p>
        </div>
      </div>
    </div>
    ${ytHtml}

    <div class="section-heading-row">
      <div>
        <h2 class="section-heading-title">Agenda Visual @esportesnatv</h2>
        <p class="section-heading-sub">Cards diários publicados por @esportesnatv</p>
      </div>
      <div style="display:flex;align-items:center;gap:6px">
        <button type="button" class="btn-outline" data-action="refresh-social" title="Atualizar feed">↻ Atualizar</button>
        <a href="https://www.threads.com/@esportesnatv" target="_blank" rel="noopener noreferrer" class="btn-outline">Threads ${ICONS.external}</a>
      </div>
    </div>
    ${socialHtml}
  `;
}

function renderAlertsScreen() {
  const prefs = state.preferences;
  const notifPermission =
    typeof window !== "undefined" && "Notification" in window ? Notification.permission : "unsupported";

  const alertsHtml =
    state.alerts.length === 0
      ? `<div class="card-panel" style="color:var(--text-muted);font-size:13px">
           Você ainda não ativou nenhum alerta. Clique no 🔔 em qualquer jogo, corrida ou luta para ser avisado no navegador onde assistir.
         </div>`
      : state.alerts
          .map((alert) => {
            const sp = sportFromKey(alert.sportName);
            return `
              <div class="alert-item">
                <span class="alert-item-emoji">${sp.emoji}</span>
                <div class="alert-item-body">
                  <div class="alert-item-title">${esc(alert.title)}</div>
                  <div class="alert-item-meta">${esc(alert.dateIso)} • ${esc(alert.timeDisplay)} (${alert.leadMinutes === 0 ? "na hora" : `${alert.leadMinutes} min antes`})</div>
                  <div class="alert-item-channels">📺 Onde assistir: ${esc(alert.channelsSummary)}</div>
                </div>
                <button type="button" class="icon-btn" style="color:var(--live-red)" data-cancel-alert="${esc(alert.eventId)}" title="Remover alerta">${ICONS.trash}</button>
              </div>
            `;
          })
          .join("");

  return `
    <div class="screen-header">
      <h2 class="screen-title">Alertas e Preferências</h2>
      <p class="screen-desc">Cada notificação informa a atração esportiva e o canal da transmissão (mantenha a aba aberta para receber lembretes do navegador).</p>
    </div>

    <div class="card-panel" style="display:flex;flex-direction:column;gap:14px">
      <div>
        <div class="detail-section-title">Antecedência padrão do lembrete</div>
        <div class="chip-group">
          ${LEAD_OPTIONS.map(
            (mins) => `
            <button type="button" class="choice-chip ${prefs.defaultLeadMinutes === mins ? "active" : ""}" data-default-lead="${mins}">
              ${mins === 0 ? "Na hora" : `${mins} min`}
            </button>`
          ).join("")}
        </div>
      </div>

      <div>
        <div class="detail-section-title">Filtro de transmissões brasileiras</div>
        <div class="chip-group">
          ${BROADCAST_FILTER_MODES.map(
            (m) => `
            <button type="button" class="choice-chip ${prefs.broadcastFilterMode === m.key ? "active" : ""}" data-broadcast-filter="${m.key}">
              ${esc(m.label)}
            </button>`
          ).join("")}
        </div>
      </div>

      <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px">
        <button type="button" class="btn-primary" style="flex:1" data-action="test-notification">
          ${ICONS.bellActive}
          <span>Testar Notificação Agora</span>
        </button>
        <span style="font-size:11.5px;color:var(--text-muted)">
          Status do navegador: <strong>${
            notifPermission === "granted"
              ? "Autorizado"
              : notifPermission === "denied"
              ? "Bloqueado (usará alerta no app)"
              : notifPermission === "default"
              ? "A solicitar"
              : "Alerta no app"
          }</strong>
        </span>
      </div>
    </div>

    <div class="section-heading-row">
      <h3 class="section-heading-title">Notificações Agendadas (${state.alerts.length})</h3>
    </div>
    ${alertsHtml}
  `;
}

function mergeWithDefaultCatalog(todayList, defaults, type) {
  const map = new Map();
  for (const ch of todayList) {
    map.set(ch.name.trim().toLowerCase(), ch);
  }
  for (const def of defaults) {
    const key = def.trim().toLowerCase();
    if (!map.has(key)) {
      map.set(key, { name: def, type, eventCount: 0, sampleYouTubeUrl: null });
    }
  }
  return Array.from(map.values()).sort((a, b) => {
    const aHas = a.eventCount > 0 ? 1 : 0;
    const bHas = b.eventCount > 0 ? 1 : 0;
    if (aHas !== bHas) return bHas - aHas;
    if (b.eventCount !== a.eventCount) return b.eventCount - a.eventCount;
    return a.name.localeCompare(b.name);
  });
}

function renderChannelsDirectoryScreen(d) {
  const prefs = state.preferences;
  const byType = { TV_ABERTA: [], TV_FECHADA: [], YOUTUBE: [], STREAMING: [] };
  for (const ch of d.todayChannels) {
    if (byType[ch.type]) byType[ch.type].push(ch);
  }

  const mergedByType = {};
  for (const bt of BROADCAST_TYPES) {
    mergedByType[bt.key] = mergeWithDefaultCatalog(byType[bt.key], DEFAULT_CHANNEL_CATALOGS[bt.key], bt.key);
  }
  const allStreamingNames = mergedByType.STREAMING.map((c) => c.name);
  // Store for click handler
  window.__allStreamingNames = allStreamingNames;

  const sectionsHtml = BROADCAST_TYPES.map((bt) => {
    const list = mergedByType[bt.key];
    const typeEnabled =
      bt.key === "TV_ABERTA"
        ? prefs.enableTvAberta
        : bt.key === "YOUTUBE"
        ? prefs.enableYouTube
        : bt.key === "TV_FECHADA"
        ? prefs.enableTvFechada
        : prefs.enableStreaming;

    return `
      <div class="channel-cat-header" style="border-color:${typeEnabled ? bt.accentVar : "var(--line)"}">
        <div style="display:flex;align-items:center;gap:10px">
          <span style="color:${bt.accentVar};display:inline-flex">${channelIconHtml(bt.key)}</span>
          <div>
            <div style="font-size:15px;font-weight:800">${esc(bt.label)} (${list.length})</div>
            <div style="font-size:11.5px;color:${typeEnabled ? "var(--brand-strong)" : "var(--text-muted)"}">
              ${typeEnabled ? "Exibindo transmissões na Agenda" : "Oculto da Agenda"}
            </div>
          </div>
        </div>
        <label class="switch">
          <input type="checkbox" ${typeEnabled ? "checked" : ""} data-toggle-broadcast-type="${bt.key}" />
          <span class="switch-slider"></span>
        </label>
      </div>
      <div class="channel-cat-list">
        ${list
          .map((ch) => {
            const checked = isChannelCheckedInDirectory(prefs, bt.key, ch.name);
            return `
              <div class="channel-row-card" data-select-channel="${esc(ch.name)}">
                <input type="checkbox" class="custom-checkbox" ${checked ? "checked" : ""} data-toggle-channel-type="${bt.key}" data-toggle-channel-name="${esc(ch.name)}" aria-label="Exibir ${esc(ch.name)}" />
                <div class="channel-row-info">
                  <div class="channel-row-name" style="color:${checked ? "var(--text-primary)" : "var(--text-muted)"}">${esc(ch.name)}</div>
                  <div class="channel-row-count">${ch.eventCount > 0 ? `${ch.eventCount} evento(s) hoje` : "Sem jogos hoje"}</div>
                </div>
                <span style="color:var(--text-muted)">›</span>
              </div>
            `;
          })
          .join("")}
      </div>
    `;
  }).join("");

  return `
    <div class="screen-header">
      <h2 class="screen-title">Filtro de Canais</h2>
      <p class="screen-desc">Marque quais categorias e canais específicos de TV Aberta, TV Fechada, YouTube e Streaming devem aparecer na Agenda. Clique no nome para filtrar os jogos.</p>
    </div>
    ${sectionsHtml}
  `;
}

// ---------------------------------------------------------------------------
// Detail Modal Renderer
// ---------------------------------------------------------------------------
function renderDetailModal() {
  const backdrop = document.getElementById("detail-modal");
  const sheet = document.getElementById("detail-modal-sheet");
  const ev = state.selectedEventForSheet;
  if (!ev) {
    backdrop.hidden = true;
    sheet.innerHTML = "";
    return;
  }

  backdrop.hidden = false;
  const sport = sportFromKey(ev.sport);
  const isIndividual = INDIVIDUAL_SPORTS.has(ev.sport);
  const isAlert = state.alerts.some((a) => a.eventId === ev.id);

  let matchupHtml = "";
  if (hasScore(ev) && isMatchup(ev)) {
    const hInt = /^\d+$/.test(String(ev.homeScore)) ? Number(ev.homeScore) : null;
    const aInt = /^\d+$/.test(String(ev.awayScore)) ? Number(ev.awayScore) : null;
    const homeWon = hInt !== null && aInt !== null && hInt > aInt;
    const awayWon = hInt !== null && aInt !== null && aInt > hInt;
    const statusLabel = ev.isFinishedConfirmed
      ? `PLACAR FINAL (${ev.matchStatusText || "FIM"})`
      : ev.isLiveConfirmed
      ? `AO VIVO (${ev.matchStatusText || "EM ANDAMENTO"})`
      : "PLACAR";

    matchupHtml = `
      <div class="detail-score-card ${ev.isLiveConfirmed ? "is-live" : ""}">
        <div class="detail-score-status">${esc(statusLabel)}</div>
        <div class="detail-side-row">
          ${renderTeamBadgeHtml(ev.homeTeam, ev.homeLogoUrl, isIndividual, true, false)}
          <span class="detail-side-name">${esc(ev.homeTeam)}</span>
          <span class="score-box ${ev.isLiveConfirmed ? "live" : homeWon ? "winner" : ""}" style="font-size:16px;padding:3px 9px">${esc(ev.homeScore)}</span>
        </div>
        <div class="detail-side-row">
          ${renderTeamBadgeHtml(ev.awayTeam, ev.awayLogoUrl, isIndividual, true, false)}
          <span class="detail-side-name">${esc(ev.awayTeam)}</span>
          <span class="score-box ${ev.isLiveConfirmed ? "live" : awayWon ? "winner" : ""}" style="font-size:16px;padding:3px 9px">${esc(ev.awayScore)}</span>
        </div>
      </div>
    `;
  } else if (isMatchup(ev)) {
    matchupHtml = `
      <div style="display:flex;flex-direction:column;gap:8px">
        <div class="detail-side-row">
          ${renderTeamBadgeHtml(ev.homeTeam, ev.homeLogoUrl, isIndividual, true, false)}
          <span class="detail-side-name">${esc(ev.homeTeam)}</span>
        </div>
        <div class="detail-side-row">
          ${renderTeamBadgeHtml(ev.awayTeam, ev.awayLogoUrl, isIndividual, true, false)}
          <span class="detail-side-name">${esc(ev.awayTeam)}</span>
        </div>
      </div>
    `;
  } else {
    matchupHtml = `<h3 id="detail-modal-title" style="margin:0;font-size:20px;font-weight:800">${esc(ev.title)}</h3>`;
  }

  // Football key events
  let keyEventsHtml = "";
  if (ev.sport === "FUTEBOL" && isMatchup(ev)) {
    if (state.isLoadingEventDetails) {
      keyEventsHtml = `<div style="display:flex;align-items:center;gap:8px;font-size:12px;color:var(--text-muted)"><span class="spinner" style="width:15px;height:15px;border-width:2px"></span><span>Carregando lances e classificação...</span></div>`;
    } else if (state.selectedEventDetails?.keyEvents?.length) {
      keyEventsHtml = `
        <div>
          <div class="detail-section-title">Principais lances</div>
          <div class="key-events-box">
            ${state.selectedEventDetails.keyEvents
              .map((item) => {
                const suffix =
                  item.type === "PENALTY_GOAL" ? " (P)" : item.type === "OWN_GOAL" ? " (GC)" : "";
                const icon =
                  item.type === "RED_CARD" ? `<span class="red-card-icon"></span>` : `<span>⚽</span>`;
                return `
                  <div class="key-event-row">
                    <span class="key-event-min">${esc(item.minuteDisplay || "•")}</span>
                    ${icon}
                    <div style="min-width:0;flex:1">
                      <div style="font-size:12.5px;font-weight:700">${esc(item.playerName + suffix)}</div>
                      <div style="font-size:10.5px;color:var(--text-muted)">${esc(item.isHomeTeam ? ev.homeTeam : ev.awayTeam)}</div>
                    </div>
                  </div>
                `;
              })
              .join("")}
          </div>
        </div>
      `;
    }
  }

  // Football standings
  let standingsHtml = "";
  const standings = state.selectedEventDetails?.standings;
  if (ev.sport === "FUTEBOL" && standings && standings.rows && standings.rows.length) {
    let header = "Classificação";
    if (standings.competitionName) header += ` • ${standings.competitionName}`;
    if (standings.groupName) header += ` (${standings.groupName})`;
    standingsHtml = `
      <div class="panel-divider"></div>
      <div>
        <div class="detail-section-title">${esc(header)}</div>
        <div class="standings-table-wrap">
          <table class="standings-table">
            <thead>
              <tr>
                <th>#</th><th>Time</th><th class="num">P</th><th class="num">J</th><th class="num">V</th><th class="num">SG</th>
              </tr>
            </thead>
            <tbody>
              ${standings.rows
                .map(
                  (r) => `
                  <tr class="${r.isHighlighted ? "highlighted" : ""}">
                    <td class="pos">${r.position}</td>
                    <td class="team">${esc(r.teamName)}</td>
                    <td class="num"><strong>${r.points}</strong></td>
                    <td class="num">${r.played}</td>
                    <td class="num">${r.won}</td>
                    <td class="num">${r.goalDiff > 0 ? `+${r.goalDiff}` : r.goalDiff}</td>
                  </tr>
                `
                )
                .join("")}
            </tbody>
          </table>
        </div>
      </div>
    `;
  }

  // Channels section
  const channelsHtml =
    !ev.channels || ev.channels.length === 0
      ? `<p style="font-size:13px;color:var(--text-muted);margin:0">Emissora ainda não confirmada.</p>`
      : ev.channels
          .map((ch) => {
            const typeLabel = BROADCAST_TYPE_BY_KEY[ch.type]?.label || ch.type;
            return `
              <div class="detail-channel-row">
                <div>
                  <div style="font-size:14px;font-weight:700">${esc(ch.name)}</div>
                  <div style="font-size:11px;color:var(--text-muted)">${esc(typeLabel)}</div>
                </div>
                ${
                  ch.type === "YOUTUBE" && ch.url
                    ? `<a href="${esc(ch.url)}" target="_blank" rel="noopener noreferrer" class="btn-youtube">${ICONS.playSmall}<span>Abrir YouTube</span></a>`
                    : ""
                }
              </div>
            `;
          })
          .join("");

  sheet.innerHTML = `
    <div class="modal-top-bar">
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <span class="modal-sport-pill" style="background:${sport.accentColor}29;color:${sport.accentColor}">
          ${sport.emoji} ${esc(sportDisplayName(ev))}
        </span>
        <span style="font-size:12px;color:var(--text-muted);font-weight:600">
          ${esc(ev.dateIso)} • ${esc(ev.timeDisplay)} (Brasília)
        </span>
      </div>
      <button type="button" class="modal-close-btn" data-action="close-modal" aria-label="Fechar">✕</button>
    </div>

    <div>
      <div style="font-size:13px;font-weight:600;color:var(--text-muted);margin-bottom:6px">${esc(ev.competition)}</div>
      ${matchupHtml}
    </div>

    ${keyEventsHtml}

    <div class="panel-divider"></div>

    <div>
      <div class="detail-section-title">Onde assistir ao vivo</div>
      ${channelsHtml}
    </div>

    ${standingsHtml}

    <div class="panel-divider"></div>

    <div style="display:flex;flex-direction:column;gap:10px">
      <div class="detail-section-title" style="margin:0">Lembrete por notificação</div>
      <div class="chip-group">
        ${LEAD_OPTIONS.map(
          (mins) => `
          <button type="button" class="choice-chip ${state.sheetChosenLead === mins ? "active" : ""}" data-sheet-lead="${mins}">
            ${mins === 0 ? "Na hora" : `${mins} min antes`}
          </button>`
        ).join("")}
      </div>
      <div style="display:flex;gap:10px">
        <button type="button" class="btn-primary" style="flex:1" data-action="save-sheet-alert">
          ${ICONS.bellActive}
          <span>${isAlert ? "Atualizar Alerta" : "Ativar Alerta"}</span>
        </button>
        ${
          isAlert
            ? `<button type="button" class="btn-outline btn-danger-outline" data-action="cancel-sheet-alert" title="Cancelar alerta">Cancelar</button>`
            : ""
        }
      </div>
    </div>

    <div style="display:flex;gap:10px">
      <button type="button" class="btn-outline" style="flex:1" data-action="share-event">
        ${ICONS.share}<span>Compartilhar</span>
      </button>
      ${
        ev.detailsUrl
          ? `<a href="${esc(ev.detailsUrl)}" target="_blank" rel="noopener noreferrer" class="btn-outline" title="Abrir fonte">${ICONS.external}<span>Fonte</span></a>`
          : ""
      }
    </div>
  `;

  attachImageErrorFallbacks(sheet);
}

// ---------------------------------------------------------------------------
// Top-level Render & Navigation
// ---------------------------------------------------------------------------
function applyTheme() {
  const isLight = state.preferences.themeMode === "LIGHT";
  document.documentElement.setAttribute("data-theme", isLight ? "light" : "dark");
  const metaTheme = document.querySelector('meta[name="theme-color"]');
  if (metaTheme) metaTheme.setAttribute("content", isLight ? "#F4F4F5" : "#09090B");
  const themeIcon = document.getElementById("theme-icon");
  if (themeIcon) themeIcon.innerHTML = isLight ? ICONS.moon : ICONS.sun;
}

function updateHeaderSpin() {
  const btn = document.getElementById("btn-refresh");
  if (!btn) return;
  const tab = getActiveDateTab();
  btn.classList.toggle("is-spinning", state.loadingDates.has(tab.dateIso));
}

function renderNavs(d) {
  const desktopNav = document.getElementById("desktop-nav");
  const bottomNav = document.getElementById("bottom-nav");

  const badgeHtml = (tabId) => {
    if (tabId === "AO_VIVO" && d.liveCountToday > 0) {
      return `<span class="nav-badge live">${d.liveCountToday > 99 ? "99+" : d.liveCountToday}</span>`;
    }
    if (tabId === "ALERTAS" && state.alerts.length > 0) {
      return `<span class="nav-badge brand">${state.alerts.length > 99 ? "99+" : state.alerts.length}</span>`;
    }
    return "";
  };

  if (desktopNav) {
    desktopNav.innerHTML = NAV_TABS.map(
      (t) => `
      <button type="button" class="desktop-nav-btn ${state.currentTab === t.id ? "active" : ""}" data-nav-tab="${t.id}">
        ${t.icon}
        <span>${t.label}</span>
        ${badgeHtml(t.id)}
      </button>`
    ).join("");
  }

  if (bottomNav) {
    bottomNav.innerHTML = NAV_TABS.map(
      (t) => `
      <button type="button" class="bottom-nav-btn ${state.currentTab === t.id ? "active" : ""}" data-nav-tab="${t.id}">
        <span class="bottom-nav-icon-wrap">${t.icon}${badgeHtml(t.id)}</span>
        <span>${t.label}</span>
      </button>`
    ).join("");
  }
}

function attachImageErrorFallbacks(rootEl) {
  rootEl.querySelectorAll("img").forEach((img) => {
    img.addEventListener(
      "error",
      () => {
        const wrap = img.parentElement;
        if (!wrap || !wrap.hasAttribute("data-fallback-initials")) return;
        const showMono = wrap.getAttribute("data-show-mono") === "1";
        if (!showMono) {
          wrap.remove();
          return;
        }
        const initials = wrap.getAttribute("data-fallback-initials") || "•";
        const color = wrap.getAttribute("data-fallback-color") || "#4ADE80";
        const isLg = wrap.classList.contains("team-badge-lg");
        const span = document.createElement("span");
        span.className = `team-badge-mono ${isLg ? "team-badge-lg" : ""}`;
        span.style.background = `${color}33`;
        span.style.color = color;
        span.textContent = initials;
        wrap.replaceWith(span);
      },
      { once: true }
    );
  });
}

function maybeAutoScrollToCurrent(d) {
  if (state.currentTab !== "AGENDA" || !state.preferences.sortByTime) return;
  if (state.selectedDateTabId !== "today" || d.chronologicalEvents.length === 0) return;

  const scrollKey = `${state.selectedDateTabId}|${state.selectedSport || ""}|${state.selectedChannelFilter || ""}|${d.chronologicalEvents.length}`;
  if (state.hasAutoScrolledKey === scrollKey) return;
  state.hasAutoScrolledKey = scrollKey;

  const now = state.nowMillis;
  let targetIdx = d.chronologicalEvents.findIndex((ev) => eventStatus(ev, now) !== "FINISHED");
  if (targetIdx < 0) {
    let bestDiff = Infinity;
    targetIdx = 0;
    d.chronologicalEvents.forEach((ev, idx) => {
      const diff = Math.abs(ev.startEpochMillis - now);
      if (diff < bestDiff) {
        bestDiff = diff;
        targetIdx = idx;
      }
    });
  }

  if (targetIdx > 1) {
    const el = document.querySelector(`[data-chrono-idx="${targetIdx}"]`);
    if (el) {
      requestAnimationFrame(() => {
        el.scrollIntoView({ behavior: "smooth", block: "center" });
      });
    }
  }
}

function render() {
  applyTheme();
  const d = computeDerived();
  lastDerived = d;

  const subtitle = document.getElementById("header-subtitle");
  if (subtitle) {
    subtitle.textContent = `${d.totalEventsForDay} transmissões no guia`;
  }

  const searchBtn = document.getElementById("btn-search-toggle");
  const searchDrawer = document.getElementById("search-drawer");
  const searchClear = document.getElementById("btn-search-clear");
  if (searchBtn) searchBtn.classList.toggle("is-active", state.isSearchOpen);
  if (searchDrawer) searchDrawer.hidden = !state.isSearchOpen;
  if (searchClear) searchClear.hidden = !state.searchQuery;

  updateHeaderSpin();
  renderNavs(d);

  const main = document.getElementById("main-content");
  if (!main) return;

  if (state.currentTab === "AGENDA") {
    main.innerHTML = renderScheduleScreen(d);
    maybeAutoScrollToCurrent(d);
  } else if (state.currentTab === "ESPORTES") {
    main.innerHTML = renderSportsDirectoryScreen(d);
  } else if (state.currentTab === "AO_VIVO") {
    main.innerHTML = renderLiveAndSocialScreen(d);
  } else if (state.currentTab === "ALERTAS") {
    main.innerHTML = renderAlertsScreen();
  } else if (state.currentTab === "CANAIS") {
    main.innerHTML = renderChannelsDirectoryScreen(d);
  }

  attachImageErrorFallbacks(main);
  if (state.selectedEventForSheet) renderDetailModal();
}

// ---------------------------------------------------------------------------
// Event Wiring (Delegated)
// ---------------------------------------------------------------------------
function openEventModal(event) {
  state.selectedEventForSheet = event;
  const existingAlert = state.alerts.find((a) => a.eventId === event.id);
  state.sheetChosenLead = existingAlert ? existingAlert.leadMinutes : state.preferences.defaultLeadMinutes;
  renderDetailModal();
  fetchMatchDetails(event);
}

function closeEventModal() {
  state.selectedEventForSheet = null;
  state.selectedEventDetails = null;
  state.isLoadingEventDetails = false;
  renderDetailModal();
}

function openLightbox(url) {
  const modal = document.getElementById("lightbox-modal");
  const img = document.getElementById("lightbox-img");
  if (!modal || !img) return;
  img.src = url;
  modal.hidden = false;
}

function closeLightbox() {
  const modal = document.getElementById("lightbox-modal");
  const img = document.getElementById("lightbox-img");
  if (!modal || !img) return;
  modal.hidden = true;
  img.src = "";
}

function setupEventListeners() {
  document.getElementById("brand-home")?.addEventListener("click", () => {
    state.currentTab = "AGENDA";
    render();
    window.scrollTo({ top: 0, behavior: "smooth" });
  });

  document.getElementById("btn-search-toggle")?.addEventListener("click", () => {
    state.isSearchOpen = !state.isSearchOpen;
    if (!state.isSearchOpen) {
      state.searchQuery = "";
      const inp = document.getElementById("search-input");
      if (inp) inp.value = "";
    }
    if (state.isSearchOpen && state.currentTab !== "AGENDA") {
      state.currentTab = "AGENDA";
    }
    render();
    if (state.isSearchOpen) {
      document.getElementById("search-input")?.focus();
    }
  });

  document.getElementById("search-input")?.addEventListener("input", (e) => {
    state.searchQuery = e.target.value;
    if (state.currentTab !== "AGENDA") state.currentTab = "AGENDA";
    render();
  });

  document.getElementById("btn-search-clear")?.addEventListener("click", () => {
    state.searchQuery = "";
    const inp = document.getElementById("search-input");
    if (inp) {
      inp.value = "";
      inp.focus();
    }
    render();
  });

  document.getElementById("btn-refresh")?.addEventListener("click", () => {
    const tab = getActiveDateTab();
    fetchSchedule(tab.dateIso, true);
    if (state.currentTab === "AO_VIVO") fetchSocialAgenda(true);
  });

  document.getElementById("btn-theme-toggle")?.addEventListener("click", () => {
    state.preferences = {
      ...state.preferences,
      themeMode: state.preferences.themeMode === "DARK" ? "LIGHT" : "DARK",
    };
    savePreferences(state.preferences);
    render();
  });

  // Navigation tabs (desktop + mobile)
  const onNavClick = (e) => {
    const btn = e.target.closest("[data-nav-tab]");
    if (!btn) return;
    state.currentTab = btn.getAttribute("data-nav-tab");
    render();
    window.scrollTo({ top: 0, behavior: "instant" });
  };
  document.getElementById("desktop-nav")?.addEventListener("click", onNavClick);
  document.getElementById("bottom-nav")?.addEventListener("click", onNavClick);

  // Main content delegated clicks & changes
  const main = document.getElementById("main-content");
  main?.addEventListener("click", (e) => {
    // Allow direct external links inside channel badges without opening modal
    if (e.target.closest("[data-stop-card]")) return;

    // Checkbox clicks shouldn't trigger card click
    if (e.target.matches('input[type="checkbox"]') || e.target.closest(".switch")) return;

    // Date tab
    const dateBtn = e.target.closest("[data-date-tab]");
    if (dateBtn) {
      state.selectedDateTabId = dateBtn.getAttribute("data-date-tab");
      state.hasAutoScrolledKey = null;
      const tab = getActiveDateTab();
      render();
      fetchSchedule(tab.dateIso, false);
      return;
    }

    // Sort mode
    const sortBtn = e.target.closest("[data-sort-mode]");
    if (sortBtn) {
      const sortByTime = sortBtn.getAttribute("data-sort-mode") === "TIME";
      state.preferences = { ...state.preferences, sortByTime };
      savePreferences(state.preferences);
      state.hasAutoScrolledKey = null;
      render();
      return;
    }

    // Sport filter chip
    const sportChip = e.target.closest("[data-sport-filter]");
    if (sportChip) {
      const val = sportChip.getAttribute("data-sport-filter") || null;
      state.selectedSport = val && state.selectedSport === val ? null : val;
      state.hasAutoScrolledKey = null;
      render();
      return;
    }

    // Pin group
    const pinBtn = e.target.closest("[data-pin-group]");
    if (pinBtn) {
      e.stopPropagation();
      const key = pinBtn.getAttribute("data-pin-group");
      if (state.pinnedGroups.has(key)) state.pinnedGroups.delete(key);
      else state.pinnedGroups.add(key);
      savePinnedGroups(state.pinnedGroups);
      render();
      return;
    }

    // Toggle group collapse
    const groupHdr = e.target.closest("[data-toggle-group]");
    if (groupHdr) {
      const key = groupHdr.getAttribute("data-toggle-group");
      if (state.collapsedGroups.has(key)) state.collapsedGroups.delete(key);
      else state.collapsedGroups.add(key);
      render();
      return;
    }

    // Toggle alert bell on card
    const bellBtn = e.target.closest("[data-toggle-alert]");
    if (bellBtn) {
      e.stopPropagation();
      const evId = bellBtn.getAttribute("data-toggle-alert");
      const ev = lastDerived?.eventIndex.get(evId);
      if (ev) toggleAlertForEvent(ev);
      return;
    }

    // Open event detail modal
    const card = e.target.closest("[data-event-id]");
    if (card) {
      const evId = card.getAttribute("data-event-id");
      const ev = lastDerived?.eventIndex.get(evId);
      if (ev) openEventModal(ev);
      return;
    }

    // Sports directory card -> open filtered in Agenda
    const sportCard = e.target.closest("[data-open-sport]");
    if (sportCard) {
      state.selectedSport = sportCard.getAttribute("data-open-sport");
      state.selectedChannelFilter = null;
      state.currentTab = "AGENDA";
      state.hasAutoScrolledKey = null;
      render();
      return;
    }

    // Channel directory row -> open filtered in Agenda
    const chRow = e.target.closest("[data-select-channel]");
    if (chRow) {
      state.selectedChannelFilter = chRow.getAttribute("data-select-channel");
      state.selectedSport = null;
      state.selectedDateTabId = "today";
      state.currentTab = "AGENDA";
      state.hasAutoScrolledKey = null;
      render();
      return;
    }

    // Social image lightbox
    const thumb = e.target.closest("[data-lightbox-src]");
    if (thumb) {
      openLightbox(thumb.getAttribute("data-lightbox-src"));
      return;
    }

    // Default lead minutes chip
    const leadChip = e.target.closest("[data-default-lead]");
    if (leadChip) {
      state.preferences = {
        ...state.preferences,
        defaultLeadMinutes: Number(leadChip.getAttribute("data-default-lead")),
      };
      savePreferences(state.preferences);
      render();
      return;
    }

    // Broadcast filter mode chip
    const modeChip = e.target.closest("[data-broadcast-filter]");
    if (modeChip) {
      state.preferences = {
        ...state.preferences,
        broadcastFilterMode: modeChip.getAttribute("data-broadcast-filter"),
      };
      savePreferences(state.preferences);
      render();
      return;
    }

    // Cancel alert in Alerts tab
    const cancelBtn = e.target.closest("[data-cancel-alert]");
    if (cancelBtn) {
      cancelAlertById(cancelBtn.getAttribute("data-cancel-alert"));
      return;
    }

    // Generic actions
    const actionEl = e.target.closest("[data-action]");
    if (actionEl) {
      const action = actionEl.getAttribute("data-action");
      if (action === "refresh") {
        fetchSchedule(getActiveDateTab().dateIso, true);
      } else if (action === "refresh-social") {
        fetchSocialAgenda(true);
      } else if (action === "clear-channel") {
        state.selectedChannelFilter = null;
        render();
      } else if (action === "clear-all-filters") {
        state.selectedSport = null;
        state.selectedChannelFilter = null;
        state.searchQuery = "";
        const inp = document.getElementById("search-input");
        if (inp) inp.value = "";
        if (state.selectedDateTabId === "live") state.selectedDateTabId = "today";
        render();
      } else if (action === "toggle-collapse-all") {
        const keys = (lastDerived?.groups || []).map((g) => g.key);
        const allColl = keys.length > 0 && keys.every((k) => state.collapsedGroups.has(k));
        state.collapsedGroups = allColl ? new Set() : new Set(keys);
        render();
      } else if (action === "test-notification") {
        sendTestNotification(showToast);
      }
    }
  });

  main?.addEventListener("change", (e) => {
    const target = e.target;
    if (target.matches("[data-toggle-all-sports]")) {
      state.preferences = setAllSportsPref(state.preferences, target.checked);
      savePreferences(state.preferences);
      render();
      return;
    }
    if (target.matches("[data-toggle-sport]")) {
      state.preferences = toggleSportPref(state.preferences, target.getAttribute("data-toggle-sport"));
      savePreferences(state.preferences);
      render();
      return;
    }
    if (target.matches("[data-toggle-broadcast-type]")) {
      const type = target.getAttribute("data-toggle-broadcast-type");
      const prop =
        type === "TV_ABERTA"
          ? "enableTvAberta"
          : type === "YOUTUBE"
          ? "enableYouTube"
          : type === "TV_FECHADA"
          ? "enableTvFechada"
          : "enableStreaming";
      state.preferences = {
        ...state.preferences,
        broadcastFilterMode: "CUSTOM_CHANNELS",
        [prop]: target.checked,
      };
      savePreferences(state.preferences);
      render();
      return;
    }
    if (target.matches("[data-toggle-channel-type]")) {
      const type = target.getAttribute("data-toggle-channel-type");
      const name = target.getAttribute("data-toggle-channel-name");
      if (type === "TV_ABERTA") {
        state.preferences = toggleDisabledChannelPref(
          state.preferences,
          "enableTvAberta",
          "disabledTvAbertaChannels",
          name
        );
      } else if (type === "YOUTUBE") {
        state.preferences = toggleDisabledChannelPref(
          state.preferences,
          "enableYouTube",
          "disabledYouTubeChannels",
          name
        );
      } else if (type === "TV_FECHADA") {
        state.preferences = toggleDisabledChannelPref(
          state.preferences,
          "enableTvFechada",
          "disabledTvFechadaChannels",
          name
        );
      } else if (type === "STREAMING") {
        state.preferences = toggleStreamingChannelPref(
          state.preferences,
          name,
          window.__allStreamingNames || DEFAULT_CHANNEL_CATALOGS.STREAMING
        );
      }
      savePreferences(state.preferences);
      render();
    }
  });

  // Detail modal events
  const modal = document.getElementById("detail-modal");
  modal?.addEventListener("click", async (e) => {
    if (e.target === modal) {
      closeEventModal();
      return;
    }
    const leadBtn = e.target.closest("[data-sheet-lead]");
    if (leadBtn) {
      state.sheetChosenLead = Number(leadBtn.getAttribute("data-sheet-lead"));
      renderDetailModal();
      return;
    }
    const actionBtn = e.target.closest("[data-action]");
    if (!actionBtn) return;
    const action = actionBtn.getAttribute("data-action");
    const ev = state.selectedEventForSheet;
    if (action === "close-modal") {
      closeEventModal();
    } else if (action === "save-sheet-alert" && ev) {
      const lead = state.sheetChosenLead;
      const saved = await scheduleAlertForEvent(ev, lead);
      if (saved) {
        showToast(`Alerta salvo (${lead} min antes): ${ev.title} • ${channelsSummary(ev)}`);
      }
      closeEventModal();
    } else if (action === "cancel-sheet-alert" && ev) {
      cancelAlertById(ev.id);
      closeEventModal();
    } else if (action === "share-event" && ev) {
      const sp = sportFromKey(ev.sport);
      const shareText = `${sp.emoji} ${ev.competition}: ${ev.title}\n⏰ ${ev.timeDisplay} (${ev.dateIso})\n📺 Onde assistir: ${channelsSummary(ev)}`;
      if (navigator.share) {
        try {
          await navigator.share({ title: ev.title, text: shareText });
        } catch {
          // cancelled
        }
      } else if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(shareText);
        showToast("Informações copiadas para a área de transferência!");
      } else {
        showToast(shareText);
      }
    }
  });

  // Lightbox events
  document.getElementById("lightbox-modal")?.addEventListener("click", closeLightbox);
  document.getElementById("lightbox-close")?.addEventListener("click", closeLightbox);

  // Keyboard shortcuts
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      if (!document.getElementById("lightbox-modal")?.hidden) closeLightbox();
      else if (state.selectedEventForSheet) closeEventModal();
      else if (state.isSearchOpen) {
        state.isSearchOpen = false;
        state.searchQuery = "";
        render();
      }
      return;
    }
    if (e.target.matches("input, textarea, select")) return;
    if (e.key === "/") {
      e.preventDefault();
      state.isSearchOpen = true;
      state.currentTab = "AGENDA";
      render();
      document.getElementById("search-input")?.focus();
    } else if (e.key === "r" && !e.ctrlKey && !e.metaKey && !e.altKey) {
      fetchSchedule(getActiveDateTab().dateIso, true);
    }
  });
}

// ---------------------------------------------------------------------------
// Bootstrap
// ---------------------------------------------------------------------------
pruneFinishedAlerts();
setupEventListeners();
render();
fetchSchedule(state.todayIso, false);
fetchSocialAgenda(false);

// Periodic live clock update (every 30s) + alert checker (every 10s)
setInterval(() => {
  state.nowMillis = Date.now();
  pruneFinishedAlerts();
  render();
}, 30_000);

setInterval(() => {
  checkDueAlerts();
}, 10_000);
