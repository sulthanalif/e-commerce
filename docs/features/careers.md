# Fitur: Karir (Careers)

## Deskripsi

Sistem lowongan kerja publik. Admin bisa buat job posting, publik bisa lamar langsung dari website. HRD menerima notifikasi email tiap lamaran masuk.

---

## Files

| Komponen | Path |
|----------|------|
| Controller (admin) | `app/Http/Controllers/Careers/JobCategoryController.php` |
| Controller (admin) | `app/Http/Controllers/Careers/JobPostingController.php` |
| Controller (admin) | `app/Http/Controllers/Careers/JobApplicationController.php` |
| Controller (publik) | `app/Http/Controllers/Frontend/CareerController.php` |
| Controller (setting) | `app/Http/Controllers/Settings/CareerSettingController.php` |
| Service | `app/Services/JobCategoryService.php` |
| Service | `app/Services/JobPostingService.php` |
| Service | `app/Services/JobApplicationService.php` |
| Model | `app/Models/JobCategory.php` |
| Model | `app/Models/JobPosting.php` |
| Model | `app/Models/JobApplication.php` |
| Vue (admin) | `resources/js/pages/careers/` |

---

## Struktur

```
JobCategory
└── JobPosting
    ├── title, description (rich text)
    ├── location, type (fulltime/parttime/contract/intern)
    ├── salary_min, salary_max (nullable)
    ├── requirements, benefits
    ├── is_active, expired_at
    └── JobApplication (hasMany)
        ├── applicant_name, email, phone
        ├── cv_file_path
        ├── cover_letter
        ├── status: pending|reviewing|interview|accepted|rejected
        ├── interview_date, interview_notes
        └── status_updated_by → User (admin yang update)
```

---

## Route Publik

| Route Name | URL | Deskripsi |
|-----------|-----|-----------|
| `careers.index` | GET `/careers` | Daftar lowongan |
| `careers.show` | GET `/careers/{slug}` | Detail lowongan |
| `careers.apply` | POST `/careers/{id}/apply` | Submit lamaran |

**Penting:** Route exact (`/careers`, `POST /careers/{id}/apply`) harus didefinisikan SEBELUM wildcard `/careers/{slug}` di `routes/web.php`.

---

## Notifikasi Email

- Saat lamaran baru masuk → email ke `career_hrd_email` (StoreSetting)
- Saat status lamaran berubah → email ke pelamar

---

## Bulk Status Update

Admin bisa update status banyak lamaran sekaligus:
`POST /careers/job-applications/bulk-status` → `JobApplicationController@bulkStatus`

---

## Permission yang Dibutuhkan

| Aksi | Permission |
|------|-----------|
| Lihat lowongan admin | `job-posting-page` |
| Kelola kategori | `job-category-create/edit/delete` |
| Kelola posting | `job-posting-create/edit/delete` |
| Lihat lamaran | `job-application-page` |
| Update lamaran | `job-application-edit` |
| Hapus lamaran | `job-application-delete` |
| Lihat setelan karir | `career-setting-page` |
| Edit setelan karir | `career-setting-edit` |

---

## Setting

| Key (StoreSetting) | Deskripsi |
|-----------|-----------|
| `career_hrd_email` | Email HRD penerima notifikasi lamaran |

---

## Gambar di Editor Lowongan

Editor deskripsi, persyaratan, dan benefit meng-upload gambar ke `POST /careers/job-postings/upload-image` (`careers.job-postings.upload-image`, butuh `job-posting-create` atau `job-posting-edit`). File disimpan sebagai WebP di `storage/careers/content/`, HTML hanya menyimpan URL relatif `/storage/...`.
