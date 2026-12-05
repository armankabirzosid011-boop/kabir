import { r as reactExports, j as jsxRuntimeExports, P as Card, Q as CardHeader, am as CardTitle, V as CardContent, L as Label, I as Input, S as Select, c as SelectTrigger, d as SelectValue, e as SelectContent, f as SelectItem, av as Switch, B as Button, u as ue } from "./index-8VeIy0yP.js";
import { T as Textarea } from "./textarea-D4PQGbAp.js";
import { a as announcementService } from "./announcements-BeSFsnc4.js";
const empty = {
  title_en: "",
  title_bn: "",
  message_en: "",
  message_bn: "",
  announcement_type: "general",
  display_style: "bar",
  priority: 0,
  display_order: 0,
  is_enabled: true,
  is_published: false,
  start_at: null,
  expires_at: null,
  dismissal_mode: "every_visit",
  dismissal_duration: 24,
  button_text_en: "",
  button_text_bn: "",
  button_url: "",
  image_path: null
};
function AnnouncementManagementPage() {
  var _a, _b, _c, _d;
  const [records, setRecords] = reactExports.useState([]);
  const [form, setForm] = reactExports.useState(empty);
  const [previewLanguage, setPreviewLanguage] = reactExports.useState("en");
  const [saving, setSaving] = reactExports.useState(false);
  const load = async () => {
    try {
      const data = await announcementService.listAdmin();
      setRecords(data.announcements);
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not load announcements.");
    }
  };
  reactExports.useEffect(() => {
    void load();
  }, []);
  const edit = (record) => {
    setForm({ ...record });
    window.scrollTo({ top: 0, behavior: "smooth" });
  };
  const save = async () => {
    setSaving(true);
    try {
      await announcementService.save(form);
      ue.success("Announcement saved.");
      setForm(empty);
      await load();
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not save announcement.");
    } finally {
      setSaving(false);
    }
  };
  const remove = async (id) => {
    if (!window.confirm("Delete this announcement?")) return;
    await announcementService.remove(id);
    ue.success("Announcement deleted.");
    await load();
  };
  const upload = async (file) => {
    if (!file) return;
    try {
      const result = await announcementService.uploadImage(file);
      setForm((current) => ({ ...current, image_path: result.path }));
      ue.success("Image uploaded.");
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not upload image.");
    }
  };
  const reorder = async (record, display_order) => {
    await announcementService.save({ ...record, display_order });
    await load();
  };
  const title = previewLanguage === "bn" ? ((_a = form.title_bn) == null ? void 0 : _a.trim()) || form.title_en : ((_b = form.title_en) == null ? void 0 : _b.trim()) || form.title_bn;
  const message = previewLanguage === "bn" ? ((_c = form.message_bn) == null ? void 0 : _c.trim()) || form.message_en : ((_d = form.message_en) == null ? void 0 : _d.trim()) || form.message_bn;
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "mx-auto max-w-7xl space-y-6 p-4 sm:p-6", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("header", { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm font-medium text-primary", children: "Homepage" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-bold", children: "Announcement Management" })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(CardHeader, { children: /* @__PURE__ */ jsxRuntimeExports.jsx(CardTitle, { children: form.id ? "Edit announcement" : "Create announcement" }) }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs(CardContent, { className: "space-y-4", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid gap-4 sm:grid-cols-2", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Title (English)" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: form.title_en || "", onChange: (e) => setForm({ ...form, title_en: e.target.value }) })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Title (Bangla)" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: form.title_bn || "", onChange: (e) => setForm({ ...form, title_bn: e.target.value }) })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Message (English)" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Textarea, { rows: 4, value: form.message_en || "", onChange: (e) => setForm({ ...form, message_en: e.target.value }) })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Message (Bangla)" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Textarea, { rows: 4, value: form.message_bn || "", onChange: (e) => setForm({ ...form, message_bn: e.target.value }) })
            ] })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid gap-4 sm:grid-cols-2 lg:grid-cols-3", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Type" }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs(Select, { value: form.announcement_type, onValueChange: (value) => setForm({ ...form, announcement_type: value }), children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(SelectTrigger, { children: /* @__PURE__ */ jsxRuntimeExports.jsx(SelectValue, {}) }),
                /* @__PURE__ */ jsxRuntimeExports.jsx(SelectContent, { children: ["general", "important", "emergency", "holiday", "appointment", "event", "medical", "custom"].map((v) => /* @__PURE__ */ jsxRuntimeExports.jsx(SelectItem, { value: v, children: v }, v)) })
              ] })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Display style" }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs(Select, { value: form.display_style, onValueChange: (value) => setForm({ ...form, display_style: value }), children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(SelectTrigger, { children: /* @__PURE__ */ jsxRuntimeExports.jsx(SelectValue, {}) }),
                /* @__PURE__ */ jsxRuntimeExports.jsxs(SelectContent, { children: [
                  /* @__PURE__ */ jsxRuntimeExports.jsx(SelectItem, { value: "popup", children: "Popup" }),
                  /* @__PURE__ */ jsxRuntimeExports.jsx(SelectItem, { value: "bar", children: "Top bar" }),
                  /* @__PURE__ */ jsxRuntimeExports.jsx(SelectItem, { value: "both", children: "Both" })
                ] })
              ] })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Dismissal" }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs(Select, { value: form.dismissal_mode, onValueChange: (value) => setForm({ ...form, dismissal_mode: value }), children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(SelectTrigger, { children: /* @__PURE__ */ jsxRuntimeExports.jsx(SelectValue, {}) }),
                /* @__PURE__ */ jsxRuntimeExports.jsxs(SelectContent, { children: [
                  /* @__PURE__ */ jsxRuntimeExports.jsx(SelectItem, { value: "every_visit", children: "Every visit" }),
                  /* @__PURE__ */ jsxRuntimeExports.jsx(SelectItem, { value: "session", children: "Once per session" }),
                  /* @__PURE__ */ jsxRuntimeExports.jsx(SelectItem, { value: "until_dismissed", children: "Until dismissed" }),
                  /* @__PURE__ */ jsxRuntimeExports.jsx(SelectItem, { value: "after_duration", children: "After duration" })
                ] })
              ] })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Priority" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { type: "number", value: form.priority || 0, onChange: (e) => setForm({ ...form, priority: Number(e.target.value) }) })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Display order" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { type: "number", value: form.display_order || 0, onChange: (e) => setForm({ ...form, display_order: Number(e.target.value) }) })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Dismissal hours" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { type: "number", value: form.dismissal_duration || 24, onChange: (e) => setForm({ ...form, dismissal_duration: Number(e.target.value) }) })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Start date/time" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { type: "datetime-local", value: (form.start_at || "").slice(0, 16), onChange: (e) => setForm({ ...form, start_at: e.target.value ? e.target.value.replace("T", " ") + ":00" : null }) })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Expiry date/time" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { type: "datetime-local", value: (form.expires_at || "").slice(0, 16), onChange: (e) => setForm({ ...form, expires_at: e.target.value ? e.target.value.replace("T", " ") + ":00" : null }) })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Image" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { type: "file", accept: "image/jpeg,image/png,image/webp", onChange: (e) => {
                var _a2;
                return void upload((_a2 = e.target.files) == null ? void 0 : _a2[0]);
              } })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Button text (English)" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: form.button_text_en || "", onChange: (e) => setForm({ ...form, button_text_en: e.target.value }) })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Button text (Bangla)" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: form.button_text_bn || "", onChange: (e) => setForm({ ...form, button_text_bn: e.target.value }) })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Button URL" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: form.button_url || "", onChange: (e) => setForm({ ...form, button_url: e.target.value }) })
            ] })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex flex-wrap gap-6", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("label", { className: "flex items-center gap-2 text-sm", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Switch, { checked: Boolean(form.is_enabled), onCheckedChange: (checked) => setForm({ ...form, is_enabled: checked }) }),
              " Enabled"
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("label", { className: "flex items-center gap-2 text-sm", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Switch, { checked: Boolean(form.is_published), onCheckedChange: (checked) => setForm({ ...form, is_published: checked }) }),
              " Published"
            ] })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-2", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { onClick: save, disabled: saving, children: saving ? "Saving…" : "Save announcement" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { variant: "outline", onClick: () => setForm(empty), children: "Clear" })
          ] })
        ] })
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs(CardHeader, { className: "flex-row items-center justify-between space-y-0", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(CardTitle, { children: "Preview" }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-1", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: previewLanguage === "en" ? "default" : "outline", onClick: () => setPreviewLanguage("en"), children: "EN" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: previewLanguage === "bn" ? "default" : "outline", onClick: () => setPreviewLanguage("bn"), children: "বাংলা" })
          ] })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs(CardContent, { children: [
          form.display_style !== "popup" && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "mb-3 rounded bg-amber-600 p-3 text-xs text-white", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx("strong", { children: title || "Announcement title" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "mt-1 whitespace-pre-wrap", children: message || "Announcement message" })
          ] }),
          form.display_style !== "bar" && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "rounded-2xl border p-4", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx("h3", { className: "font-bold", children: title || "Announcement title" }),
            form.image_path && /* @__PURE__ */ jsxRuntimeExports.jsx("img", { src: form.image_path, alt: "", className: "my-3 max-h-32 w-full object-cover" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "mt-2 whitespace-pre-wrap text-xs text-muted-foreground", children: message || "Announcement message" })
          ] })
        ] })
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(CardHeader, { children: /* @__PURE__ */ jsxRuntimeExports.jsx(CardTitle, { children: "Announcements" }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(CardContent, { className: "space-y-2", children: [
        records.map((record) => /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex flex-wrap items-center gap-3 rounded-lg border p-3", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: "outline", onClick: () => void reorder(record, record.display_order - 1), children: "↑" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: "outline", onClick: () => void reorder(record, record.display_order + 1), children: "↓" }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "min-w-48 flex-1", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "font-medium", children: record.title_en }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-xs text-muted-foreground", children: [
              "Order ",
              record.display_order,
              " · ",
              record.display_style,
              " · ",
              record.announcement_type
            ] })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("label", { className: "flex items-center gap-2 text-xs", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(Switch, { checked: Boolean(record.is_enabled), onCheckedChange: async (checked) => {
              await announcementService.toggle(record.id, checked);
              await load();
            } }),
            " Enabled"
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("label", { className: "flex items-center gap-2 text-xs", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(Switch, { checked: Boolean(record.is_published), onCheckedChange: async (checked) => {
              await announcementService.publish(record.id, checked);
              await load();
            } }),
            " Published"
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: "outline", onClick: () => edit(record), children: "Edit" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: "destructive", onClick: () => void remove(record.id), children: "Delete" })
        ] }, record.id)),
        records.length === 0 && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted-foreground", children: "No announcements created." })
      ] })
    ] })
  ] });
}
export {
  AnnouncementManagementPage as default
};
