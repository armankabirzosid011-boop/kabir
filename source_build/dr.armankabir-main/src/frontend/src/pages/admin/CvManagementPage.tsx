import { useEffect, useState } from "react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Switch } from "@/components/ui/switch";
import { toast } from "sonner";
import { doctorCvService, type DoctorCv, type DoctorCvEntry } from "@/services/doctorCv";
import { doctors } from "@/data/doctorsData";

const emptyCv = (doctorKey: string): DoctorCv => ({
  doctor_key: doctorKey,
  doctor_name_en: doctorKey === "arman" ? "Dr. Arman Kabir" : "Dr. Samia Shikder",
  doctor_name_bn: "",
  pdf_path: null,
  is_published: true,
  is_visible: true,
  display_order: 0,
  qualifications: [],
  experience: [],
  publications: [],
  awards: [],
  memberships: [],
});

function EntryList({ title, entries, fields, onChange }: {
  title: string;
  entries: DoctorCvEntry[];
  fields: Array<"degree"|"institution"|"year"|"title"|"period"|"text">;
  onChange: (entries: DoctorCvEntry[])=>void;
}) {
  const labels: Record<string,string> = { degree:"Degree", institution:"Institution", year:"Year", title:"Title", period:"Period", text:"Text" };
  const move=(index:number,offset:number)=>{
    const next=[...entries];const target=index+offset;if(target<0||target>=next.length)return;
    [next[index],next[target]]=[next[target],next[index]];
    onChange(next.map((entry,i)=>({...entry,display_order:i,is_visible:entry.is_visible ?? true})));
  };
  return <Card><CardHeader><CardTitle>{title}</CardTitle></CardHeader><CardContent className="space-y-3">
    {entries.map((entry,index)=><div key={entry.id ?? `entry-${index}`} className="grid gap-2 rounded-lg border p-3">
      <div className="grid gap-2 sm:grid-cols-2">{fields.map(field=><div key={field}><Label>{labels[field]}</Label><Input value={entry[field] || ""} onChange={(e)=>onChange(entries.map((row,i)=>i===index?{...row,[field]:e.target.value}:row))}/></div>)}</div>
      <div className="flex flex-wrap items-center gap-2"><label className="flex items-center gap-2 text-xs"><Switch checked={Boolean(entry.is_visible)} onCheckedChange={(checked)=>onChange(entries.map((row,i)=>i===index?{...row,is_visible:checked}:row))}/>Visible</label><Button size="sm" variant="outline" onClick={()=>move(index,-1)}>Up</Button><Button size="sm" variant="outline" onClick={()=>move(index,1)}>Down</Button><Button size="sm" variant="destructive" onClick={()=>onChange(entries.filter((_,i)=>i!==index))}>Delete</Button></div>
    </div>)}
    <Button variant="outline" onClick={()=>onChange([...entries,{display_order:entries.length,is_visible:true,...Object.fromEntries(fields.map(field=>[field,""]))}])}>Add {title.replace(/s$/,"")}</Button>
  </CardContent></Card>;
}

export default function CvManagementPage() {
  const [doctorKey,setDoctorKey]=useState("arman");
  const [cv,setCv]=useState<DoctorCv>(emptyCv("arman"));
  const [saving,setSaving]=useState(false);
  const load=async(key:string)=>{
    try{const value=await doctorCvService.getAdmin(key);setCv({ ...value, is_published:Boolean(value.is_published), is_visible:Boolean(value.is_visible), qualifications:value.qualifications||[],experience:value.experience||[],publications:value.publications||[],awards:value.awards||[],memberships:value.memberships||[] });}
    catch(error){toast.error(error instanceof Error?error.message:"Could not load CV.");setCv(emptyCv(key));}
  };
  useEffect(()=>{void load(doctorKey)},[doctorKey]);
  const save=async()=>{setSaving(true);try{await doctorCvService.save(cv);toast.success("CV saved successfully.");await load(doctorKey)}catch(error){toast.error(error instanceof Error?error.message:"Failed to save CV.");}finally{setSaving(false)}};
  const upload=async(file?:File)=>{if(!file)return;try{const result=await doctorCvService.uploadPdf(doctorKey,file);setCv(current=>({...current,pdf_path:result.pdf_path}));toast.success("CV PDF uploaded.");}catch(error){toast.error(error instanceof Error?error.message:"PDF upload failed.");}};
  const removePdf=async()=>{if(!confirm("Remove this CV PDF?"))return;await doctorCvService.deletePdf(doctorKey);setCv(current=>({...current,pdf_path:null}));toast.success("CV PDF removed.");};
  const removeCv=async()=>{if(!confirm("Delete this doctor's entire CV?"))return;await doctorCvService.remove(doctorKey);setCv(emptyCv(doctorKey));toast.success("CV deleted.");};
  const migrate=async()=>{
    if(!confirm("Import legacy CV data into empty CV records and sections?"))return;
    const defaults=Object.fromEntries(Object.entries(doctors).map(([key,doctor])=>[
      key,{name:doctor.name,cv:doctor.cv,cvPdfUrl:doctor.cvPdfUrl},
    ]));
    try {
      await doctorCvService.migrate(defaults);
      await load(doctorKey);
      toast.success("CV migration completed.");
    } catch(error) {
      toast.error(error instanceof Error?error.message:"CV migration failed.");
    }
  };

  return <div className="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
    <header className="flex flex-wrap items-center justify-between gap-3"><div><p className="text-sm font-medium text-primary">Administration</p><h1 className="text-2xl font-bold">CV Management</h1></div><Button variant="outline" onClick={()=>void migrate()}>Migrate Existing CVs</Button></header>
    <div className="flex gap-2"><Button variant={doctorKey==="arman"?"default":"outline"} onClick={()=>setDoctorKey("arman")}>Dr. Arman Kabir</Button><Button variant={doctorKey==="samia"?"default":"outline"} onClick={()=>setDoctorKey("samia")}>Dr. Samia Shikder</Button></div>
    <Card><CardHeader><CardTitle>CV Profile</CardTitle></CardHeader><CardContent className="grid gap-4 sm:grid-cols-2"><div><Label>Doctor name (English)</Label><Input value={cv.doctor_name_en||""} onChange={e=>setCv({...cv,doctor_name_en:e.target.value})}/></div><div><Label>Doctor name (Bangla)</Label><Input value={cv.doctor_name_bn||""} onChange={e=>setCv({...cv,doctor_name_bn:e.target.value})}/></div><div><Label>Display order</Label><Input type="number" value={cv.display_order||0} onChange={e=>setCv({...cv,display_order:Number(e.target.value)})}/></div><div className="flex items-end gap-6"><label className="flex items-center gap-2 text-sm"><Switch checked={Boolean(cv.is_published)} onCheckedChange={checked=>setCv({...cv,is_published:checked})}/>Published</label><label className="flex items-center gap-2 text-sm"><Switch checked={Boolean(cv.is_visible)} onCheckedChange={checked=>setCv({...cv,is_visible:checked})}/>Visible</label></div><div><Label>CV PDF</Label><Input type="file" accept="application/pdf" onChange={e=>void upload(e.target.files?.[0])}/>{cv.pdf_path&&<a className="mt-2 block text-sm text-primary underline" href={cv.pdf_path} target="_blank" rel="noreferrer">View current PDF</a>}</div><div className="flex items-end gap-2">{cv.pdf_path&&<Button variant="outline" onClick={()=>void removePdf()}>Remove PDF</Button>}<Button variant="destructive" onClick={()=>void removeCv()}>Delete Entire CV</Button></div></CardContent></Card>
    <EntryList title="Qualifications" entries={cv.qualifications} fields={["degree","institution","year"]} onChange={qualifications=>setCv({...cv,qualifications})}/>
    <EntryList title="Professional Experience" entries={cv.experience} fields={["title","institution","period"]} onChange={experience=>setCv({...cv,experience})}/>
    <EntryList title="Publications" entries={cv.publications} fields={["text"]} onChange={publications=>setCv({...cv,publications})}/>
    <EntryList title="Awards" entries={cv.awards} fields={["text"]} onChange={awards=>setCv({...cv,awards})}/>
    <EntryList title="Memberships" entries={cv.memberships} fields={["text"]} onChange={memberships=>setCv({...cv,memberships})}/>
    <div className="flex justify-end"><Button disabled={saving} onClick={()=>void save()}>{saving?"Saving...":"Save Complete CV"}</Button></div>
  </div>;
}
