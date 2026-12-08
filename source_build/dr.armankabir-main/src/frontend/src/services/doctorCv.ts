import { get, post, upload } from "@/lib/apiClient";

export interface DoctorCvEntry {
  id?: number;
  degree?: string;
  institution?: string;
  year?: string;
  title?: string;
  period?: string;
  text?: string;
  display_order: number;
  is_visible: number | boolean;
}

export interface DoctorCv {
  id?: number;
  doctor_id?: number|null;
  doctor_profile_id?: number|null;
  doctor_key: string;
  doctor_name_en: string;
  doctor_name_bn?: string | null;
  pdf_path?: string | null;
  is_published: number | boolean;
  is_visible: number | boolean;
  display_order: number;
  qualifications: DoctorCvEntry[];
  experience: DoctorCvEntry[];
  publications: DoctorCvEntry[];
  awards: DoctorCvEntry[];
  memberships: DoctorCvEntry[];
}

export const doctorCvService = {
  getPublic: (doctorKey: string) => get<DoctorCv>("/doctor-cv/get.php", { doctor_id: doctorKey }),
  getAdmin: (doctorKey: string) => get<DoctorCv>("/doctor-cv/admin-get.php", { doctor_id: doctorKey }),
  save: (cv: DoctorCv) => post<{ id:number; doctor_key:string }>("/doctor-cv/save.php", cv),
  remove: (doctorKey: string) => post<{ doctor_key:string }>("/doctor-cv/delete.php", { doctor_key: doctorKey }),
  migrate: (defaults: Record<string, unknown>) =>
    post<{ migrated: Record<string, number> }>("/doctor-cv/migrate.php", { defaults }),
  uploadPdf: (doctorKey: string, file: File) => {
    const form = new FormData();
    form.append("doctor_key", doctorKey);
    form.append("pdf", file);
    return upload<{ pdf_path:string }>("/doctor-cv/upload-pdf.php", form);
  },
  deletePdf: (doctorKey: string) => post<{ doctor_key:string }>("/doctor-cv/delete-pdf.php", { doctor_key: doctorKey }),
};
