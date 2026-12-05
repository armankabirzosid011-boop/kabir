import { ad as post, a8 as get } from "./index-Ck9C6mg0.js";
const doctorProfileService = {
  publicList: () => get("/doctor-profiles/public-list.php"),
  publicDetail: (slug) => get("/doctor-profiles/public-detail.php", { slug }),
  adminList: () => get("/doctor-profiles/admin-list.php"),
  save: (profile) => post("/doctor-profiles/save.php", profile),
  status: (id, action) => post("/doctor-profiles/status.php", { id, action }),
  migrate: (profiles) => post("/doctor-profiles/migrate.php", { profiles })
};
export {
  doctorProfileService as d
};
