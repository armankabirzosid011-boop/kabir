import { get, post, uploadWithProgress } from "@/lib/apiClient";

export interface ClinicGalleryImage {
  id: number | string;
  title: string;
  caption: string;
  caption_bn: string;
  alt_text: string;
  category_id: number | null;
  category: string | null;
  image_url: string | null;
  thumbnail_url: string | null;
  width: number;
  height: number;
  is_featured: boolean;
  is_published?: boolean;
  original_filename?: string | null;
  mime_type?: string;
  file_size?: number;
  sort_order?: number;
  created_at?: string;
  legacy?: boolean;
}

export interface ClinicGalleryCategory {
  id: number;
  name: string;
  description?: string | null;
  sort_order?: number;
  is_active?: boolean | number;
  image_count?: number;
}

export interface GalleryListResponse {
  images: ClinicGalleryImage[];
  pagination: { page: number; limit: number; total: number; has_more: boolean };
}

export interface GalleryFilters {
  page?: number;
  limit?: number;
  search?: string;
  category_id?: number;
  status?: "published" | "draft" | "";
  featured?: "1" | "0" | "";
  date_from?: string;
  date_to?: string;
  sort?: "newest" | "oldest" | "custom";
}

export interface GalleryStatistics {
  total_images: number;
  published_images: number;
  draft_images: number;
  featured_images: number;
  storage_bytes: number;
}

export interface GalleryUploadLimits {
  file_size_bytes: number;
  max_dimension: number;
  max_pixels: number;
}

export interface GalleryImageUpdate {
  id: number;
  title: string;
  caption: string;
  caption_bn: string;
  alt_text: string;
  category_id: number | null;
  sort_order: number;
  is_featured: boolean;
  is_published: boolean;
}

export const clinicGalleryService = {
  async listPublic(page = 1, categoryId?: number): Promise<GalleryListResponse & { categories: ClinicGalleryCategory[] }> {
    return get("/clinic-gallery/public-list.php", { page, limit: 24, category_id: categoryId });
  },

  async listAdmin(filters: GalleryFilters = {}): Promise<GalleryListResponse> {
    return get("/clinic-gallery/admin-list.php", { limit: 24, sort: "custom", ...filters });
  },

  async categories(): Promise<ClinicGalleryCategory[]> {
    const result = await get<{ categories: ClinicGalleryCategory[] }>("/clinic-gallery/categories.php");
    return result.categories;
  },

  async statistics(): Promise<{ statistics: GalleryStatistics; recent: Array<{ id: number; title: string; created_at: string; file_size: number; is_published: number; thumbnail_url: string | null }>; limits: GalleryUploadLimits }> {
    return get("/clinic-gallery/statistics.php");
  },

  async upload(file: File, categoryId: number | null, onProgress: (progress: number) => void): Promise<{ uploaded: Array<{ id: number; name: string }>; failed: Array<{ name: string; message: string }> }> {
    const data = new FormData();
    data.append("file", file);
    if (categoryId !== null) data.append("category_id", String(categoryId));
    return uploadWithProgress("/clinic-gallery/upload.php", data, onProgress);
  },

  async update(image: GalleryImageUpdate): Promise<void> {
    await post("/clinic-gallery/update.php", image);
  },

  async replace(id: number, file: File, onProgress: (progress: number) => void): Promise<void> {
    const data = new FormData();
    data.append("id", String(id));
    data.append("file", file);
    await uploadWithProgress("/clinic-gallery/replace.php", data, onProgress);
  },

  async remove(id: number): Promise<void> {
    await post("/clinic-gallery/delete.php", { id });
  },

  async bulk(action: "publish" | "unpublish" | "delete", ids: number[], confirm = false): Promise<void> {
    await post("/clinic-gallery/bulk.php", { action, ids, confirm });
  },

  async reorder(ids: number[]): Promise<void> {
    await post("/clinic-gallery/reorder.php", { ids });
  },

  async saveCategory(category: { id?: number; name: string; description: string; sort_order: number; is_active: boolean }): Promise<void> {
    await post("/clinic-gallery/category-save.php", category);
  },

  async deleteCategory(id: number): Promise<void> {
    await post("/clinic-gallery/category-delete.php", { id });
  },

  async migrateLegacy(): Promise<{ migrated: Array<{ legacy_id: string; image_id: number }>; skipped: string[]; failed: Array<{ id: string; message: string }>; legacy_total: number }> {
    return post("/clinic-gallery/legacy-migrate.php", {});
  },

  async inspectOrphans(): Promise<Array<{ path: string; size: number; modified_at: string }>> {
    const result = await get<{ files: Array<{ path: string; size: number; modified_at: string }> }>("/clinic-gallery/orphans.php");
    return result.files;
  },

  async cleanupOrphans(paths: string[]): Promise<number> {
    const result = await post<{ deleted: number }>("/clinic-gallery/orphans.php", { confirm: true, paths });
    return result.deleted;
  },
};
