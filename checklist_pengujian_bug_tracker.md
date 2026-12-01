# DOKUMEN CHECKLIST PENGUJIAN APLIKASI (QA TEST PLAN & CHECKLIST)
## APLIKASI MONITORING & MANAJEMEN IT DEVELOPER (BUG TRACKER)

---

### 📋 INFORMASI PENGUJIAN
* **Nama Aplikasi:** Aplikasi Monitoring & Manajemen IT Developer (Bug Tracker)
* **Nomor Dokumen SRS:** SRS-ITDEV-2026-001-REV08 (Versi Terbaru)
* **Nama Penguji (Tester):** Rakalendra Wildan
* **Tanggal Pembaruan:** 1 Desember 2026
* **Lingkungan Uji (Environment):** Local Development (PHP 8.3 / Laravel 12 / MySQL `aplikasi_bug_tracker` / Chrome / Edge)
* **URL Aplikasi:** `http://127.0.0.1:8000`
* **Akun Seeded Default:**
  * **Admin / Kepala IT:** `admin@bugtracker.test` / `password`
  * **Developer 1:** `raka.pratama@bugtracker.test` / `password`
  * **Developer 2:** `dina.kusuma@bugtracker.test` / `password`
  * **Developer 3:** `budi.santoso@bugtracker.test` / `password`

---

### 🎯 PANDUAN PENGUJIAN
1. **Status Pengujian:**
   * `[ ]` / `PENDING` : Siap diuji manual pada browser setelah `php artisan migrate:fresh --seed`.
   * `[PASS]` : Fitur berjalan normal sesuai ekspektasi tanpa kendala.
   * `[FAIL]` : Terjadi error, fungsi macet, data tidak sesuai, atau tampilan rusak.
2. **Kriteria Error:**
   * **Client Error:** Muncul error merah pada *Browser Console (F12)* atau request `4xx`/`5xx` tak terduga di tab *Network*.
   * **Server Error:** Terdapat exception baru pada `storage/logs/laravel.log`.
   * **UI/UX Error:** Tampilan tumpang tindih, teks terpotong, atau layout rusak di layar desktop maupun setengah layar/tablet.

---

## 1. MODUL AUTENTIKASI, HAK AKSES & MANAJEMEN AKUN

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 1.1 | Login Admin Sukses | 1. Buka `/login`<br>2. Masuk dengan `admin@bugtracker.test` / `password`<br>3. Klik **Masuk** | Berhasil masuk dan diarahkan ke `/dashboard` dengan menu Admin (termasuk Master Akun). | [ ] | Terverifikasi otomatis di `AuthAndAccountManagementTest` |
| 1.2 | Login Developer Sukses | 1. Masuk dengan `raka.pratama@bugtracker.test` / `password` | Berhasil masuk ke `/dashboard`. Menu Master Akun tidak tampil di sidebar. | [ ] | Developer tidak bisa akses fitur khusus Admin |
| 1.3 | Login Password Salah / Kosong | 1. Isi password salah atau kosongkan input<br>2. Klik **Masuk** | Sistem menolak login dan menampilkan pesan validasi/error tanpa crash. | [ ] | |
| 1.4 | Akun Dinonaktifkan | 1. Nonaktifkan satu akun dari Master Akun<br>2. Coba login dengan akun tersebut | Sistem menolak akses dan memberi tahu bahwa akun dinonaktifkan. | [ ] | |
| 1.5 | Edit Profil & Verifikasi Password | 1. Buka `/account`<br>2. Klik **Edit Akun**<br>3. Masukkan `current_password`<br>4. Ubah nama/foto profil lalu simpan | Nama/foto profil berhasil diperbarui dan tersinkron di sidebar. | [ ] | Wajib konfirmasi password saat ini |
| 1.6 | Edit Profil Tanpa Password Saat Ini | 1. Coba submit perubahan tanpa verifikasi `current_password` | Sistem menolak perubahan dan meminta konfirmasi password saat ini. | [ ] | |
| 1.7 | Batasan Hak Akses Developer vs Admin | 1. Login sebagai Developer<br>2. Coba akses `/admin/accounts` | Akses ditolak (`403 Forbidden`), sementara Admin dapat mengakses fitur Admin maupun fitur Developer. | [ ] | |
| 1.8 | Logout Sistem | 1. Buka `/account` lalu klik **Logout** | Sesi berakhir, kembali ke `/login`, tombol Back browser tidak menampilkan data sesi lama. | [ ] | |

---

## 2. MODUL DASHBOARD & METRIK INTERAKTIF

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 2.1 | Tampilan Ringkasan Metrik | 1. Buka `/dashboard`<br>2. Periksa 4 kartu metrik utama | Menampilkan angka valid (Proyek Aktif, Task Aktif, Bug Terbuka, Akun Aktif) dengan 5 query agregat cepat. | [ ] | Terverifikasi di `DashboardUiTest` (13 passed) |
| 2.2 | Modal Daftar Akun | 1. Klik kartu **Akun Aktif** di Dashboard | Muncul modal berisi daftar seluruh akun tim beserta status aktif/nonaktif. | [ ] | |
| 2.3 | Filter & Pencarian Modal Akun | 1. Uji tab **Semua / Aktif / Nonaktif**<br>2. Ketik nama di kolom cari | Daftar akun tersaring real-time; bila tidak cocok tampil pesan kosong. | [ ] | |
| 2.4 | Alert Kendala (Blocker) | 1. Periksa alert blocker untuk task belum selesai<br>2. Ubah status task tersebut menjadi `Done` | Alert blocker muncul saat belum selesai dan hilang otomatis ketika task sudah `Done`. | [ ] | |

---

## 3. MODUL PAPAN ALUR KERJA (KANBAN BOARD)

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 3.1 | Tampilan 4 Kolom Kanban | 1. Buka `/kanban` | Menampilkan 4 kolom lengkap: `To Do`, `In Progress`, `Review`, dan `Done`. | [ ] | Terverifikasi di `KanbanBoardTest` |
| 3.2 | Drag & Drop Kartu | 1. Geser kartu dari `To Do` ke `In Progress` | Kartu berpindah seketika dan status tersimpan di database. | [ ] | |
| 3.3 | Tombol Geser Cepat (`◀` / `▶`) | 1. Klik tombol panah pada kartu | Kartu berpindah kolom secara instan sesuai arah panah. | [ ] | |
| 3.4 | Filter Proyek & PIC | 1. Pilih filter Proyek atau Developer pada dropdown atas | Papan hanya menampilkan kartu sesuai filter. | [ ] | |
| 3.5 | Stempel Waktu Selesai (`Done`) | 1. Pindahkan kartu ke `Done` | Kartu bertanda selesai dan kolom `completed_at` terisi otomatis. | [ ] | |

---

## 4. MODUL MANAJEMEN TUGAS (TASKS), PIC, LAMPIRAN & RILIS

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 4.1 | Admin Memilih Penanggung Jawab (PIC) | 1. Login sebagai Admin, buka `/tasks`<br>2. Klik **Tambah Tugas** & pilih PIC (termasuk Admin atau Developer) atau biarkan `Open`<br>3. Simpan | Admin bebas memilih PIC saat buat/edit tugas; jika kosong status tetap `Open`. | [ ] | Terverifikasi di `TaskUiTest` (29 passed) |
| 4.2 | Developer Buat Tugas (Auto-Assign) | 1. Login sebagai Developer, buka `/tasks`<br>2. Buat tugas baru | Dropdown pilih PIC orang lain tidak muncul; tugas otomatis ditugaskan ke developer pembuat. | [ ] | |
| 4.3 | Upload & Preview Lampiran Tugas | 1. Buat/edit tugas sambil upload file gambar (`png/jpg`) atau dokumen (`pdf/zip` <= 5 MB)<br>2. Buka kembali modal Edit | File tersimpan di `storage/app/public/attachments/tasks`, tautan lampiran tampil di tabel & modal, gambar tampil sebagai preview thumbnail. | [ ] | |
| 4.4 | Ganti & Hapus Lampiran Tugas | 1. Centang **Hapus lampiran** atau upload file pengganti<br>2. Simpan | File lama terhapus dari storage publik dan terganti/kosong sesuai pilihan. | [ ] | |
| 4.5 | Ambil Alih & Transfer Tugas | 1. Ambil alih tugas milik developer lain atau ajukan handover<br>2. Setujui/tolak handover | PIC berpindah sesuai persetujuan dan tercatat di `handover_logs`. | [ ] | |
| 4.6 | Tombol Buat Rilis Hanya pada Task `Done` | 1. Cek tugas berstatus `To Do` / `In Progress` / `Review`<br>2. Cek tugas berstatus `Done` | Tombol **Buat Rilis** hanya muncul pada tugas yang sudah berstatus `Done`. | [ ] | |
| 4.7 | Hapus Tugas | 1. Developer hapus tugas miliknya vs milik orang lain<br>2. Admin hapus tugas mana saja | Developer hanya bisa hapus tugasnya sendiri; Admin bisa hapus tugas siapa saja (file lampiran ikut terhapus). | [ ] | |

---

## 5. MODUL PELACAK BUG (BUG TRACKER) & LAMPIRAN

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 5.1 | Lapor Bug oleh Admin (Pilih PIC) | 1. Login sebagai Admin, buka `/bugs`<br>2. Klik **Laporkan Bug**, pilih Proyek, Modul, Severity, dan PIC (opsional)<br>3. Simpan | Admin bisa langsung menunjuk PIC atau membiarkan bug berstatus `Open` tanpa PIC. | [ ] | Terverifikasi di `BugUiTest` (25 passed) |
| 5.2 | Lapor Bug oleh Developer | 1. Login sebagai Developer, laporkan bug baru | Bug otomatis ditugaskan ke developer pelapor tanpa dropdown pilih PIC lain. | [ ] | |
| 5.3 | Upload, Preview & Hapus Lampiran Bug | 1. Upload screenshot/dokumen saat lapor atau edit bug<br>2. Buka detail bug | File tersimpan di `storage/app/public/attachments/bugs`, thumbnail gambar tampil di modal detail, dan opsi hapus menghapus file fisik. | [ ] | |
| 5.4 | Dropdown Modul Dinamis | 1. Ganti pilihan Proyek pada form bug | Daftar Modul otomatis menyesuaikan proyek terpilih. | [ ] | |
| 5.5 | Root Cause, Solusi Teknis & Resolve | 1. Buka detail bug, isi Root Cause & Solusi Teknis<br>2. Ubah status ke `Resolved` & simpan | Solusi tersimpan dan `resolved_at` tercatat. | [ ] | |
| 5.6 | Konversi Bug ke Tugas | 1. Klik **Konversi ke Task** pada bug yang belum dikonversi | Task baru terbentuk terhubung ke bug; bug tidak dapat dikonversi dua kali. | [ ] | |

---

## 6. MODUL EVALUASI APLIKASI & TINDAK LANJUT

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 6.1 | Daftar Evaluasi per Proyek | 1. Buka `/evaluations` | Tabel menampilkan evaluasi berkala per proyek dengan rapi. | [ ] | |
| 6.2 | Tambah & Konversi Action Item | 1. Tambah Action Item pada detail evaluasi<br>2. Klik **Konversi ke Task** | Action Item tersimpan dan dapat dikonversi menjadi Task aktif di Kanban. | [ ] | |

---

## 7. MODUL RIWAYAT RILIS & REPOSITORI

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 7.1 | Catat Rilis Versi Baru | 1. Buka `/releases` (atau buat dari Task `Done`)<br>2. Isi Tag Versi, Branch, Commit Hash, Changelog & simpan | Data rilis baru tampil pada riwayat deployment dan terhubung ke task sumber (jika dari task). | [ ] | |
| 7.2 | Filter Rilis per Proyek | 1. Pilih filter proyek | Riwayat rilis tersaring sesuai proyek terpilih. | [ ] | |

---

## 8. MODUL LAPORAN PERIODIK & EKSPOR CETAK

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 8.1 | Filter Preset (Harian/Mingguan/Bulanan) | 1. Buka `/reports`<br>2. Uji preset Harian, Mingguan, Bulanan | Ringkasan metrik menyesuaikan periode preset. | [ ] | |
| 8.2 | Filter Rentang Tanggal Custom | 1. Isi Start Date & End Date lalu terapkan | Data agregasi sesuai rentang tanggal. | [ ] | |
| 8.3 | Mode Cetak / PDF (`Ctrl + P`) | 1. Klik **Cetak / PDF** | Preview cetak rapi; sidebar & tombol aksi tersembunyi otomatis. | [ ] | |

---

## 9. MODUL MASTER DATA (KHUSUS ADMIN)

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 9.1 | Master Proyek & Validasi Kode Unik | 1. Buka `/projects`, tambah proyek baru<br>2. Coba buat proyek dengan kode duplikat | Proyek baru tersimpan; kode duplikat ditolak dengan notifikasi error jelas. | [ ] | |
| 9.2 | Master Modul | 1. Buka `/modules`, tambah modul baru di bawah proyek | Modul tersimpan dan langsung muncul pada dropdown modul di Bug/Task. | [ ] | |
| 9.3 | Master Akun Pengguna | 1. Buka `/admin/accounts`, tambah akun atau ubah status aktif/nonaktif | Akun tersimpan; akun nonaktif tidak dapat login. | [ ] | |

---

## 10. NON-FUNCTIONAL REQUIREMENTS (PERFORMA, KEAMANAN & RESPONSIF)

| No | Skenario Uji | Parameter Uji | Hasil Pengujian Otomatis / Baseline | Status |
| :-: | :--- | :--- | :--- | :-: |
| 10.1 | Optimasi Query & Index Database | Dashboard (5 query agregat) + index pada `bugs`, `tasks`, `users`, `repo_histories` | Migrasi index aktif; seluruh test Dashboard/Bug/Task lulus (**67 passed / 396 assertions**) | [ ] |
| 10.2 | Uji Beban Dasar (`/login`) | 100 request berurutan pada `php artisan serve` lokal | 100/100 HTTP `200 OK`, 0 error, rata-rata `185.31 ms` | [ ] |
| 10.3 | Tampilan Responsif & Setengah Layar | Buka di tablet / window setengah layar | Sidebar toggle berfungsi, tabel & modal tetap terbaca rapi | [ ] |
| 10.4 | Keamanan Input (Anti-XSS) & Console | Input `<script>alert(1)</script>` pada judul & cek Console F12 | Teks di-escape aman, 0 Uncaught Error di Console | [ ] |

---

### 📊 REKAPITULASI PENGUJIAN TERAKHIR
* **Status Database:** Fresh & Seeded (`php artisan migrate:fresh --seed` pada 1 Desember 2026)
* **Hasil Automated Feature Test Terbaru (`BugUiTest`, `DashboardUiTest`, `TaskUiTest`):** **67 Passed (396 assertions)**, 0 Failed
* **Catatan Checklist Manual:** Silakan centang kolom **Status** menjadi `[PASS]` / `[FAIL]` saat melakukan pengujian langsung di browser `http://127.0.0.1:8000`.
