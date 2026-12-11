import { useLanguage } from "@/i18n/LanguageProvider";
import { announcementService, type HomepageAnnouncementRecord } from "@/services/announcements";
import { X } from "lucide-react";
import { useEffect, useMemo, useState } from "react";

const PREFIX = "armankabir.announcement.";

function localKey(id: number, suffix: "dismissed" | "session") {
  return `${PREFIX}${id}.${suffix}`;
}

function shouldShow(record: HomepageAnnouncementRecord): boolean {
  if (record.dismissal_mode === "every_visit") return true;
  try {
    if (record.dismissal_mode === "session") {
      return !sessionStorage.getItem(localKey(record.id, "session"));
    }
    const dismissed = localStorage.getItem(localKey(record.id, "dismissed"));
    if (!dismissed) return true;
    if (record.dismissal_mode === "until_dismissed") {
      return false;
    }
    if (record.dismissal_mode === "until_expiration") {
      if (dismissed === "permanent") return false;
      const dismissalExpiry = Number(dismissed);
      return !Number.isFinite(dismissalExpiry) || Date.now() >= dismissalExpiry;
    }
    if (record.dismissal_mode === "after_duration") {
      const dismissedAt = Number(dismissed);
      if (!Number.isFinite(dismissedAt)) return true;
      const elapsed = Date.now() - dismissedAt;
      return elapsed >= Number(record.dismissal_duration || 24) * 60 * 60 * 1000;
    }
  } catch (error) {
    console.error("Could not read announcement dismissal preference.", error);
  }
  return true;
}

export default function HomepageAnnouncement() {
  const { language } = useLanguage();
  const [announcements, setAnnouncements] = useState<HomepageAnnouncementRecord[]>([]);
  const [popupIndex, setPopupIndex] = useState(0);
  const [hiddenIds, setHiddenIds] = useState<number[]>([]);

  useEffect(() => {
    let active = true;
    announcementService.listPublic()
      .then(({ announcements: records }) => {
        if (active) setAnnouncements(records.filter(shouldShow));
      })
      .catch((error: unknown) => {
        if (active) {
          console.error("Could not load homepage announcements.", error);
          setAnnouncements([]);
        }
      });
    return () => { active = false; };
  }, []);

  const bars = useMemo(() => announcements.filter((record) =>
    record.display_style === "bar" || record.display_style === "both"
  ), [announcements]);
  const popups = useMemo(() => announcements.filter((record) =>
    record.display_style === "popup" || record.display_style === "both"
  ), [announcements]);
  const popup = popups.find((record) => !hiddenIds.includes(record.id) && popups.indexOf(record) >= popupIndex)
    ?? popups.find((record) => !hiddenIds.includes(record.id));

  const title = (record: HomepageAnnouncementRecord) =>
    language === "bn" ? (record.title_bn?.trim() || record.title_en) : (record.title_en?.trim() || record.title_bn);
  const message = (record: HomepageAnnouncementRecord) =>
    language === "bn" ? (record.message_bn?.trim() || record.message_en) : (record.message_en?.trim() || record.message_bn);
  const buttonText = (record: HomepageAnnouncementRecord) =>
    language === "bn" ? (record.button_text_bn?.trim() || record.button_text_en) : (record.button_text_en?.trim() || record.button_text_bn);

  const dismiss = (record: HomepageAnnouncementRecord) => {
    try {
      if (record.dismissal_mode === "session") {
        sessionStorage.setItem(localKey(record.id, "session"), "1");
      } else if (record.dismissal_mode === "until_expiration") {
        const expiry = record.expires_at
          ? new Date(record.expires_at.replace(" ", "T")).getTime()
          : Number.NaN;
        localStorage.setItem(localKey(record.id, "dismissed"), Number.isFinite(expiry) ? String(expiry) : "permanent");
      } else if (record.dismissal_mode === "until_dismissed" || record.dismissal_mode === "after_duration") {
        localStorage.setItem(localKey(record.id, "dismissed"), String(Date.now()));
      }
    } catch (error) {
      console.error("Could not save announcement dismissal preference.", error);
    }
    setHiddenIds((ids) => [...ids, record.id]);
    setPopupIndex((index) => index + 1);
  };

  return (
    <>
      {bars.filter((record) => !hiddenIds.includes(record.id)).map((record) => (
        <div key={record.id} role="region" aria-label={title(record) || "Announcement"} className="relative z-[60] flex w-full flex-col items-center justify-center gap-2 bg-amber-600 px-10 py-3 text-center text-sm text-white sm:flex-row sm:gap-3">
          <span className="font-medium">{title(record)}</span>
          <span dangerouslySetInnerHTML={{ __html: message(record) || "" }} />
          {record.button_url && (
            <a href={record.button_url} className="shrink-0 font-semibold underline" target={record.button_url.startsWith("http") ? "_blank" : undefined} rel="noreferrer">
              {buttonText(record) || "Learn more"}
            </a>
          )}
          <button type="button" className="absolute right-3 rounded p-1 hover:bg-black/10" aria-label="Close announcement" onClick={() => dismiss(record)}>
            <X className="size-4" />
          </button>
        </div>
      ))}
      {popup && (
        <div className="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/70 p-4" role="dialog" aria-modal="true" aria-label={title(popup) || "Announcement"}>
          <div className="relative max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-slate-900">
            <button type="button" className="absolute right-3 top-3 rounded-full p-2 hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="Close announcement" onClick={() => dismiss(popup)}>
              <X className="size-5" />
            </button>
            {popup.image_path && <img src={popup.image_path} alt="" className="mb-4 max-h-52 w-full rounded-lg object-cover" />}
            <h2 className="pr-10 text-xl font-bold">{title(popup)}</h2>
            <div className="mt-3 text-sm leading-6 text-muted-foreground" dangerouslySetInnerHTML={{ __html: message(popup) || "" }} />
            {popup.button_url && (
              <a href={popup.button_url} className="mt-5 inline-flex rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground" target={popup.button_url.startsWith("http") ? "_blank" : undefined} rel="noreferrer">
                {buttonText(popup) || "Learn more"}
              </a>
            )}
          </div>
        </div>
      )}
    </>
  );
}
