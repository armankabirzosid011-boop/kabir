import { j as jsxRuntimeExports, au as Earth, P as Card, Q as CardHeader, ai as CardTitle, V as CardContent } from "./index-7CN9JT29.js";
import { u as useSiteConfig, b as Images, M as MessageSquareQuote, a as AdminFrontPagePanel, A as AdminVideoLibrary, G as GallerySection, T as TestimonialsSection } from "./TestimonialsSection-CNOQZS2j.js";
import { V as Video } from "./video-CbFro0-k.js";
import "./textarea-CWB_uB4-.js";
import "./pencil-BLDC8hxH.js";
import "./rotate-ccw-B9XuEztY.js";
import "./circle-plus-BpPlxO6P.js";
import "./alert-CJN951VE.js";
import "./learningVideos-DRIVibKS.js";
import "./refresh-cw-DvxQTCr-.js";
import "./plus-BZIS0PG-.js";
import "./trash-2-CwXvXLGe.js";
import "./chevron-left-BQxxKq8E.js";
import "./chevron-right-jYA0VPZ-.js";
import "./useQuery-D1688rdd.js";
function ContentAdminDashboard() {
  const {
    config,
    updateHero,
    updateAbout,
    updateFooter,
    updateEmergencyContacts,
    updateFAQs,
    resetSection,
    saveStatus,
    isLoading,
    isError
  } = useSiteConfig();
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "mx-auto max-w-7xl space-y-6 p-4 sm:p-6", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("header", { className: "space-y-2", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm font-medium text-primary", children: "Content Admin" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-bold tracking-tight sm:text-3xl", children: "Website Content Management" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "max-w-3xl text-sm text-muted-foreground", children: "Manage approved public website content. Clinical records, staff management, billing, and system settings are not available in this workspace." })
    ] }),
    isLoading && /* @__PURE__ */ jsxRuntimeExports.jsx("output", { "aria-live": "polite", className: "text-sm text-muted-foreground", children: "Loading website content…" }),
    isError && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { role: "alert", className: "text-sm text-destructive", children: "Could not load website content. Existing saved content has not been changed." }),
    /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "grid gap-4 sm:grid-cols-2 xl:grid-cols-4", children: [
      { title: "Homepage sections", icon: Earth },
      { title: "Educational videos", icon: Video },
      { title: "Website gallery", icon: Images },
      { title: "Testimonials", icon: MessageSquareQuote }
    ].map(({ title, icon: Icon }) => /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs(CardHeader, { className: "flex-row items-center gap-3 space-y-0 pb-2", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Icon, { className: "size-5 text-primary", "aria-hidden": "true" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(CardTitle, { className: "text-sm", children: title })
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(CardContent, { className: "text-xs text-muted-foreground", children: "Edit public-facing website content using the existing content tools." })
    ] }, title)) }),
    /* @__PURE__ */ jsxRuntimeExports.jsx("section", { "aria-label": "Homepage sections", children: /* @__PURE__ */ jsxRuntimeExports.jsx(
      AdminFrontPagePanel,
      {
        config,
        updateHero,
        updateAbout,
        updateFooter,
        updateEmergencyContacts,
        updateFAQs,
        resetSection,
        saveStatus,
        allowPasswordChange: false
      }
    ) }),
    /* @__PURE__ */ jsxRuntimeExports.jsx("section", { "aria-label": "Educational videos", children: /* @__PURE__ */ jsxRuntimeExports.jsx(AdminVideoLibrary, {}) }),
    /* @__PURE__ */ jsxRuntimeExports.jsx("section", { id: "gallery", "aria-label": "Website gallery", children: /* @__PURE__ */ jsxRuntimeExports.jsx(GallerySection, { isAdmin: true }) }),
    /* @__PURE__ */ jsxRuntimeExports.jsx("section", { id: "testimonials", "aria-label": "Website testimonials", children: /* @__PURE__ */ jsxRuntimeExports.jsx(TestimonialsSection, { isAdmin: true }) })
  ] });
}
export {
  ContentAdminDashboard as default
};
