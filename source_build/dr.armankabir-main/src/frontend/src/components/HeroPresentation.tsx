import { AlertTriangle, CalendarDays } from "lucide-react";
import type { HeroSection } from "@/services/landing";

interface Props {
  hero: HeroSection;
  preview?: boolean;
  onEmergency?: () => void;
  trustBadges?: Array<{ label: string; labelBn?: string; icon?: string }>;
  language?: "en"|"bn";
  className?: string;
}

const directionMap = {
  horizontal: "90deg",
  vertical: "180deg",
  diagonal: "135deg",
};

export default function HeroPresentation({ hero, preview = false, onEmergency, trustBadges = [], language = "en", className = "" }: Props) {
  if (!preview && hero.published === false) return null;
  const headlineSize = hero.headlineFontSize === "small" ? "text-3xl sm:text-4xl" : hero.headlineFontSize === "medium" ? "text-4xl sm:text-5xl" : "text-4xl sm:text-5xl md:text-6xl";
  const alignment = hero.headlineAlignment === "left" ? "text-left" : hero.headlineAlignment === "right" ? "text-right" : "text-center";
  const gradient = `linear-gradient(${directionMap[hero.gradientDirection || "diagonal"]}, ${hero.primaryColor || "#1d4ed8"} 0%, ${hero.secondaryColor || "#0d9488"} 100%)`;
  const backgroundImage = hero.backgroundImage ? `url("${hero.backgroundImage}")` : "";
  const background = hero.backgroundType === "image"
    ? `${backgroundImage}, ${hero.fallbackColor || "#1d4ed8"}`
    : hero.backgroundType === "image_gradient"
      ? `${backgroundImage}, linear-gradient(${directionMap[hero.gradientDirection || "diagonal"]}, ${hero.primaryColor || "#1d4ed8"} 0%, ${hero.secondaryColor || "#0d9488"} 100%)`
      : gradient;
  const showEn = language !== "bn";
  const showBn = language !== "en";

  return (
    <section className={`relative overflow-hidden ${className}`} style={{ background, backgroundSize: hero.imageSize || "cover", backgroundPosition: hero.imagePosition || "center" }} data-ocid={preview ? "hero.preview" : "landing.hero.section"}>
      {hero.backgroundType !== "gradient" && <div className="absolute inset-0 bg-black" style={{ opacity: (hero.overlayOpacity ?? 10) / 100 }} />}
      <div className={`relative mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20 ${alignment}`}>
        {showEn && <h1 className={`${headlineSize} mb-3 font-bold leading-tight drop-shadow-lg`} style={{ color: hero.headlineColor || "#ffffff" }}>{hero.taglineEn}</h1>}
        {showBn && hero.taglineBn && <p className="mb-3 text-2xl text-white sm:text-3xl" lang="bn" style={{ fontFamily: "'Noto Sans Bengali', Arial, sans-serif" }}>{hero.taglineBn}</p>}
        {showEn && <p className="mb-2 text-xl font-semibold text-blue-100 sm:text-2xl">{hero.subheadingEn}</p>}
        {showBn && hero.subheadingBn && <p className="mb-2 text-lg text-blue-100 sm:text-xl" lang="bn">{hero.subheadingBn}</p>}
        {showEn && hero.heroTaglineEn && <p className="mb-3 text-base font-medium italic text-blue-200 sm:text-lg">{hero.heroTaglineEn}</p>}
        {showBn && hero.heroTaglineBn && <p className="mb-3 text-base text-blue-200 sm:text-lg" lang="bn">{hero.heroTaglineBn}</p>}
        {showEn && hero.heroDescriptionEn && <p className="mx-auto mb-6 max-w-2xl text-sm text-blue-100/90 sm:text-base">{hero.heroDescriptionEn}</p>}
        {showBn && hero.heroDescriptionBn && <p className="mx-auto mb-6 max-w-2xl text-sm text-blue-100/90 sm:text-base" lang="bn">{hero.heroDescriptionBn}</p>}
        <div className="flex flex-col justify-center gap-3 sm:flex-row">
          {[
            { label: hero.cta1Label, labelBn: hero.cta1LabelBn, destination: hero.cta1Destination || "#appointments", emergency: false, red: false },
            { label: hero.cta2Label, labelBn: hero.cta2LabelBn, destination: hero.cta2Destination || "#emergency", emergency: true, red: true },
          ].map((cta) => (
            <button key={cta.label} type="button" onClick={preview ? undefined : () => {
              if (cta.emergency) {
                onEmergency?.();
              } else if (cta.destination.startsWith("#")) {
                document.querySelector(cta.destination)?.scrollIntoView({ behavior: "smooth" });
              } else {
                window.location.href = cta.destination;
              }
            }} className={`inline-flex items-center justify-center gap-2 rounded-xl px-8 py-3.5 text-lg font-semibold shadow-lg transition-opacity ${cta.red ? "bg-red-500/90 text-white hover:bg-red-500" : "bg-white text-blue-700 hover:bg-blue-50"}`}>
              {!cta.emergency ? <CalendarDays className="size-5" /> : <AlertTriangle className="size-5" />}
              <span>{showEn ? cta.label : cta.labelBn}<span className="block text-sm font-medium" lang="bn">{showBn ? cta.labelBn : cta.labelBn}</span></span>
            </button>
          ))}
        </div>
        {hero.trustBadgesVisible !== false && trustBadges.length > 0 && <div className="mx-auto mt-10 grid max-w-2xl grid-cols-2 gap-3 sm:grid-cols-4">{trustBadges.map((badge) => <div key={badge.label} className="rounded-xl border border-white/20 bg-white/10 px-3 py-3 text-sm text-white backdrop-blur-sm">{badge.icon && <p className="mb-1 text-2xl">{badge.icon}</p>}<p className="font-semibold">{showBn ? badge.labelBn || badge.label : badge.label}</p></div>)}</div>}
      </div>
    </section>
  );
}
