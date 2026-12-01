import { get, post, upload } from "@/lib/apiClient";

export type AnnouncementType =
  | "general" | "important" | "emergency" | "holiday"
  | "appointment" | "event" | "medical" | "custom";
export type DisplayStyle = "popup" | "bar" | "both";
export type DismissalMode = "every_visit" | "session" | "until_dismissed" | "after_duration";

export interface HomepageAnnouncementRecord {
  id: number;
  title_en: string;
  title_bn: string | null;
  message_en: string;
  message_bn: string | null;
  image_path: string | null;
  announcement_type: AnnouncementType;
  display_style: DisplayStyle;
  button_text_en: string | null;
  button_text_bn: string | null;
  button_url: string | null;
  priority: number;
  display_order: number;
  is_enabled: number | boolean;
  is_published: number | boolean;
  start_at: string | null;
  expires_at: string | null;
  dismissal_mode: DismissalMode;
  dismissal_duration: number;
  created_at?: string;
  updated_at?: string;
}

export const announcementService = {
  listPublic: () => get<{ announcements: HomepageAnnouncementRecord[] }>("/announcements/public.php"),
  listAdmin: () => get<{ announcements: HomepageAnnouncementRecord[] }>("/announcements/admin-list.php"),
  save: (record: Partial<HomepageAnnouncementRecord>) => post<{ id: number }>("/announcements/save.php", record),
  remove: (id: number) => post<{ id: number }>("/announcements/delete.php", { id }),
  publish: (id: number, is_published: boolean) => post<{ id: number; is_published: number }>("/announcements/publish.php", { id, is_published }),
  toggle: (id: number, is_enabled: boolean) => post<{ id: number; is_enabled: number }>("/announcements/toggle.php", { id, is_enabled }),
  uploadImage: (file: File) => {
    const form = new FormData();
    form.append("image", file);
    return upload<{ path: string; url: string }>("/announcements/upload-image.php", form);
  },
};
