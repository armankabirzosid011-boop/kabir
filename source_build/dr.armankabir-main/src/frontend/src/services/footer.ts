import { get, post } from "@/lib/apiClient";

export interface FooterConfig {
  clinic_name_en: string;
  clinic_name_bn?: string | null;
  description_en?: string | null;
  description_bn?: string | null;
  logo_icon?: string;
  organization_url?: string | null;
  address_en?: string | null;
  address_bn?: string | null;
  phone?: string | null;
  whatsapp?: string | null;
  email?: string | null;
  maps_url?: string | null;
  directions_url?: string | null;
  opening_hours_en?: string | null;
  opening_hours_bn?: string | null;
  holiday_notice_en?: string | null;
  holiday_notice_bn?: string | null;
  opening_hours_enabled?: number | boolean;
  copyright_text_en?: string | null;
  copyright_text_bn?: string | null;
  copyright_year_mode?: "automatic" | "manual";
  copyright_year_manual?: string | null;
  privacy_title_en?: string;
  privacy_title_bn?: string | null;
  privacy_content_en?: string | null;
  privacy_content_bn?: string | null;
  privacy_visible?: number | boolean;
  show_clinic?: number | boolean;
  show_contact?: number | boolean;
  show_opening_hours?: number | boolean;
  show_social?: number | boolean;
  show_quick_links?: number | boolean;
  show_copyright?: number | boolean;
  show_privacy?: number | boolean;
  section_order?: string;
  theme?: "slate" | "blue" | "navy";
  is_published?: number | boolean;
}

export interface FooterSocialLink {
  id: string;
  platform: string;
  label: string;
  url: string;
  display_order: number;
  is_enabled: number | boolean;
}

export interface FooterQuickLink {
  id: string;
  label_en: string;
  label_bn?: string | null;
  url: string;
  target: "_self" | "_blank";
  display_order: number;
  is_enabled: number | boolean;
}

export interface FooterOpeningHour {
  day_name: string;
  opens_at: string | null;
  closes_at: string | null;
  is_closed: number | boolean;
  display_order?: number;
}

export interface FooterResponse {
  config: FooterConfig | null;
  social_links: FooterSocialLink[];
  quick_links: FooterQuickLink[];
  opening_hours: FooterOpeningHour[];
}

export const footerService = {
  getPublic: () => get<FooterResponse>("/footer/get.php"),
  getAdmin: () => get<FooterResponse>("/footer/get.php", { admin: "1" }),
  save: (config: FooterConfig & { publish?: boolean }) => post<{ id: number; is_published: number }>("/footer/save.php", config),
  reset: () => post<{ id: number }>("/footer/reset.php", {}),
  migrate: () => post<{ id: number }>("/footer/migrate.php", {}),
  saveSocial: (link: Partial<FooterSocialLink>) => post<{ stable_id: string }>("/footer/social-save.php", link),
  deleteSocial: (id: string) => post<{ stable_id: string }>("/footer/social-delete.php", { stable_id: id }),
  saveQuick: (link: Partial<FooterQuickLink>) => post<{ stable_id: string }>("/footer/quick-link-save.php", link),
  deleteQuick: (id: string) => post<{ stable_id: string }>("/footer/quick-link-delete.php", { stable_id: id }),
  saveOpeningHours: (days: FooterOpeningHour[]) => post<{ days: number }>("/footer/opening-hours-save.php", { days }),
};
