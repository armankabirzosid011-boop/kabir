import { useEffect, useState } from "react";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { useLanguage } from "@/i18n/LanguageProvider";
import { footerService, type FooterResponse } from "@/services/footer";
import { AlertTriangle, BookOpen, CalendarDays, Clock, Mail, MapPin, Phone, ShieldCheck, Stethoscope } from "lucide-react";

interface Props {
  onLoginClick: () => void;
  onAdminLoginClick: () => void;
  isAdmin: boolean;
  onEmergencyClick: () => void;
}

export default function HomepageFooter({ onLoginClick, onAdminLoginClick, isAdmin, onEmergencyClick }: Props) {
  const { language } = useLanguage();
  const [footer, setFooter] = useState<FooterResponse | null>(null);
  const [privacyOpen, setPrivacyOpen] = useState(false);

  useEffect(() => {
    let active = true;
    footerService.getPublic()
      .then((value) => { if (active) setFooter(value); })
      .catch(() => { if (active) setFooter(null); });
    return () => { active = false; };
  }, []);

  if (!footer?.config) return null;
  const config = footer.config;
  const enabled = (value: number | boolean | undefined) => value === true || value === 1 || value === undefined;
  const bn = language === "bn";
  const clinicName = bn ? (config.clinic_name_bn?.trim() || config.clinic_name_en) : config.clinic_name_en;
  const description = bn ? (config.description_bn?.trim() || config.description_en) : config.description_en;
  const address = bn ? (config.address_bn?.trim() || config.address_en) : config.address_en;
  const opening = bn ? (config.opening_hours_bn?.trim() || config.opening_hours_en) : config.opening_hours_en;
  const themeClass = config.theme === "blue" ? "bg-blue-950" : config.theme === "navy" ? "bg-slate-950" : "bg-slate-800";
  const year = config.copyright_year_mode === "manual" && config.copyright_year_manual
    ? config.copyright_year_manual
    : new Date().getFullYear();
  const copyright = bn ? (config.copyright_text_bn?.trim() || config.copyright_text_en) : config.copyright_text_en;

  const followQuickLink = (url: string) => {
    if (url === "__emergency_whatsapp") onEmergencyClick();
    else if (url === "__staff_login") onLoginClick();
    else if (url === "__admin_login") onAdminLoginClick();
    else if (url.startsWith("#")) document.querySelector(url)?.scrollIntoView({ behavior: "smooth" });
  };

  return (
    <>
      <footer className={`${themeClass} relative px-4 pb-6 pt-12 text-white sm:px-6`} data-ocid="landing.footer.section">
        <div className="mx-auto max-w-6xl">
          <div className="mb-8 grid grid-cols-1 gap-10 lg:grid-cols-2">
            {enabled(config.show_clinic) && (
              <div>
                <div className="mb-4 flex items-center gap-2.5">
                  <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-600"><Stethoscope className="h-5 w-5" /></div>
                  <span className="text-xl font-bold">{clinicName}</span>
                </div>
                {description && <p className="mb-4 max-w-sm text-sm text-slate-300">{description}</p>}
              </div>
            )}
            {enabled(config.show_contact) && (
              <div className="space-y-2 text-sm text-slate-300">
                {address && <div className="flex items-center gap-2"><MapPin className="h-4 w-4 shrink-0 text-blue-400" /><span>{address}</span></div>}
                {config.phone && <a className="flex items-center gap-2 hover:text-white" href={`tel:${config.phone}`}><Phone className="h-4 w-4 text-blue-400" />{config.phone}</a>}
                {config.email && <a className="flex items-center gap-2 hover:text-white" href={`mailto:${config.email}`}><Mail className="h-4 w-4 text-blue-400" />{config.email}</a>}
              </div>
            )}
            {enabled(config.show_opening_hours) && enabled(config.opening_hours_enabled) && opening && (
              <div className="flex items-center gap-2 text-sm text-slate-300"><Clock className="h-4 w-4 text-blue-400" />{opening}</div>
            )}
            {enabled(config.show_social) && footer.social_links.length > 0 && (
              <div className="flex flex-wrap gap-3">
                {footer.social_links.filter((link) => Boolean(link.is_enabled)).map((link) => (
                  <a key={link.id} href={link.url} target="_blank" rel="noopener noreferrer" className="text-sm text-blue-300 hover:text-white">{link.label}</a>
                ))}
              </div>
            )}
            {enabled(config.show_quick_links) && footer.quick_links.length > 0 && (
              <div>
                <h3 className="mb-4 font-semibold">Quick Links</h3>
                <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                  {footer.quick_links.filter((link) => Boolean(link.is_enabled)).map((link) => (
                    link.url.startsWith("__") || link.url.startsWith("#") ? (
                      <button key={link.id} type="button" onClick={() => followQuickLink(link.url)} className="flex items-center gap-2 py-1 text-left text-sm text-slate-300 hover:text-white">
                        {link.url.includes("emergency") ? <AlertTriangle className="h-3.5 w-3.5 text-red-400" /> : link.url.includes("appointment") ? <CalendarDays className="h-3.5 w-3.5 text-blue-400" /> : link.url.includes("classroom") ? <BookOpen className="h-3.5 w-3.5 text-blue-400" /> : <ShieldCheck className="h-3.5 w-3.5 text-blue-400" />}
                        {bn ? (link.label_bn?.trim() || link.label_en) : link.label_en}
                      </button>
                    ) : (
                      <a key={link.id} href={link.url} target={link.target} rel={link.target === "_blank" ? "noopener noreferrer" : undefined} className="py-1 text-sm text-slate-300 hover:text-white">{bn ? (link.label_bn?.trim() || link.label_en) : link.label_en}</a>
                    )
                  ))}
                </div>
              </div>
            )}
          </div>
          {enabled(config.show_copyright) && (
            <div className="flex flex-col items-center justify-between gap-3 border-t border-slate-700 pt-5 sm:flex-row">
              <p className="text-center text-xs text-slate-400">© {year} {copyright}</p>
              {enabled(config.show_privacy) && enabled(config.privacy_visible) && (
                <button type="button" onClick={() => setPrivacyOpen(true)} className="text-xs text-slate-400 underline hover:text-slate-200">{bn ? (config.privacy_title_bn?.trim() || config.privacy_title_en) : config.privacy_title_en}</button>
              )}
            </div>
          )}
        </div>
      </footer>
      <Dialog open={privacyOpen} onOpenChange={setPrivacyOpen}>
        <DialogContent className="max-w-md">
          <DialogHeader><DialogTitle>{bn ? (config.privacy_title_bn?.trim() || config.privacy_title_en) : config.privacy_title_en}</DialogTitle></DialogHeader>
          <div className="whitespace-pre-wrap text-sm text-muted-foreground">{bn ? (config.privacy_content_bn?.trim() || config.privacy_content_en) : config.privacy_content_en}</div>
          <Button onClick={() => setPrivacyOpen(false)} className="mt-4 w-full">Close</Button>
        </DialogContent>
      </Dialog>
    </>
  );
}
