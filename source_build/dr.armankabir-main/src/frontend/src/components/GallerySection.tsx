import { Alert, AlertDescription } from "@/components/ui/alert";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { useSiteConfig } from "@/hooks/useSiteConfig";
import {
  clinicGalleryService,
  type ClinicGalleryCategory,
  type ClinicGalleryImage,
  type GalleryUploadLimits,
  type GalleryImageUpdate,
  type GalleryStatistics,
} from "@/services/clinicGallery";
import { ChevronLeft, ChevronRight, ImageIcon, Images, LoaderCircle, Pencil, Plus, RefreshCw, Trash2, Upload, X } from "lucide-react";
import { motion } from "motion/react";
import { useCallback, useEffect, useRef, useState } from "react";
import { toast } from "sonner";

type UploadItem = {
  key: string;
  file: File;
  preview: string;
  width: number;
  height: number;
  progress: number;
  status: "ready" | "uploading" | "failed" | "uploaded";
  error?: string;
};

const EMPTY_STATS: GalleryStatistics = {
  total_images: 0,
  published_images: 0,
  draft_images: 0,
  featured_images: 0,
  storage_bytes: 0,
};
const DEFAULT_UPLOAD_LIMITS: GalleryUploadLimits = {
  file_size_bytes: 10 * 1024 * 1024,
  max_dimension: 10000,
  max_pixels: 20000000,
};

function formatBytes(bytes: number): string {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function imageDimensions(file: File): Promise<{ width: number; height: number }> {
  return new Promise((resolve, reject) => {
    const url = URL.createObjectURL(file);
    const image = new Image();
    image.onload = () => {
      URL.revokeObjectURL(url);
      resolve({ width: image.naturalWidth, height: image.naturalHeight });
    };
    image.onerror = () => {
      URL.revokeObjectURL(url);
      reject(new Error("This file is not a readable image."));
    };
    image.src = url;
  });
}

function getUpdate(image: ClinicGalleryImage, changes: Partial<GalleryImageUpdate> = {}): GalleryImageUpdate {
  return {
    id: Number(image.id),
    title: image.title,
    caption: image.caption,
    caption_bn: image.caption_bn,
    alt_text: image.alt_text,
    category_id: image.category_id,
    sort_order: image.sort_order ?? 0,
    is_featured: image.is_featured,
    is_published: image.is_published ?? false,
    ...changes,
  };
}

function ImageFallback() {
  return <div className="flex aspect-[4/3] items-center justify-center bg-muted text-muted-foreground"><ImageIcon className="size-10" aria-hidden="true" /></div>;
}

export default function GallerySection({ isAdmin }: { isAdmin: boolean }) {
  const { config, updateGallery } = useSiteConfig();
  const { heading } = config.gallerySection;
  const [images, setImages] = useState<ClinicGalleryImage[]>([]);
  const [categories, setCategories] = useState<ClinicGalleryCategory[]>([]);
  const [stats, setStats] = useState<GalleryStatistics>(EMPTY_STATS);
  const [uploadLimits, setUploadLimits] = useState<GalleryUploadLimits>(DEFAULT_UPLOAD_LIMITS);
  const [recentUploads, setRecentUploads] = useState<Array<{ id: number; title: string; created_at: string; file_size: number; is_published: number; thumbnail_url: string | null }>>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [page, setPage] = useState(1);
  const [hasMore, setHasMore] = useState(false);
  const [publicCategory, setPublicCategory] = useState<number | undefined>();
  const [selectedImageIndex, setSelectedImageIndex] = useState<number | null>(null);
  const [brokenImages, setBrokenImages] = useState<Set<string>>(new Set());
  const [uploadQueue, setUploadQueue] = useState<UploadItem[]>([]);
  const [uploadCategory, setUploadCategory] = useState<number | null>(null);
  const [adminSearch, setAdminSearch] = useState("");
  const [statusFilter, setStatusFilter] = useState<"published" | "draft" | "">("");
  const [categoryFilter, setCategoryFilter] = useState<number | undefined>();
  const [featuredFilter, setFeaturedFilter] = useState<"1" | "0" | "">("");
  const [sort, setSort] = useState<"custom" | "newest" | "oldest">("custom");
  const [adminPage, setAdminPage] = useState(1);
  const [dateFrom, setDateFrom] = useState("");
  const [dateTo, setDateTo] = useState("");
  const [adminHasMore, setAdminHasMore] = useState(false);
  const [selectedIds, setSelectedIds] = useState<Set<number>>(new Set());
  const [editing, setEditing] = useState<ClinicGalleryImage | null>(null);
  const [editDraft, setEditDraft] = useState<GalleryImageUpdate | null>(null);
  const [savingEdit, setSavingEdit] = useState(false);
  const [replaceProgress, setReplaceProgress] = useState<number | null>(null);
  const [deleteTarget, setDeleteTarget] = useState<ClinicGalleryImage | null>(null);
  const [categoryDialogOpen, setCategoryDialogOpen] = useState(false);
  const [categoryDraft, setCategoryDraft] = useState({ name: "", description: "", sort_order: 0, is_active: true });
  const [categoryEditingId, setCategoryEditingId] = useState<number | null>(null);
  const [migrationStatus, setMigrationStatus] = useState("");
  const [orphanFiles, setOrphanFiles] = useState<Array<{ path: string; size: number; modified_at: string }>>([]);
  const [draggedIndex, setDraggedIndex] = useState<number | null>(null);
  const [headingEditing, setHeadingEditing] = useState(false);
  const [headingDraft, setHeadingDraft] = useState(heading);
  const [headingDraftBn, setHeadingDraftBn] = useState(config.gallerySection.headingBn ?? "");
  const fileInput = useRef<HTMLInputElement>(null);
  const replaceInput = useRef<HTMLInputElement>(null);
  const uploadQueueRef = useRef(uploadQueue);
  uploadQueueRef.current = uploadQueue;

  const loadPublic = useCallback(async (nextPage: number, append: boolean) => {
    setLoading(true);
    setError("");
    try {
      const result = await clinicGalleryService.listPublic(nextPage, publicCategory);
      setImages((current) => append ? [...current, ...result.images] : result.images);
      setCategories(result.categories);
      setHasMore(result.pagination.has_more);
      setPage(nextPage);
    } catch (loadError) {
      setError(loadError instanceof Error ? loadError.message : "Could not load clinic photos.");
    } finally {
      setLoading(false);
    }
  }, [publicCategory]);

  const loadAdmin = useCallback(async (nextPage = 1) => {
    setLoading(true);
    setError("");
    try {
      const [result, categoryResult, statisticsResult] = await Promise.all([
        clinicGalleryService.listAdmin({
          page: nextPage,
          search: adminSearch,
          status: statusFilter,
          category_id: categoryFilter,
          featured: featuredFilter,
          date_from: dateFrom,
          date_to: dateTo,
          sort,
        }),
        clinicGalleryService.categories(),
        clinicGalleryService.statistics(),
      ]);
      setImages((current) => nextPage === 1 ? result.images : [...current, ...result.images]);
      setCategories(categoryResult);
      setStats(statisticsResult.statistics);
      setRecentUploads(statisticsResult.recent);
      setUploadLimits(statisticsResult.limits);
      setAdminHasMore(result.pagination.has_more);
      setAdminPage(nextPage);
    } catch (loadError) {
      setError(loadError instanceof Error ? loadError.message : "Could not load gallery management.");
    } finally {
      setLoading(false);
    }
  }, [adminSearch, categoryFilter, dateFrom, dateTo, featuredFilter, sort, statusFilter]);

  useEffect(() => {
    if (isAdmin) void loadAdmin(1);
    else void loadPublic(1, false);
  }, [isAdmin, loadAdmin, loadPublic]);

  useEffect(() => {
    setHeadingDraft(heading);
    setHeadingDraftBn(config.gallerySection.headingBn ?? "");
  }, [config.gallerySection.headingBn, heading]);

  useEffect(() => () => {
    for (const item of uploadQueueRef.current) URL.revokeObjectURL(item.preview);
  }, []);

  const canReorder = isAdmin && sort === "custom" && !adminSearch && !statusFilter
    && categoryFilter === undefined && !featuredFilter && !dateFrom && !dateTo && adminPage === 1;
  const selectedImage = selectedImageIndex === null ? null : images[selectedImageIndex] ?? null;
  const refresh = async () => {
    setSelectedIds(new Set());
    if (isAdmin) await loadAdmin(1);
    else await loadPublic(1, false);
  };

  const addFiles = async (files: FileList | File[]) => {
    const added: UploadItem[] = [];
    for (const file of Array.from(files)) {
      if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
        toast.error(`${file.name}: select a JPEG, PNG, or WebP image.`);
        continue;
      }
      if (file.size < 1 || file.size > uploadLimits.file_size_bytes) {
        toast.error(`${file.name}: image must not exceed ${formatBytes(uploadLimits.file_size_bytes)}.`);
        continue;
      }
      try {
        const dimensions = await imageDimensions(file);
        if (dimensions.width > uploadLimits.max_dimension || dimensions.height > uploadLimits.max_dimension || dimensions.width * dimensions.height > uploadLimits.max_pixels) {
          toast.error(`${file.name}: image dimensions exceed the supported limit.`);
          continue;
        }
        added.push({
          key: `${Date.now()}-${Math.random().toString(36).slice(2)}`,
          file,
          preview: URL.createObjectURL(file),
          ...dimensions,
          progress: 0,
          status: "ready",
        });
      } catch {
        toast.error(`${file.name}: this is not a readable image.`);
      }
    }
    setUploadQueue((current) => [...current, ...added]);
  };

  const removeQueuedFile = (key: string) => {
    setUploadQueue((current) => {
      const item = current.find((entry) => entry.key === key);
      if (item) URL.revokeObjectURL(item.preview);
      return current.filter((entry) => entry.key !== key);
    });
  };

  const uploadOne = async (item: UploadItem) => {
    setUploadQueue((current) => current.map((entry) => entry.key === item.key
      ? { ...entry, status: "uploading", progress: 0, error: undefined }
      : entry));
    try {
      const result = await clinicGalleryService.upload(item.file, uploadCategory, (progress) => {
        setUploadQueue((current) => current.map((entry) => entry.key === item.key ? { ...entry, progress } : entry));
      });
      if (result.failed.length > 0) {
        setUploadQueue((current) => current.map((entry) => entry.key === item.key
          ? { ...entry, status: "failed", error: result.failed[0].message }
          : entry));
        return;
      }
      setUploadQueue((current) => current.map((entry) => entry.key === item.key
        ? { ...entry, status: "uploaded", progress: 100 }
        : entry));
      toast.success(`${item.file.name} uploaded as a draft.`);
      await loadAdmin(1);
    } catch (uploadError) {
      setUploadQueue((current) => current.map((entry) => entry.key === item.key
        ? { ...entry, status: "failed", error: uploadError instanceof Error ? uploadError.message : "Upload failed." }
        : entry));
    }
  };

  const uploadReady = async () => {
    for (const item of uploadQueue.filter((entry) => entry.status === "ready" || entry.status === "failed")) {
      await uploadOne(item);
    }
  };

  const openEdit = (image: ClinicGalleryImage) => {
    setEditing(image);
    setEditDraft(getUpdate(image));
  };

  const saveEdit = async (publish = false) => {
    if (!editDraft) return;
    setSavingEdit(true);
    try {
      await clinicGalleryService.update({ ...editDraft, is_published: publish || editDraft.is_published });
      toast.success(publish ? "Image published." : "Image saved.");
      setEditing(null);
      setEditDraft(null);
      await loadAdmin(adminPage);
    } catch (saveError) {
      toast.error(saveError instanceof Error ? saveError.message : "Could not save this image.");
    } finally {
      setSavingEdit(false);
    }
  };

  const quickUpdate = async (image: ClinicGalleryImage, changes: Partial<GalleryImageUpdate>) => {
    try {
      await clinicGalleryService.update(getUpdate(image, changes));
      await loadAdmin(adminPage);
      toast.success("Gallery image updated.");
    } catch (updateError) {
      toast.error(updateError instanceof Error ? updateError.message : "Could not update the image.");
    }
  };

  const removeImage = async () => {
    if (!deleteTarget) return;
    try {
      await clinicGalleryService.remove(Number(deleteTarget.id));
      setDeleteTarget(null);
      await loadAdmin(1);
      toast.success("Gallery image deleted.");
    } catch (deleteError) {
      toast.error(deleteError instanceof Error ? deleteError.message : "Could not delete the image.");
    }
  };

  const bulkAction = async (action: "publish" | "unpublish" | "delete") => {
    if (selectedIds.size === 0) return;
    if (action === "delete" && !window.confirm(`Permanently delete ${selectedIds.size} selected images? This cannot be undone.`)) return;
    try {
      await clinicGalleryService.bulk(action, Array.from(selectedIds), action === "delete");
      toast.success(`${selectedIds.size} image(s) ${action === "delete" ? "deleted" : action === "publish" ? "published" : "unpublished"}.`);
      await loadAdmin(1);
    } catch (bulkError) {
      toast.error(bulkError instanceof Error ? bulkError.message : "Bulk action failed.");
    }
  };

  const handleDrop = (event: React.DragEvent<HTMLDivElement>) => {
    event.preventDefault();
    const files = event.dataTransfer.files;
    if (files.length > 0) void addFiles(files);
  };

  const dragOverImage = async (targetIndex: number) => {
    if (draggedIndex === null || draggedIndex === targetIndex) return;
    const reordered = [...images];
    const [moved] = reordered.splice(draggedIndex, 1);
    reordered.splice(targetIndex, 0, moved);
    setDraggedIndex(null);
    setImages(reordered);
    try {
      await clinicGalleryService.reorder(reordered.map((image) => Number(image.id)));
      toast.success("Gallery order saved.");
      await loadAdmin(1);
    } catch (reorderError) {
      toast.error(reorderError instanceof Error ? reorderError.message : "Could not save gallery order.");
      await loadAdmin(1);
    }
  };

  const saveHeading = async () => {
    try {
      await updateGallery({ heading: headingDraft.trim(), headingBn: headingDraftBn.trim() });
      setHeadingEditing(false);
      toast.success("Gallery heading updated.");
    } catch (saveError) {
      toast.error(saveError instanceof Error ? saveError.message : "Could not save gallery heading.");
    }
  };

  const runMigration = async () => {
    setMigrationStatus("Migrating existing photos…");
    try {
      const result = await clinicGalleryService.migrateLegacy();
      const summary = `${result.migrated.length} migrated, ${result.skipped.length} already migrated, ${result.failed.length} failed.`;
      setMigrationStatus(summary);
      if (result.failed.length) toast.warning(summary);
      else toast.success(summary);
      await loadAdmin(1);
    } catch (migrationError) {
      setMigrationStatus(migrationError instanceof Error ? migrationError.message : "Migration failed.");
      toast.error("Legacy photo migration failed.");
    }
  };

  const inspectOrphans = async () => {
    try {
      setOrphanFiles(await clinicGalleryService.inspectOrphans());
    } catch (orphanError) {
      toast.error(orphanError instanceof Error ? orphanError.message : "Could not inspect gallery storage.");
    }
  };

  const cleanupOrphans = async () => {
    if (!orphanFiles.length || !window.confirm(`Delete ${orphanFiles.length} confirmed orphan file(s) from Clinic Gallery storage?`)) return;
    try {
      const deleted = await clinicGalleryService.cleanupOrphans(orphanFiles.map((file) => file.path));
      toast.success(`${deleted} orphan file(s) removed.`);
      setOrphanFiles([]);
      await loadAdmin(1);
    } catch (cleanupError) {
      toast.error(cleanupError instanceof Error ? cleanupError.message : "Could not clean gallery storage.");
    }
  };

  const saveCategory = async () => {
    try {
      await clinicGalleryService.saveCategory({
        ...(categoryEditingId === null ? {} : { id: categoryEditingId }),
        ...categoryDraft,
      });
      setCategoryDraft({ name: "", description: "", sort_order: categories.length * 10 + 10, is_active: true });
      setCategoryEditingId(null);
      setCategories(await clinicGalleryService.categories());
      toast.success("Category saved.");
    } catch (categoryError) {
      toast.error(categoryError instanceof Error ? categoryError.message : "Could not save category.");
    }
  };

  const deleteCategory = async (category: ClinicGalleryCategory) => {
    if (!window.confirm(`Delete category “${category.name}”? Reassign its images first.`)) return;
    try {
      await clinicGalleryService.deleteCategory(category.id);
      setCategories(await clinicGalleryService.categories());
      toast.success("Category deleted.");
    } catch (categoryError) {
      toast.error(categoryError instanceof Error ? categoryError.message : "Could not delete category.");
    }
  };

  const changeReplaceFile = async (file?: File) => {
    if (!file || !editing) return;
    if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
      toast.error("Select a JPEG, PNG, or WebP image.");
      return;
    }
    if (file.size > uploadLimits.file_size_bytes) {
      toast.error(`Image must not exceed ${formatBytes(uploadLimits.file_size_bytes)}.`);
      return;
    }
    setReplaceProgress(0);
    try {
      const dimensions = await imageDimensions(file);
      if (dimensions.width > uploadLimits.max_dimension || dimensions.height > uploadLimits.max_dimension || dimensions.width * dimensions.height > uploadLimits.max_pixels) {
        toast.error("Image dimensions exceed the supported limit.");
        return;
      }
      await clinicGalleryService.replace(Number(editing.id), file, setReplaceProgress);
      toast.success("Image replaced; existing captions and settings were preserved.");
      setReplaceProgress(null);
      setEditing(null);
      await loadAdmin(adminPage);
    } catch (replaceError) {
      setReplaceProgress(null);
      toast.error(replaceError instanceof Error ? replaceError.message : "Could not replace the image.");
    }
  };

  const changeViewer = (direction: -1 | 1) => {
    if (selectedImageIndex === null || images.length < 2) return;
    setSelectedImageIndex((selectedImageIndex + direction + images.length) % images.length);
  };

  return (
    <section id="gallery" className="px-4 py-16 sm:px-6" data-ocid="gallery.section">
      <div className="mx-auto max-w-6xl">
        <motion.header
          initial={{ opacity: 0, y: 20 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          transition={{ duration: 0.5 }}
          className="mb-8"
        >
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div className="flex items-center gap-3">
              <span className="flex size-10 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <Images className="size-5" aria-hidden="true" />
              </span>
              <div>
                {headingEditing ? (
                  <div className="flex flex-wrap gap-2">
                    <Input value={headingDraft} onChange={(event) => setHeadingDraft(event.target.value)} aria-label="Gallery heading" />
                    <Input value={headingDraftBn} onChange={(event) => setHeadingDraftBn(event.target.value)} aria-label="Bangla gallery heading" lang="bn" />
                    <Button size="sm" onClick={() => void saveHeading()}>Save heading</Button>
                    <Button size="sm" variant="ghost" onClick={() => setHeadingEditing(false)}>Cancel</Button>
                  </div>
                ) : (
                  <div className="flex items-center gap-2">
                    <h2 className="font-display text-2xl font-bold text-foreground">{heading || "Clinic Gallery"}</h2>
                    {isAdmin && <Button type="button" size="icon" variant="ghost" aria-label="Edit gallery heading" onClick={() => setHeadingEditing(true)}><Pencil className="size-4" /></Button>}
                  </div>
                )}
              </div>
            </div>
            {isAdmin && <div className="grid gap-3 sm:grid-cols-2">
              <div className="space-y-1"><Label htmlFor="gallery-date-from">Uploaded from</Label><Input id="gallery-date-from" type="date" value={dateFrom} onChange={(event) => setDateFrom(event.target.value)} /></div>
              <div className="space-y-1"><Label htmlFor="gallery-date-to">Uploaded through</Label><Input id="gallery-date-to" type="date" value={dateTo} onChange={(event) => setDateTo(event.target.value)} /></div>
            </div>}
            {isAdmin && <Button type="button" variant="outline" onClick={() => void loadAdmin(1)}><RefreshCw className="mr-2 size-4" />Refresh</Button>}
          </div>
          {config.gallerySection.headingBn && !headingEditing && <p className="mt-1 text-lg" lang="bn">{config.gallerySection.headingBn}</p>}
          <p className="mt-2 text-sm text-muted-foreground">A glimpse of our clinic and facilities.</p>
        </motion.header>

        {error && <Alert variant="destructive" className="mb-5"><AlertDescription className="flex items-center justify-between gap-3">{error}<Button size="sm" variant="outline" onClick={() => void refresh()}>Retry</Button></AlertDescription></Alert>}

        {isAdmin && (
          <div className="mb-8 space-y-6 rounded-2xl border bg-card p-4 sm:p-6">
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
              {[
                ["Images", stats.total_images],
                ["Published", stats.published_images],
                ["Drafts", stats.draft_images],
                ["Featured", stats.featured_images],
                ["Storage", formatBytes(stats.storage_bytes)],
              ].map(([label, value]) => <div key={label} className="rounded-xl bg-muted/50 p-3"><p className="text-xs text-muted-foreground">{label}</p><p className="mt-1 text-xl font-bold">{value}</p></div>)}
            </div>
            {recentUploads.length > 0 && <div className="space-y-2"><h3 className="text-sm font-semibold">Recently uploaded</h3><div className="flex flex-wrap gap-3">{recentUploads.map((item) => <span key={item.id} className="flex items-center gap-2 rounded-lg border p-2 text-xs"><img src={item.thumbnail_url ?? undefined} alt="" className="size-10 rounded object-cover" loading="lazy" />{item.title || "Untitled image"} · {new Date(item.created_at).toLocaleDateString()}</span>)}</div></div>}

            <div className="space-y-3">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 className="font-semibold">Upload images</h3>
                <div className="flex flex-wrap gap-2">
                  <select value={uploadCategory ?? ""} onChange={(event) => setUploadCategory(event.target.value ? Number(event.target.value) : null)} className="h-10 rounded-md border bg-background px-3 text-sm" aria-label="Upload category">
                    <option value="">No category</option>{categories.filter((category) => category.is_active !== false && category.is_active !== 0).map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
                  </select>
                  <Button type="button" variant="outline" onClick={() => fileInput.current?.click()}><Upload className="mr-2 size-4" />Choose images</Button>
                  <input ref={fileInput} type="file" accept="image/jpeg,image/png,image/webp" multiple hidden onChange={(event) => { if (event.target.files) void addFiles(event.target.files); event.target.value = ""; }} />
                </div>
              </div>
              <div onDragOver={(event) => event.preventDefault()} onDrop={handleDrop} className="rounded-xl border-2 border-dashed p-5 text-center text-sm text-muted-foreground">
                Drop JPEG, PNG, or WebP files here, or choose images. Maximum {formatBytes(uploadLimits.file_size_bytes)} each; dimensions up to {uploadLimits.max_dimension}px and {Math.round(uploadLimits.max_pixels / 1000000)} megapixels.
              </div>
              {uploadQueue.length > 0 && (
                <div className="space-y-2">
                  {uploadQueue.map((item) => (
                    <div key={item.key} className="flex flex-wrap items-center gap-3 rounded-lg border p-2">
                      <img src={item.preview} alt="" className="size-16 rounded object-cover" />
                      <div className="min-w-[180px] flex-1">
                        <p className="truncate text-sm font-medium">{item.file.name}</p>
                        <p className="text-xs text-muted-foreground">{item.width} × {item.height} · {formatBytes(item.file.size)}</p>
                        {item.status === "uploading" && <progress className="mt-1 h-2 w-full" value={item.progress} max={100} aria-label={`Upload progress ${item.file.name}`} />}
                        {item.status === "failed" && <p className="text-xs text-destructive">{item.error}</p>}
                        {item.status === "uploaded" && <p className="text-xs text-green-700">Uploaded</p>}
                      </div>
                      {item.status === "failed" && <Button size="sm" variant="outline" onClick={() => void uploadOne(item)}>Retry</Button>}
                      {(item.status === "ready" || item.status === "failed") && <Button size="icon" variant="ghost" aria-label={`Remove ${item.file.name}`} onClick={() => removeQueuedFile(item.key)}><X className="size-4" /></Button>}
                    </div>
                  ))}
                  {uploadQueue.some((item) => item.status === "ready" || item.status === "failed") && <Button onClick={() => void uploadReady()}><Upload className="mr-2 size-4" />Upload ready images</Button>}
                </div>
              )}
            </div>

            <div className="flex flex-wrap gap-2">
              <Button variant="outline" onClick={() => void runMigration()}>Migrate legacy photos</Button>
              <Button variant="outline" onClick={() => setCategoryDialogOpen(true)}>Manage categories ({categories.length})</Button>
              <Button variant="outline" onClick={() => void inspectOrphans()}>Inspect orphan files</Button>
              {migrationStatus && <p className="self-center text-sm text-muted-foreground" role="status">{migrationStatus}</p>}
            </div>
            {orphanFiles.length > 0 && <div className="space-y-2 rounded-lg border border-amber-300 bg-amber-50 p-3"><p className="text-sm font-semibold">Review orphan files before deletion</p>{orphanFiles.map((file) => <p key={file.path} className="break-all text-xs">{file.path} · {formatBytes(file.size)}</p>)}<Button variant="destructive" size="sm" onClick={() => void cleanupOrphans()}>Confirm delete orphan files</Button></div>}

            <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
              <Input value={adminSearch} onChange={(event) => { setAdminSearch(event.target.value); setAdminPage(1); }} placeholder="Search title and captions" aria-label="Search gallery images" />
              <select value={categoryFilter ?? ""} onChange={(event) => setCategoryFilter(event.target.value ? Number(event.target.value) : undefined)} className="h-10 rounded-md border bg-background px-3 text-sm" aria-label="Filter by category">
                <option value="">All categories</option>{categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
              </select>
              <select value={statusFilter} onChange={(event) => setStatusFilter(event.target.value as typeof statusFilter)} className="h-10 rounded-md border bg-background px-3 text-sm" aria-label="Filter by publication status">
                <option value="">All statuses</option><option value="published">Published</option><option value="draft">Draft</option>
              </select>
              <div className="flex gap-2">
                <select value={featuredFilter} onChange={(event) => setFeaturedFilter(event.target.value as typeof featuredFilter)} className="h-10 min-w-0 flex-1 rounded-md border bg-background px-3 text-sm" aria-label="Filter featured images">
                  <option value="">All featured states</option><option value="1">Featured</option><option value="0">Not featured</option>
                </select>
                <select value={sort} onChange={(event) => setSort(event.target.value as typeof sort)} className="h-10 rounded-md border bg-background px-3 text-sm" aria-label="Sort images">
                  <option value="custom">Custom order</option><option value="newest">Newest</option><option value="oldest">Oldest</option>
                </select>
              </div>
            </div>
            {selectedIds.size > 0 && <div className="flex flex-wrap items-center gap-2 rounded-lg bg-muted p-3"><span className="mr-2 text-sm">{selectedIds.size} selected</span><Button size="sm" onClick={() => void bulkAction("publish")}>Publish</Button><Button size="sm" variant="outline" onClick={() => void bulkAction("unpublish")}>Unpublish</Button><Button size="sm" variant="destructive" onClick={() => void bulkAction("delete")}>Delete selected</Button><Button size="sm" variant="ghost" onClick={() => setSelectedIds(new Set())}>Clear selection</Button></div>}
            {canReorder && <p className="text-xs text-muted-foreground">Drag the first page of images to change their saved display order.</p>}
          </div>
        )}

        {!isAdmin && categories.length > 0 && (
          <div className="mb-5 flex flex-wrap gap-2">
            <Button size="sm" variant={publicCategory === undefined ? "default" : "outline"} onClick={() => setPublicCategory(undefined)}>All photos</Button>
            {categories.map((category) => <Button key={category.id} size="sm" variant={publicCategory === category.id ? "default" : "outline"} onClick={() => setPublicCategory(category.id)}>{category.name}</Button>)}
          </div>
        )}

        {loading && images.length === 0 && <p className="py-10 text-center text-sm text-muted-foreground" role="status"><LoaderCircle className="mr-2 inline size-4 animate-spin" />Loading clinic photos…</p>}
        {!loading && images.length === 0 && !error && <div className="rounded-2xl border border-dashed p-12 text-center text-sm text-muted-foreground">{isAdmin ? "No images match these filters. Upload a photo or migrate the legacy gallery." : "Clinic photos will appear here soon."}</div>}

        {images.length > 0 && (
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {images.map((image, index) => {
              const key = String(image.id);
              const canAdminEdit = isAdmin && !image.legacy;
              const thumbnailUrl = image.thumbnail_url || image.image_url;
              return (
                <motion.article key={key} initial={{ opacity: 0, scale: 0.98 }} whileInView={{ opacity: 1, scale: 1 }} viewport={{ once: true }} transition={{ duration: 0.25 }} draggable={canReorder} onDragStart={() => setDraggedIndex(index)} onDragOver={(event) => event.preventDefault()} onDrop={() => void dragOverImage(index)} className={`group overflow-hidden rounded-2xl border bg-card shadow-sm transition-shadow hover:shadow-md ${image.is_featured ? "border-primary/50 ring-1 ring-primary/20" : ""} ${canReorder ? "cursor-grab active:cursor-grabbing" : ""}`}>
                  <button type="button" className="block w-full text-left" aria-label={`View ${image.title || image.caption || `clinic photo ${index + 1}`}`} onClick={() => setSelectedImageIndex(index)}>
                    {brokenImages.has(key) || !thumbnailUrl ? <ImageFallback /> : <img src={thumbnailUrl} alt={image.alt_text || image.caption || ""} width={image.width || undefined} height={image.height || undefined} loading="lazy" decoding="async" onError={() => setBrokenImages((current) => new Set(current).add(key))} className="aspect-[4/3] w-full bg-muted object-cover transition-transform group-hover:scale-[1.02]" />}
                  </button>
                  <div className="space-y-2 p-3">
                    <div className="flex flex-wrap items-center gap-2">
                      {image.category && <Badge variant="outline">{image.category}</Badge>}
                      {image.is_featured && <Badge>Featured</Badge>}
                      {isAdmin && <Badge variant={image.is_published ? "default" : "secondary"}>{image.is_published ? "Published" : "Draft"}</Badge>}
                      {image.legacy && <Badge variant="outline">Legacy · migration pending</Badge>}
                    </div>
                    <p className="line-clamp-2 text-sm font-medium">{image.title || image.caption || "Clinic photo"}</p>
                    {image.caption && <p className="line-clamp-2 text-xs text-muted-foreground">{image.caption}</p>}
                    {image.caption_bn && <p lang="bn" className="line-clamp-2 text-xs text-muted-foreground">{image.caption_bn}</p>}
                    {canAdminEdit && (
                      <div className="flex flex-wrap items-center gap-2 border-t pt-2">
                        <input type="checkbox" checked={selectedIds.has(Number(image.id))} aria-label={`Select ${image.title || `image ${index + 1}`}`} onChange={(event) => setSelectedIds((current) => { const next = new Set(current); if (event.target.checked) next.add(Number(image.id)); else next.delete(Number(image.id)); return next; })} />
                        <Button size="sm" variant="outline" onClick={() => openEdit(image)}><Pencil className="mr-1 size-3" />Edit / preview</Button>
                        <Button size="sm" variant="ghost" onClick={() => void quickUpdate(image, { is_featured: !image.is_featured })}>{image.is_featured ? "Unfeature" : "Feature"}</Button>
                        <Button size="sm" variant="ghost" onClick={() => void quickUpdate(image, { is_published: !image.is_published })}>{image.is_published ? "Unpublish" : "Publish"}</Button>
                        <Button size="icon" variant="ghost" aria-label={`Delete ${image.title || `image ${index + 1}`}`} onClick={() => setDeleteTarget(image)}><Trash2 className="size-4 text-destructive" /></Button>
                      </div>
                    )}
                  </div>
                </motion.article>
              );
            })}
          </div>
        )}

        {(isAdmin ? adminHasMore : hasMore) && <div className="mt-6 text-center"><Button variant="outline" disabled={loading} onClick={() => isAdmin ? void loadAdmin(adminPage + 1) : void loadPublic(page + 1, true)}>Load more photos</Button></div>}

        <Dialog open={selectedImage !== null} onOpenChange={(open) => { if (!open) setSelectedImageIndex(null); }}>
          <DialogContent className="max-h-[90dvh] max-w-5xl overflow-y-auto p-3 sm:p-5" onKeyDown={(event) => { if (event.key === "ArrowLeft") changeViewer(-1); if (event.key === "ArrowRight") changeViewer(1); }}>
            {selectedImage && <div className="space-y-3">
              <DialogHeader><DialogTitle>{selectedImage.title || selectedImage.caption || "Clinic photo"}</DialogTitle><DialogDescription>{selectedImageIndex! + 1} of {images.length}</DialogDescription></DialogHeader>
              <div className="relative flex min-h-40 items-center justify-center rounded-lg bg-black/5">
                {selectedImage.image_url ? <img src={selectedImage.image_url} alt={selectedImage.alt_text || selectedImage.caption || ""} className="max-h-[65dvh] w-full object-contain" onError={() => setBrokenImages((current) => new Set(current).add(String(selectedImage.id)))} /> : <ImageFallback />}
                {images.length > 1 && <>
                  <Button size="icon" variant="secondary" className="absolute left-2 top-1/2 -translate-y-1/2" aria-label="Previous image" onClick={() => changeViewer(-1)}><ChevronLeft /></Button>
                  <Button size="icon" variant="secondary" className="absolute right-2 top-1/2 -translate-y-1/2" aria-label="Next image" onClick={() => changeViewer(1)}><ChevronRight /></Button>
                </>}
              </div>
              {selectedImage.caption && <p className="text-sm">{selectedImage.caption}</p>}
              {selectedImage.caption_bn && <p lang="bn" className="text-sm">{selectedImage.caption_bn}</p>}
            </div>}
          </DialogContent>
        </Dialog>

        <Dialog open={editing !== null} onOpenChange={(open) => { if (!open) { setEditing(null); setEditDraft(null); } }}>
          <DialogContent className="max-h-[90dvh] max-w-3xl overflow-y-auto">
            {editing && editDraft && <>
              <DialogHeader><DialogTitle>Edit gallery image</DialogTitle><DialogDescription>Preview is private to authorized administrators until published.</DialogDescription></DialogHeader>
              {editing.image_url ? <img src={editing.image_url} alt={editDraft.alt_text} className="max-h-72 w-full rounded-lg bg-muted object-contain" /> : <ImageFallback />}
              <div className="grid gap-4 sm:grid-cols-2">
                <div className="space-y-2"><Label htmlFor="gallery-edit-title">Image title</Label><Input id="gallery-edit-title" value={editDraft.title} onChange={(event) => setEditDraft({ ...editDraft, title: event.target.value })} /></div>
                <div className="space-y-2"><Label htmlFor="gallery-edit-alt">Alternative text</Label><Input id="gallery-edit-alt" value={editDraft.alt_text} onChange={(event) => setEditDraft({ ...editDraft, alt_text: event.target.value })} /></div>
                <div className="space-y-2"><Label htmlFor="gallery-edit-category">Category</Label><select id="gallery-edit-category" value={editDraft.category_id ?? ""} onChange={(event) => setEditDraft({ ...editDraft, category_id: event.target.value ? Number(event.target.value) : null })} className="h-10 w-full rounded-md border bg-background px-3 text-sm"><option value="">No category</option>{categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}</select></div>
                <div className="space-y-2"><Label htmlFor="gallery-edit-order">Display order</Label><Input id="gallery-edit-order" type="number" min={0} value={editDraft.sort_order} onChange={(event) => setEditDraft({ ...editDraft, sort_order: Number(event.target.value) })} /></div>
                <div className="space-y-2 sm:col-span-2"><Label htmlFor="gallery-edit-caption">English caption</Label><Textarea id="gallery-edit-caption" value={editDraft.caption} onChange={(event) => setEditDraft({ ...editDraft, caption: event.target.value })} /></div>
                <div className="space-y-2 sm:col-span-2"><Label htmlFor="gallery-edit-caption-bn">Bangla caption</Label><Textarea id="gallery-edit-caption-bn" lang="bn" value={editDraft.caption_bn} onChange={(event) => setEditDraft({ ...editDraft, caption_bn: event.target.value })} /></div>
                <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={editDraft.is_featured} onChange={(event) => setEditDraft({ ...editDraft, is_featured: event.target.checked })} />Featured</label>
                <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={editDraft.is_published} onChange={(event) => setEditDraft({ ...editDraft, is_published: event.target.checked })} />Published</label>
              </div>
              <input ref={replaceInput} type="file" accept="image/jpeg,image/png,image/webp" hidden onChange={(event) => { void changeReplaceFile(event.target.files?.[0]); event.target.value = ""; }} />
              <Button variant="outline" onClick={() => replaceInput.current?.click()} disabled={replaceProgress !== null}><Upload className="mr-2 size-4" />Replace image</Button>
              {replaceProgress !== null && <progress className="h-2 w-full" value={replaceProgress} max={100} aria-label="Replacement upload progress" />}
              <DialogFooter>
                <Button variant="ghost" onClick={() => { setEditing(null); setEditDraft(null); }}>Cancel</Button>
                <Button variant="outline" onClick={() => void saveEdit(false)} disabled={savingEdit}>Save</Button>
                <Button onClick={() => void saveEdit(true)} disabled={savingEdit}><Upload className="mr-2 size-4" />Publish</Button>
              </DialogFooter>
            </>}
          </DialogContent>
        </Dialog>

        <Dialog open={deleteTarget !== null} onOpenChange={(open) => { if (!open) setDeleteTarget(null); }}>
          <DialogContent>
            {deleteTarget && <>
              <DialogHeader><DialogTitle>Delete this gallery image?</DialogTitle><DialogDescription>This removes “{deleteTarget.title || deleteTarget.caption || "Clinic photo"}” from the gallery. The physical file is deleted only when it is not referenced elsewhere.</DialogDescription></DialogHeader>
              {deleteTarget.thumbnail_url ? <img src={deleteTarget.thumbnail_url} alt={deleteTarget.alt_text} className="max-h-56 w-full rounded-lg object-contain" /> : <ImageFallback />}
              <DialogFooter><Button variant="ghost" onClick={() => setDeleteTarget(null)}>Cancel</Button><Button variant="destructive" onClick={() => void removeImage()}><Trash2 className="mr-2 size-4" />Delete image</Button></DialogFooter>
            </>}
          </DialogContent>
        </Dialog>

        <Dialog open={categoryDialogOpen} onOpenChange={setCategoryDialogOpen}>
          <DialogContent className="max-h-[90dvh] overflow-y-auto">
            <DialogHeader><DialogTitle>Manage gallery categories</DialogTitle><DialogDescription>Categories with assigned images cannot be deleted until those images are reassigned.</DialogDescription></DialogHeader>
            <div className="space-y-2">
              {categories.map((category) => <div key={category.id} className="flex flex-wrap items-center gap-2 rounded border p-2">
                <span className="min-w-0 flex-1 text-sm">{category.name} · {category.image_count ?? 0} images</span>
                <Button size="sm" variant="outline" onClick={() => { setCategoryEditingId(category.id); setCategoryDraft({ name: category.name, description: category.description ?? "", sort_order: category.sort_order ?? 0, is_active: Boolean(category.is_active) }); }}>Edit</Button>
                <Button size="sm" variant="ghost" onClick={() => void clinicGalleryService.saveCategory({ id: category.id, name: category.name, description: category.description ?? "", sort_order: category.sort_order ?? 0, is_active: !(category.is_active === true || category.is_active === 1) }).then(async () => setCategories(await clinicGalleryService.categories())).catch((categoryError: unknown) => toast.error(categoryError instanceof Error ? categoryError.message : "Could not update category."))}>{category.is_active === true || category.is_active === 1 ? "Disable" : "Enable"}</Button>
                <Button size="icon" variant="ghost" aria-label={`Delete category ${category.name}`} onClick={() => void deleteCategory(category)}><Trash2 className="size-4 text-destructive" /></Button>
              </div>)}
            </div>
            <div className="space-y-3 border-t pt-4">
              <h3 className="font-semibold">{categoryEditingId ? "Edit category" : "Add category"}</h3>
              <div className="space-y-2"><Label htmlFor="gallery-category-name">Name</Label><Input id="gallery-category-name" value={categoryDraft.name} onChange={(event) => setCategoryDraft({ ...categoryDraft, name: event.target.value })} /></div>
              <div className="space-y-2"><Label htmlFor="gallery-category-description">Description</Label><Textarea id="gallery-category-description" value={categoryDraft.description} onChange={(event) => setCategoryDraft({ ...categoryDraft, description: event.target.value })} /></div>
              <div className="space-y-2"><Label htmlFor="gallery-category-order">Display order</Label><Input id="gallery-category-order" type="number" min={0} value={categoryDraft.sort_order} onChange={(event) => setCategoryDraft({ ...categoryDraft, sort_order: Number(event.target.value) })} /></div>
              <div className="flex gap-2"><Button onClick={() => void saveCategory()} disabled={!categoryDraft.name.trim()}>{categoryEditingId ? "Save category" : <><Plus className="mr-2 size-4" />Add category</>}</Button><Button variant="ghost" onClick={() => { setCategoryEditingId(null); setCategoryDraft({ name: "", description: "", sort_order: categories.length * 10 + 10, is_active: true }); }}>Clear</Button></div>
            </div>
          </DialogContent>
        </Dialog>
      </div>
    </section>
  );
}
