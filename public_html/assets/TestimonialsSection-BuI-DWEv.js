import { h as createLucideIcon, r as reactExports, j as jsxRuntimeExports, ar as Settings, as as Sheet, at as SheetContent, au as SheetHeader, av as SheetTitle, T as Tabs, k as TabsList, l as TabsTrigger, p as TabsContent, aw as Megaphone, B as Button, u as ue, L as Label, I as Input, X, ax as authService, an as post, al as get, P as Card, Q as CardHeader, ac as CardTitle, V as CardContent, g as Badge, ah as useQueryClient, ai as landingService, m as motion, ag as Upload, D as Dialog, t as DialogContent, v as DialogHeader, w as DialogTitle } from "./index-CySylULs.js";
import { T as Textarea } from "./textarea-Das5Ak_K.js";
import { P as Pencil } from "./pencil-B1Qohs5g.js";
import { R as RotateCcw } from "./rotate-ccw-CKKaKRQs.js";
import { C as CirclePlus } from "./circle-plus-D1ufd94K.js";
import { A as Alert, a as AlertDescription } from "./alert-rIAmVlPi.js";
import { V as Video } from "./video-BEIh2WoN.js";
import { R as RefreshCw } from "./refresh-cw-iyxEZ5Fm.js";
import { P as Plus } from "./plus-CKfeSn6j.js";
import { T as Trash2 } from "./trash-2-CTMphxe_.js";
import { u as useQuery } from "./useQuery-lYKg189q.js";
/**
 * @license lucide-react v0.511.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const __iconNode$4 = [
  ["circle", { cx: "12", cy: "12", r: "10", key: "1mglay" }],
  ["path", { d: "M8 12h8", key: "1wcyev" }]
];
const CircleMinus = createLucideIcon("circle-minus", __iconNode$4);
/**
 * @license lucide-react v0.511.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const __iconNode$3 = [
  ["rect", { width: "18", height: "18", x: "3", y: "3", rx: "2", ry: "2", key: "1m3agn" }],
  ["circle", { cx: "9", cy: "9", r: "2", key: "af1f0g" }],
  ["path", { d: "m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21", key: "1xmnt7" }]
];
const Image = createLucideIcon("image", __iconNode$3);
/**
 * @license lucide-react v0.511.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const __iconNode$2 = [
  ["path", { d: "M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z", key: "1lielz" }],
  ["path", { d: "M8 12a2 2 0 0 0 2-2V8H8", key: "1jfesj" }],
  ["path", { d: "M14 12a2 2 0 0 0 2-2V8h-2", key: "1dq9mh" }]
];
const MessageSquareQuote = createLucideIcon("message-square-quote", __iconNode$2);
/**
 * @license lucide-react v0.511.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const __iconNode$1 = [
  ["path", { d: "M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7", key: "1m0v6g" }],
  [
    "path",
    {
      d: "M18.375 2.625a1 1 0 0 1 3 3l-9.013 9.014a2 2 0 0 1-.853.505l-2.873.84a.5.5 0 0 1-.62-.62l.84-2.873a2 2 0 0 1 .506-.852z",
      key: "ohrbg2"
    }
  ]
];
const SquarePen = createLucideIcon("square-pen", __iconNode$1);
/**
 * @license lucide-react v0.511.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const __iconNode = [
  [
    "path",
    {
      d: "M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z",
      key: "r04s7s"
    }
  ]
];
const Star = createLucideIcon("star", __iconNode);
function HeroTab({
  config,
  updateHero,
  resetSection
}) {
  const h = config.heroSection;
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-4", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-xs text-muted-foreground", children: "Hero section text and CTAs" }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(
        Button,
        {
          size: "sm",
          variant: "ghost",
          className: "gap-1 text-xs",
          onClick: () => {
            resetSection("heroSection");
            ue.success("Hero reset to default.");
          },
          "data-ocid": "admin_panel.hero.reset_button",
          children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(RotateCcw, { className: "w-3 h-3" }),
            " Reset"
          ]
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Tagline (English)" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Textarea,
        {
          rows: 2,
          value: h.taglineEn,
          onChange: (e) => updateHero({ taglineEn: e.target.value }),
          "data-ocid": "admin_panel.hero.tagline_en.textarea"
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Tagline (Bangla)" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Textarea,
        {
          rows: 2,
          value: h.taglineBn,
          onChange: (e) => updateHero({ taglineBn: e.target.value }),
          style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" },
          "data-ocid": "admin_panel.hero.tagline_bn.textarea"
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Subheading (English)" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Input,
        {
          value: h.subheadingEn,
          onChange: (e) => updateHero({ subheadingEn: e.target.value }),
          "data-ocid": "admin_panel.hero.subheading_en.input"
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Subheading (Bangla)" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Input,
        {
          value: h.subheadingBn,
          onChange: (e) => updateHero({ subheadingBn: e.target.value }),
          style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" },
          "data-ocid": "admin_panel.hero.subheading_bn.input"
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Supporting line (English)" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Input,
        {
          value: h.heroTaglineEn ?? "",
          onChange: (e) => updateHero({ heroTaglineEn: e.target.value })
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Supporting line (Bangla)" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Input,
        {
          value: h.heroTaglineBn ?? "",
          onChange: (e) => updateHero({ heroTaglineBn: e.target.value }),
          style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" }
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Description (English)" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Textarea,
        {
          rows: 2,
          value: h.heroDescriptionEn ?? "",
          onChange: (e) => updateHero({ heroDescriptionEn: e.target.value })
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Description (Bangla)" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Textarea,
        {
          rows: 2,
          value: h.heroDescriptionBn ?? "",
          onChange: (e) => updateHero({ heroDescriptionBn: e.target.value }),
          style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" }
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid grid-cols-2 gap-3", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "CTA 1 Label" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: h.cta1Label,
            onChange: (e) => updateHero({ cta1Label: e.target.value }),
            "data-ocid": "admin_panel.hero.cta1.input"
          }
        )
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "CTA 2 Label" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: h.cta2Label,
            onChange: (e) => updateHero({ cta2Label: e.target.value }),
            "data-ocid": "admin_panel.hero.cta2.input"
          }
        )
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid grid-cols-2 gap-3", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "CTA 1 Label (Bangla)" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: h.cta1LabelBn,
            onChange: (e) => updateHero({ cta1LabelBn: e.target.value }),
            style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" }
          }
        )
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "CTA 2 Label (Bangla)" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: h.cta2LabelBn,
            onChange: (e) => updateHero({ cta2LabelBn: e.target.value }),
            style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" }
          }
        )
      ] })
    ] })
  ] });
}
function AboutTab({
  config,
  updateAbout,
  resetSection
}) {
  const a = config.aboutSection;
  const [newSpec, setNewSpec] = reactExports.useState("");
  const [newSpecBn, setNewSpecBn] = reactExports.useState("");
  const [newAffil, setNewAffil] = reactExports.useState("");
  const [newAffilBn, setNewAffilBn] = reactExports.useState("");
  const addSpecialty = () => {
    if (!newSpec.trim()) return;
    updateAbout({ specialties: [...a.specialties, newSpec.trim()] });
    setNewSpec("");
  };
  const removeSpecialty = (i) => {
    updateAbout({ specialties: a.specialties.filter((_, idx) => idx !== i) });
  };
  const addSpecialtyBn = () => {
    if (!newSpecBn.trim()) return;
    updateAbout({ specialtiesBn: [...a.specialtiesBn ?? [], newSpecBn.trim()] });
    setNewSpecBn("");
  };
  const removeSpecialtyBn = (i) => {
    updateAbout({ specialtiesBn: (a.specialtiesBn ?? []).filter((_, idx) => idx !== i) });
  };
  const addAffil = () => {
    if (!newAffil.trim()) return;
    updateAbout({ affiliations: [...a.affiliations, newAffil.trim()] });
    setNewAffil("");
  };
  const removeAffil = (i) => {
    updateAbout({ affiliations: a.affiliations.filter((_, idx) => idx !== i) });
  };
  const addAffilBn = () => {
    if (!newAffilBn.trim()) return;
    updateAbout({ affiliationsBn: [...a.affiliationsBn ?? [], newAffilBn.trim()] });
    setNewAffilBn("");
  };
  const removeAffilBn = (i) => {
    updateAbout({ affiliationsBn: (a.affiliationsBn ?? []).filter((_, idx) => idx !== i) });
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-4", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-xs text-muted-foreground", children: "About section content" }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center gap-2", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("label", { className: "flex items-center gap-1.5 text-xs cursor-pointer", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(
            "input",
            {
              type: "checkbox",
              checked: a.visible,
              onChange: (e) => updateAbout({ visible: e.target.checked }),
              className: "rounded",
              "data-ocid": "admin_panel.about.visible.checkbox"
            }
          ),
          "Show section"
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs(
          Button,
          {
            size: "sm",
            variant: "ghost",
            className: "gap-1 text-xs",
            onClick: () => {
              resetSection("aboutSection");
              ue.success("About section reset.");
            },
            "data-ocid": "admin_panel.about.reset_button",
            children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(RotateCcw, { className: "w-3 h-3" }),
              " Reset"
            ]
          }
        )
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid grid-cols-2 gap-3", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Clinic Name (EN)" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: a.clinicNameEn,
            onChange: (e) => updateAbout({ clinicNameEn: e.target.value }),
            "data-ocid": "admin_panel.about.clinic_name_en.input"
          }
        )
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Clinic Name (বাংলা)" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: a.clinicNameBn,
            onChange: (e) => updateAbout({ clinicNameBn: e.target.value }),
            style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" },
            "data-ocid": "admin_panel.about.clinic_name_bn.input"
          }
        )
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Description (English)" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Textarea,
        {
          rows: 2,
          value: a.descriptionEn,
          onChange: (e) => updateAbout({ descriptionEn: e.target.value }),
          "data-ocid": "admin_panel.about.desc_en.textarea"
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Description (Bangla)" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Textarea,
        {
          rows: 2,
          value: a.descriptionBn,
          onChange: (e) => updateAbout({ descriptionBn: e.target.value }),
          style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" },
          "data-ocid": "admin_panel.about.desc_bn.textarea"
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid grid-cols-3 gap-3", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Years Exp." }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            type: "number",
            min: 0,
            value: a.yearsExperience,
            onChange: (e) => updateAbout({ yearsExperience: Number(e.target.value) }),
            "data-ocid": "admin_panel.about.years.input"
          }
        )
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Patient Count" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: a.patientCount,
            onChange: (e) => updateAbout({ patientCount: e.target.value }),
            "data-ocid": "admin_panel.about.patients.input"
          }
        )
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Doctors" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            type: "number",
            min: 1,
            value: a.doctorCount,
            onChange: (e) => updateAbout({ doctorCount: Number(e.target.value) }),
            "data-ocid": "admin_panel.about.doctors.input"
          }
        )
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-2", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Specialties" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex flex-wrap gap-1.5", children: a.specialties.map((s, i) => /* @__PURE__ */ jsxRuntimeExports.jsxs(
        "span",
        {
          className: "inline-flex items-center gap-1 bg-primary/10 text-primary text-xs px-2.5 py-1 rounded-full",
          children: [
            s,
            /* @__PURE__ */ jsxRuntimeExports.jsx(
              "button",
              {
                type: "button",
                onClick: () => removeSpecialty(i),
                "aria-label": "Remove",
                className: "hover:text-destructive",
                children: /* @__PURE__ */ jsxRuntimeExports.jsx(X, { className: "w-3 h-3" })
              }
            )
          ]
        },
        s
      )) }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-2", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: newSpec,
            onChange: (e) => setNewSpec(e.target.value),
            placeholder: "Add specialty...",
            className: "h-8 text-xs",
            onKeyDown: (e) => e.key === "Enter" && addSpecialty(),
            "data-ocid": "admin_panel.about.specialty.input"
          }
        ),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Button,
          {
            type: "button",
            size: "sm",
            variant: "outline",
            onClick: addSpecialty,
            "data-ocid": "admin_panel.about.specialty.add_button",
            children: /* @__PURE__ */ jsxRuntimeExports.jsx(CirclePlus, { className: "w-4 h-4" })
          }
        )
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-2", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Specialties (Bangla)" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex flex-wrap gap-1.5", children: (a.specialtiesBn ?? []).map((specialty, index) => /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "inline-flex items-center gap-1 bg-primary/10 text-primary text-xs px-2.5 py-1 rounded-full", lang: "bn", children: [
        specialty,
        /* @__PURE__ */ jsxRuntimeExports.jsx("button", { type: "button", onClick: () => removeSpecialtyBn(index), "aria-label": "Remove", className: "hover:text-destructive", children: /* @__PURE__ */ jsxRuntimeExports.jsx(X, { className: "w-3 h-3" }) })
      ] }, `${specialty}-${index}`)) }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-2", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: newSpecBn,
            onChange: (e) => setNewSpecBn(e.target.value),
            placeholder: "বিশেষত্ব যোগ করুন",
            className: "h-8 text-xs",
            style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" },
            onKeyDown: (e) => e.key === "Enter" && addSpecialtyBn()
          }
        ),
        /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { type: "button", size: "sm", variant: "outline", onClick: addSpecialtyBn, children: /* @__PURE__ */ jsxRuntimeExports.jsx(CirclePlus, { className: "w-4 h-4" }) })
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-2", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Affiliations" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex flex-wrap gap-1.5", children: a.affiliations.map((af, i) => /* @__PURE__ */ jsxRuntimeExports.jsxs(
        "span",
        {
          className: "inline-flex items-center gap-1 bg-blue-50 text-blue-700 text-xs px-2.5 py-1 rounded-full border border-blue-100",
          children: [
            "🏥 ",
            af,
            /* @__PURE__ */ jsxRuntimeExports.jsx(
              "button",
              {
                type: "button",
                onClick: () => removeAffil(i),
                "aria-label": "Remove",
                className: "hover:text-destructive",
                children: /* @__PURE__ */ jsxRuntimeExports.jsx(X, { className: "w-3 h-3" })
              }
            )
          ]
        },
        af
      )) }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-2", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: newAffil,
            onChange: (e) => setNewAffil(e.target.value),
            placeholder: "Add affiliation...",
            className: "h-8 text-xs",
            onKeyDown: (e) => e.key === "Enter" && addAffil(),
            "data-ocid": "admin_panel.about.affil.input"
          }
        ),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Button,
          {
            type: "button",
            size: "sm",
            variant: "outline",
            onClick: addAffil,
            "data-ocid": "admin_panel.about.affil.add_button",
            children: /* @__PURE__ */ jsxRuntimeExports.jsx(CirclePlus, { className: "w-4 h-4" })
          }
        )
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-2", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Affiliations (Bangla)" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex flex-wrap gap-1.5", children: (a.affiliationsBn ?? []).map((affiliation, index) => /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "inline-flex items-center gap-1 bg-blue-50 text-blue-700 text-xs px-2.5 py-1 rounded-full border border-blue-100", lang: "bn", children: [
        affiliation,
        /* @__PURE__ */ jsxRuntimeExports.jsx("button", { type: "button", onClick: () => removeAffilBn(index), "aria-label": "Remove", className: "hover:text-destructive", children: /* @__PURE__ */ jsxRuntimeExports.jsx(X, { className: "w-3 h-3" }) })
      ] }, `${affiliation}-${index}`)) }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-2", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: newAffilBn,
            onChange: (e) => setNewAffilBn(e.target.value),
            placeholder: "প্রতিষ্ঠানের নাম যোগ করুন",
            className: "h-8 text-xs",
            style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" },
            onKeyDown: (e) => e.key === "Enter" && addAffilBn()
          }
        ),
        /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { type: "button", size: "sm", variant: "outline", onClick: addAffilBn, children: /* @__PURE__ */ jsxRuntimeExports.jsx(CirclePlus, { className: "w-4 h-4" }) })
      ] })
    ] })
  ] });
}
function EmergencyTab({
  config,
  updateEmergencyContacts,
  resetSection
}) {
  const contacts = config.emergencyContacts;
  const update = (idx, field, val) => {
    const updated = contacts.map(
      (c, i) => i === idx ? { ...c, [field]: val } : c
    );
    updateEmergencyContacts(updated);
  };
  const addContact = () => {
    updateEmergencyContacts([
      ...contacts,
      { doctorName: "", doctorNameBn: "", whatsappNumber: "", prefilledMessage: "", prefilledMessageBn: "" }
    ]);
  };
  const removeContact = (idx) => {
    updateEmergencyContacts(contacts.filter((_, i) => i !== idx));
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-4", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-xs text-muted-foreground", children: "Emergency WhatsApp contacts" }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-2", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs(
          Button,
          {
            size: "sm",
            variant: "outline",
            className: "gap-1 text-xs",
            onClick: addContact,
            "data-ocid": "admin_panel.emergency.add_button",
            children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(CirclePlus, { className: "w-3.5 h-3.5" }),
              " Add"
            ]
          }
        ),
        /* @__PURE__ */ jsxRuntimeExports.jsxs(
          Button,
          {
            size: "sm",
            variant: "ghost",
            className: "gap-1 text-xs",
            onClick: () => {
              resetSection("emergencyContacts");
              ue.success("Emergency contacts reset.");
            },
            "data-ocid": "admin_panel.emergency.reset_button",
            children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(RotateCcw, { className: "w-3 h-3" }),
              " Reset"
            ]
          }
        )
      ] })
    ] }),
    contacts.map((c, idx) => /* @__PURE__ */ jsxRuntimeExports.jsxs(
      "div",
      {
        className: "border border-border rounded-xl p-3 space-y-2 relative",
        "data-ocid": `admin_panel.emergency.item.${idx + 1}`,
        children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(
            "button",
            {
              type: "button",
              onClick: () => removeContact(idx),
              className: "absolute top-2 right-2 p-1 rounded hover:bg-destructive/10",
              "aria-label": "Remove contact",
              "data-ocid": `admin_panel.emergency.delete_button.${idx + 1}`,
              children: /* @__PURE__ */ jsxRuntimeExports.jsx(CircleMinus, { className: "w-4 h-4 text-destructive" })
            }
          ),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Doctor Name" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(
              Input,
              {
                value: c.doctorName,
                onChange: (e) => update(idx, "doctorName", e.target.value),
                placeholder: "Dr. Name",
                className: "h-8 text-xs",
                "data-ocid": `admin_panel.emergency.name.input.${idx + 1}`
              }
            )
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Doctor Name (Bangla)" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(
              Input,
              {
                value: c.doctorNameBn ?? "",
                onChange: (e) => update(idx, "doctorNameBn", e.target.value),
                lang: "bn",
                style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" },
                className: "h-8 text-xs"
              }
            )
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "WhatsApp Number (international, no +)" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(
              Input,
              {
                value: c.whatsappNumber,
                onChange: (e) => update(idx, "whatsappNumber", e.target.value),
                placeholder: "8801XXXXXXXXX",
                className: "h-8 text-xs",
                "data-ocid": `admin_panel.emergency.number.input.${idx + 1}`
              }
            )
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Pre-filled Message" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(
              Input,
              {
                value: c.prefilledMessage,
                onChange: (e) => update(idx, "prefilledMessage", e.target.value),
                placeholder: "Hello Doctor...",
                className: "h-8 text-xs",
                "data-ocid": `admin_panel.emergency.msg.input.${idx + 1}`
              }
            )
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Pre-filled Message (Bangla)" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(
              Input,
              {
                value: c.prefilledMessageBn ?? "",
                onChange: (e) => update(idx, "prefilledMessageBn", e.target.value),
                lang: "bn",
                style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" },
                className: "h-8 text-xs"
              }
            )
          ] })
        ]
      },
      idx
    ))
  ] });
}
function FooterTab({
  config,
  updateFooter,
  resetSection
}) {
  const f = config.footerSection;
  const [newLink, setNewLink] = reactExports.useState({
    label: "",
    url: "",
    icon: "🔗"
  });
  const addLink = () => {
    if (!newLink.label.trim() || !newLink.url.trim()) return;
    updateFooter({ socialLinks: [...f.socialLinks, { ...newLink }] });
    setNewLink({ label: "", url: "", icon: "🔗" });
  };
  const removeLink = (i) => {
    updateFooter({ socialLinks: f.socialLinks.filter((_, idx) => idx !== i) });
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-4", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-xs text-muted-foreground", children: "Footer text and links" }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(
        Button,
        {
          size: "sm",
          variant: "ghost",
          className: "gap-1 text-xs",
          onClick: () => {
            resetSection("footerSection");
            ue.success("Footer reset.");
          },
          "data-ocid": "admin_panel.footer.reset_button",
          children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(RotateCcw, { className: "w-3 h-3" }),
            " Reset"
          ]
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid grid-cols-2 gap-3", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Address (English)" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: f.addressEn,
            onChange: (e) => updateFooter({ addressEn: e.target.value }),
            "data-ocid": "admin_panel.footer.address_en.input"
          }
        )
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Address (Bangla)" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: f.addressBn,
            onChange: (e) => updateFooter({ addressBn: e.target.value }),
            style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" },
            "data-ocid": "admin_panel.footer.address_bn.input"
          }
        )
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid grid-cols-2 gap-3", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Phone" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: f.phone,
            onChange: (e) => updateFooter({ phone: e.target.value }),
            "data-ocid": "admin_panel.footer.phone.input"
          }
        )
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Email" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            type: "email",
            value: f.email,
            onChange: (e) => updateFooter({ email: e.target.value }),
            "data-ocid": "admin_panel.footer.email.input"
          }
        )
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Opening Hours" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Input,
        {
          value: f.openingHours,
          onChange: (e) => updateFooter({ openingHours: e.target.value }),
          placeholder: "e.g. Sat–Thu: 9 AM – 8 PM",
          "data-ocid": "admin_panel.footer.hours.input"
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Opening Hours (Bangla)" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Input,
        {
          value: f.openingHoursBn ?? "",
          onChange: (e) => updateFooter({ openingHoursBn: e.target.value }),
          style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" }
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Copyright Text (Bangla)" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Input,
        {
          value: f.copyrightTextBn ?? "",
          onChange: (e) => updateFooter({ copyrightTextBn: e.target.value }),
          style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" }
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Copyright Text" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Input,
        {
          value: f.copyrightText,
          onChange: (e) => updateFooter({ copyrightText: e.target.value }),
          "data-ocid": "admin_panel.footer.copyright.input"
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-2", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Social / Quick Links" }),
      f.socialLinks.map((link, i) => (
        // biome-ignore lint/suspicious/noArrayIndexKey: social links list in admin panel
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center gap-2 text-xs", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-base", children: link.icon }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "flex-1 truncate font-medium", children: link.label }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-muted-foreground truncate max-w-[120px]", children: link.url }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(
            "button",
            {
              type: "button",
              onClick: () => removeLink(i),
              "aria-label": "Remove",
              className: "text-destructive hover:bg-destructive/10 p-1 rounded",
              "data-ocid": `admin_panel.footer.social.delete.${i + 1}`,
              children: /* @__PURE__ */ jsxRuntimeExports.jsx(X, { className: "w-3 h-3" })
            }
          )
        ] }, i)
      )),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid grid-cols-3 gap-2 mt-2", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: newLink.icon,
            onChange: (e) => setNewLink((l) => ({ ...l, icon: e.target.value })),
            placeholder: "🔗",
            className: "h-8 text-xs"
          }
        ),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: newLink.label,
            onChange: (e) => setNewLink((l) => ({ ...l, label: e.target.value })),
            placeholder: "Label",
            className: "h-8 text-xs",
            "data-ocid": "admin_panel.footer.social_label.input"
          }
        ),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Input,
          {
            value: newLink.url,
            onChange: (e) => setNewLink((l) => ({ ...l, url: e.target.value })),
            placeholder: "https://...",
            className: "h-8 text-xs",
            "data-ocid": "admin_panel.footer.social_url.input"
          }
        )
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(
        Button,
        {
          size: "sm",
          variant: "outline",
          className: "w-full gap-1 text-xs",
          onClick: addLink,
          "data-ocid": "admin_panel.footer.social.add_button",
          children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(CirclePlus, { className: "w-3.5 h-3.5" }),
            " Add Link"
          ]
        }
      )
    ] })
  ] });
}
function FAQsTab({ config, updateFAQs }) {
  const [headingEditing, setHeadingEditing] = reactExports.useState(false);
  const [headingDraft, setHeadingDraft] = reactExports.useState(config.faqsSection.heading);
  const [headingBnDraft, setHeadingBnDraft] = reactExports.useState(config.faqsSection.headingBn ?? "");
  const [editingId, setEditingId] = reactExports.useState(null);
  const [questionDraft, setQuestionDraft] = reactExports.useState("");
  const [questionBnDraft, setQuestionBnDraft] = reactExports.useState("");
  const [answerDraft, setAnswerDraft] = reactExports.useState("");
  const [answerBnDraft, setAnswerBnDraft] = reactExports.useState("");
  const [newQuestion, setNewQuestion] = reactExports.useState("");
  const [newQuestionBn, setNewQuestionBn] = reactExports.useState("");
  const [newAnswer, setNewAnswer] = reactExports.useState("");
  const [newAnswerBn, setNewAnswerBn] = reactExports.useState("");
  const [saving, setSaving] = reactExports.useState(false);
  const saveFAQs = async (faqs) => {
    setSaving(true);
    try {
      await updateFAQs({ faqs });
      ue.success("FAQs saved.");
      return true;
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not save FAQs.");
      return false;
    } finally {
      setSaving(false);
    }
  };
  const saveHeading = async () => {
    setSaving(true);
    try {
      await updateFAQs({ heading: headingDraft.trim(), headingBn: headingBnDraft.trim() });
      setHeadingEditing(false);
      ue.success("FAQ heading saved.");
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not save heading.");
    } finally {
      setSaving(false);
    }
  };
  const addFAQ = async () => {
    if (!newQuestion.trim() || !newAnswer.trim()) return;
    const saved = await saveFAQs([
      ...config.faqsSection.faqs,
      {
        id: Date.now().toString(36),
        question: newQuestion.trim(),
        questionBn: newQuestionBn.trim(),
        answer: newAnswer.trim(),
        answerBn: newAnswerBn.trim()
      }
    ]);
    if (saved) {
      setNewQuestion("");
      setNewQuestionBn("");
      setNewAnswer("");
      setNewAnswerBn("");
    }
  };
  const saveEdit = async () => {
    if (!editingId || !questionDraft.trim() || !answerDraft.trim()) return;
    const saved = await saveFAQs(
      config.faqsSection.faqs.map(
        (faq) => faq.id === editingId ? { ...faq, question: questionDraft.trim(), questionBn: questionBnDraft.trim(), answer: answerDraft.trim(), answerBn: answerBnDraft.trim() } : faq
      )
    );
    if (saved) setEditingId(null);
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-4", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between gap-2", children: [
      headingEditing ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid flex-1 gap-2 sm:grid-cols-2", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: headingDraft, onChange: (event) => setHeadingDraft(event.target.value), "aria-label": "FAQ section heading" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: headingBnDraft, onChange: (event) => setHeadingBnDraft(event.target.value), "aria-label": "Bangla FAQ section heading", lang: "bn", style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" } })
      ] }) : /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm font-medium", children: config.faqsSection.heading }),
        config.faqsSection.headingBn && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm", lang: "bn", children: config.faqsSection.headingBn })
      ] }),
      headingEditing ? /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", onClick: saveHeading, disabled: saving, children: "Save" }) : /* @__PURE__ */ jsxRuntimeExports.jsx(
        Button,
        {
          size: "sm",
          variant: "outline",
          onClick: () => {
            setHeadingDraft(config.faqsSection.heading);
            setHeadingBnDraft(config.faqsSection.headingBn ?? "");
            setHeadingEditing(true);
          },
          children: "Edit heading"
        }
      )
    ] }),
    config.faqsSection.faqs.map((faq) => /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "space-y-2 border-b pb-3", children: editingId === faq.id ? /* @__PURE__ */ jsxRuntimeExports.jsxs(jsxRuntimeExports.Fragment, { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Input,
        {
          value: questionDraft,
          onChange: (event) => setQuestionDraft(event.target.value),
          "aria-label": "FAQ question"
        }
      ),
      /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: questionBnDraft, onChange: (event) => setQuestionBnDraft(event.target.value), "aria-label": "Bangla FAQ question", lang: "bn", style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" } }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Textarea,
        {
          value: answerDraft,
          onChange: (event) => setAnswerDraft(event.target.value),
          "aria-label": "FAQ answer"
        }
      ),
      /* @__PURE__ */ jsxRuntimeExports.jsx(Textarea, { value: answerBnDraft, onChange: (event) => setAnswerBnDraft(event.target.value), "aria-label": "Bangla FAQ answer", lang: "bn", style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" } }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-2", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", onClick: saveEdit, disabled: saving, children: "Save" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: "ghost", onClick: () => setEditingId(null), children: "Cancel" })
      ] })
    ] }) : /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-start gap-2", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "min-w-0 flex-1", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm font-medium", children: faq.question }),
        faq.questionBn && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm", lang: "bn", children: faq.questionBn }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-1 text-xs text-muted-foreground", children: faq.answer }),
        faq.answerBn && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-1 text-xs text-muted-foreground", lang: "bn", children: faq.answerBn })
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Button,
        {
          size: "sm",
          variant: "ghost",
          onClick: () => {
            setEditingId(faq.id);
            setQuestionDraft(faq.question);
            setQuestionBnDraft(faq.questionBn ?? "");
            setAnswerDraft(faq.answer);
            setAnswerBnDraft(faq.answerBn ?? "");
          },
          children: "Edit"
        }
      ),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Button,
        {
          size: "sm",
          variant: "ghost",
          "aria-label": "Delete FAQ",
          disabled: saving,
          onClick: () => void saveFAQs(config.faqsSection.faqs.filter((item) => item.id !== faq.id)),
          children: /* @__PURE__ */ jsxRuntimeExports.jsx(X, { className: "w-3.5 h-3.5" })
        }
      )
    ] }) }, faq.id)),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-2 border-t pt-3", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "text-xs", children: "Add a question" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Input,
        {
          value: newQuestion,
          onChange: (event) => setNewQuestion(event.target.value),
          placeholder: "Question"
        }
      ),
      /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { value: newQuestionBn, onChange: (event) => setNewQuestionBn(event.target.value), placeholder: "প্রশ্ন", lang: "bn", style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" } }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Textarea,
        {
          value: newAnswer,
          onChange: (event) => setNewAnswer(event.target.value),
          placeholder: "Answer"
        }
      ),
      /* @__PURE__ */ jsxRuntimeExports.jsx(Textarea, { value: newAnswerBn, onChange: (event) => setNewAnswerBn(event.target.value), placeholder: "উত্তর", lang: "bn", style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" } }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Button,
        {
          size: "sm",
          onClick: addFAQ,
          disabled: saving || !newQuestion.trim() || !newAnswer.trim(),
          children: "Add FAQ"
        }
      )
    ] })
  ] });
}
function AdminPasswordTab() {
  const [currentPassword, setCurrentPassword] = reactExports.useState("");
  const [newPassword, setNewPassword] = reactExports.useState("");
  const [confirmPassword, setConfirmPassword] = reactExports.useState("");
  const [saving, setSaving] = reactExports.useState(false);
  const changePassword = async (event) => {
    event.preventDefault();
    if (newPassword !== confirmPassword) {
      ue.error("The new passwords do not match.");
      return;
    }
    setSaving(true);
    try {
      await authService.changeAdminPassword(currentPassword, newPassword);
      setCurrentPassword("");
      setNewPassword("");
      setConfirmPassword("");
      ue.success("Administrator password changed.");
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not change password.");
    } finally {
      setSaving(false);
    }
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("form", { className: "space-y-4", onSubmit: changePassword, children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "admin-current-password", children: "Current password" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Input,
        {
          id: "admin-current-password",
          type: "password",
          autoComplete: "current-password",
          value: currentPassword,
          onChange: (event) => setCurrentPassword(event.target.value),
          required: true
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "admin-new-password", children: "New password" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Input,
        {
          id: "admin-new-password",
          type: "password",
          autoComplete: "new-password",
          minLength: 12,
          maxLength: 128,
          value: newPassword,
          onChange: (event) => setNewPassword(event.target.value),
          required: true
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "admin-confirm-password", children: "Confirm new password" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        Input,
        {
          id: "admin-confirm-password",
          type: "password",
          autoComplete: "new-password",
          minLength: 12,
          maxLength: 128,
          value: confirmPassword,
          onChange: (event) => setConfirmPassword(event.target.value),
          required: true
        }
      )
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { type: "submit", disabled: saving || !currentPassword || !newPassword || !confirmPassword, children: saving ? "Changing password..." : "Change password" })
  ] });
}
function AdminFrontPagePanel(props) {
  const [open, setOpen] = reactExports.useState(false);
  return /* @__PURE__ */ jsxRuntimeExports.jsxs(jsxRuntimeExports.Fragment, { children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs(
      "button",
      {
        type: "button",
        onClick: () => setOpen(true),
        className: "fixed bottom-20 left-4 z-50 bg-amber-500 hover:bg-amber-600 text-white rounded-2xl px-4 py-3 shadow-xl flex items-center gap-2 font-semibold text-sm transition-all active:scale-95 md:bottom-6",
        "data-ocid": "admin_panel.open_modal_button",
        "aria-label": "Edit Front Page",
        children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Settings, { className: "w-4 h-4" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "hidden sm:inline", children: "Edit Front Page" })
        ]
      }
    ),
    /* @__PURE__ */ jsxRuntimeExports.jsx(Sheet, { open, onOpenChange: setOpen, children: /* @__PURE__ */ jsxRuntimeExports.jsxs(
      SheetContent,
      {
        side: "left",
        className: "w-full sm:w-[420px] overflow-y-auto",
        "data-ocid": "admin_panel.sheet",
        children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(SheetHeader, { className: "mb-4", children: /* @__PURE__ */ jsxRuntimeExports.jsxs(SheetTitle, { className: "flex items-center gap-2", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(Pencil, { className: "w-4 h-4 text-amber-600" }),
            "Edit Front Page"
          ] }) }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mb-3 min-h-5 text-xs text-muted-foreground", role: "status", "aria-live": "polite", children: props.saveStatus === "pending" || props.saveStatus === "saving" ? "Saving changes..." : props.saveStatus === "saved" ? "All changes saved" : props.saveStatus === "error" ? "Changes were not saved. Edit again to retry." : "" }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs(Tabs, { defaultValue: "hero", className: "space-y-4", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs(TabsList, { className: "grid grid-cols-3 w-full", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(TabsTrigger, { value: "hero", "data-ocid": "admin_panel.hero.tab", children: "Hero" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(TabsTrigger, { value: "about", "data-ocid": "admin_panel.about.tab", children: "About" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                TabsTrigger,
                {
                  value: "emergency",
                  "data-ocid": "admin_panel.emergency.tab",
                  children: "Emergency"
                }
              )
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs(TabsList, { className: "grid grid-cols-4 w-full mt-1", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(TabsTrigger, { value: "footer", "data-ocid": "admin_panel.footer.tab", children: "Footer" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                TabsTrigger,
                {
                  value: "testimonials",
                  "data-ocid": "admin_panel.testimonials.tab",
                  children: "Testimonials"
                }
              ),
              /* @__PURE__ */ jsxRuntimeExports.jsx(TabsTrigger, { value: "gallery", "data-ocid": "admin_panel.gallery.tab", children: "Gallery" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(TabsTrigger, { value: "faqs", "data-ocid": "admin_panel.faqs.tab", children: "FAQs" }),
              props.allowPasswordChange !== false && /* @__PURE__ */ jsxRuntimeExports.jsx(
                TabsTrigger,
                {
                  value: "security",
                  "data-ocid": "admin_panel.security.tab",
                  children: "Security"
                }
              )
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(TabsContent, { value: "hero", children: /* @__PURE__ */ jsxRuntimeExports.jsx(
              HeroTab,
              {
                config: props.config,
                updateHero: props.updateHero,
                resetSection: props.resetSection
              }
            ) }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(TabsContent, { value: "about", children: /* @__PURE__ */ jsxRuntimeExports.jsx(
              AboutTab,
              {
                config: props.config,
                updateAbout: props.updateAbout,
                resetSection: props.resetSection
              }
            ) }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(TabsContent, { value: "emergency", children: /* @__PURE__ */ jsxRuntimeExports.jsx(
              EmergencyTab,
              {
                config: props.config,
                updateEmergencyContacts: props.updateEmergencyContacts,
                resetSection: props.resetSection
              }
            ) }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(TabsContent, { value: "footer", children: /* @__PURE__ */ jsxRuntimeExports.jsx(
              FooterTab,
              {
                config: props.config,
                updateFooter: props.updateFooter,
                resetSection: props.resetSection
              }
            ) }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(TabsContent, { value: "testimonials", children: /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-3", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center gap-2 text-sm text-muted-foreground bg-muted/50 rounded-lg p-3", children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(Megaphone, { className: "w-4 h-4 shrink-0" }),
                /* @__PURE__ */ jsxRuntimeExports.jsx("span", { children: "Manage testimonials directly on the page — use the Add / Edit / Delete controls in the Testimonials section below." })
              ] }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                Button,
                {
                  variant: "outline",
                  className: "w-full gap-2",
                  onClick: () => {
                    setOpen(false);
                    setTimeout(() => {
                      var _a;
                      (_a = document.getElementById("testimonials")) == null ? void 0 : _a.scrollIntoView({ behavior: "smooth" });
                    }, 300);
                  },
                  "data-ocid": "admin_panel.testimonials.goto_button",
                  children: "Go to Testimonials Section"
                }
              )
            ] }) }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(TabsContent, { value: "gallery", children: /* @__PURE__ */ jsxRuntimeExports.jsx(
              Button,
              {
                variant: "outline",
                className: "w-full gap-2",
                onClick: () => {
                  setOpen(false);
                  setTimeout(() => {
                    var _a;
                    (_a = document.getElementById("gallery")) == null ? void 0 : _a.scrollIntoView({ behavior: "smooth" });
                  }, 300);
                },
                "data-ocid": "admin_panel.gallery.goto_button",
                children: "Go to Gallery Section"
              }
            ) }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(TabsContent, { value: "faqs", children: /* @__PURE__ */ jsxRuntimeExports.jsx(FAQsTab, { config: props.config, updateFAQs: props.updateFAQs }) }),
            props.allowPasswordChange !== false && /* @__PURE__ */ jsxRuntimeExports.jsx(TabsContent, { value: "security", children: /* @__PURE__ */ jsxRuntimeExports.jsx(AdminPasswordTab, {}) })
          ] })
        ]
      }
    ) })
  ] });
}
const learningVideoService = {
  async list() {
    const result = await get(
      "/learning-videos/list.php"
    );
    return result.videos;
  },
  async getPlayback(id) {
    const result = await get(
      "/learning-videos/access.php",
      { id }
    );
    return result.video;
  },
  async myVideos() {
    const result = await get(
      "/learning-videos/my-videos.php"
    );
    return result.videos;
  },
  async adminList() {
    const result = await get(
      "/learning-videos/admin-list.php"
    );
    return result.videos;
  },
  async save(video) {
    const result = await post(
      "/learning-videos/save.php",
      video
    );
    return result.id;
  },
  async remove(id) {
    await post("/learning-videos/delete.php", { id });
  }
};
const blankForm = {
  title: "",
  description: "",
  category: "",
  youtube_url: "",
  thumbnail_url: "",
  duration_minutes: "",
  access_type: "free",
  price: "0",
  currency: "BDT",
  is_published: false
};
function toInput(video) {
  return {
    title: video.title,
    description: video.description,
    category: video.category,
    youtube_url: video.youtube_url,
    thumbnail_url: video.thumbnail_url ?? "",
    duration_minutes: String(video.duration_seconds / 60),
    access_type: video.access_type,
    price: String(video.price),
    currency: video.currency,
    is_published: Boolean(video.is_published)
  };
}
function toPayload(form) {
  return {
    title: form.title.trim(),
    description: form.description.trim(),
    category: form.category.trim(),
    youtube_url: form.youtube_url.trim(),
    thumbnail_url: form.thumbnail_url.trim(),
    duration_seconds: Math.round(Number(form.duration_minutes || 0) * 60),
    access_type: form.access_type,
    price: form.access_type === "free" ? 0 : Number(form.price),
    currency: form.currency.trim().toUpperCase(),
    is_published: form.is_published
  };
}
function AdminVideoLibrary() {
  const [videos, setVideos] = reactExports.useState([]);
  const [form, setForm] = reactExports.useState(blankForm);
  const [editingId, setEditingId] = reactExports.useState(null);
  const [loading, setLoading] = reactExports.useState(true);
  const [saving, setSaving] = reactExports.useState(false);
  const [error, setError] = reactExports.useState("");
  const loadVideos = reactExports.useCallback(async () => {
    setLoading(true);
    setError("");
    try {
      setVideos(await learningVideoService.adminList());
    } catch (loadError) {
      setError(
        loadError instanceof Error ? loadError.message : "Could not load videos."
      );
    } finally {
      setLoading(false);
    }
  }, []);
  reactExports.useEffect(() => {
    void loadVideos();
  }, [loadVideos]);
  const updateForm = (key, value) => {
    setForm((current) => ({ ...current, [key]: value }));
  };
  const resetForm = () => {
    setEditingId(null);
    setForm(blankForm);
  };
  const saveVideo = async (event) => {
    event.preventDefault();
    setSaving(true);
    try {
      await learningVideoService.save({
        ...toPayload(form),
        ...editingId === null ? {} : { id: editingId }
      });
      ue.success(editingId === null ? "Video created." : "Video updated.");
      resetForm();
      await loadVideos();
    } catch (saveError) {
      ue.error(
        saveError instanceof Error ? saveError.message : "Could not save this video."
      );
    } finally {
      setSaving(false);
    }
  };
  const togglePublished = async (video) => {
    try {
      await learningVideoService.save({
        ...toPayload(toInput(video)),
        id: video.id,
        is_published: !video.is_published
      });
      ue.success(
        video.is_published ? "Video unpublished." : "Video published."
      );
      await loadVideos();
    } catch (saveError) {
      ue.error(
        saveError instanceof Error ? saveError.message : "Could not update publication."
      );
    }
  };
  const deleteVideo = async (video) => {
    if (!window.confirm(
      `Delete “${video.title}”? Purchase and progress history will be retained.`
    )) {
      return;
    }
    try {
      await learningVideoService.remove(video.id);
      ue.success("Video deleted.");
      if (editingId === video.id) resetForm();
      await loadVideos();
    } catch (deleteError) {
      ue.error(
        deleteError instanceof Error ? deleteError.message : "Could not delete this video."
      );
    }
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { "data-ocid": "admin_video_library.panel", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs(CardHeader, { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs(CardTitle, { className: "flex items-center gap-2", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Video, { className: "h-5 w-5 text-primary" }),
        "Medical Education Videos"
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted-foreground", children: "Manage YouTube references and catalog details. Paid playback stays locked until a real payment verifier is configured." })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs(CardContent, { className: "space-y-6", children: [
      error && /* @__PURE__ */ jsxRuntimeExports.jsx(Alert, { variant: "destructive", children: /* @__PURE__ */ jsxRuntimeExports.jsxs(AlertDescription, { className: "flex flex-wrap items-center justify-between gap-3", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("span", { children: error }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs(
          Button,
          {
            type: "button",
            size: "sm",
            variant: "outline",
            onClick: () => void loadVideos(),
            children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(RefreshCw, { className: "mr-2 h-4 w-4" }),
              " Retry"
            ]
          }
        )
      ] }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(
        "form",
        {
          onSubmit: saveVideo,
          className: "grid gap-4 rounded-xl border bg-muted/20 p-4 md:grid-cols-2",
          children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "learning-video-title", children: "Title" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                Input,
                {
                  id: "learning-video-title",
                  maxLength: 255,
                  required: true,
                  value: form.title,
                  onChange: (event) => updateForm("title", event.target.value)
                }
              )
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "learning-video-category", children: "Category" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                Input,
                {
                  id: "learning-video-category",
                  maxLength: 120,
                  required: true,
                  value: form.category,
                  onChange: (event) => updateForm("category", event.target.value),
                  placeholder: "e.g. Cardiology"
                }
              )
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5 md:col-span-2", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "learning-video-description", children: "Description" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                Textarea,
                {
                  id: "learning-video-description",
                  maxLength: 1e4,
                  rows: 3,
                  value: form.description,
                  onChange: (event) => updateForm("description", event.target.value)
                }
              )
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5 md:col-span-2", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "learning-video-youtube", children: "YouTube video ID or URL" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                Input,
                {
                  id: "learning-video-youtube",
                  required: true,
                  value: form.youtube_url,
                  onChange: (event) => updateForm("youtube_url", event.target.value),
                  placeholder: "https://www.youtube.com/watch?v=..."
                }
              )
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5 md:col-span-2", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "learning-video-thumbnail", children: "Thumbnail URL (optional)" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                Input,
                {
                  id: "learning-video-thumbnail",
                  type: "url",
                  value: form.thumbnail_url,
                  onChange: (event) => updateForm("thumbnail_url", event.target.value),
                  placeholder: "https://…"
                }
              )
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "learning-video-duration", children: "Duration (minutes)" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                Input,
                {
                  id: "learning-video-duration",
                  type: "number",
                  min: "0",
                  max: "1440",
                  step: "0.1",
                  value: form.duration_minutes,
                  onChange: (event) => updateForm("duration_minutes", event.target.value)
                }
              )
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "learning-video-access", children: "Access" }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs(
                "select",
                {
                  id: "learning-video-access",
                  value: form.access_type,
                  onChange: (event) => {
                    const accessType = event.target.value;
                    updateForm("access_type", accessType);
                    if (accessType === "free") updateForm("price", "0");
                  },
                  className: "h-10 w-full rounded-md border border-input bg-background px-3 text-sm",
                  children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx("option", { value: "free", children: "Free" }),
                    /* @__PURE__ */ jsxRuntimeExports.jsx("option", { value: "paid", children: "Paid" })
                  ]
                }
              )
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "learning-video-price", children: "Price" }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-2", children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(
                  Input,
                  {
                    id: "learning-video-price",
                    type: "number",
                    min: "0",
                    step: "0.01",
                    required: form.access_type === "paid",
                    disabled: form.access_type === "free",
                    value: form.price,
                    onChange: (event) => updateForm("price", event.target.value)
                  }
                ),
                /* @__PURE__ */ jsxRuntimeExports.jsx(
                  Input,
                  {
                    "aria-label": "Currency code",
                    maxLength: 3,
                    className: "w-24 uppercase",
                    value: form.currency,
                    onChange: (event) => updateForm("currency", event.target.value)
                  }
                )
              ] })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("label", { className: "flex items-center gap-2 self-end pb-2 text-sm", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                "input",
                {
                  type: "checkbox",
                  checked: form.is_published,
                  onChange: (event) => updateForm("is_published", event.target.checked)
                }
              ),
              "Published on homepage"
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex flex-wrap gap-2 md:col-span-2", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsxs(Button, { type: "submit", disabled: saving, className: "gap-2", children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(Plus, { className: "h-4 w-4" }),
                saving ? "Saving…" : editingId === null ? "Create video" : "Save changes"
              ] }),
              editingId !== null && /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { type: "button", variant: "outline", onClick: resetForm, children: "Cancel edit" })
            ] })
          ]
        }
      ),
      loading ? /* @__PURE__ */ jsxRuntimeExports.jsx(
        "p",
        {
          className: "py-4 text-center text-sm text-muted-foreground",
          "aria-live": "polite",
          children: "Loading video records…"
        }
      ) : videos.length === 0 ? /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground", children: "No videos yet." }) : /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "space-y-3", children: videos.map((video) => /* @__PURE__ */ jsxRuntimeExports.jsxs(
        "div",
        {
          className: "flex flex-col gap-3 rounded-xl border p-4 sm:flex-row sm:items-center sm:justify-between",
          children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "min-w-0", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "mb-1 flex flex-wrap items-center gap-2", children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx("h3", { className: "font-semibold", children: video.title }),
                /* @__PURE__ */ jsxRuntimeExports.jsx(
                  Badge,
                  {
                    variant: video.is_published ? "secondary" : "outline",
                    children: video.is_published ? "Published" : "Unpublished"
                  }
                ),
                /* @__PURE__ */ jsxRuntimeExports.jsx(Badge, { variant: "outline", className: "capitalize", children: video.access_type })
              ] }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-sm text-muted-foreground", children: [
                video.category,
                " · ",
                Math.ceil(video.duration_seconds / 60),
                " ",
                "min",
                video.access_type === "paid" && ` · ${video.currency} ${Number(video.price).toFixed(2)}`
              ] })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex shrink-0 flex-wrap gap-2", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsxs(
                Button,
                {
                  type: "button",
                  size: "sm",
                  variant: "outline",
                  onClick: () => {
                    setEditingId(video.id);
                    setForm(toInput(video));
                  },
                  children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx(Pencil, { className: "mr-1.5 h-4 w-4" }),
                    " Edit"
                  ]
                }
              ),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                Button,
                {
                  type: "button",
                  size: "sm",
                  variant: "outline",
                  onClick: () => void togglePublished(video),
                  children: video.is_published ? "Unpublish" : "Publish"
                }
              ),
              /* @__PURE__ */ jsxRuntimeExports.jsxs(
                Button,
                {
                  type: "button",
                  size: "sm",
                  variant: "destructive",
                  onClick: () => void deleteVideo(video),
                  children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx(Trash2, { className: "mr-1.5 h-4 w-4" }),
                    " Delete"
                  ]
                }
              )
            ] })
          ]
        },
        video.id
      )) })
    ] })
  ] });
}
const EMPTY_SITE_CONFIG = {
  heroSection: {
    taglineEn: "",
    taglineBn: "",
    subheadingEn: "",
    subheadingBn: "",
    heroTaglineEn: "",
    heroTaglineBn: "",
    heroDescriptionEn: "",
    heroDescriptionBn: "",
    cta1Label: "",
    cta1LabelBn: "",
    cta2Label: "",
    cta2LabelBn: ""
  },
  aboutSection: {
    visible: false,
    clinicNameEn: "",
    clinicNameBn: "",
    descriptionEn: "",
    descriptionBn: "",
    yearsExperience: 0,
    patientCount: "",
    doctorCount: 0,
    specialties: [],
    specialtiesBn: [],
    affiliations: [],
    affiliationsBn: []
  },
  footerSection: {
    addressEn: "",
    addressBn: "",
    phone: "",
    email: "",
    openingHours: "",
    openingHoursBn: "",
    copyrightText: "",
    copyrightTextBn: "",
    socialLinks: []
  },
  emergencyContacts: [],
  testimonialsSection: {
    heading: "",
    testimonials: []
  },
  gallerySection: {
    heading: "",
    photos: []
  },
  faqsSection: {
    heading: "",
    faqs: []
  },
  doctorContentOverrides: {}
};
function mergeConfigPatch(base, patch) {
  const merged = { ...base };
  for (const [key, value] of Object.entries(patch)) {
    const current = merged[key];
    if (value && typeof value === "object" && !Array.isArray(value) && current && typeof current === "object" && !Array.isArray(current)) {
      merged[key] = { ...current, ...value };
    } else {
      merged[key] = value;
    }
  }
  return merged;
}
function withSiteConfigDefaults(config) {
  var _a, _b, _c, _d, _e, _f, _g;
  return {
    ...EMPTY_SITE_CONFIG,
    ...config,
    heroSection: {
      ...EMPTY_SITE_CONFIG.heroSection,
      ...(config == null ? void 0 : config.heroSection) ?? {}
    },
    aboutSection: {
      ...EMPTY_SITE_CONFIG.aboutSection,
      ...(config == null ? void 0 : config.aboutSection) ?? {},
      specialties: Array.isArray((_a = config == null ? void 0 : config.aboutSection) == null ? void 0 : _a.specialties) ? config.aboutSection.specialties : [],
      specialtiesBn: Array.isArray((_b = config == null ? void 0 : config.aboutSection) == null ? void 0 : _b.specialtiesBn) ? config.aboutSection.specialtiesBn : [],
      affiliations: Array.isArray((_c = config == null ? void 0 : config.aboutSection) == null ? void 0 : _c.affiliations) ? config.aboutSection.affiliations : [],
      affiliationsBn: Array.isArray((_d = config == null ? void 0 : config.aboutSection) == null ? void 0 : _d.affiliationsBn) ? config.aboutSection.affiliationsBn : []
    },
    footerSection: {
      ...EMPTY_SITE_CONFIG.footerSection,
      ...(config == null ? void 0 : config.footerSection) ?? {}
    },
    emergencyContacts: Array.isArray(config == null ? void 0 : config.emergencyContacts) ? config.emergencyContacts : EMPTY_SITE_CONFIG.emergencyContacts,
    testimonialsSection: {
      ...EMPTY_SITE_CONFIG.testimonialsSection,
      ...(config == null ? void 0 : config.testimonialsSection) ?? {},
      testimonials: Array.isArray((_e = config == null ? void 0 : config.testimonialsSection) == null ? void 0 : _e.testimonials) ? config.testimonialsSection.testimonials : EMPTY_SITE_CONFIG.testimonialsSection.testimonials
    },
    gallerySection: {
      ...EMPTY_SITE_CONFIG.gallerySection,
      ...(config == null ? void 0 : config.gallerySection) ?? {},
      photos: Array.isArray((_f = config == null ? void 0 : config.gallerySection) == null ? void 0 : _f.photos) ? config.gallerySection.photos : EMPTY_SITE_CONFIG.gallerySection.photos
    },
    faqsSection: {
      ...EMPTY_SITE_CONFIG.faqsSection,
      ...(config == null ? void 0 : config.faqsSection) ?? {},
      faqs: Array.isArray((_g = config == null ? void 0 : config.faqsSection) == null ? void 0 : _g.faqs) ? config.faqsSection.faqs : EMPTY_SITE_CONFIG.faqsSection.faqs
    },
    doctorContentOverrides: (config == null ? void 0 : config.doctorContentOverrides) ?? {}
  };
}
function useSiteConfig() {
  const queryClient = useQueryClient();
  const [saveStatus, setSaveStatus] = reactExports.useState("idle");
  const pendingPatch = reactExports.useRef({});
  const saveWaiters = reactExports.useRef([]);
  const saveTimer = reactExports.useRef(null);
  const saveQueue = reactExports.useRef(Promise.resolve());
  const mounted = reactExports.useRef(true);
  const {
    data: loadedConfig,
    isLoading,
    isError,
    error
  } = useQuery({
    queryKey: ["siteConfig"],
    queryFn: () => landingService.getSiteConfig()
  });
  const config = withSiteConfigDefaults(loadedConfig ?? null);
  const configRef = reactExports.useRef(config);
  configRef.current = config;
  const flushSaves = reactExports.useCallback(() => {
    if (saveTimer.current) {
      clearTimeout(saveTimer.current);
      saveTimer.current = null;
    }
    const patch = pendingPatch.current;
    if (Object.keys(patch).length === 0) return;
    pendingPatch.current = {};
    const waiters = saveWaiters.current.splice(0);
    if (mounted.current) setSaveStatus("saving");
    saveQueue.current = saveQueue.current.then(async () => {
      try {
        await landingService.updateSiteConfig(patch);
        waiters.forEach(({ resolve }) => resolve());
        if (Object.keys(pendingPatch.current).length === 0) {
          await queryClient.invalidateQueries({ queryKey: ["siteConfig"] });
          if (mounted.current) setSaveStatus("saved");
        }
      } catch (saveError) {
        pendingPatch.current = mergeConfigPatch(patch, pendingPatch.current);
        waiters.forEach(({ reject }) => reject(saveError));
        if (mounted.current) {
          setSaveStatus("error");
          ue.error(
            `Could not save front-page content: ${saveError instanceof Error ? saveError.message : "Please try again."}`
          );
        }
      }
    });
  }, [queryClient]);
  reactExports.useEffect(() => {
    mounted.current = true;
    return () => {
      mounted.current = false;
      if (saveTimer.current) clearTimeout(saveTimer.current);
      flushSaves();
    };
  }, [flushSaves]);
  const scheduleSave = reactExports.useCallback((patch) => {
    pendingPatch.current = mergeConfigPatch(pendingPatch.current, patch);
    const cached = queryClient.getQueryData(["siteConfig"]);
    queryClient.setQueryData(
      ["siteConfig"],
      mergeConfigPatch(cached ?? configRef.current, patch)
    );
    if (mounted.current) setSaveStatus("pending");
    const promise = new Promise((resolve, reject) => {
      saveWaiters.current.push({ resolve, reject });
    });
    if (saveTimer.current) clearTimeout(saveTimer.current);
    saveTimer.current = setTimeout(flushSaves, 500);
    return promise;
  }, [flushSaves, queryClient]);
  const updateHero = reactExports.useCallback(
    (hero) => {
      void scheduleSave({ heroSection: hero }).catch(() => void 0);
    },
    [scheduleSave]
  );
  const updateAbout = reactExports.useCallback(
    (about) => {
      void scheduleSave({ aboutSection: about }).catch(() => void 0);
    },
    [scheduleSave]
  );
  const updateFooter = reactExports.useCallback(
    (footer) => {
      void scheduleSave({ footerSection: footer }).catch(() => void 0);
    },
    [scheduleSave]
  );
  const updateEmergencyContacts = reactExports.useCallback(
    (contacts) => {
      void scheduleSave({ emergencyContacts: contacts }).catch(() => void 0);
    },
    [scheduleSave]
  );
  const updateTestimonials = reactExports.useCallback(
    (section) => scheduleSave({ testimonialsSection: section }),
    [scheduleSave]
  );
  const updateGallery = reactExports.useCallback(
    (section) => scheduleSave({ gallerySection: section }),
    [scheduleSave]
  );
  const updateFAQs = reactExports.useCallback(
    (section) => scheduleSave({ faqsSection: section }),
    [scheduleSave]
  );
  const resetSection = reactExports.useCallback(
    async (section) => {
      try {
        const defaults = await landingService.getDefaultSiteConfig();
        await scheduleSave({ [section]: defaults[section] });
      } catch (resetError) {
        ue.error(resetError instanceof Error ? resetError.message : "Could not load default content.");
      }
    },
    [scheduleSave]
  );
  return {
    config,
    updateHero,
    updateAbout,
    updateFooter,
    updateEmergencyContacts,
    updateTestimonials,
    updateGallery,
    updateFAQs,
    resetSection,
    isLoading,
    isError,
    error,
    saveStatus,
    isSaving: saveStatus === "pending" || saveStatus === "saving"
  };
}
function GallerySection({ isAdmin }) {
  const { config, updateGallery, isLoading, isError, isSaving } = useSiteConfig();
  const { photos, heading } = config.gallerySection;
  const [editHeading, setEditHeading] = reactExports.useState(false);
  const [headingDraft, setHeadingDraft] = reactExports.useState(heading);
  const [headingDraftBn, setHeadingDraftBn] = reactExports.useState(config.gallerySection.headingBn ?? "");
  const [editCaptionId, setEditCaptionId] = reactExports.useState(null);
  const [captionDraft, setCaptionDraft] = reactExports.useState("");
  const [captionDraftBn, setCaptionDraftBn] = reactExports.useState("");
  const [uploading, setUploading] = reactExports.useState(false);
  const fileInputRef = reactExports.useRef(null);
  const save = reactExports.useCallback(
    (list) => updateGallery({ photos: list }),
    [updateGallery]
  );
  const handleFiles = (files) => {
    if (!files || files.length === 0) return;
    setUploading(true);
    const readers = [];
    for (const file of Array.from(files)) {
      if (!file.type.startsWith("image/")) continue;
      readers.push(
        new Promise((resolve) => {
          const reader = new FileReader();
          reader.onload = (e) => {
            var _a;
            resolve({
              id: `${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
              dataUrl: (_a = e.target) == null ? void 0 : _a.result,
              caption: file.name.replace(/\.[^.]+$/, "")
            });
          };
          reader.readAsDataURL(file);
        })
      );
    }
    Promise.all(readers).then((newPhotos) => {
      const updated = [...photos, ...newPhotos];
      save(updated).then(() => ue.success(`${newPhotos.length} photo(s) uploaded.`)).catch((error) => {
        ue.error(error instanceof Error ? error.message : "Could not save gallery photos.");
      }).finally(() => setUploading(false));
    });
  };
  const handleDrop = (e) => {
    e.preventDefault();
    if (!isAdmin) return;
    handleFiles(e.dataTransfer.files);
  };
  const handleDelete = async (id) => {
    try {
      await save(photos.filter((p) => p.id !== id));
      ue.success("Photo removed.");
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not remove photo.");
    }
  };
  const startEditCaption = (p) => {
    setEditCaptionId(p.id);
    setCaptionDraft(p.caption);
    setCaptionDraftBn(p.captionBn ?? "");
  };
  const saveCaption = async (id) => {
    try {
      await save(
        photos.map((p) => p.id === id ? { ...p, caption: captionDraft, captionBn: captionDraftBn } : p)
      );
      setEditCaptionId(null);
      ue.success("Caption updated.");
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not save caption.");
    }
  };
  const saveHeading = async () => {
    try {
      await updateGallery({ heading: headingDraft.trim(), headingBn: headingDraftBn.trim() });
      setEditHeading(false);
      ue.success("Gallery heading updated.");
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not save gallery heading.");
    }
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsx(
    "section",
    {
      id: "gallery",
      className: "py-16 px-4 sm:px-6",
      "data-ocid": "gallery.section",
      children: /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "max-w-6xl mx-auto", children: [
        isLoading && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mb-4 text-sm text-muted-foreground", role: "status", children: "Loading gallery from the server…" }),
        isError && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mb-4 text-sm text-destructive", role: "alert", children: "Could not load the saved gallery." }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs(
          motion.div,
          {
            initial: { opacity: 0, y: 20 },
            whileInView: { opacity: 1, y: 0 },
            viewport: { once: true },
            transition: { duration: 0.5 },
            className: "mb-10",
            children: [
              /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between flex-wrap gap-3 mb-2", children: [
                /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center gap-3", children: [
                  /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "w-9 h-9 rounded-xl bg-primary/10 flex items-center justify-center", children: /* @__PURE__ */ jsxRuntimeExports.jsx(Image, { className: "w-5 h-5 text-primary" }) }),
                  editHeading ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center gap-2", children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx(
                      Input,
                      {
                        value: headingDraft,
                        onChange: (e) => setHeadingDraft(e.target.value),
                        className: "text-lg font-bold h-9 w-64",
                        "data-ocid": "gallery.heading.input",
                        autoFocus: true
                      }
                    ),
                    /* @__PURE__ */ jsxRuntimeExports.jsx(
                      Input,
                      {
                        value: headingDraftBn,
                        onChange: (e) => setHeadingDraftBn(e.target.value),
                        className: "text-lg font-bold h-9 w-64",
                        lang: "bn",
                        style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" },
                        "aria-label": "Bangla gallery heading"
                      }
                    ),
                    /* @__PURE__ */ jsxRuntimeExports.jsx(
                      Button,
                      {
                        size: "sm",
                        onClick: saveHeading,
                        disabled: isSaving,
                        "data-ocid": "gallery.heading.save_button",
                        children: "Save"
                      }
                    ),
                    /* @__PURE__ */ jsxRuntimeExports.jsx(
                      Button,
                      {
                        size: "sm",
                        variant: "ghost",
                        onClick: () => setEditHeading(false),
                        children: "Cancel"
                      }
                    )
                  ] }) : /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center gap-2", children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx("h2", { className: "font-display text-2xl font-bold text-foreground", children: heading }),
                    isAdmin && /* @__PURE__ */ jsxRuntimeExports.jsx(
                      "button",
                      {
                        type: "button",
                        onClick: () => {
                          setHeadingDraft(heading);
                          setHeadingDraftBn(config.gallerySection.headingBn ?? "");
                          setEditHeading(true);
                        },
                        className: "p-1 rounded hover:bg-muted transition-colors",
                        "aria-label": "Edit heading",
                        "data-ocid": "gallery.heading.edit_button",
                        children: /* @__PURE__ */ jsxRuntimeExports.jsx(Pencil, { className: "w-3.5 h-3.5 text-muted-foreground" })
                      }
                    )
                  ] })
                ] }),
                isAdmin && /* @__PURE__ */ jsxRuntimeExports.jsxs(
                  Button,
                  {
                    size: "sm",
                    variant: "outline",
                    className: "gap-1.5",
                    onClick: () => {
                      var _a;
                      return (_a = fileInputRef.current) == null ? void 0 : _a.click();
                    },
                    disabled: uploading,
                    "data-ocid": "gallery.upload_button",
                    children: [
                      /* @__PURE__ */ jsxRuntimeExports.jsx(Upload, { className: "w-4 h-4" }),
                      "Upload Photos"
                    ]
                  }
                )
              ] }),
              config.gallerySection.headingBn && !editHeading && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-1 text-lg text-foreground", lang: "bn", style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" }, children: config.gallerySection.headingBn }),
              /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted-foreground text-sm", children: "A glimpse of our clinic and facilities." })
            ]
          }
        ),
        isAdmin && /* @__PURE__ */ jsxRuntimeExports.jsx(
          "input",
          {
            ref: fileInputRef,
            type: "file",
            accept: "image/*",
            multiple: true,
            className: "hidden",
            onChange: (e) => handleFiles(e.target.files)
          }
        ),
        photos.length === 0 ? /* @__PURE__ */ jsxRuntimeExports.jsxs(
          "div",
          {
            onDrop: handleDrop,
            onDragOver: (e) => e.preventDefault(),
            onKeyDown: (e) => {
              var _a;
              if (isAdmin && (e.key === "Enter" || e.key === " "))
                (_a = fileInputRef.current) == null ? void 0 : _a.click();
            },
            role: isAdmin ? "button" : void 0,
            tabIndex: isAdmin ? 0 : void 0,
            className: `border-2 border-dashed rounded-2xl p-16 text-center transition-colors ${isAdmin ? "border-primary/30 hover:border-primary/60 cursor-pointer" : "border-muted"}`,
            onClick: () => {
              var _a;
              return isAdmin && ((_a = fileInputRef.current) == null ? void 0 : _a.click());
            },
            "data-ocid": "gallery.empty_state",
            children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Image, { className: "w-10 h-10 mx-auto mb-3 text-muted-foreground/40" }),
              isAdmin ? /* @__PURE__ */ jsxRuntimeExports.jsxs(jsxRuntimeExports.Fragment, { children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm font-medium text-muted-foreground", children: "Drop photos here or click to upload" }),
                /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-xs text-muted-foreground/60 mt-1", children: "JPEG, PNG, WebP supported" })
              ] }) : /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted-foreground", children: "No photos yet." })
            ]
          }
        ) : /* @__PURE__ */ jsxRuntimeExports.jsx("div", { onDrop: handleDrop, onDragOver: (e) => e.preventDefault(), children: /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4", children: [
          photos.map((photo, idx) => /* @__PURE__ */ jsxRuntimeExports.jsxs(
            motion.div,
            {
              initial: { opacity: 0, scale: 0.95 },
              whileInView: { opacity: 1, scale: 1 },
              viewport: { once: true },
              transition: { duration: 0.35, delay: idx * 0.06 },
              className: "group relative rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-shadow",
              "data-ocid": `gallery.item.${idx + 1}`,
              children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(
                  "img",
                  {
                    src: photo.dataUrl,
                    alt: photo.caption || `Gallery photo ${idx + 1}`,
                    className: "w-full aspect-[4/3] object-cover",
                    loading: "lazy"
                  }
                ),
                /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "bg-background/90 px-3 py-2", children: isAdmin && editCaptionId === photo.id ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1", children: [
                  /* @__PURE__ */ jsxRuntimeExports.jsx(
                    Input,
                    {
                      value: captionDraft,
                      onChange: (e) => setCaptionDraft(e.target.value),
                      className: "h-7 text-xs",
                      autoFocus: true,
                      onKeyDown: (e) => {
                        if (e.key === "Enter") saveCaption(photo.id);
                        if (e.key === "Escape") setEditCaptionId(null);
                      },
                      "data-ocid": `gallery.caption.input.${idx + 1}`
                    }
                  ),
                  /* @__PURE__ */ jsxRuntimeExports.jsx(
                    Input,
                    {
                      value: captionDraftBn,
                      onChange: (e) => setCaptionDraftBn(e.target.value),
                      className: "h-7 text-xs",
                      lang: "bn",
                      style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" },
                      "aria-label": "Bangla image caption"
                    }
                  ),
                  /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-2", children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { type: "button", size: "sm", onClick: () => saveCaption(photo.id), children: "Save" }),
                    /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { type: "button", size: "sm", variant: "ghost", onClick: () => setEditCaptionId(null), children: "Cancel" })
                  ] })
                ] }) : /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between gap-1", children: [
                  /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "min-w-0", children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-xs text-muted-foreground truncate", children: photo.caption || "" }),
                    photo.captionBn && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-xs text-muted-foreground truncate", lang: "bn", children: photo.captionBn })
                  ] }),
                  isAdmin && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity", children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx(
                      "button",
                      {
                        type: "button",
                        onClick: () => startEditCaption(photo),
                        className: "p-1 rounded hover:bg-muted transition-colors",
                        "aria-label": "Edit caption",
                        "data-ocid": `gallery.edit_button.${idx + 1}`,
                        children: /* @__PURE__ */ jsxRuntimeExports.jsx(Pencil, { className: "w-3 h-3 text-primary" })
                      }
                    ),
                    /* @__PURE__ */ jsxRuntimeExports.jsx(
                      "button",
                      {
                        type: "button",
                        onClick: () => handleDelete(photo.id),
                        className: "p-1 rounded hover:bg-destructive/10 transition-colors",
                        "aria-label": "Delete photo",
                        "data-ocid": `gallery.delete_button.${idx + 1}`,
                        children: /* @__PURE__ */ jsxRuntimeExports.jsx(Trash2, { className: "w-3 h-3 text-destructive" })
                      }
                    )
                  ] })
                ] }) })
              ]
            },
            photo.id
          )),
          isAdmin && /* @__PURE__ */ jsxRuntimeExports.jsxs(
            motion.div,
            {
              initial: { opacity: 0 },
              animate: { opacity: 1 },
              className: "border-2 border-dashed border-primary/30 rounded-2xl aspect-[4/3] flex flex-col items-center justify-center gap-2 cursor-pointer hover:border-primary/60 hover:bg-primary/5 transition-colors text-muted-foreground",
              onClick: () => {
                var _a;
                return (_a = fileInputRef.current) == null ? void 0 : _a.click();
              },
              "data-ocid": "gallery.add_more.button",
              children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(Upload, { className: "w-6 h-6" }),
                /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-xs font-medium", children: "Add more" })
              ]
            }
          )
        ] }) })
      ] })
    }
  );
}
function StarRating({
  value,
  onChange
}) {
  return /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex gap-0.5", children: [1, 2, 3, 4, 5].map((n) => /* @__PURE__ */ jsxRuntimeExports.jsx(
    "button",
    {
      type: "button",
      onClick: () => onChange == null ? void 0 : onChange(n),
      className: `transition-colors ${onChange ? "cursor-pointer hover:scale-110" : "cursor-default"}`,
      "aria-label": `Rate ${n} stars`,
      children: /* @__PURE__ */ jsxRuntimeExports.jsx(
        Star,
        {
          className: `w-4 h-4 ${n <= value ? "fill-amber-400 text-amber-400" : "text-muted-foreground/30"}`
        }
      )
    },
    n
  )) });
}
const emptyForm = { patientName: "", patientNameBn: "", quote: "", quoteBn: "", rating: 5, date: "" };
function TestimonialsSection({
  isAdmin
}) {
  const {
    config,
    updateTestimonials,
    isLoading,
    isError,
    error,
    isSaving
  } = useSiteConfig();
  const { testimonials, heading } = config.testimonialsSection;
  const [editHeading, setEditHeading] = reactExports.useState(false);
  const [headingDraft, setHeadingDraft] = reactExports.useState(heading);
  const [headingDraftBn, setHeadingDraftBn] = reactExports.useState(config.testimonialsSection.headingBn ?? "");
  const [dialogOpen, setDialogOpen] = reactExports.useState(false);
  const [editId, setEditId] = reactExports.useState(null);
  const [form, setForm] = reactExports.useState(emptyForm);
  reactExports.useEffect(() => {
    setHeadingDraft(heading);
  }, [heading]);
  reactExports.useEffect(() => {
    setHeadingDraftBn(config.testimonialsSection.headingBn ?? "");
  }, [config.testimonialsSection.headingBn]);
  const save = reactExports.useCallback(
    async (list) => {
      await updateTestimonials({ testimonials: list });
    },
    [updateTestimonials]
  );
  const openAdd = () => {
    setEditId(null);
    setForm(emptyForm);
    setDialogOpen(true);
  };
  const openEdit = (t) => {
    setEditId(t.id);
    setForm({
      patientName: t.patientName,
      patientNameBn: t.patientNameBn ?? "",
      quote: t.quote,
      quoteBn: t.quoteBn ?? "",
      rating: t.rating,
      date: t.date || ""
    });
    setDialogOpen(true);
  };
  const handleSave = async () => {
    if (!form.patientName.trim() || !form.quote.trim()) {
      ue.error("Name and quote are required.");
      return;
    }
    if (editId) {
      const updated = testimonials.map(
        (t) => t.id === editId ? { ...t, ...form } : t
      );
      try {
        await save(updated);
        ue.success("Testimonial updated.");
      } catch (saveError) {
        ue.error(
          saveError instanceof Error ? `Could not update testimonial: ${saveError.message}` : "Could not update testimonial."
        );
        return;
      }
    } else {
      const newT = {
        id: Date.now().toString(36),
        ...form
      };
      try {
        await save([...testimonials, newT]);
        ue.success("Testimonial added.");
      } catch (saveError) {
        ue.error(
          saveError instanceof Error ? `Could not add testimonial: ${saveError.message}` : "Could not add testimonial."
        );
        return;
      }
    }
    setDialogOpen(false);
  };
  const handleDelete = async (id) => {
    try {
      await save(testimonials.filter((t) => t.id !== id));
      ue.success("Testimonial removed.");
    } catch (saveError) {
      ue.error(
        saveError instanceof Error ? `Could not remove testimonial: ${saveError.message}` : "Could not remove testimonial."
      );
    }
  };
  const saveHeading = async () => {
    const h = headingDraft.trim();
    try {
      await updateTestimonials({ heading: h, headingBn: headingDraftBn.trim() });
      setEditHeading(false);
      ue.success("Heading updated.");
    } catch (saveError) {
      ue.error(
        saveError instanceof Error ? `Could not update heading: ${saveError.message}` : "Could not update heading."
      );
    }
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsxs(
    "section",
    {
      id: "testimonials",
      className: "py-16 px-4 sm:px-6 bg-blue-50/40 border-y border-blue-100",
      "data-ocid": "testimonials.section",
      children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "max-w-6xl mx-auto", children: [
          isLoading && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mb-4 text-sm text-muted-foreground", role: "status", children: "Loading testimonials from the server…" }),
          isError && /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "mb-4 text-sm text-destructive", role: "alert", children: [
            "Could not load saved testimonials",
            error instanceof Error ? `: ${error.message}` : "."
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs(
            motion.div,
            {
              initial: { opacity: 0, y: 20 },
              whileInView: { opacity: 1, y: 0 },
              viewport: { once: true },
              transition: { duration: 0.5 },
              className: "mb-10",
              children: [
                /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between flex-wrap gap-3 mb-2", children: [
                  /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center gap-3", children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "w-9 h-9 rounded-xl bg-amber-100 flex items-center justify-center", children: /* @__PURE__ */ jsxRuntimeExports.jsx(MessageSquareQuote, { className: "w-5 h-5 text-amber-600" }) }),
                    editHeading ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center gap-2", children: [
                      /* @__PURE__ */ jsxRuntimeExports.jsx(
                        Input,
                        {
                          value: headingDraft,
                          onChange: (e) => setHeadingDraft(e.target.value),
                          className: "text-lg font-bold h-9 w-64",
                          "data-ocid": "testimonials.heading.input",
                          autoFocus: true
                        }
                      ),
                      /* @__PURE__ */ jsxRuntimeExports.jsx(
                        Input,
                        {
                          value: headingDraftBn,
                          onChange: (e) => setHeadingDraftBn(e.target.value),
                          className: "h-9 w-64",
                          style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" },
                          "aria-label": "Bangla testimonial heading",
                          lang: "bn"
                        }
                      ),
                      /* @__PURE__ */ jsxRuntimeExports.jsx(
                        Button,
                        {
                          size: "sm",
                          onClick: saveHeading,
                          disabled: isSaving,
                          "data-ocid": "testimonials.heading.save_button",
                          children: "Save"
                        }
                      ),
                      /* @__PURE__ */ jsxRuntimeExports.jsx(
                        Button,
                        {
                          size: "sm",
                          variant: "ghost",
                          onClick: () => setEditHeading(false),
                          children: "Cancel"
                        }
                      )
                    ] }) : /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center gap-2", children: [
                      /* @__PURE__ */ jsxRuntimeExports.jsx("h2", { className: "font-display text-2xl font-bold text-foreground", children: heading }),
                      isAdmin && /* @__PURE__ */ jsxRuntimeExports.jsx(
                        "button",
                        {
                          type: "button",
                          onClick: () => {
                            setHeadingDraft(heading);
                            setEditHeading(true);
                          },
                          className: "p-1 rounded hover:bg-muted transition-colors",
                          "aria-label": "Edit heading",
                          "data-ocid": "testimonials.heading.edit_button",
                          children: /* @__PURE__ */ jsxRuntimeExports.jsx(Pencil, { className: "w-3.5 h-3.5 text-muted-foreground" })
                        }
                      )
                    ] })
                  ] }),
                  isAdmin && /* @__PURE__ */ jsxRuntimeExports.jsxs(
                    Button,
                    {
                      size: "sm",
                      onClick: openAdd,
                      className: "gap-1.5",
                      "data-ocid": "testimonials.add_button",
                      children: [
                        /* @__PURE__ */ jsxRuntimeExports.jsx(Plus, { className: "w-4 h-4" }),
                        "Add Testimonial"
                      ]
                    }
                  )
                ] }),
                config.testimonialsSection.headingBn && !editHeading && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-1 text-lg text-foreground", lang: "bn", style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" }, children: config.testimonialsSection.headingBn }),
                /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted-foreground text-sm", children: testimonials.length > 0 ? "Real feedback from our patients." : "" })
              ]
            }
          ),
          testimonials.length === 0 ? /* @__PURE__ */ jsxRuntimeExports.jsxs(
            "div",
            {
              className: "text-center py-16 text-muted-foreground",
              "data-ocid": "testimonials.empty_state",
              children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(MessageSquareQuote, { className: "w-10 h-10 mx-auto mb-3 opacity-30" }),
                /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm", children: "No testimonials yet." }),
                isAdmin && /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", className: "mt-4", onClick: openAdd, children: "Add First Testimonial" })
              ]
            }
          ) : /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5", children: testimonials.map((t, idx) => /* @__PURE__ */ jsxRuntimeExports.jsx(
            motion.div,
            {
              initial: { opacity: 0, y: 16 },
              whileInView: { opacity: 1, y: 0 },
              viewport: { once: true },
              transition: { duration: 0.4, delay: idx * 0.07 },
              "data-ocid": `testimonials.item.${idx + 1}`,
              children: /* @__PURE__ */ jsxRuntimeExports.jsx(Card, { className: "h-full border border-amber-100 shadow-sm hover:shadow-md transition-shadow", children: /* @__PURE__ */ jsxRuntimeExports.jsxs(CardContent, { className: "p-5 flex flex-col h-full", children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(StarRating, { value: t.rating }),
                /* @__PURE__ */ jsxRuntimeExports.jsxs("blockquote", { className: "mt-3 text-sm text-foreground/80 leading-relaxed flex-1 italic", children: [
                  "“",
                  t.quote,
                  "”"
                ] }),
                t.quoteBn && /* @__PURE__ */ jsxRuntimeExports.jsx("blockquote", { className: "mt-2 text-sm text-foreground/80 leading-relaxed", lang: "bn", style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" }, children: t.quoteBn }),
                /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "mt-4 flex items-center justify-between", children: [
                  /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm font-semibold text-foreground", children: t.patientName }),
                    t.patientNameBn && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted-foreground", lang: "bn", children: t.patientNameBn }),
                    t.date && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-xs text-muted-foreground", children: new Date(t.date).toLocaleDateString("en-BD", {
                      year: "numeric",
                      month: "short"
                    }) })
                  ] }),
                  isAdmin && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-1", children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx(
                      "button",
                      {
                        type: "button",
                        onClick: () => openEdit(t),
                        className: "p-1.5 rounded hover:bg-muted transition-colors",
                        "aria-label": "Edit",
                        "data-ocid": `testimonials.edit_button.${idx + 1}`,
                        children: /* @__PURE__ */ jsxRuntimeExports.jsx(SquarePen, { className: "w-3.5 h-3.5 text-primary" })
                      }
                    ),
                    /* @__PURE__ */ jsxRuntimeExports.jsx(
                      "button",
                      {
                        type: "button",
                        onClick: () => handleDelete(t.id),
                        className: "p-1.5 rounded hover:bg-destructive/10 transition-colors",
                        "aria-label": "Delete",
                        "data-ocid": `testimonials.delete_button.${idx + 1}`,
                        children: /* @__PURE__ */ jsxRuntimeExports.jsx(Trash2, { className: "w-3.5 h-3.5 text-destructive" })
                      }
                    )
                  ] })
                ] })
              ] }) })
            },
            t.id
          )) })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Dialog,
          {
            open: dialogOpen,
            onOpenChange: (v) => !v && setDialogOpen(false),
            children: /* @__PURE__ */ jsxRuntimeExports.jsxs(DialogContent, { className: "max-w-md", "data-ocid": "testimonials.dialog", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(DialogHeader, { children: /* @__PURE__ */ jsxRuntimeExports.jsx(DialogTitle, { children: editId ? "Edit Testimonial" : "Add Testimonial" }) }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-4 pt-2", children: [
                /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
                  /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "t-name", children: "Patient Name *" }),
                  /* @__PURE__ */ jsxRuntimeExports.jsx(
                    Input,
                    {
                      id: "t-name",
                      value: form.patientName,
                      onChange: (e) => setForm((f) => ({ ...f, patientName: e.target.value })),
                      placeholder: "e.g. Rahim Uddin",
                      "data-ocid": "testimonials.name.input"
                    }
                  )
                ] }),
                /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
                  /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "t-name-bn", children: "Patient Name (Bangla)" }),
                  /* @__PURE__ */ jsxRuntimeExports.jsx(
                    Input,
                    {
                      id: "t-name-bn",
                      value: form.patientNameBn,
                      onChange: (e) => setForm((f) => ({ ...f, patientNameBn: e.target.value })),
                      lang: "bn",
                      style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" }
                    }
                  )
                ] }),
                /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
                  /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "t-quote", children: "Quote *" }),
                  /* @__PURE__ */ jsxRuntimeExports.jsx(
                    Textarea,
                    {
                      id: "t-quote",
                      value: form.quote,
                      onChange: (e) => setForm((f) => ({ ...f, quote: e.target.value })),
                      placeholder: "Patient's feedback...",
                      rows: 3,
                      "data-ocid": "testimonials.quote.textarea"
                    }
                  )
                ] }),
                /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
                  /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "t-quote-bn", children: "Quote (Bangla)" }),
                  /* @__PURE__ */ jsxRuntimeExports.jsx(
                    Textarea,
                    {
                      id: "t-quote-bn",
                      value: form.quoteBn,
                      onChange: (e) => setForm((f) => ({ ...f, quoteBn: e.target.value })),
                      rows: 3,
                      lang: "bn",
                      style: { fontFamily: "'Noto Sans Bengali', Arial, sans-serif" }
                    }
                  )
                ] }),
                /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
                  /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Rating" }),
                  /* @__PURE__ */ jsxRuntimeExports.jsx(
                    StarRating,
                    {
                      value: form.rating,
                      onChange: (v) => setForm((f) => ({ ...f, rating: v }))
                    }
                  )
                ] }),
                /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-1.5", children: [
                  /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: "t-date", children: "Date (optional)" }),
                  /* @__PURE__ */ jsxRuntimeExports.jsx(
                    Input,
                    {
                      id: "t-date",
                      type: "date",
                      value: form.date,
                      onChange: (e) => setForm((f) => ({ ...f, date: e.target.value })),
                      "data-ocid": "testimonials.date.input"
                    }
                  )
                ] }),
                /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-3 pt-1", children: [
                  /* @__PURE__ */ jsxRuntimeExports.jsx(
                    Button,
                    {
                      variant: "outline",
                      className: "flex-1",
                      onClick: () => setDialogOpen(false),
                      "data-ocid": "testimonials.cancel_button",
                      children: "Cancel"
                    }
                  ),
                  /* @__PURE__ */ jsxRuntimeExports.jsx(
                    Button,
                    {
                      className: "flex-1",
                      onClick: handleSave,
                      disabled: isSaving,
                      "data-ocid": "testimonials.submit_button",
                      children: editId ? "Save Changes" : "Add Testimonial"
                    }
                  )
                ] })
              ] })
            ] })
          }
        )
      ]
    }
  );
}
export {
  AdminVideoLibrary as A,
  GallerySection as G,
  Image as I,
  MessageSquareQuote as M,
  SquarePen as S,
  TestimonialsSection as T,
  AdminFrontPagePanel as a,
  learningVideoService as l,
  useSiteConfig as u
};
