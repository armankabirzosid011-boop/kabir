import { useEffect, useState } from "react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Switch } from "@/components/ui/switch";
import { Textarea } from "@/components/ui/textarea";
import { toast } from "sonner";
import { announcementService, type HomepageAnnouncementRecord } from "@/services/announcements";

const empty: Partial<HomepageAnnouncementRecord> = {
  title_en: "", title_bn: "", message_en: "", message_bn: "",
  announcement_type: "general", display_style: "bar", priority: 0,
  display_order: 0, is_enabled: true, is_published: false,
  start_at: null, expires_at: null, dismissal_mode: "every_visit",
  dismissal_duration: 24, button_text_en: "", button_text_bn: "",
  button_url: "", image_path: null,
};

export default function AnnouncementManagementPage() {
  const [records, setRecords] = useState<HomepageAnnouncementRecord[]>([]);
  const [form, setForm] = useState<Partial<HomepageAnnouncementRecord>>(empty);
  const [previewLanguage, setPreviewLanguage] = useState<"en" | "bn">("en");
  const [saving, setSaving] = useState(false);

  const load = async () => {
    try {
      const data = await announcementService.listAdmin();
      setRecords(data.announcements);
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Could not load announcements.");
    }
  };
  useEffect(() => { void load(); }, []);

  const edit = (record: HomepageAnnouncementRecord) => {
    setForm({ ...record });
    window.scrollTo({ top: 0, behavior: "smooth" });
  };
  const save = async () => {
    setSaving(true);
    try {
      await announcementService.save(form);
      toast.success("Announcement saved.");
      setForm(empty);
      await load();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Could not save announcement.");
    } finally { setSaving(false); }
  };
  const remove = async (id: number) => {
    if (!window.confirm("Delete this announcement?")) return;
    await announcementService.remove(id);
    toast.success("Announcement deleted.");
    await load();
  };
  const upload = async (file?: File) => {
    if (!file) return;
    try {
      const result = await announcementService.uploadImage(file);
      setForm((current) => ({ ...current, image_path: result.path }));
      toast.success("Image uploaded.");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Could not upload image.");
    }
  };
  const reorder = async (record: HomepageAnnouncementRecord, display_order: number) => {
    await announcementService.save({ ...record, display_order });
    await load();
  };

  const title = previewLanguage === "bn" ? (form.title_bn?.trim() || form.title_en) : (form.title_en?.trim() || form.title_bn);
  const message = previewLanguage === "bn" ? (form.message_bn?.trim() || form.message_en) : (form.message_en?.trim() || form.message_bn);

  return (
    <div className="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
      <header>
        <p className="text-sm font-medium text-primary">Homepage</p>
        <h1 className="text-2xl font-bold">Announcement Management</h1>
      </header>

      <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <Card>
          <CardHeader><CardTitle>{form.id ? "Edit announcement" : "Create announcement"}</CardTitle></CardHeader>
          <CardContent className="space-y-4">
            <div className="grid gap-4 sm:grid-cols-2">
              <div><Label>Title (English)</Label><Input value={form.title_en || ""} onChange={(e) => setForm({ ...form, title_en: e.target.value })} /></div>
              <div><Label>Title (Bangla)</Label><Input value={form.title_bn || ""} onChange={(e) => setForm({ ...form, title_bn: e.target.value })} /></div>
              <div><Label>Message (English)</Label><Textarea rows={4} value={form.message_en || ""} onChange={(e) => setForm({ ...form, message_en: e.target.value })} /></div>
              <div><Label>Message (Bangla)</Label><Textarea rows={4} value={form.message_bn || ""} onChange={(e) => setForm({ ...form, message_bn: e.target.value })} /></div>
            </div>
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
              <div><Label>Type</Label><Select value={form.announcement_type} onValueChange={(value) => setForm({ ...form, announcement_type: value as never })}><SelectTrigger><SelectValue /></SelectTrigger><SelectContent>{["general","important","emergency","holiday","appointment","event","medical","custom"].map((v) => <SelectItem key={v} value={v}>{v}</SelectItem>)}</SelectContent></Select></div>
              <div><Label>Display style</Label><Select value={form.display_style} onValueChange={(value) => setForm({ ...form, display_style: value as never })}><SelectTrigger><SelectValue /></SelectTrigger><SelectContent><SelectItem value="popup">Popup</SelectItem><SelectItem value="bar">Top bar</SelectItem><SelectItem value="both">Both</SelectItem></SelectContent></Select></div>
              <div><Label>Dismissal</Label><Select value={form.dismissal_mode} onValueChange={(value) => setForm({ ...form, dismissal_mode: value as never })}><SelectTrigger><SelectValue /></SelectTrigger><SelectContent><SelectItem value="every_visit">Every visit</SelectItem><SelectItem value="session">Once per session</SelectItem><SelectItem value="until_dismissed">Until dismissed</SelectItem><SelectItem value="after_duration">After duration</SelectItem></SelectContent></Select></div>
              <div><Label>Priority</Label><Input type="number" value={form.priority || 0} onChange={(e) => setForm({ ...form, priority: Number(e.target.value) })} /></div>
              <div><Label>Display order</Label><Input type="number" value={form.display_order || 0} onChange={(e) => setForm({ ...form, display_order: Number(e.target.value) })} /></div>
              <div><Label>Dismissal hours</Label><Input type="number" value={form.dismissal_duration || 24} onChange={(e) => setForm({ ...form, dismissal_duration: Number(e.target.value) })} /></div>
              <div><Label>Start date/time</Label><Input type="datetime-local" value={(form.start_at || "").slice(0, 16)} onChange={(e) => setForm({ ...form, start_at: e.target.value ? e.target.value.replace("T", " ") + ":00" : null })} /></div>
              <div><Label>Expiry date/time</Label><Input type="datetime-local" value={(form.expires_at || "").slice(0, 16)} onChange={(e) => setForm({ ...form, expires_at: e.target.value ? e.target.value.replace("T", " ") + ":00" : null })} /></div>
              <div><Label>Image</Label><Input type="file" accept="image/jpeg,image/png,image/webp" onChange={(e) => void upload(e.target.files?.[0])} /></div>
              <div><Label>Button text (English)</Label><Input value={form.button_text_en || ""} onChange={(e) => setForm({ ...form, button_text_en: e.target.value })} /></div>
              <div><Label>Button text (Bangla)</Label><Input value={form.button_text_bn || ""} onChange={(e) => setForm({ ...form, button_text_bn: e.target.value })} /></div>
              <div><Label>Button URL</Label><Input value={form.button_url || ""} onChange={(e) => setForm({ ...form, button_url: e.target.value })} /></div>
            </div>
            <div className="flex flex-wrap gap-6">
              <label className="flex items-center gap-2 text-sm"><Switch checked={Boolean(form.is_enabled)} onCheckedChange={(checked) => setForm({ ...form, is_enabled: checked })} /> Enabled</label>
              <label className="flex items-center gap-2 text-sm"><Switch checked={Boolean(form.is_published)} onCheckedChange={(checked) => setForm({ ...form, is_published: checked })} /> Published</label>
            </div>
            <div className="flex gap-2"><Button onClick={save} disabled={saving}>{saving ? "Saving…" : "Save announcement"}</Button><Button variant="outline" onClick={() => setForm(empty)}>Clear</Button></div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader className="flex-row items-center justify-between space-y-0"><CardTitle>Preview</CardTitle><div className="flex gap-1"><Button size="sm" variant={previewLanguage === "en" ? "default" : "outline"} onClick={() => setPreviewLanguage("en")}>EN</Button><Button size="sm" variant={previewLanguage === "bn" ? "default" : "outline"} onClick={() => setPreviewLanguage("bn")}>বাংলা</Button></div></CardHeader>
          <CardContent>
            {form.display_style !== "popup" && <div className="mb-3 rounded bg-amber-600 p-3 text-xs text-white"><strong>{title || "Announcement title"}</strong><div className="mt-1 whitespace-pre-wrap">{message || "Announcement message"}</div></div>}
            {form.display_style !== "bar" && <div className="rounded-2xl border p-4"><h3 className="font-bold">{title || "Announcement title"}</h3>{form.image_path && <img src={form.image_path} alt="" className="my-3 max-h-32 w-full object-cover" />}<div className="mt-2 whitespace-pre-wrap text-xs text-muted-foreground">{message || "Announcement message"}</div></div>}
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader><CardTitle>Announcements</CardTitle></CardHeader>
        <CardContent className="space-y-2">
          {records.map((record) => (
            <div key={record.id} className="flex flex-wrap items-center gap-3 rounded-lg border p-3">
              <Button size="sm" variant="outline" onClick={() => void reorder(record, record.display_order - 1)}>↑</Button>
              <Button size="sm" variant="outline" onClick={() => void reorder(record, record.display_order + 1)}>↓</Button>
              <div className="min-w-48 flex-1"><p className="font-medium">{record.title_en}</p><p className="text-xs text-muted-foreground">Order {record.display_order} · {record.display_style} · {record.announcement_type}</p></div>
              <label className="flex items-center gap-2 text-xs"><Switch checked={Boolean(record.is_enabled)} onCheckedChange={async (checked) => { await announcementService.toggle(record.id, checked); await load(); }} /> Enabled</label>
              <label className="flex items-center gap-2 text-xs"><Switch checked={Boolean(record.is_published)} onCheckedChange={async (checked) => { await announcementService.publish(record.id, checked); await load(); }} /> Published</label>
              <Button size="sm" variant="outline" onClick={() => edit(record)}>Edit</Button>
              <Button size="sm" variant="destructive" onClick={() => void remove(record.id)}>Delete</Button>
            </div>
          ))}
          {records.length === 0 && <p className="text-sm text-muted-foreground">No announcements created.</p>}
        </CardContent>
      </Card>
    </div>
  );
}
