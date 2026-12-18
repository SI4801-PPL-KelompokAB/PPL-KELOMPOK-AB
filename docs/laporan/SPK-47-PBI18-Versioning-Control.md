# Laporan Versioning Control & Implementasi PBI18 — Pengelolaan & Verifikasi Sertifikasi Praktik Dokter (STR/SIP)

**Nama:** Maulana Mahardika  
**NIM:** [Isi NIM anggota]  
**Kelas:** SI-4801  
**Tanggal:** Senin, 30 November 2026  
**Kelompok:** Kelompok AB — Bonamu (Sistem Antrean dan Layanan Klinik)  
**Sprint:** Sprint 2

---

## 1. Informasi PBI, Branch, dan AI Tool

| Keterangan | Isi |
|---|---|
| PBI yang Dikerjakan | PBI18 (SPK-47) — Pengelolaan & Verifikasi Sertifikasi Praktik Dokter (STR/SIP) |
| Issue Jira | SPK-47 |
| Aktor | Dokter (pengaju), Admin (verifikator) |
| Repository GitHub | SI4801-PPL-KelompokAB/PPL-KELOMPOK-AB |
| Branch Fitur | `SPK-47-pbi-18-Pengelolaan-dan-Verifikasi-Sertifikasi-Praktik-Dokter-(STR/SIP)` (berbasis `origin/develop`) |
| Target PR | `develop` |
| AI Pilihan Perkuliahan | [Isi AI yang digunakan] |

## 2. Versioning Control

| No | Tanggal | Commit / Branch | Perubahan Utama | Status |
|---|---|---|---|---|
| 1 | 30 Nov 2026 | `ef17b83` — feat(PBI18) | `doctor_certifications`, `DoctorCertification`, `CertificationService`, request validation, controller dokter/admin, views, routes, rule `DokterTerverifikasi`, integrasi jadwal praktik | Implementasi selesai; di-push ke branch feature |
| 2 | 30 Nov 2026 | `5a8ad62` — SPK-47 tambah laporan PBI18 | Laporan implementasi PBI18 (Markdown) | Laporan lokal; belum di-push |
| 3 | 30 Nov 2026 | `e5d71ab` — SPK-47 tambah laporan PBI18 versi DOCX dan PDF | Versi laporan DOCX/PDF | Laporan lokal; belum di-push |

**Catatan:** Pengujian otomatis tidak disertakan pada laporan ini dan akan dikerjakan pada tahap berikutnya.

## 3. Bukti Commit GitHub (Tangkap Layar)

**Keterangan Commit**

| Commit | Author | Branch | Pesan | Hash |
|---|---|---|---|---|
| Commit Implementasi PBI18 | [Isi author GitHub] | `SPK-47-pbi-18-Pengelolaan-dan-Verifikasi-Sertifikasi-Praktik-Dokter-(STR/SIP)` | `feat(PBI18): pengelolaan & verifikasi sertifikasi praktik dokter (STR/SIP)` | `ef17b83` |

*(Lampirkan tangkap layar commit GitHub di sini bila diperlukan; tangkap layar tidak disertakan pada versi ini.)*

## 4. Prompting Menggunakan AI

Contoh pola prompting yang digunakan:

> "Kerjakan PBI18 SPK-47 pada branch `SPK-47-pbi-18-...`. Implementasikan pengelolaan & verifikasi sertifikasi praktik dokter STR/SIP: dokter mengunggah sertifikat, admin verifikasi/menolak dengan alasan, status `pending` → `verified`/`rejected`, dokter boleh mengajukan ulang bila `rejected`, dan jadwal praktik hanya untuk dokter `verified` yang masih berlaku. Hanya implementasi; pengujian otomatis dikerjakan nanti."

## 5. Hasil Output Prompting dari Penggunaan AI (Implementasi)

### 5.1 Tujuan

Menyediakan alur pengajuan dan verifikasi dokumen legalitas praktik dokter (STR/SIP). Pengajuan diproses oleh dokter, diverifikasi oleh admin, dan hanya dokter yang sertifikatnya terverifikasi serta masih berlaku yang boleh dimasukkan ke dalam jadwal praktik.

### 5.2 Proses Bisnis yang Diimplementasikan

| No | Proses | Implementasi |
|---|---|---|
| a | Dokter membuka halaman sertifikasi | `GET /dokter/sertifikasi`, controller `Dokter\SertifikasiController@index` |
| b | Halaman menampilkan form unggah dan tabel riwayat | View `resources/views/dokter/sertifikasi/index.blade.php` (Bootstrap 5) |
| c | Dokter mengisi jenis (STR/SIP), nomor, tanggal berlaku, dan mengunggah berkas | Form `POST /dokter/sertifikasi` dengan input `jenis`, `nomor`, `tanggal_berlaku`, `file` |
| d | Sistem memvalidasi field wajib, format berkas, ukuran, keunikan nomor, dan masa berlaku | `StoreDoctorCertificationRequest` + `CertificationService` |
| e | Berkas disimpan dan pengajuan dicatat berstatus `pending` | `storage/app/public/sertifikasi-dokter`, tabel `doctor_certifications` |
| f | Error ditampilkan sesuai penyebabnya | Alert validasi pada `resources/views/layouts/app.blade.php` |
| g | Admin membuka halaman verifikasi | `GET /admin/sertifikasi`, controller `Admin\SertifikasiController@index` |
| h | Daftar pengajuan ditampilkan dengan `pending` paling atas | `orderByRaw("FIELD(status,'pending','verified','rejected')")` |
| i | Admin dapat melihat pratinjau dokumen | Tautan `/storage/{{ $file_path }}` (setelah `php artisan storage:link`) |
| j | Admin menyetujui pengajuan | `POST /admin/sertifikasi/{id}/setujui` → status `verified`, `verified_by`, `verified_at` |
| k | Admin menolak pengajuan dengan alasan wajib | `POST /admin/sertifikasi/{id}/tolak` → status `rejected`, `catatan_admin` |
| l | Dokter melihat status dan catatan admin, lalu dapat mengajukan ulang | Riwayat pada view dokter; rule unik mengabaikan baris berstatus `rejected` |
| m | Form jadwal praktik hanya menampilkan dokter terverifikasi dan masih berlaku | `Doctor::scopeTerverifikasi()` + rule `App\Rules\DokterTerverifikasi` |

### 5.3 Perubahan Basis Data

Tabel baru `doctor_certifications`:

| Kolom | Keterangan |
|---|---|
| `id` | Primary key |
| `doctor_id` | Foreign key ke tabel `doctors` |
| `jenis` | `STR` atau `SIP` |
| `nomor` | Nomor sertifikat, unik untuk pengajuan aktif |
| `tanggal_berlaku` | Tanggal akhir masa berlaku |
| `file_path` | Path berkas di disk `public` |
| `status` | `pending`, `verified`, atau `rejected` |
| `catatan_admin` | Alasan penolakan (nullable) |
| `verified_by` | ID admin yang memverifikasi (nullable) |
| `verified_at` | Waktu verifikasi (nullable) |
| `created_at`, `updated_at` | Timestamp |

Migration: `database/migrations/2026_11_30_000001_create_doctor_certifications_table.php`. Kolom lama `doctors.nomor_sip` tidak diubah.

### 5.4 Endpoint yang Ditambahkan

| Method | URL | Nama route | Hak akses |
|---|---|---|---|
| GET | `/dokter/sertifikasi` | `dokter.sertifikasi.index` | `dokter` |
| POST | `/dokter/sertifikasi` | `dokter.sertifikasi.store` | `dokter` |
| GET | `/admin/sertifikasi` | `admin.sertifikasi.index` | `admin` |
| POST | `/admin/sertifikasi/{id}/setujui` | `admin.sertifikasi.setujui` | `admin` |
| POST | `/admin/sertifikasi/{id}/tolak` | `admin.sertifikasi.tolak` | `admin` |

### 5.5 Aturan Validasi dan Pesan

| Kondisi | Pesan yang ditampilkan |
|---|---|
| Pengajuan berhasil | `Sertifikat berhasil diajukan` |
| Jenis kosong | `Jenis sertifikat wajib dipilih.` |
| Nomor kosong | `Nomor sertifikat wajib diisi.` |
| Nomor sudah terdaftar | `Nomor sertifikat sudah terdaftar.` |
| Format berkas bukan pdf/jpg/jpeg/png (termasuk video) | `File harus berformat PDF, JPG, JPEG, atau PNG. Video dan format lain tidak diizinkan.` |
| Ukuran berkas lebih dari 10 MB | `Ukuran file maksimal 10 MB.` |
| Tanggal berlaku sudah lewat | `Masa berlaku sertifikat sudah habis.` |
| Berkas belum diunggah | `Dokumen sertifikat wajib diunggah.` |
| Alasan penolakan kosong | `Alasan penolakan wajib diisi.` |
| Verifikasi berhasil | `Sertifikasi dokter berhasil diverifikasi.` |
| Penolakan berhasil | `Sertifikasi dokter ditolak.` |

Aturan tambahan: nomor sertifikat unik hanya untuk pengajuan `pending`/`verified`; baris `rejected` tidak ikut dicek sehingga dokter boleh mengajukan ulang dengan nomor yang sama.

### 5.6 Alur Status

```text
[dokter mengajukan] -> pending
                         |-- admin setujui  -> verified (verified_by, verified_at)
                         `-- admin tolak    -> rejected (catatan_admin wajib)
rejected -> [dokter ajukan ulang] -> pending
```

Status `verified` hanya dianggap aktif bila `tanggal_berlaku` belum lewat.

### 5.7 Integrasi dengan Jadwal Praktik

- `Doctor::scopeTerverifikasi()` menyaring dokter yang memiliki sertifikat `verified` dengan `tanggal_berlaku >= today`.
- `DoctorScheduleController@create` dan `@edit` memakai scope tersebut sehingga dropdown dokter hanya berisi dokter yang memenuhi syarat.
- `StoreDoctorScheduleRequest` dan `UpdateDoctorScheduleRequest` memakai rule `DokterTerverifikasi` sebagai pengaman di sisi server, bukan hanya di tampilan.

### 5.8 Berkas Implementasi

| Lapisan | File |
|---|---|
| Migration | `database/migrations/2026_11_30_000001_create_doctor_certifications_table.php` |
| Model | `app/Models/DoctorCertification.php`, `app/Models/Doctor.php` |
| Service | `app/Services/CertificationService.php` |
| Rule | `app/Rules/DokterTerverifikasi.php` |
| Form Request | `app/Http/Requests/Dokter/StoreDoctorCertificationRequest.php`, `app/Http/Requests/Admin/RejectDoctorCertificationRequest.php`, `app/Http/Requests/Admin/{Store,Update}DoctorScheduleRequest.php` |
| Controller | `app/Http/Controllers/Dokter/SertifikasiController.php`, `app/Http/Controllers/Admin/SertifikasiController.php`, `app/Http/Controllers/DoctorScheduleController.php` |
| View | `resources/views/dokter/sertifikasi/index.blade.php`, `resources/views/admin/sertifikasi/index.blade.php`, `resources/views/layouts/app.blade.php` |
| Route | `routes/web.php` |

Menu **Sertifikasi** ditambahkan ke navbar untuk peran `dokter` dan `admin`.

## 6. Catatan Implementasi

1. Tabel `doctor_certifications` dibuat terpisah; kolom lama `doctors.nomor_sip` tidak diubah. Sesuai `AGENTS.md` butir 8, migration baru ini perlu dikonfirmasi kepada Galih selaku pemilik migration.
2. Ekstensi PHP `zip` diaktifkan di `php.ini` agar unggah berkas dan Composer bekerja.
3. `php artisan storage:link` diperlukan agar tautan pratinjau dokumen dapat diakses.
4. Untuk demo, akun dokter harus memiliki baris profil di tabel `doctors`; dapat dibuat dengan `php artisan db:seed --class=KonsultasiSeeder`.
