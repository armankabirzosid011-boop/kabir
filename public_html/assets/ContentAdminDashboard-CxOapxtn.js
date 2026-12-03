import { h as createLucideIcon, j as jsxRuntimeExports, au as Earth, P as Card, Q as CardHeader, ai as CardTitle, V as CardContent } from "./index-Bv0cLXRi.js";
import { u as useSiteConfig, M as MessageSquareQuote, a as AdminFrontPagePanel, A as AdminVideoLibrary, G as GallerySection, T as TestimonialsSection } from "./TestimonialsSection-CxRTAkgz.js";
import { V as Video } from "./video-DVoJX1Wi.js";
import "./textarea-4IVK6_xF.js";
import "./pencil-CTkTehOX.js";
import "./rotate-ccw-D4P6-NUR.js";
import "./circle-plus-DejhKPxU.js";
import "./alert-CY9exKRX.js";
import "./learningVideos-BEIKm4AV.js";
import "./refresh-cw-Yp0Xcfq_.js";
import "./plus-BZaCxwtF.js";
import "./trash-2-ebpGDJ5X.js";
import "./useQuery-DC0tWxfd.js";
/**
 * @license lucide-react v0.511.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const __iconNode = [
  ["path", { d: "M18 22H4a2 2 0 0 1-2-2V6", key: "pblm9e" }],
  ["path", { d: "m22 13-1.296-1.296a2.41 2.41 0 0 0-3.408 0L11 18", key: "nf6bnh" }],
  ["circle", { cx: "12", cy: "8", r: "2", key: "1822b1" }],
  ["rect", { width: "16", height: "16", x: "6", y: "2", rx: "2", key: "12espp" }]
];
const Images = createLucideIcon("images", __iconNode);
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
