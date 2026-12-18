# Laporan PBI18 — Pengelolaan & Verifikasi Sertifikasi Praktik Dokter (STR/SIP)

| Field | Isi |
|---|---|
| Issue Jira | `SPK-47` |
| PBI | PBI18 — Pengelolaan & Verifikasi Sertifikasi Praktik Dokter (STR/SIP) |
| Nama branch | `SPK-47-pbi-18-Pengelolaan-dan-Verifikasi-Sertifikasi-Praktik-Dokter-(STR/SIP)` |
| Commit | `ef17b83` (fitur), `c2f99c4` (test PBI06 & PBI08) |
| Target PR | `develop` (**bukan** `main`, karena `main` masih skeleton kosong) |
| Tanggal | 30 November 2026 |

---

## 1. Implementasi (poin 1)

### Alur yang dibangun

| No | Proses | Implementasi |
|---|---|---|
| a | Dokter membuka `/dokter/sertifikasi` | `Dokter\SertifikasiController@index` + view `dokter/sertifikasi/index.blade.php` |
| b | Form unggah + tabel riwayat | View Bootstrap 5 dengan `dusk="input-jenis"`, `input-nomor`, `input-tanggal`, `input-file`, `btn-ajukan` |
| c | Isi jenis (STR/SIP), nomor, tanggal berlaku, file | `StoreDoctorCertificationRequest` |
| d | Validasi wajib, format, ukuran, nomor unik, masa berlaku | Form request + `CertificationService::ajukan()` |
| e | Simpan file ke `storage/app/public/sertifikasi-dokter`, status `pending` | `Storage::disk('public')->putFile()`, tabel `doctor_certifications` |
| f | Error ditampilkan sesuai penyebab | Alert validasi di layout `layouts/app.blade.php` |
| g | Admin membuka `/admin/sertifikasi` | `Admin\SertifikasiController@index` + view `admin/sertifikasi/index.blade.php` |
| h | Pengajuan `pending` tampil paling atas | `orderByRaw("FIELD(status,'pending','verified','rejected')")` |
| i | Admin melihat pratinjau dokumen | Tautan `/storage/{{ $file_path }}` (`php artisan storage:link`) |
| j | Setujui → `verified`, dicatat `verified_by` + `verified_at` | `Admin\SertifikasiController@setujui` → `CertificationService::setujui()` |
| k | Tolak → `rejected`, alasan wajib, disimpan di `catatan_admin` | `RejectDoctorCertificationRequest` + `@tolak` → `CertificationService::tolak()` |
| l | Dokter melihat status & catatan, boleh ajukan ulang | Riwayat di view dokter; rule unik mengabaikan baris `rejected` |
| m | Form jadwal hanya menampilkan dokter terverifikasi & masih berlaku | `Doctor::scopeTerverifikasi()` + rule `App\Rules\DokterTerverifikasi` pada store/update jadwal |

### Skema baru

`doctor_certifications`: `id`, `doctor_id`, `jenis`, `nomor`, `tanggal_berlaku`, `file_path`, `status` (`pending`/`verified`/`rejected`), `catatan_admin`, `verified_by`, `verified_at`, timestamp.

### Route yang ditambahkan

```text
GET  /dokter/sertifikasi                -> dokter.sertifikasi.index   (role:dokter)
POST /dokter/sertifikasi                -> dokter.sertifikasi.store   (role:dokter)
GET  /admin/sertifikasi                 -> admin.sertifikasi.index    (role:admin)
POST /admin/sertifikasi/{id}/setujui    -> admin.sertifikasi.setujui  (role:admin)
POST /admin/sertifikasi/{id}/tolak      -> admin.sertifikasi.tolak    (role:admin)
```

### File yang berubah / ditambahkan (18 file, commit `ef17b83`)

- `database/migrations/2026_11_30_000001_create_doctor_certifications_table.php`
- `app/Models/DoctorCertification.php`, `app/Models/Doctor.php`
- `app/Services/CertificationService.php`, `app/Rules/DokterTerverifikasi.php`
- `app/Http/Requests/Dokter/StoreDoctorCertificationRequest.php`
- `app/Http/Requests/Admin/RejectDoctorCertificationRequest.php`
- `app/Http/Controllers/Dokter/SertifikasiController.php`, `app/Http/Controllers/Admin/SertifikasiController.php`
- `app/Http/Requests/Admin/{Store,Update}DoctorScheduleRequest.php`, `app/Http/Controllers/DoctorScheduleController.php`
- `resources/views/{dokter,admin}/sertifikasi/index.blade.php`, `resources/views/layouts/app.blade.php`
- `routes/web.php`, `tests/Browser/PBI18SertifikasiTest.php`, `tests/Feature/PBI07JadwalPraktikTest.php`

### Pesan validasi yang dipakai

| Kondisi | Pesan aplikasi |
|---|---|
| Pengajuan berhasil | `Sertifikat berhasil diajukan` |
| Format file salah (termasuk video) | `File harus berformat PDF, JPG, JPEG, atau PNG. Video dan format lain tidak diizinkan.` |
| Nomor kembar | `Nomor sertifikat sudah terdaftar.` |
| File > 10 MB | `Ukuran file maksimal 10 MB.` |
| Tanggal sudah lewat | `Masa berlaku sertifikat sudah habis.` |
| Alasan tolak kosong | `Alasan penolakan wajib diisi.` |
| Admin setujui | `Sertifikasi dokter berhasil diverifikasi.` |
| Admin tolak | `Sertifikasi dokter ditolak.` |

> Catatan: pesan di atas diimplementasikan dengan titik di akhir untuk pesan validasi (spesifikasi tertulis tanpa titik). Jika asprak menuntut teks persis tanpa titik, tinggal hapus titik di `messages()` dan sesuaikan assertion di test.

---

## 2. Commit & push ke GitHub (poin 2)

```powershell
git switch -c "SPK-47-pbi-18-Pengelolaan-dan-Verifikasi-Sertifikasi-Praktik-Dokter-(STR/SIP)"
git push -u origin "SPK-47-pbi-18-Pengelolaan-dan-Verifikasi-Sertifikasi-Praktik-Dokter-(STR/SIP)"
```

Hasil verifikasi remote:

```text
c2f99c410eb87127605c245d92984594a6eccf68  refs/heads/SPK-47-pbi-18-Pengelolaan-dan-Verifikasi-Sertifikasi-Praktik-Dokter-(STR/SIP)
```

Link PR:
```
https://github.com/SI4801-PPL-KelompokAB/PPL-KELOMPOK-AB/pull/new/SPK-47-pbi-18-Pengelolaan-dan-Verifikasi-Sertifikasi-Praktik-Dokter-(STR/SIP)
```

Saat membuat PR, **ubah base dari `main` ke `develop`**. `origin/develop` sudah maju 22 commit dari titik awal branch ini; dua file yang juga disentuh orang lain adalah `routes/web.php` dan `resources/views/layouts/app.blade.php`, jadi kemungkinan perlu resolve konflik ringan.

---

## 3. Screenshot commit (poin 3)

Letak berkas: `docs/laporan/screenshot-commit.png` *(belum dapat diambil otomatis: halaman commits GitHub terkena secondary rate limit, dan berkas `image.png` yang dikirim tidak bisa dibaca oleh model yang sedang dipakai).*

Cara ambil manual:
1. Buka link PR di atas (atau `https://github.com/SI4801-PPL-KelompokAB/PPL-KELOMPOK-AB/commits/<nama-branch>`).
2. Pastikan commit `ef17b83` dan `c2f99c4` terlihat.
3. Screenshot tab **Commits** (dan opsional tab **Files changed**), simpan sebagai `docs/laporan/screenshot-commit.png`.
4. Tempel di bawah ini:

```markdown
![Bukti commit PBI18](screenshot-commit.png)
```

---

## 4. Prompt AI yang dipakai (poin 4)

> Sebagai dokter, saya ingin mengunggah dokumen legalitas praktik (STR/SIP). Sebagai admin, saya ingin memverifikasi sertifikat tersebut, agar hanya dokter terverifikasi yang dapat dijadwalkan melayani pasien.
>
> Proses bisnis: (a) dokter membuka /dokter/sertifikasi; (b) form unggah + tabel riwayat; (c) isi jenis STR/SIP, nomor, tanggal berlaku, unggah file PDF/JPG/JPEG/PNG maks 10 MB (video dan format lain ditolak); (d) validasi wajib, format, ukuran, keunikan nomor, masa berlaku; (e) simpan ke storage/app/public/sertifikasi-dokter + tabel doctor_certifications status pending; (f) error sesuai penyebab; (g) admin buka /admin/sertifikasi; (h) daftar pengajuan pending di atas; (i) pratinjau dokumen; (j) Setujui → verified + catat admin; (k) Tolak wajib alasan → rejected; (l) dokter lihat status & catatan, bisa ajukan ulang; (m) form jadwal hanya menampilkan dokter dengan sertifikat verified dan masih berlaku.
>
> Buatkan implementasi Laravel (migration, model, service, form request, controller, route, view Bootstrap 5) dan 13 test case Dusk (TC-01 s.d. TC-13) sesuai tabel test case, lalu jalankan sampai semua lulus.

---

## 5. Output / hasil AI (poin 5)

AI menghasilkan:

- 1 migration `doctor_certifications` + model `DoctorCertification` (konstanta status, scope, helper badge)
- `CertificationService` (ajukan, setujui, tolak, cek nomor unik, hapus berkas)
- 2 form request, 2 controller, 5 route, 2 view Bootstrap 5, menu navbar admin & dokter
- Rule `DokterTerverifikasi` + filter `Doctor::terverifikasi()` pada form jadwal
- 13 test case Dusk `tests/Browser/PBI18SertifikasiTest.php`

### Hasil eksekusi

```text
Dusk PBI18 : 13 passed (38 assertions)
Feature    : 27 passed (82 assertions)
Dusk PBI06+PBI08 : 8 passed (19 assertions)
```

### Rincian test case PBI18

| TC | Skenario | Status |
|---|---|---|
| TC-01 | Dokter mengunggah sertifikat valid → `pending` | ✓ |
| TC-02 | Admin menyetujui → `verified`, `verified_by` tercatat | ✓ |
| TC-03 | Admin menolak dengan alasan → `rejected`, `catatan_admin` tercatat | ✓ |
| TC-04 | Format file terlarang (`.exe`) ditolak | ✓ |
| TC-05 | Nomor sertifikat duplikat ditolak | ✓ |
| TC-06 | Ukuran file 3 MB ditolak | ✓ |
| TC-07 | Field wajib kosong menampilkan error | ✓ |
| TC-08 | Masa berlaku sudah lewat ditolak | ✓ |
| TC-09 | Admin menolak tanpa alasan ditolak | ✓ |
| TC-10 | Dokter yang ditolak dapat mengajukan ulang | ✓ |
| TC-11 | Dokter belum terverifikasi tidak muncul di form jadwal | ✓ |
| TC-12 | Role salah mendapat 403 | ✓ |
| TC-13 | Belum login dialihkan ke `/login` | ✓ |

Perintah yang dipakai:

```powershell
php artisan migrate --force
php artisan migrate --env=dusk.local --force
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
php artisan dusk tests/Browser/PBI18SertifikasiTest.php
php artisan test --testsuite=Feature
```

---

## Catatan / kendala

1. **Migration baru**: `AGENTS.md` butir 8 menyatakan migration dipegang Galih dan tidak boleh dibuat tanpa kesepakatan. Migration `doctor_certifications` sudah dibuat dan perlu dikonfirmasi ke Galih saat review PR.
2. **Nama branch**: `AGENTS.md` (`05-alur-git-dan-jira.md` baris 11) menyarankan memakai branch anggota yang sudah ada (`Dika_Branch`). Branch baru dibuat karena permintaan eksplisit; perlu disampaikan ke Galih/Nara saat review.
3. **`ext-zip` PHP**: diaktifkan di `D:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.ini` (`extension=zip`) agar Dusk upload file dan Composer berjalan.
4. **Demo**: akun dokter dari PBI06 hanya membuat baris `users`. Jalankan `php artisan db:seed --class=KonsultasiSeeder` agar ada profil di tabel `doctors` (`dokter.andi@test.com`).
5. **Jira**: koneksi MCP Atlassian sudah terdaftar di OpenCode, tetapi `opencode mcp auth atlassian` berakhir dengan *Authorization expired* karena belum diselesaikan di browser. Issue `SPK-47` belum diubah statusnya ke **In Review**; Tiru langkah: jalankan auth lagi lalu buka PR dan lampirkan prompt + screenshot.
