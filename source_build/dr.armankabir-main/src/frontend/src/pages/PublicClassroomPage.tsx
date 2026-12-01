import { useEffect, useState } from "react";
import { get } from "@/lib/apiClient";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { BookOpen, CalendarDays, Clock, Download, GraduationCap, Video } from "lucide-react";

interface PublicClassroomData {
  exams: Array<{ id:number; title:string; subject:string|null; exam_date:string; start_time:string; duration_minutes:number; instructions:string|null; status:string }>;
  schedules: Array<{ id:number; title:string; subject:string|null; topic:string|null; instructor_name:string|null; class_date:string; start_time:string; end_time:string; class_type:string; venue:string|null; description:string|null; status:string }>;
  pdfs: Array<{ id:number; title:string|null; description:string|null; original_name:string }>;
  videos: Array<{ id:number; title:string; description:string|null; video_url:string; estimated_duration:string|null }>;
}

export default function PublicClassroomPage() {
  const [data,setData]=useState<PublicClassroomData|null>(null);
  const [tab,setTab]=useState<"overview"|"schedules"|"announcements"|"exams">("overview");
  const [search,setSearch]=useState("");
  useEffect(()=>{let active=true;get<PublicClassroomData>("/classroom/public.php").then(v=>{if(active)setData(v)}).catch(()=>{if(active)setData({exams:[],schedules:[],pdfs:[],videos:[]})});return()=>{active=false}},[]);
  const pdfs=(data?.pdfs??[]).filter(r=>{const text=`${r.title??""} ${r.description??""} ${r.original_name}`.toLowerCase();return text.includes(search.toLowerCase())}).slice(0,3);
  const videos=(data?.videos??[]).slice(0,3);
  return (
    <main className="min-h-screen bg-slate-50 px-4 py-10">
      <div className="mx-auto max-w-6xl">
        <header className="mb-6 flex flex-wrap items-end justify-between gap-4">
          <div><p className="text-sm font-semibold text-primary">Student LMS</p><h1 className="text-3xl font-bold">Public Classroom</h1></div>
          <Button onClick={()=>{window.location.href="/"}}><GraduationCap className="mr-2 size-4"/>Student Login / Join Classroom</Button>
        </header>
        <div className="grid gap-6 md:grid-cols-[220px_1fr]">
          <aside className="h-fit rounded-xl border bg-white p-2">
            {([
              ["overview","Overview"],["schedules","Class Schedule"],["announcements","Announcements"],["exams","Exam Schedule"]
            ] as const).map(([key,label])=>(
              <button key={key} type="button" onClick={()=>setTab(key)} className={`w-full rounded-lg px-3 py-2 text-left text-sm ${tab===key?"bg-primary text-primary-foreground":"hover:bg-muted"}`}>{label}</button>
            ))}
          </aside>
          <div className="space-y-6">
            {tab==="overview"&&<>
              <div className="grid gap-4 sm:grid-cols-2">
                <Card><CardHeader><CardTitle className="flex items-center gap-2"><BookOpen className="size-5"/>Featured PDF Notes</CardTitle></CardHeader><CardContent><input className="mb-3 h-9 w-full rounded border px-3 text-sm" placeholder="Search PDFs..." value={search} onChange={e=>setSearch(e.target.value)} />{pdfs.length?pdfs.map(r=><div key={r.id} className="mb-2 rounded border p-3"><p className="font-medium">{r.title||r.original_name}</p><p className="text-xs text-muted-foreground">{r.description||"Study resource"}</p></div>):<p className="text-sm text-muted-foreground">No public PDF resources.</p>}</CardContent></Card>
                <Card><CardHeader><CardTitle className="flex items-center gap-2"><Video className="size-5"/>Featured Video Lectures</CardTitle></CardHeader><CardContent>{videos.length?videos.map(r=><div key={r.id} className="mb-2 rounded border p-3"><p className="font-medium">{r.title}</p><p className="text-xs text-muted-foreground">{r.estimated_duration||"Authorized public preview"}</p></div>):<p className="text-sm text-muted-foreground">No public video lectures.</p>}</CardContent></Card>
              </div>
              <Card><CardHeader><CardTitle>Upcoming Exams</CardTitle></CardHeader><CardContent>{(data?.exams??[]).length?(data?.exams??[]).slice(0,5).map(e=><div key={e.id} className="mb-2 rounded border p-3"><p className="font-medium">{e.title}</p><p className="text-xs text-muted-foreground">{e.subject||"General"} · {e.exam_date} · {e.start_time}</p></div>):<p className="text-sm text-muted-foreground">No upcoming exams scheduled.</p>}</CardContent></Card>
            </>}
            {tab==="schedules"&&<Card><CardHeader><CardTitle>Class Schedule</CardTitle></CardHeader><CardContent>{(data?.schedules??[]).length?(data?.schedules??[]).map(c=><div key={c.id} className="mb-3 rounded-xl border p-4"><p className="font-semibold">{c.topic||c.title}</p><p className="text-sm text-primary">{c.title}</p><p className="mt-2 text-sm text-muted-foreground">{c.instructor_name||"Instructor"} · {c.subject||"General"}</p><p className="mt-1 flex items-center gap-1 text-xs"><CalendarDays className="size-3"/>{c.class_date} <Clock className="ml-2 size-3"/>{c.start_time}–{c.end_time}</p>{c.venue&&<p className="mt-1 text-xs">{c.venue}</p>}</div>):<p className="text-sm text-muted-foreground">No published classes scheduled.</p>}</CardContent></Card>}
            {tab==="announcements"&&<Card><CardHeader><CardTitle>Announcements</CardTitle></CardHeader><CardContent><p className="text-sm text-muted-foreground">Instructor announcements are available after student sign-in.</p></CardContent></Card>}
            {tab==="exams"&&<Card><CardHeader><CardTitle>Exam Schedule</CardTitle></CardHeader><CardContent>{(data?.exams??[]).length?(data?.exams??[]).map(e=><div key={e.id} className="mb-3 rounded border p-4"><p className="font-semibold">{e.title}</p><p className="text-sm">{e.subject||"General"} · {e.exam_date} · {e.start_time}</p><p className="text-xs text-muted-foreground">{e.duration_minutes} minutes · {e.instructions||"No instructions added."}</p></div>):<p className="text-sm text-muted-foreground">No exams scheduled.</p>}</CardContent></Card>}
          </div>
        </div>
      </div>
    </main>
  );
}
