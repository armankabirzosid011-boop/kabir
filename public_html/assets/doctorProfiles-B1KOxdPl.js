import { ap as post, an as get } from "./index-Cah5h9x-.js";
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
