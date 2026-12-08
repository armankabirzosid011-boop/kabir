import { p as post, ar as upload, g as get } from "./index-n1gzhbe0.js";
const doctorProfileService = {
  publicList: () => get("/doctor-profiles/public-list.php"),
  publicDetail: (slug) => get("/doctor-profiles/public-detail.php", { slug }),
  adminList: () => get("/doctor-profiles/admin-list.php"),
  save: (profile) => post("/doctor-profiles/save.php", profile),
  status: (id, action) => post("/doctor-profiles/status.php", { id, action }),
  migrate: (profiles) => post("/doctor-profiles/migrate.php", { profiles }),
  uploadPhoto: (file) => {
    const form = new FormData();
    form.append("photo", file);
    return upload("/doctor-profiles/upload-photo.php", form);
  },
  permanentDelete: (id) => post("/doctor-profiles/permanent-delete.php", { id, confirm: true }),
  saveChamber: (chamber) => post("/doctor-profiles/chamber-save.php", chamber)
};
export {
  doctorProfileService as d
};
