import { useEffect, useState } from "react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { toast } from "sonner";
import { doctorProfileService, type DoctorProfile } from "@/services/doctorProfiles";

const emptyProfile: Partial<DoctorProfile> = {
  name: "",
  slug: "",
  designation: "",
  specialty: "",
  short_qualifications: "",
  short_bio: "",
  full_bio: "",
  presentation_level: "basic",
  homepage_visible: true,
  is_featured: false,
  display_order: 0,
};

export default function DoctorProfileManagementPage() {
  const [profiles, setProfiles] = useState<DoctorProfile[]>([]);
  const [draft, setDraft] = useState<Partial<DoctorProfile>>(emptyProfile);
  const [saving, setSaving] = useState(false);

  const load = async () => {
    try { setProfiles((await doctorProfileService.adminList()).doctors); }
    catch (error) { toast.error(error instanceof Error ? error.message : "Could not load doctor profiles."); }
  };
  useEffect(() => { void load(); }, []);

  const save = async () => {
    if (!draft.name?.trim()) { toast.error("Doctor name is required."); return; }
    setSaving(true);
    try {
      await doctorProfileService.save(draft);
      toast.success("Doctor profile saved.");
      setDraft(emptyProfile);
      await load();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Could not save doctor profile.");
    } finally { setSaving(false); }
  };

  return (
    <div className="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
      <header><p className="text-sm text-primary">Administration</p><h1 className="text-2xl font-bold">Doctor Profile Management</h1></header>
      <Card><CardHeader><CardTitle>Add or edit doctor profile</CardTitle></CardHeader><CardContent className="grid gap-4 sm:grid-cols-2">
        <div><Label>Full name</Label><Input value={draft.name || ""} onChange={(e) => setDraft({...draft,name:e.target.value})} /></div>
        <div><Label>URL slug</Label><Input value={draft.slug || ""} onChange={(e) => setDraft({...draft,slug:e.target.value})} placeholder="dr-name" /></div>
        <div><Label>Designation</Label><Input value={draft.designation || ""} onChange={(e) => setDraft({...draft,designation:e.target.value})} /></div>
        <div><Label>Specialty</Label><Input value={draft.specialty || ""} onChange={(e) => setDraft({...draft,specialty:e.target.value})} /></div>
        <div><Label>Qualifications</Label><Input value={draft.short_qualifications || ""} onChange={(e) => setDraft({...draft,short_qualifications:e.target.value})} /></div>
        <div><Label>Workplace</Label><Input value={draft.workplace || ""} onChange={(e) => setDraft({...draft,workplace:e.target.value})} /></div>
        <div><Label>Profile level</Label><select className="h-10 w-full rounded-md border px-3" value={draft.presentation_level} onChange={(e) => setDraft({...draft,presentation_level:e.target.value as DoctorProfile["presentation_level"]})}><option value="basic">Basic</option><option value="complete">Complete</option><option value="featured">Featured</option></select></div>
        <div><Label>Display order</Label><Input type="number" value={draft.display_order || 0} onChange={(e) => setDraft({...draft,display_order:Number(e.target.value)})} /></div>
        <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={Boolean(draft.homepage_visible)} onChange={(e) => setDraft({...draft,homepage_visible:e.target.checked})} />Show on homepage</label>
        <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={Boolean(draft.is_featured)} onChange={(e) => setDraft({...draft,is_featured:e.target.checked})} />Featured</label>
        <div className="sm:col-span-2"><Label>Short introduction</Label><textarea className="min-h-24 w-full rounded-md border p-3" value={draft.short_bio || ""} onChange={(e) => setDraft({...draft,short_bio:e.target.value})} /></div>
        <div className="sm:col-span-2 flex justify-end"><Button disabled={saving} onClick={() => void save()}>{saving ? "Saving…" : "Save Draft"}</Button></div>
      </CardContent></Card>
      <Card><CardHeader><CardTitle>Existing profiles</CardTitle></CardHeader><CardContent className="space-y-2">{profiles.map((profile)=><div key={profile.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3"><div><p className="font-semibold">{profile.name}</p><p className="text-xs text-muted-foreground">{profile.specialty} · {profile.status} · {profile.presentation_level}</p></div><div className="flex gap-2"><Button size="sm" variant="outline" onClick={() => setDraft(profile)}>Edit</Button>{profile.status !== "published" ? <Button size="sm" onClick={() => void doctorProfileService.status(Number(profile.id),"publish").then(load).catch((e)=>toast.error(e instanceof Error?e.message:"Publish failed"))}>Publish</Button> : <Button size="sm" variant="outline" onClick={() => void doctorProfileService.status(Number(profile.id),"unpublish").then(load).catch((e)=>toast.error(e instanceof Error?e.message:"Unpublish failed"))}>Unpublish</Button>}</div></div>)}</CardContent></Card>
    </div>
  );
}
