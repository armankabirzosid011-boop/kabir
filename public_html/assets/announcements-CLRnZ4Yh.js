import { az as upload, an as post, al as get } from "./index-f_5Gjv8U.js";
const announcementService = {
  listPublic: () => get("/announcements/public.php"),
  listAdmin: () => get("/announcements/admin-list.php"),
  save: (record) => post("/announcements/save.php", record),
  remove: (id) => post("/announcements/delete.php", { id }),
  publish: (id, is_published) => post("/announcements/publish.php", { id, is_published }),
  toggle: (id, is_enabled) => post("/announcements/toggle.php", { id, is_enabled }),
  uploadImage: (file) => {
    const form = new FormData();
    form.append("image", file);
    return upload("/announcements/upload-image.php", form);
  }
};
export {
  announcementService as a
};
