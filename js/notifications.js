/**
 * Browser Web Notification API helper + foreground alert checker.
 * Matches NotificationHelper.kt formatting and behavior.
 */

import { sportFromKey } from "./constants.js";

export function formatNotificationContent({
  attractionTitle,
  competition,
  sportKey,
  timeDisplay,
  channelsSummary,
  leadMinutes,
}) {
  const sport = sportFromKey(sportKey);
  const timingText =
    leadMinutes <= 0
      ? "começa agora!"
      : leadMinutes === 1
      ? "em 1 min"
      : `em ${leadMinutes} min`;

  const cleanAttraction = String(attractionTitle || "").trim();
  const title = `${sport.emoji} ${cleanAttraction} (${timingText})`;
  const cleanChannels = String(channelsSummary || "").trim() || "Consulte a programação no guia";
  const shortText = `${timeDisplay} • Onde assistir: ${cleanChannels}`;

  let bigText = "";
  if (competition && !cleanAttraction.toLowerCase().includes(competition.toLowerCase())) {
    bigText += `${competition} • `;
  }
  bigText += `Início às ${timeDisplay} (Brasília)\n📺 Onde assistir: ${cleanChannels}`;

  return { title, shortText, bigText };
}

export async function requestBrowserNotificationPermission() {
  if (typeof window === "undefined" || !("Notification" in window)) {
    return "unsupported";
  }
  if (Notification.permission === "granted") return "granted";
  if (Notification.permission === "denied") return "denied";
  try {
    return await Notification.requestPermission();
  } catch {
    return "denied";
  }
}

export function dispatchWebNotification(alert, onToastFallback) {
  const formatted = formatNotificationContent({
    attractionTitle: alert.title,
    competition: alert.competition,
    sportKey: alert.sportName,
    timeDisplay: alert.timeDisplay,
    channelsSummary: alert.channelsSummary,
    leadMinutes: alert.leadMinutes,
  });

  let shownNative = false;
  if (typeof window !== "undefined" && "Notification" in window && Notification.permission === "granted") {
    try {
      const notif = new Notification(formatted.title, {
        body: formatted.bigText,
        icon: "./icon.svg",
        tag: alert.eventId,
      });
      notif.onclick = () => {
        window.focus();
        if (alert.youtubeUrl) {
          window.open(alert.youtubeUrl, "_blank", "noopener,noreferrer");
        }
        notif.close();
      };
      shownNative = true;
    } catch {
      shownNative = false;
    }
  }

  if (typeof onToastFallback === "function") {
    onToastFallback(
      shownNative
        ? `Notificação enviada: ${formatted.title}`
        : `${formatted.title} — ${formatted.shortText}`
    );
  }
}

export async function sendTestNotification(onToastFallback) {
  const perm = await requestBrowserNotificationPermission();
  const demoAlert = {
    eventId: "test_notification_demo",
    title: "Superliga Feminina: Praia Clube x Minas",
    competition: "Superliga Feminina",
    sportName: "VOLEI",
    timeDisplay: "18:30",
    channelsSummary: "SporTV 2 • Ge TV (YouTube)",
    leadMinutes: 15,
    youtubeUrl: "https://www.youtube.com/@ge",
  };
  dispatchWebNotification(demoAlert, onToastFallback);
  if (perm === "denied" && typeof onToastFallback === "function") {
    onToastFallback("Permissão de notificações do navegador bloqueada — exibido alerta no app.");
  }
}
