import { useEffect, useState } from "react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Switch } from "@/components/ui/switch";
import { Textarea } from "@/components/ui/textarea";
import { toast } from "sonner";
import {
  footerService,
  type FooterConfig,
  type FooterOpeningHour,
  type FooterQuickLink,
  type FooterSocialLink,
} from "@/services/footer";

const emptySocial: Partial<FooterSocialLink> = { id: "", platform: "facebook", label: "", url: "", display_order: 0, is_enabled: true };
const emptyQuick: Partial<FooterQuickLink> = { id: "", label_en: "", label_bn: "", url: "", target: "_self", display_order: 0, is_enabled: true };
const days = ["Sunday","Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"];

export default function FooterManagementPage() {
  const [config, setConfig] = useState<FooterConfig>({ clinic_name_en: "Dr. Arman Kabir Care", theme: "slate", copyright_year_mode: "automatic" });
  const [social, setSocial] = useState<FooterSocialLink[]>([]);
  const [quick, setQuick] = useState<FooterQuickLink[]>([]);
  const [hours, setHours] = useState<FooterOpeningHour[]>(days.map((day_name, display_order) => ({ day_name, opens_at: "09:00", closes_at: "20:00", is_closed: day_name === "Friday", display_order })));
  const [socialForm, setSocialForm] = useState<Partial<FooterSocialLink>>(emptySocial);
  const [quickForm, setQuickForm] = useState<Partial<FooterQuickLink>>(emptyQuick);
  const [saving, setSaving] = useState(false);
  const [previewMobile, setPreviewMobile] = useState(false);

  const load = async () => {
    try {
      const data = await footerService.getAdmin();
      if (data.config) setConfig(data.config);
      setSocial(data.social_links);
      setQuick(data.quick_links);
      if (data.opening_hours.length) setHours(data.opening_hours);
    } catch (error) { toast.error(error instanceof Error ? error.message : "Could not load footer."); }
  };
  useEffect(() => { void load(); }, []);

  const save = async (publish = false) => {
    setSaving(true);
    try {
      await footerService.save({ ...config, publish });
      await footerService.saveOpeningHours(hours);
      toast.success(publish ? "Footer published successfully." : "Footer saved successfully.");
      await load();
    } catch (error) { toast.error(error instanceof Error ? error.message : "Failed to save footer."); }
    finally { setSaving(false); }
  };

  const saveSocial = async () => {
    if (!socialForm.label?.trim() || !socialForm.url?.trim()) return toast.error("Social label and URL are required.");
    await footerService.saveSocial({ ...socialForm, stable_id: socialForm.id || crypto.randomUUID() } as never);
    setSocialForm(emptySocial); await load();
  };
  const saveQuick = async () => {
    if (!quickForm.label_en?.trim() || !quickForm.url?.trim()) return toast.error("English label and URL are required.");
    await footerService.saveQuick({ ...quickForm, stable_id: quickForm.id || crypto.randomUUID() } as never);
    setQuickForm(emptyQuick); await load();
  };
  const bool = (key: keyof FooterConfig) => config[key] === undefined || config[key] === true || config[key] === 1;
  const setBool = (key: keyof FooterConfig, value: boolean) => setConfig({ ...config, [key]: value });

  return (
    <div className="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
      <header className="flex flex-wrap items-center justify-between gap-3">
        <div><p className="text-sm font-medium text-primary">Website</p><h1 className="text-2xl font-bold">Footer Management</h1></div>
        <div className="flex gap-2">
          <Button variant="outline" disabled={saving} onClick={() => footerService.reset().then(load).then(() => toast.success("Footer reset."))}>Reset</Button>
          <Button variant="outline" disabled={saving} onClick={() => void save(false)}>{saving ? "Saving..." : "Save Changes"}</Button>
          <Button disabled={saving} onClick={() => void save(true)}>{saving ? "Publishing..." : "Publish Changes"}</Button>
        </div>
      </header>

      <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
        <div className="space-y-6">
          <Card><CardHeader><CardTitle>Clinic Information</CardTitle></CardHeader><CardContent className="grid gap-4 sm:grid-cols-2">
            <div><Label>Clinic name (English)</Label><Input value={config.clinic_name_en || ""} onChange={(e) => setConfig({...config,clinic_name_en:e.target.value})}/></div>
            <div><Label>Clinic name (Bangla)</Label><Input value={config.clinic_name_bn || ""} onChange={(e) => setConfig({...config,clinic_name_bn:e.target.value})}/></div>
            <div><Label>Description (English)</Label><Textarea value={config.description_en || ""} onChange={(e) => setConfig({...config,description_en:e.target.value})}/></div>
            <div><Label>Description (Bangla)</Label><Textarea value={config.description_bn || ""} onChange={(e) => setConfig({...config,description_bn:e.target.value})}/></div>
            <div><Label>Organization website</Label><Input value={config.organization_url || ""} onChange={(e) => setConfig({...config,organization_url:e.target.value})}/></div>
          </CardContent></Card>

          <Card><CardHeader><CardTitle>Contact Information</CardTitle></CardHeader><CardContent className="grid gap-4 sm:grid-cols-2">
            <div><Label>Address (English)</Label><Input value={config.address_en || ""} onChange={(e) => setConfig({...config,address_en:e.target.value})}/></div>
            <div><Label>Address (Bangla)</Label><Input value={config.address_bn || ""} onChange={(e) => setConfig({...config,address_bn:e.target.value})}/></div>
            <div><Label>Phone</Label><Input value={config.phone || ""} onChange={(e) => setConfig({...config,phone:e.target.value})}/></div>
            <div><Label>WhatsApp</Label><Input value={config.whatsapp || ""} onChange={(e) => setConfig({...config,whatsapp:e.target.value})}/></div>
            <div><Label>Email</Label><Input type="email" value={config.email || ""} onChange={(e) => setConfig({...config,email:e.target.value})}/></div>
            <div><Label>Directions URL</Label><Input value={config.directions_url || ""} onChange={(e) => setConfig({...config,directions_url:e.target.value})}/></div>
          </CardContent></Card>

          <Card><CardHeader><CardTitle>Opening Hours</CardTitle></CardHeader><CardContent className="space-y-3">
            <label className="flex items-center gap-2 text-sm"><Switch checked={bool("opening_hours_enabled")} onCheckedChange={(v) => setBool("opening_hours_enabled",v)} /> Enable section</label>
            <div className="grid gap-3 sm:grid-cols-2"><div><Label>Summary (English)</Label><Input value={config.opening_hours_en || ""} onChange={(e) => setConfig({...config,opening_hours_en:e.target.value})}/></div><div><Label>Summary (Bangla)</Label><Input value={config.opening_hours_bn || ""} onChange={(e) => setConfig({...config,opening_hours_bn:e.target.value})}/></div></div>
            {hours.map((hour, index) => <div key={hour.day_name} className="grid grid-cols-[100px_1fr_1fr_70px] items-end gap-2"><Label>{hour.day_name}</Label><Input type="time" value={(hour.opens_at || "").slice(0,5)} disabled={Boolean(hour.is_closed)} onChange={(e) => setHours((rows) => rows.map((r,i)=>i===index?{...r,opens_at:e.target.value}:r))}/><Input type="time" value={(hour.closes_at || "").slice(0,5)} disabled={Boolean(hour.is_closed)} onChange={(e) => setHours((rows) => rows.map((r,i)=>i===index?{...r,closes_at:e.target.value}:r))}/><label className="flex items-center gap-1 text-xs"><Switch checked={Boolean(hour.is_closed)} onCheckedChange={(v)=>setHours((rows)=>rows.map((r,i)=>i===index?{...r,is_closed:v}:r))}/>Closed</label></div>)}
          </CardContent></Card>

          <Card><CardHeader><CardTitle>Social Media Links</CardTitle></CardHeader><CardContent className="space-y-3">
            {social.map((link) => <div key={link.id} className="flex flex-wrap items-center gap-2 rounded border p-2 text-sm"><button type="button" className="flex-1 text-left" onClick={() => setSocialForm({...link,stable_id:link.id} as never)}><strong>{link.label}</strong> <span className="text-muted-foreground">{link.url}</span></button><Button size="sm" variant="destructive" onClick={async()=>{await footerService.deleteSocial(link.id);await load();}}>Delete</Button></div>)}
            <div className="grid gap-2 sm:grid-cols-2"><Select value={socialForm.platform} onValueChange={(v)=>setSocialForm({...socialForm,platform:v})}><SelectTrigger><SelectValue/></SelectTrigger><SelectContent>{["facebook","youtube","instagram","linkedin","x","tiktok","whatsapp","custom"].map(v=><SelectItem key={v} value={v}>{v}</SelectItem>)}</SelectContent></Select><Input placeholder="Display name" value={socialForm.label||""} onChange={(e)=>setSocialForm({...socialForm,label:e.target.value})}/><Input placeholder="https://..." value={socialForm.url||""} onChange={(e)=>setSocialForm({...socialForm,url:e.target.value})}/><Input type="number" placeholder="Order" value={socialForm.display_order||0} onChange={(e)=>setSocialForm({...socialForm,display_order:Number(e.target.value)})}/></div><Button onClick={saveSocial}>{socialForm.id?"Update social link":"Add social link"}</Button>
          </CardContent></Card>

          <Card><CardHeader><CardTitle>Quick Links</CardTitle></CardHeader><CardContent className="space-y-3">
            {quick.map((link)=><div key={link.id} className="flex flex-wrap items-center gap-2 rounded border p-2 text-sm"><button type="button" className="flex-1 text-left" onClick={()=>setQuickForm({...link,stable_id:link.id} as never)}><strong>{link.label_en}</strong> <span className="text-muted-foreground">{link.url}</span></button><Button size="sm" variant="destructive" onClick={async()=>{await footerService.deleteQuick(link.id);await load();}}>Delete</Button></div>)}
            <div className="grid gap-2 sm:grid-cols-2"><Input placeholder="Label (English)" value={quickForm.label_en||""} onChange={(e)=>setQuickForm({...quickForm,label_en:e.target.value})}/><Input placeholder="Label (Bangla)" value={quickForm.label_bn||""} onChange={(e)=>setQuickForm({...quickForm,label_bn:e.target.value})}/><Input placeholder="/route or #section" value={quickForm.url||""} onChange={(e)=>setQuickForm({...quickForm,url:e.target.value})}/><Select value={quickForm.target} onValueChange={(v)=>setQuickForm({...quickForm,target:v as "_self"|"_blank"})}><SelectTrigger><SelectValue/></SelectTrigger><SelectContent><SelectItem value="_self">Same tab</SelectItem><SelectItem value="_blank">New tab</SelectItem></SelectContent></Select><Input type="number" placeholder="Order" value={quickForm.display_order||0} onChange={(e)=>setQuickForm({...quickForm,display_order:Number(e.target.value)})}/></div><Button onClick={saveQuick}>{quickForm.id?"Update quick link":"Add quick link"}</Button>
          </CardContent></Card>

          <Card><CardHeader><CardTitle>Copyright and Privacy</CardTitle></CardHeader><CardContent className="grid gap-4 sm:grid-cols-2">
            <div><Label>Copyright (English)</Label><Input value={config.copyright_text_en||""} onChange={(e)=>setConfig({...config,copyright_text_en:e.target.value})}/></div><div><Label>Copyright (Bangla)</Label><Input value={config.copyright_text_bn||""} onChange={(e)=>setConfig({...config,copyright_text_bn:e.target.value})}/></div>
            <div><Label>Year mode</Label><Select value={config.copyright_year_mode} onValueChange={(v)=>setConfig({...config,copyright_year_mode:v as "automatic"|"manual"})}><SelectTrigger><SelectValue/></SelectTrigger><SelectContent><SelectItem value="automatic">Automatic</SelectItem><SelectItem value="manual">Manual</SelectItem></SelectContent></Select></div><div><Label>Manual year</Label><Input value={config.copyright_year_manual||""} disabled={config.copyright_year_mode==="automatic"} onChange={(e)=>setConfig({...config,copyright_year_manual:e.target.value})}/></div>
            <div><Label>Privacy title (English)</Label><Input value={config.privacy_title_en||""} onChange={(e)=>setConfig({...config,privacy_title_en:e.target.value})}/></div><div><Label>Privacy title (Bangla)</Label><Input value={config.privacy_title_bn||""} onChange={(e)=>setConfig({...config,privacy_title_bn:e.target.value})}/></div>
            <div><Label>Privacy content (English)</Label><Textarea rows={5} value={config.privacy_content_en||""} onChange={(e)=>setConfig({...config,privacy_content_en:e.target.value})}/></div><div><Label>Privacy content (Bangla)</Label><Textarea rows={5} value={config.privacy_content_bn||""} onChange={(e)=>setConfig({...config,privacy_content_bn:e.target.value})}/></div>
          </CardContent></Card>

          <Card><CardHeader><CardTitle>Footer Appearance and Visibility</CardTitle></CardHeader><CardContent className="grid gap-3 sm:grid-cols-2">
            <div><Label>Theme</Label><Select value={config.theme} onValueChange={(v)=>setConfig({...config,theme:v as "slate"|"blue"|"navy"})}><SelectTrigger><SelectValue/></SelectTrigger><SelectContent><SelectItem value="slate">Slate</SelectItem><SelectItem value="blue">Blue</SelectItem><SelectItem value="navy">Navy</SelectItem></SelectContent></Select></div>
            {([["show_clinic","Clinic information"],["show_contact","Contact details"],["show_opening_hours","Opening hours"],["show_social","Social links"],["show_quick_links","Quick links"],["show_copyright","Copyright"],["show_privacy","Privacy link"],["privacy_visible","Privacy policy"]] as [keyof FooterConfig,string][]).map(([key,label])=><label key={key} className="flex items-center gap-2 text-sm"><Switch checked={bool(key)} onCheckedChange={(v)=>setBool(key,v)} />{label}</label>)}
          </CardContent></Card>
        </div>

        <Card className="h-fit lg:sticky lg:top-4"><CardHeader className="flex-row items-center justify-between space-y-0"><CardTitle>Footer Preview</CardTitle><Button size="sm" variant="outline" onClick={()=>setPreviewMobile(v=>!v)}>{previewMobile?"Desktop":"Mobile"}</Button></CardHeader><CardContent><div className={previewMobile?"mx-auto max-w-[280px]":"w-full"}><div className={`${config.theme==="blue"?"bg-blue-950":config.theme==="navy"?"bg-slate-950":"bg-slate-800"} rounded p-5 text-white`}><h3 className="font-bold">{config.clinic_name_en}</h3>{config.address_en&&<p className="mt-3 text-xs text-slate-300">{config.address_en}</p>}{config.opening_hours_en&&<p className="mt-2 text-xs text-slate-300">{config.opening_hours_en}</p>}<p className="mt-4 border-t border-slate-600 pt-3 text-xs text-slate-400">© {config.copyright_year_mode==="manual"?config.copyright_year_manual||"":new Date().getFullYear()} {config.copyright_text_en}</p></div></div></CardContent></Card>
      </div>
    </div>
  );
}
