import { r as reactExports, j as jsxRuntimeExports, P as Card, Q as CardHeader, ai as CardTitle, V as CardContent, L as Label, I as Input, B as Button, u as ue } from "./index-BvA0KxaQ.js";
import { d as doctorProfileService } from "./doctorProfiles-Dypf1m0-.js";
const emptyProfile = {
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
  display_order: 0
};
function DoctorProfileManagementPage() {
  const [profiles, setProfiles] = reactExports.useState([]);
  const [draft, setDraft] = reactExports.useState(emptyProfile);
  const [saving, setSaving] = reactExports.useState(false);
  const load = async () => {
    try {
      setProfiles((await doctorProfileService.adminList()).doctors);
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not load doctor profiles.");
    }
  };
  reactExports.useEffect(() => {
    void load();
  }, []);
  const save = async () => {
    var _a;
    if (!((_a = draft.name) == null ? void 0 : _a.trim())) {
      ue.error("Doctor name is required.");
      return;
    }
    setSaving(true);
    try {
      await doctorProfileService.save(draft);
      ue.success("Doctor profile saved.");
      setDraft(emptyProfile);
      await load();
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not save doctor profile.");
    } finally {
      setSaving(false);
    }
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "mx-auto max-w-7xl space-y-6 p-4 sm:p-6", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("header", { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-primary", children: "Administration" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-bold", children: "Doctor Profile Management" })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(CardHeader, { children: /* @__PURE__ */ jsxRuntimeExports.jsx(CardTitle, { children: "Add or edit doctor profile" }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(CardContent, { className: "grid gap-4 sm:grid-cols-2", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Full name" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: draft.name || "", onChange: (e) => setDraft({ ...draft, name: e.target.value }) })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "URL slug" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: draft.slug || "", onChange: (e) => setDraft({ ...draft, slug: e.target.value }), placeholder: "dr-name" })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Designation" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: draft.designation || "", onChange: (e) => setDraft({ ...draft, designation: e.target.value }) })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Specialty" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: draft.specialty || "", onChange: (e) => setDraft({ ...draft, specialty: e.target.value }) })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Qualifications" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: draft.short_qualifications || "", onChange: (e) => setDraft({ ...draft, short_qualifications: e.target.value }) })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Workplace" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: draft.workplace || "", onChange: (e) => setDraft({ ...draft, workplace: e.target.value }) })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Profile level" }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("select", { className: "h-10 w-full rounded-md border px-3", value: draft.presentation_level, onChange: (e) => setDraft({ ...draft, presentation_level: e.target.value }), children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx("option", { value: "basic", children: "Basic" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("option", { value: "complete", children: "Complete" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("option", { value: "featured", children: "Featured" })
          ] })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Display order" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { type: "number", value: draft.display_order || 0, onChange: (e) => setDraft({ ...draft, display_order: Number(e.target.value) }) })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("label", { className: "flex items-center gap-2 text-sm", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("input", { type: "checkbox", checked: Boolean(draft.homepage_visible), onChange: (e) => setDraft({ ...draft, homepage_visible: e.target.checked }) }),
          "Show on homepage"
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("label", { className: "flex items-center gap-2 text-sm", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("input", { type: "checkbox", checked: Boolean(draft.is_featured), onChange: (e) => setDraft({ ...draft, is_featured: e.target.checked }) }),
          "Featured"
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "sm:col-span-2", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Short introduction" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("textarea", { className: "min-h-24 w-full rounded-md border p-3", value: draft.short_bio || "", onChange: (e) => setDraft({ ...draft, short_bio: e.target.value }) })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "sm:col-span-2 flex justify-end", children: /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { disabled: saving, onClick: () => void save(), children: saving ? "Saving…" : "Save Draft" }) })
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(CardHeader, { children: /* @__PURE__ */ jsxRuntimeExports.jsx(CardTitle, { children: "Existing profiles" }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(CardContent, { className: "space-y-2", children: profiles.map((profile) => /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "font-semibold", children: profile.name }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-xs text-muted-foreground", children: [
            profile.specialty,
            " · ",
            profile.status,
            " · ",
            profile.presentation_level
          ] })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-2", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: "outline", onClick: () => setDraft(profile), children: "Edit" }),
          profile.status !== "published" ? /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", onClick: () => void doctorProfileService.status(Number(profile.id), "publish").then(load).catch((e) => ue.error(e instanceof Error ? e.message : "Publish failed")), children: "Publish" }) : /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: "outline", onClick: () => void doctorProfileService.status(Number(profile.id), "unpublish").then(load).catch((e) => ue.error(e instanceof Error ? e.message : "Unpublish failed")), children: "Unpublish" })
        ] })
      ] }, profile.id)) })
    ] })
  ] });
}
export {
  DoctorProfileManagementPage as default
};
