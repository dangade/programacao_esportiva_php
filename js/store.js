/**
 * LocalStorage-backed user preferences, pinned groups, scheduled alerts, and schedule cache.
 */

import { SPORT_CATEGORIES, eventStatus, sportFromKey } from "./constants.js";

const PREFS_KEY = "esportesnatv_prefs_v1";
const ALERTS_KEY = "esportesnatv_alerts_v1";
const PINNED_KEY = "esportesnatv_pinned_v1";
const CACHE_PREFIX = "esportesnatv_sched_";

export const DEFAULT_PREFS = {
  themeMode: "DARK", // DARK | LIGHT
  defaultLeadMinutes: 15,
  broadcastFilterMode: "CUSTOM_CHANNELS",
  sortByTime: true,
  enableTvAberta: true,
  disabledTvAbertaChannels: [],
  enableYouTube: true,
  disabledYouTubeChannels: [],
  enableTvFechada: true,
  disabledTvFechadaChannels: [],
  enableStreaming: false,
  enabledStreamingChannels: [],
  disabledSports: [],
};

export function loadPreferences() {
  try {
    const raw = localStorage.getItem(PREFS_KEY);
    if (!raw) return { ...DEFAULT_PREFS };
    const parsed = JSON.parse(raw);
    return {
      ...DEFAULT_PREFS,
      ...parsed,
      defaultLeadMinutes: parsed.defaultLeadMinutes === 10 ? 15 : (parsed.defaultLeadMinutes ?? 15),
    };
  } catch {
    return { ...DEFAULT_PREFS };
  }
}

export function savePreferences(prefs) {
  try {
    localStorage.setItem(PREFS_KEY, JSON.stringify(prefs));
  } catch {
    // Ignore quota errors
  }
}

export function isSportEnabled(prefs, sportKey) {
  return !(prefs.disabledSports || []).includes(sportKey);
}

export function allSportsEnabled(prefs) {
  return (prefs.disabledSports || []).length === 0;
}

export function isChannelEnabled(prefs, channel) {
  const mode = prefs.broadcastFilterMode || "CUSTOM_CHANNELS";
  if (mode === "TV_BR_AND_YOUTUBE") {
    return channel.type === "TV_ABERTA" || channel.type === "TV_FECHADA" || channel.type === "YOUTUBE";
  }
  if (mode === "ONLY_TV_ABERTA") {
    return channel.type === "TV_ABERTA";
  }
  if (mode === "ONLY_YOUTUBE") {
    return channel.type === "YOUTUBE";
  }
  if (mode === "ALL_INCLUDING_STREAMING") {
    return true;
  }

  // CUSTOM_CHANNELS
  const normName = String(channel.name || "").trim().toLowerCase();
  if (channel.type === "TV_ABERTA") {
    return prefs.enableTvAberta && !(prefs.disabledTvAbertaChannels || []).includes(normName);
  }
  if (channel.type === "YOUTUBE") {
    return prefs.enableYouTube && !(prefs.disabledYouTubeChannels || []).includes(normName);
  }
  if (channel.type === "TV_FECHADA") {
    return prefs.enableTvFechada && !(prefs.disabledTvFechadaChannels || []).includes(normName);
  }
  if (channel.type === "STREAMING") {
    const enabledSet = prefs.enabledStreamingChannels || [];
    return prefs.enableStreaming && (enabledSet.length === 0 || enabledSet.includes(normName));
  }
  return false;
}

export function isChannelCheckedInDirectory(prefs, type, channelName) {
  const norm = String(channelName || "").trim().toLowerCase();
  if (type === "TV_ABERTA") return prefs.enableTvAberta && !(prefs.disabledTvAbertaChannels || []).includes(norm);
  if (type === "YOUTUBE") return prefs.enableYouTube && !(prefs.disabledYouTubeChannels || []).includes(norm);
  if (type === "TV_FECHADA") return prefs.enableTvFechada && !(prefs.disabledTvFechadaChannels || []).includes(norm);
  if (type === "STREAMING") {
    const enabledSet = prefs.enabledStreamingChannels || [];
    return prefs.enableStreaming && (enabledSet.length === 0 || enabledSet.includes(norm));
  }
  return false;
}

export function toggleDisabledChannelPref(prefs, enableProp, disabledProp, channelName) {
  const norm = String(channelName || "").trim().toLowerCase();
  const next = new Set(prefs[disabledProp] || []);
  if (next.has(norm)) next.delete(norm);
  else next.add(norm);
  return {
    ...prefs,
    broadcastFilterMode: "CUSTOM_CHANNELS",
    [enableProp]: true,
    [disabledProp]: Array.from(next),
  };
}

export function toggleStreamingChannelPref(prefs, channelName, allKnownStreamingNames) {
  const norm = String(channelName || "").trim().toLowerCase();
  const currentlyEnabled = Boolean(prefs.enableStreaming);
  const currentSet = new Set(prefs.enabledStreamingChannels || []);

  if (!currentlyEnabled) {
    return {
      ...prefs,
      broadcastFilterMode: "CUSTOM_CHANNELS",
      enableStreaming: true,
      enabledStreamingChannels: [norm],
    };
  }
  if (currentSet.size === 0) {
    const allNorm = new Set(allKnownStreamingNames.map((n) => n.trim().toLowerCase()));
    allNorm.delete(norm);
    if (allNorm.size === 0) {
      return { ...prefs, broadcastFilterMode: "CUSTOM_CHANNELS", enableStreaming: false, enabledStreamingChannels: [] };
    }
    return { ...prefs, broadcastFilterMode: "CUSTOM_CHANNELS", enabledStreamingChannels: Array.from(allNorm) };
  }
  if (currentSet.has(norm)) currentSet.delete(norm);
  else currentSet.add(norm);

  if (currentSet.size === 0) {
    return { ...prefs, broadcastFilterMode: "CUSTOM_CHANNELS", enableStreaming: false, enabledStreamingChannels: [] };
  }
  return { ...prefs, broadcastFilterMode: "CUSTOM_CHANNELS", enabledStreamingChannels: Array.from(currentSet) };
}

export function toggleSportPref(prefs, sportKey) {
  const next = new Set(prefs.disabledSports || []);
  if (next.has(sportKey)) next.delete(sportKey);
  else next.add(sportKey);
  return { ...prefs, disabledSports: Array.from(next) };
}

export function setAllSportsPref(prefs, enabled) {
  return {
    ...prefs,
    disabledSports: enabled ? [] : SPORT_CATEGORIES.map((s) => s.key),
  };
}

export function estimatedAlertEndEpochMillis(alert) {
  const sport = sportFromKey(alert?.sportName);
  return (alert?.startEpochMillis || 0) + sport.estimatedDurationMinutes * 60_000;
}

export function isAlertEventFinished(alert, nowMillis = Date.now(), event = null) {
  if (event) {
    return eventStatus(event, nowMillis) === "FINISHED";
  }
  return nowMillis > estimatedAlertEndEpochMillis(alert);
}

export function pruneFinishedAlertsList(alerts, nowMillis = Date.now(), eventsById = null) {
  if (!Array.isArray(alerts)) return [];
  return alerts.filter((alert) => {
    const matchedEvent = eventsById ? eventsById.get(alert.eventId) || null : null;
    return !isAlertEventFinished(alert, nowMillis, matchedEvent);
  });
}

export function loadAlerts() {
  try {
    const raw = localStorage.getItem(ALERTS_KEY);
    const list = raw ? JSON.parse(raw) : [];
    if (!Array.isArray(list)) return [];
    const active = pruneFinishedAlertsList(list, Date.now());
    if (active.length !== list.length) {
      saveAlerts(active);
    }
    return active;
  } catch {
    return [];
  }
}

export function saveAlerts(alerts) {
  try {
    localStorage.setItem(ALERTS_KEY, JSON.stringify(alerts));
  } catch {
    // ignore
  }
}

export function loadPinnedGroups() {
  try {
    const raw = localStorage.getItem(PINNED_KEY);
    return new Set(raw ? JSON.parse(raw) : []);
  } catch {
    return new Set();
  }
}

export function savePinnedGroups(pinnedSet) {
  try {
    localStorage.setItem(PINNED_KEY, JSON.stringify(Array.from(pinnedSet)));
  } catch {
    // ignore
  }
}

export function loadCachedSchedule(dateIso) {
  try {
    const raw = localStorage.getItem(`${CACHE_PREFIX}${dateIso}`);
    if (!raw) return null;
    const parsed = JSON.parse(raw);
    if (!parsed || !Array.isArray(parsed.events)) return null;
    return {
      ...parsed,
      events: parsed.events.filter((ev) => !ev?.dateIso || ev.dateIso === dateIso),
    };
  } catch {
    return null;
  }
}

export function saveCachedSchedule(dateIso, payload) {
  try {
    localStorage.setItem(`${CACHE_PREFIX}${dateIso}`, JSON.stringify(payload));
  } catch {
    // ignore
  }
}
