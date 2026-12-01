import { useEffect, useState } from "react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Switch } from "@/components/ui/switch";
import { get, post } from "@/lib/apiClient";
import { toast } from "sonner";

export default function ClassroomManagementPage() {
  const [tab,setTab]=useState<"courses"|"exams"|"classes"|"announcements">("courses");
  const [courses,setCourses]=useState<any[]>([]);
  const [exams,setExams]=useState<any[]>([]);
  const [classes,setClasses]=useState<any[]>([]);
  const [announcements,setAnnouncements]=useState<any[]>([]);
  const [course,setCourse]=useState<any>({title:"",description:"",description_bn:"",category:"",difficulty:"beginner",status:"draft",instructor_id:0});
  const [exam,setExam]=useState<any>({title:"",subject:"",exam_date:"",start_time:"",duration_minutes:60,instructions:"",is_published:false,is_public:true,status:"upcoming"});
  const [classRow,setClassRow]=useState<any>({title:"",subject:"",topic:"",instructor_name:"",class_date:"",start_time:"",end_time:"",class_type:"online",meeting_url:"",venue:"",description:"",is_published:false,is_public:true,status:"upcoming"});
  const [announcement,setAnnouncement]=useState<any>({title:"",content:"",content_bn:"",is_pinned:false,is_active:true});

  const load=async()=>{
    try{
      const [c,e,s,a]=await Promise.all([
        get<any>("/classroom/courses/list.php",{status:"draft"}),
        get<any>("/classroom/exams/list.php",{admin:"1"}),
        get<any>("/classroom/schedules/list.php",{admin:"1"}),
        get<any>("/classroom/announcements/list.php",{only_active:"false"}),
      ]);
      setCourses(c.courses||[]);
      setExams(e.exams||[]);
      setClasses(s.schedules||[]);
      setAnnouncements(a.announcements||[]);
    }catch(error){toast.error(error instanceof Error?error.message:"Could not load classroom data.");}
  };
  useEffect(()=>{void load()},[]);

  const saveCourse=async()=>{try{await post("/classroom/courses/save.php",course);toast.success("Course saved.");setCourse({title:"",description:"",description_bn:"",category:"",difficulty:"beginner",status:"draft",instructor_id:0});await load()}catch(error){toast.error(error instanceof Error?error.message:"Could not save course.")}};
  const deleteCourse=async(id:number)=>{if(!confirm("Delete this course?"))return;await post("/classroom/courses/delete.php",{id});await load()};
  const saveExam=async()=>{try{await post("/classroom/exams/save.php",exam);toast.success("Exam saved.");await load()}catch(error){toast.error(error instanceof Error?error.message:"Could not save exam.")}};
  const saveClass=async()=>{try{await post("/classroom/schedules/save.php",classRow);toast.success("Class saved.");await load()}catch(error){toast.error(error instanceof Error?error.message:"Could not save class.")}};
  const saveAnnouncement=async()=>{try{await post("/classroom/announcements/save.php",announcement);toast.success("Announcement saved.");setAnnouncement({title:"",content:"",content_bn:"",is_pinned:false,is_active:true});await load()}catch(error){toast.error(error instanceof Error?error.message:"Could not save announcement.")}};
  const deleteAnnouncement=async(id:number)=>{if(!confirm("Delete this announcement?"))return;await post("/classroom/announcements/delete.php",{id});await load()};

  return <div className="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
    <header><p className="text-sm font-medium text-primary">LMS</p><h1 className="text-2xl font-bold">Classroom Management</h1></header>
    <div className="flex flex-wrap gap-2">{(["courses","exams","classes","announcements"] as const).map(v=><Button key={v} variant={tab===v?"default":"outline"} onClick={()=>setTab(v)}>{v==="courses"?"Courses":v==="exams"?"Exams":v==="classes"?"Class Schedules":"Announcements"}</Button>)}</div>
    {tab==="courses"&&<div className="grid gap-6 lg:grid-cols-2">
      <Card><CardHeader><CardTitle>Course</CardTitle></CardHeader><CardContent className="space-y-3"><Input placeholder="Course title" value={course.title||""} onChange={e=>setCourse({...course,title:e.target.value})}/><Textarea placeholder="Description" value={course.description||""} onChange={e=>setCourse({...course,description:e.target.value})}/><Textarea placeholder="Description (Bangla)" value={course.description_bn||""} onChange={e=>setCourse({...course,description_bn:e.target.value})}/><div className="grid grid-cols-2 gap-2"><Select value={course.difficulty} onValueChange={v=>setCourse({...course,difficulty:v})}><SelectTrigger><SelectValue/></SelectTrigger><SelectContent><SelectItem value="beginner">Beginner</SelectItem><SelectItem value="intermediate">Intermediate</SelectItem><SelectItem value="advanced">Advanced</SelectItem></SelectContent></Select><Select value={course.status} onValueChange={v=>setCourse({...course,status:v})}><SelectTrigger><SelectValue/></SelectTrigger><SelectContent><SelectItem value="draft">Draft</SelectItem><SelectItem value="published">Published</SelectItem><SelectItem value="archived">Archived</SelectItem></SelectContent></Select></div><Input placeholder="Category" value={course.category||""} onChange={e=>setCourse({...course,category:e.target.value})}/><Button onClick={saveCourse}>Save Course</Button></CardContent></Card>
      <Card><CardHeader><CardTitle>Courses</CardTitle></CardHeader><CardContent className="space-y-2">{courses.map(c=><div key={c.id} className="flex items-center gap-2 rounded border p-2"><button className="flex-1 text-left" onClick={()=>setCourse({...c})}>{c.title}</button><Button size="sm" variant="destructive" onClick={()=>deleteCourse(c.id)}>Delete</Button></div>)}</CardContent></Card>
    </div>}
    {tab==="exams"&&<Card><CardHeader><CardTitle>Exam schedules</CardTitle></CardHeader><CardContent className="space-y-3"><div className="grid gap-2 sm:grid-cols-2"><Input placeholder="Exam title" value={exam.title||""} onChange={e=>setExam({...exam,title:e.target.value})}/><Input placeholder="Subject" value={exam.subject||""} onChange={e=>setExam({...exam,subject:e.target.value})}/><Input type="date" value={exam.exam_date||""} onChange={e=>setExam({...exam,exam_date:e.target.value})}/><Input type="time" value={exam.start_time||""} onChange={e=>setExam({...exam,start_time:e.target.value})}/><Input type="number" value={exam.duration_minutes||60} onChange={e=>setExam({...exam,duration_minutes:Number(e.target.value)})}/></div><Textarea placeholder="Instructions" value={exam.instructions||""} onChange={e=>setExam({...exam,instructions:e.target.value})}/><label className="flex items-center gap-2 text-sm"><Switch checked={Boolean(exam.is_published)} onCheckedChange={v=>setExam({...exam,is_published:v})}/>Published</label><label className="flex items-center gap-2 text-sm"><Switch checked={Boolean(exam.is_public)} onCheckedChange={v=>setExam({...exam,is_public:v})}/>Public</label><Button onClick={saveExam}>Save Exam</Button><div className="space-y-2">{exams.map(e=><button key={e.id} className="block w-full rounded border p-2 text-left" onClick={()=>setExam({...e})}>{e.title} · {e.exam_date}</button>)}</div></CardContent></Card>}
    {tab==="classes"&&<Card><CardHeader><CardTitle>Class schedules</CardTitle></CardHeader><CardContent className="space-y-3"><div className="grid gap-2 sm:grid-cols-2"><Input placeholder="Class title" value={classRow.title||""} onChange={e=>setClassRow({...classRow,title:e.target.value})}/><Input placeholder="Topic" value={classRow.topic||""} onChange={e=>setClassRow({...classRow,topic:e.target.value})}/><Input placeholder="Subject" value={classRow.subject||""} onChange={e=>setClassRow({...classRow,subject:e.target.value})}/><Input placeholder="Instructor" value={classRow.instructor_name||""} onChange={e=>setClassRow({...classRow,instructor_name:e.target.value})}/><Input type="date" value={classRow.class_date||""} onChange={e=>setClassRow({...classRow,class_date:e.target.value})}/><Input type="time" value={classRow.start_time||""} onChange={e=>setClassRow({...classRow,start_time:e.target.value})}/><Input type="time" value={classRow.end_time||""} onChange={e=>setClassRow({...classRow,end_time:e.target.value})}/><Select value={classRow.class_type} onValueChange={v=>setClassRow({...classRow,class_type:v})}><SelectTrigger><SelectValue/></SelectTrigger><SelectContent><SelectItem value="online">Online</SelectItem><SelectItem value="offline">Offline</SelectItem><SelectItem value="recorded">Recorded</SelectItem></SelectContent></Select></div><Input placeholder="Meeting URL or venue" value={classRow.meeting_url||classRow.venue||""} onChange={e=>setClassRow({...classRow,meeting_url:e.target.value,venue:e.target.value})}/><Textarea placeholder="Description" value={classRow.description||""} onChange={e=>setClassRow({...classRow,description:e.target.value})}/><label className="flex items-center gap-2 text-sm"><Switch checked={Boolean(classRow.is_published)} onCheckedChange={v=>setClassRow({...classRow,is_published:v})}/>Published</label><label className="flex items-center gap-2 text-sm"><Switch checked={Boolean(classRow.is_public)} onCheckedChange={v=>setClassRow({...classRow,is_public:v})}/>Public</label><Button onClick={saveClass}>Save Class</Button><div className="space-y-2">{classes.map(c=><button key={c.id} className="block w-full rounded border p-2 text-left" onClick={()=>setClassRow({...c})}>{c.topic||c.title} · {c.class_date}</button>)}</div></CardContent></Card>}
    {tab==="announcements"&&<Card><CardHeader><CardTitle>Announcements</CardTitle></CardHeader><CardContent className="space-y-3"><div className="grid gap-2 sm:grid-cols-2"><Input placeholder="Announcement title" value={announcement.title||""} onChange={e=>setAnnouncement({...announcement,title:e.target.value})}/><Input placeholder="Course ID (optional)" type="number" value={announcement.course_id||""} onChange={e=>setAnnouncement({...announcement,course_id:e.target.value?Number(e.target.value):null})}/></div><Textarea placeholder="Announcement content" value={announcement.content||""} onChange={e=>setAnnouncement({...announcement,content:e.target.value})}/><Textarea placeholder="Announcement content (Bangla)" value={announcement.content_bn||""} onChange={e=>setAnnouncement({...announcement,content_bn:e.target.value})}/><label className="flex items-center gap-2 text-sm"><Switch checked={Boolean(announcement.is_pinned)} onCheckedChange={v=>setAnnouncement({...announcement,is_pinned:v})}/>Pinned</label><label className="flex items-center gap-2 text-sm"><Switch checked={Boolean(announcement.is_active)} onCheckedChange={v=>setAnnouncement({...announcement,is_active:v})}/>Active</label><Button onClick={saveAnnouncement}>Save Announcement</Button><div className="space-y-2">{announcements.map(a=><div key={a.id} className="flex items-center gap-2 rounded border p-2"><button className="flex-1 text-left" onClick={()=>setAnnouncement({...a})}>{a.title}</button><Button size="sm" variant="destructive" onClick={()=>deleteAnnouncement(a.id)}>Delete</Button></div>)}</div></CardContent></Card>}
  </div>;
}
