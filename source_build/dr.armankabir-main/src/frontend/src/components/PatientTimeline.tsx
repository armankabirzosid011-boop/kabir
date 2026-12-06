import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { Label } from "@/components/ui/label";
import { format } from "date-fns";
import {
  Activity,
  AlertCircle,
  Calendar,
  ChevronDown,
  ChevronUp,
  Clock,
  FileText,
  Filter,
  Pill,
  Stethoscope,
  UserCheck,
  X,
} from "lucide-react";
import { useMemo, useState } from "react";
import { usePatientTimeline } from "../hooks/useQueries";
import type { Patient } from "../types";

type EventType =
  | "registration"
  | "appointment"
  | "visit"
  | "clinical_note"
  | "vitals"
  | "investigation"
  | "prescription"
  | "admission"
  | "ward_round"
  | "procedure"
  | "referral"
  | "submission"
  | "payment";

interface TimelineEvent {
  id: string;
  type: EventType;
  date: string;
  title: string;
  description: string;
  status: string;
  route?: string;
  metadata?: Record<string, unknown>;
}

const EVENT_CONFIG: Record<EventType, { color: string; bgColor: string; icon: typeof Activity; label: string; dotColor: string }> = {
  registration: { color: "text-blue-700", bgColor: "bg-blue-50 border-blue-200", icon: UserCheck, label: "Registration", dotColor: "bg-blue-500" },
  appointment: { color: "text-cyan-700", bgColor: "bg-cyan-50 border-cyan-200", icon: Calendar, label: "Appointment", dotColor: "bg-cyan-500" },
  visit: { color: "text-green-700", bgColor: "bg-green-50 border-green-200", icon: Stethoscope, label: "Visit", dotColor: "bg-green-500" },
  clinical_note: { color: "text-indigo-700", bgColor: "bg-indigo-50 border-indigo-200", icon: FileText, label: "Clinical Note", dotColor: "bg-indigo-500" },
  vitals: { color: "text-yellow-700", bgColor: "bg-yellow-50 border-yellow-200", icon: Activity, label: "Vitals", dotColor: "bg-yellow-500" },
  investigation: { color: "text-orange-700", bgColor: "bg-orange-50 border-orange-200", icon: Filter, label: "Investigation", dotColor: "bg-orange-500" },
  prescription: { color: "text-purple-700", bgColor: "bg-purple-50 border-purple-200", icon: Pill, label: "Prescription", dotColor: "bg-purple-500" },
  admission: { color: "text-red-700", bgColor: "bg-red-50 border-red-200", icon: AlertCircle, label: "Admission", dotColor: "bg-red-500" },
  ward_round: { color: "text-teal-700", bgColor: "bg-teal-50 border-teal-200", icon: Stethoscope, label: "Ward Round", dotColor: "bg-teal-500" },
  procedure: { color: "text-pink-700", bgColor: "bg-pink-50 border-pink-200", icon: Clock, label: "Procedure", dotColor: "bg-pink-500" },
  referral: { color: "text-amber-700", bgColor: "bg-amber-50 border-amber-200", icon: Calendar, label: "Referral", dotColor: "bg-amber-500" },
  submission: { color: "text-slate-700", bgColor: "bg-slate-50 border-slate-200", icon: FileText, label: "Submission", dotColor: "bg-slate-500" },
  payment: { color: "text-emerald-700", bgColor: "bg-emerald-50 border-emerald-200", icon: Activity, label: "Payment", dotColor: "bg-emerald-500" },
};

const ALL_EVENT_TYPES = Object.keys(EVENT_CONFIG) as EventType[];

function TimelineItem({ event, isLast }: { event: TimelineEvent; isLast: boolean }) {
  const [expanded, setExpanded] = useState(false);
  const cfg = EVENT_CONFIG[event.type];
  const Icon = cfg.icon;
  const date = new Date(event.date);

  return (
    <div className="flex gap-3" data-ocid={`patient_timeline.event.${event.type}`}>
      <div className="flex shrink-0 flex-col items-center">
        <div className={`flex h-8 w-8 items-center justify-center rounded-full shadow-sm ${cfg.dotColor}`}>
          <Icon className="h-4 w-4 text-white" />
        </div>
        {!isLast && <div className="mt-1 w-0.5 flex-1 bg-border" />}
      </div>
      <div className={`mb-3 flex-1 rounded-xl border px-4 py-3 ${cfg.bgColor}`}>
        <div className="flex items-start justify-between gap-2">
          <div className="min-w-0 flex-1">
            <div className="flex flex-wrap items-center gap-2">
              <span className={`text-sm font-semibold ${cfg.color}`}>{event.title}</span>
              <Badge className={`border-0 px-1.5 py-0 text-[10px] ${cfg.bgColor} ${cfg.color}`}>{cfg.label}</Badge>
              <Badge variant="outline" className="text-[10px] capitalize">{event.status}</Badge>
            </div>
            <p className="mt-0.5 truncate text-xs text-muted-foreground">{event.description}</p>
          </div>
          <div className="flex shrink-0 items-center gap-1.5">
            <span className="whitespace-nowrap text-[10px] text-muted-foreground">
              {Number.isNaN(date.getTime()) ? "Date unavailable" : format(date, "dd MMM yyyy, HH:mm")}
            </span>
            {event.route && (
              <button
                type="button"
                onClick={() => window.location.href = event.route!}
                className={`hover:opacity-70 ${cfg.color}`}
                aria-label="Open source record"
              >
                <ChevronDown className="h-4 w-4" />
              </button>
            )}
            <button
              type="button"
              onClick={() => setExpanded((current) => !current)}
              className={`${cfg.color} hover:opacity-70`}
              aria-label={expanded ? "Collapse" : "Expand"}
            >
              {expanded ? <ChevronUp className="h-4 w-4" /> : <ChevronDown className="h-4 w-4" />}
            </button>
          </div>
        </div>
        {expanded && event.metadata && (
          <div className="mt-3 space-y-1 border-t pt-3">
            {Object.entries(event.metadata).filter(([, value]) => value !== null && value !== undefined && String(value).trim() !== "").slice(0, 12).map(([key, value]) => (
              <div key={key} className="flex gap-2 text-xs">
                <span className={`shrink-0 font-semibold capitalize ${cfg.color}`}>{key.replace(/([A-Z])/g, " $1").trim()}:</span>
                <span className="break-words text-muted-foreground">{typeof value === "object" ? JSON.stringify(value) : String(value)}</span>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}

export default function PatientTimeline({ patientId }: { patientId: number; patient: Patient }) {
  const [dateFrom, setDateFrom] = useState("");
  const [dateTo, setDateTo] = useState("");
  const [selectedTypes, setSelectedTypes] = useState<Set<EventType>>(new Set(ALL_EVENT_TYPES));
  const [sortOrder, setSortOrder] = useState<"newest" | "oldest">("newest");
  const [showFilters, setShowFilters] = useState(false);

  const timeline = usePatientTimeline(patientId, {
    dateFrom: dateFrom || undefined,
    dateTo: dateTo || undefined,
    types: selectedTypes.size === ALL_EVENT_TYPES.length ? undefined : [...selectedTypes],
  });

  const events = useMemo<TimelineEvent[]>(() => {
    const items = (timeline.data?.pages ?? []).flatMap((page) => page.items ?? []) as TimelineEvent[];
    return [...items].sort((a, b) => {
      const difference = new Date(b.date).getTime() - new Date(a.date).getTime();
      if (difference !== 0) return sortOrder === "newest" ? difference : -difference;
      return sortOrder === "newest" ? b.id.localeCompare(a.id) : a.id.localeCompare(b.id);
    });
  }, [timeline.data, sortOrder]);

  const toggleType = (type: EventType) => {
    setSelectedTypes((current) => {
      const next = new Set(current);
      if (next.has(type)) next.delete(type);
      else next.add(type);
      return next;
    });
  };

  const resetFilters = () => {
    setDateFrom("");
    setDateTo("");
    setSelectedTypes(new Set(ALL_EVENT_TYPES));
  };

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-card px-4 py-3">
        <div className="flex items-center gap-2">
          <Clock className="h-4 w-4 text-muted-foreground" />
          <span className="text-sm font-semibold">Patient Timeline</span>
          <Badge className="border-0 bg-muted text-xs text-muted-foreground">{events.length}{timeline.hasNextPage ? "+" : ""} events</Badge>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <button type="button" onClick={() => setSortOrder((current) => current === "newest" ? "oldest" : "newest")} className="rounded-full border border-border bg-muted/60 px-2.5 py-1 text-xs" data-ocid="patient_timeline.sort_toggle">
            {sortOrder === "newest" ? "Newest First" : "Oldest First"}
          </button>
          <Button size="sm" variant="outline" className="gap-1.5 text-xs" onClick={() => setShowFilters((current) => !current)} data-ocid="patient_timeline.filter.toggle">
            <Filter className="h-3 w-3" /> Filters
          </Button>
        </div>
      </div>

      {showFilters && (
        <div className="space-y-4 rounded-xl border border-border bg-card p-4">
          <div className="grid grid-cols-2 gap-3">
            <div><Label className="text-xs">From Date</Label><input type="date" value={dateFrom} onChange={(event) => setDateFrom(event.target.value)} className="mt-1 w-full rounded-lg border border-input bg-background px-3 py-1.5 text-sm" /></div>
            <div><Label className="text-xs">To Date</Label><input type="date" value={dateTo} onChange={(event) => setDateTo(event.target.value)} className="mt-1 w-full rounded-lg border border-input bg-background px-3 py-1.5 text-sm" /></div>
          </div>
          <div>
            <p className="mb-2 text-xs font-semibold text-muted-foreground">Event Types</p>
            <div className="flex flex-wrap gap-2">
              {ALL_EVENT_TYPES.map((type) => (
                <div key={type} className="flex items-center gap-1.5">
                  <Checkbox id={`timeline-filter-${type}`} checked={selectedTypes.has(type)} onCheckedChange={() => toggleType(type)} />
                  <Label htmlFor={`timeline-filter-${type}`} className={`cursor-pointer text-xs font-medium ${EVENT_CONFIG[type].color}`}>{EVENT_CONFIG[type].label}</Label>
                </div>
              ))}
            </div>
          </div>
          <div className="flex justify-end"><Button size="sm" variant="ghost" onClick={resetFilters} className="gap-1.5 text-xs"><X className="h-3 w-3" /> Reset Filters</Button></div>
        </div>
      )}

      {timeline.isLoading ? (
        <div className="rounded-xl border border-border bg-card py-12 text-center text-sm text-muted-foreground">Loading central timeline...</div>
      ) : timeline.isError ? (
        <div className="rounded-xl border border-border bg-card py-12 text-center">
          <p className="text-sm text-destructive">Unable to load patient timeline.</p>
          <Button size="sm" variant="outline" className="mt-3" onClick={() => timeline.refetch()}>Retry</Button>
        </div>
      ) : events.length === 0 ? (
        <div className="rounded-xl border border-border bg-card py-12 text-center">
          <Clock className="mx-auto mb-2 h-10 w-10 text-muted-foreground/30" />
          <p className="text-sm font-medium text-muted-foreground">No events found</p>
          <Button size="sm" variant="outline" onClick={resetFilters} className="mt-3 text-xs">Clear Filters</Button>
        </div>
      ) : (
        <div>
          {events.map((event, index) => <TimelineItem key={event.id} event={event} isLast={index === events.length - 1 && !timeline.hasNextPage} />)}
          {timeline.hasNextPage && <div className="flex justify-center pb-3"><Button variant="outline" onClick={() => timeline.fetchNextPage()} disabled={timeline.isFetchingNextPage}>{timeline.isFetchingNextPage ? "Loading..." : "Load more"}</Button></div>}
        </div>
      )}
    </div>
  );
}
