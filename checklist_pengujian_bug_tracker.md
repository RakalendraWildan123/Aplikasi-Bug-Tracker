# DOKUMEN CHECKLIST PENGUJIAN APLIKASI (QA TEST PLAN & CHECKLIST)
## APLIKASI MONITORING & MANAJEMEN IT DEVELOPER (BUG TRACKER)

---

### 📋 INFORMASI PENGUJIAN
* **Nama Aplikasi:** Aplikasi Monitoring & Manajemen IT Developer (Bug Tracker)
* **Nomor Dokumen SRS:** SRS-ITDEV-2026-001-REV09 (Versi Terbaru)
* **Nama Penguji (Tester):** Rakalendra Wildan
* **Tanggal Pembaruan:** 2 Desember 2026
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
| 1.1 | Login Admin Sukses | 1. Buka `/login`<br>2. Masuk dengan `admin@bugtracker.test` / `password`<br>3. Klik **Masuk** | Berhasil masuk dan diarahkan ke `/account` (atau `/dashboard`) dengan menu Admin (termasuk Master Akun). | [ ] | Terverifikasi otomatis di `AuthAndAccountManagementTest` (17 passed) |
| 1.2 | Login Developer Sukses | 1. Masuk dengan `raka.pratama@bugtracker.test` / `password` | Berhasil masuk. Menu Master Akun tidak tampil di sidebar. | [ ] | Developer tidak bisa akses fitur khusus Admin |
| 1.3 | Login Password Salah / Kosong | 1. Isi password salah atau kosongkan input<br>2. Klik **Masuk** | Sistem menolak login dan menampilkan pesan validasi/error tanpa crash. | [ ] | |
| 1.4 | Akun Dinonaktifkan | 1. Nonaktifkan satu akun dari Master Akun<br>2. Coba login dengan akun tersebut | Sistem menolak akses dan memberi tahu bahwa akun dinonaktifkan. | [ ] | |
| 1.5 | Edit Profil & Verifikasi Password | 1. Buka `/account`<br>2. Klik **Edit Akun**<br>3. Masukkan `current_password`<br>4. Ubah nama/foto profil lalu simpan | Nama/foto profil berhasil diperbarui dan tersinkron di sidebar. | [ ] | Wajib konfirmasi password saat ini |
| 1.6 | Edit Profil Tanpa Password Saat Ini | 1. Coba submit perubahan tanpa verifikasi `current_password` | Sistem menolak perubahan dan meminta konfirmasi password saat ini. | [ ] | |
| 1.7 | Batasan Hak Akses Developer vs Admin | 1. Login sebagai Developer<br>2. Coba akses `/admin/accounts` | Akses ditolak (`403 Forbidden`), sementara Admin dapat mengakses fitur Admin maupun fitur Developer. | [ ] | |
| 1.8 | Logout Sistem | 1. Buka `/account` lalu klik **Logout** | Sesi berakhir, kembali ke `/login`, tombol Back browser tidak menampilkan data sesi lama. | [ ] | |
| 1.9 | Pop-up Notifikasi Ganti Password Pertama Kali | 1. Login pertama kali dengan akun yang masih memakai password default (`password`) | Modal **Segera Ubah Password Default Anda** langsung muncul; tombol **Ubah Password Sekarang** membuka form ganti password. Setelah diubah, pengingat hilang. | [ ] | Terverifikasi otomatis di `AuthAndAccountManagementTest` |
| 1.10 | Arahan Lupa Password di Halaman Login | 1. Buka `/login`<br>2. Cek kotak informasi di bawah tombol **Masuk** | Tampil catatan jelas untuk menghubungi Admin/Atasan guna reset password via **Master Akun**. | [ ] | |
| 1.11 | Dark Mode di Akun Saya | 1. Buka `/account`<br>2. Aktifkan toggle **Dark Mode** lalu berpindah halaman | Tema gelap aktif seketika di seluruh halaman dan tetap tersimpan saat refresh. | [ ] | |

---

## 2. MODUL DASHBOARD & METRIK INTERAKTIF

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 2.1 | Tampilan Ringkasan Metrik | 1. Buka `/dashboard`<br>2. Periksa 4 kartu metrik utama | Menampilkan angka valid (Proyek Aktif, Task Aktif, Bug Terbuka, Akun Aktif) dengan 5 query agregat cepat. | [ ] | Terverifikasi di `DashboardUiTest` |
| 2.2 | Modal Daftar Akun | 1. Klik kartu **Akun Aktif** di Dashboard | Muncul modal berisi daftar seluruh akun tim beserta status aktif/nonaktif. | [ ] | |
| 2.3 | Filter & Pencarian Modal Akun | 1. Uji tab **Semua / Aktif / Nonaktif**<br>2. Ketik nama di kolom cari | Daftar akun tersaring real-time; bila tidak cocok tampil pesan kosong. | [ ] | |
| 2.4 | Alert Kendala (Blocker) | 1. Periksa alert blocker untuk task belum selesai<br>2. Ubah status task tersebut menjadi `Done` | Alert blocker muncul saat belum selesai dan hilang otomatis ketika task sudah `Done`. | [ ] | |
| 2.5 | Metrik Performa Teknis | 1. Cek panel metrik teknis di `/dashboard` dan `/evaluations` | Menampilkan **MTTR** (*Mean Time to Resolution*), **Bug Density per Modul**, dan **Re-open / Regression Rate**. | [ ] | Terverifikasi di `TechnicalPerformanceMetricsTest` |

---

## 3. MODUL PAPAN ALUR KERJA (KANBAN BOARD)

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 3.1 | Tampilan 4 Kolom Kanban | 1. Buka `/kanban` | Menampilkan 4 kolom lengkap: `To Do`, `In Progress`, `Review`, dan `Done`. | [ ] | Terverifikasi di `KanbanBoardTest` |
| 3.2 | Drag & Drop Kartu (Optimistic UI) | 1. Geser kartu dari `To Do` ke `In Progress` | Kartu berpindah seketika di layar tanpa lag sebelum request server selesai, dan status tersimpan di database. | [ ] | |
| 3.3 | Tombol Geser Cepat (`◀` / `▶`) | 1. Klik tombol panah pada kartu | Kartu berpindah kolom secara instan sesuai arah panah. | [ ] | |
| 3.4 | Filter Proyek & PIC | 1. Pilih filter Proyek atau Developer pada dropdown atas | Papan hanya menampilkan kartu sesuai filter. | [ ] | |
| 3.5 | Stempel Waktu Selesai (`Done`) | 1. Pindahkan kartu ke `Done` | Kartu bertanda selesai dan kolom `completed_at` terisi otomatis. | [ ] | |
| 3.6 | Komentar & 1-Klik Copy di Kartu Kanban | 1. Klik tombol **Copy `TASK-xxx`** / **Copy Commit** pada kartu<br>2. Buka modal Edit kartu lalu kirim komentar | Kode/referensi commit tersalin ke clipboard (`Tersalin!`); komentar muncul di bagian **Diskusi & Komentar**. | [ ] | Terverifikasi di `CommentTest` & `CopyTicketReferenceTest` |

---

## 4. MODUL MANAJEMEN TUGAS (TASKS), PIC, LAMPIRAN & RILIS

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 4.1 | Admin Memilih Penanggung Jawab (PIC) | 1. Login sebagai Admin, buka `/tasks`<br>2. Klik **Tambah Tugas** & pilih PIC (termasuk Admin atau Developer) atau biarkan `Open`<br>3. Simpan | Admin bebas memilih PIC saat buat/edit tugas; jika kosong status tetap `Open`. | [ ] | Terverifikasi di `TaskUiTest` (32 passed) |
| 4.2 | Developer Buat Tugas (Auto-Assign) | 1. Login sebagai Developer, buka `/tasks`<br>2. Buat tugas baru | Dropdown pilih PIC orang lain tidak muncul; tugas otomatis ditugaskan ke developer pembuat. | [ ] | |
| 4.3 | Upload & Preview Lampiran Tugas | 1. Buat/edit tugas sambil upload file gambar (`png/jpg`) atau dokumen (`pdf/zip` <= 5 MB)<br>2. Buka kembali modal Edit | File tersimpan di `storage/app/public/attachments/tasks`, tautan lampiran tampil di tabel & modal, gambar tampil sebagai preview thumbnail + tombol anotasi. | [ ] | |
| 4.4 | Ganti & Hapus Lampiran Tugas | 1. Centang **Hapus lampiran** atau upload file pengganti<br>2. Simpan | File lama terhapus dari storage publik dan terganti/kosong sesuai pilihan. | [ ] | |
| 4.5 | Ambil Alih & Transfer Tugas | 1. Ambil alih tugas milik developer lain atau ajukan handover<br>2. Setujui/tolak/batalkan handover | PIC berpindah sesuai persetujuan dan tercatat di `handover_logs`. | [ ] | |
| 4.6 | Tombol Buat Rilis Hanya pada Task `Done` | 1. Cek tugas berstatus `To Do` / `In Progress` / `Review`<br>2. Cek tugas berstatus `Done` | Tombol **Buat Rilis** hanya muncul pada tugas yang sudah berstatus `Done`. | [ ] | |
| 4.7 | Hapus Tugas | 1. Developer hapus tugas miliknya vs milik orang lain<br>2. Admin hapus tugas mana saja | Developer hanya bisa hapus tugasnya sendiri; Admin bisa hapus tugas siapa saja (file lampiran ikut terhapus). | [ ] | |
| 4.8 | Indikator Beban Kerja PIC (*Workload Badge*) | 1. Login sebagai Admin, buka form Tambah/Edit Tugas<br>2. Buka dropdown Pilih PIC | Di sebelah nama developer tampil jumlah beban aktif, misal `Budi (2 tugas aktif)`. | [ ] | Terverifikasi di `TaskUiTest` |
| 4.9 | Proteksi Celah Handover & Validasi File | 1. Coba handover ke diri sendiri, user nonaktif, atau tugas berstatus `Done`<br>2. Coba upload file `.exe` atau ukuran > 5 MB | Semua celah handover ditolak (`422`/`403`) dan file berbahaya/kebesaran ditolak validasi. | [ ] | |
| 4.10 | Komentar Diskusi & 1-Klik Copy Kode Tugas | 1. Buka modal Edit Tugas, kirim & hapus komentar<br>2. Klik tombol copy `TASK-xxx` / `Copy Commit` di tabel/kartu | Diskusi tersimpan kronologis (`Comment`), hanya pemilik/Admin yang bisa hapus; kode & commit tersalin ke clipboard. | [ ] | |

---

## 5. MODUL PELACAK BUG (BUG TRACKER) & LAMPIRAN

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 5.1 | Lapor Bug oleh Admin (Pilih PIC + Workload) | 1. Login sebagai Admin, buka `/bugs`<br>2. Klik **Laporkan Bug**, cek dropdown PIC (`Nama (N tugas aktif, M bug aktif)`)<br>3. Simpan | Admin bisa langsung menunjuk PIC sambil melihat beban kerja, atau membiarkan bug berstatus `Open` tanpa PIC. | [ ] | Terverifikasi di `BugUiTest` (26 passed) |
| 5.2 | Lapor Bug oleh Developer | 1. Login sebagai Developer, laporkan bug baru | Bug otomatis ditugaskan ke developer pelapor tanpa dropdown pilih PIC lain. | [ ] | |
| 5.3 | Upload, Preview & Hapus Lampiran Bug | 1. Upload screenshot/dokumen saat lapor atau edit bug<br>2. Buka detail bug | File tersimpan di `storage/app/public/attachments/bugs`, thumbnail gambar tampil di modal detail, dan opsi hapus menghapus file fisik. | [ ] | |
| 5.4 | Dropdown Modul Dinamis | 1. Ganti pilihan Proyek pada form bug | Daftar Modul otomatis menyesuaikan proyek terpilih. | [ ] | |
| 5.5 | Root Cause, Solusi Teknis & Resolve | 1. Buka detail bug, isi Root Cause & Solusi Teknis<br>2. Ubah status ke `Resolved` & simpan | Solusi tersimpan dan `resolved_at` tercatat. | [ ] | |
| 5.6 | Konversi Bug ke Tugas | 1. Klik **Konversi ke Task** pada bug yang belum dikonversi | Task baru terbentuk terhubung ke bug; bug tidak dapat dikonversi dua kali. | [ ] | |
| 5.7 | Anotasi Gambar & Template Laporan Bug | 1. Upload gambar lalu klik **Anotasi Gambar**, beri kotak/coretan merah & simpan<br>2. Klik tombol **Isi Template Laporan Bug** | Hasil anotasi menggantikan preview gambar untuk diupload; deskripsi terisi format `1. Langkah Reproduksi`, `2. Expected`, `3. Actual`. | [ ] | |
| 5.8 | Deteksi Duplikat Live & Tandai Sebagai Duplikat | 1. Ketik judul bug yang mirip bug terbuka lain<br>2. Pada bug duplikat, ubah status ke **Duplikat** & pilih `#BUG-xxx` asli | Peringatan kemiripan muncul real-time; setelah ditandai `Duplikat`, tampil badge tautan `Duplikat dari #BUG-xxx ↗`. Tidak boleh menunjuk diri sendiri. | [ ] | Terverifikasi di `DuplicateCheckAndQuickSearchTest` & `DuplicateBugClosureTest` |
| 5.9 | Komentar Diskusi Bug & 1-Klik Copy Kode | 1. Buka modal Detail Bug, kirim komentar<br>2. Klik tombol copy `BUG-xxx` / `Copy Commit` (`[FIX] #BUG-xxx: ...`) | Komentar tersimpan & tampil kronologis; kode tiket & referensi commit tersalin 1 klik. | [ ] | |

---

## 6. MODUL EVALUASI APLIKASI & TINDAK LANJUT

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 6.1 | Daftar Evaluasi per Proyek | 1. Buka `/evaluations` | Tabel menampilkan evaluasi berkala per proyek serta metrik performa teknis dengan rapi. | [ ] | Terverifikasi di `AppEvaluationUiTest` |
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
| 8.3 | Ekspor CSV, Excel & Mode Cetak PDF | 1. Uji tombol ekspor **CSV**, **Excel**, dan **Cetak / PDF** | File CSV/Excel terunduh valid dan preview cetak rapi tanpa sidebar/tombol aksi. | [ ] | |

---

## 9. MODUL MASTER DATA (PROYEK, MODUL & AKUN)

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 9.1 | Master Proyek & Validasi Kode Unik | 1. Buka `/projects`, tambah proyek baru<br>2. Coba buat proyek dengan kode duplikat | Proyek baru tersimpan; kode duplikat ditolak dengan notifikasi error jelas. | [ ] | Terverifikasi di `ProjectUiTest` |
| 9.2 | Master Modul | 1. Buka `/modules`, tambah modul baru di bawah proyek | Modul tersimpan dan langsung muncul pada dropdown modul di Bug/Task. | [ ] | Terverifikasi di `ModuleUiTest` |
| 9.3 | Master Akun Pengguna (Khusus Admin) | 1. Buka `/admin/accounts`, tambah akun, reset password, atau ubah status aktif/nonaktif | Akun tersimpan; akun nonaktif tidak dapat login. | [ ] | |
| 9.4 | Soft Delete / Arsip & Pulihkan Proyek/Modul | 1. Arsipkan proyek atau modul yang memiliki riwayat bug/tugas/rilis<br>2. Cek `/bugs`, `/tasks`, `/releases`<br>3. Buka tab **Arsip** lalu klik **Pulihkan** | Data riwayat bug, tugas, dan rilis lama tetap aman tanpa error (`withTrashed`); item arsip dapat dipulihkan kembali ke daftar aktif. | [ ] | Terverifikasi di `SoftDeleteProjectModuleTest` |

---

## 10. FITUR GLOBAL & PRODUKTIVITAS (LINTAS HALAMAN)

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 10.1 | Quick Command (`Ctrl + K` / `/`) & `Esc` | 1. Tekan `Ctrl + K` atau `/` di halaman mana saja<br>2. Ketik `BUG-001`, `TASK-001`, atau tag rilis<br>3. Tekan `Esc` | Modal pencarian cepat terbuka, menampilkan hasil lintas modul untuk lompat cepat, dan tertutup saat `Esc` ditekan. | [ ] | |
| 10.2 | Lonceng Notifikasi Dalam Aplikasi | 1. Admin menunjuk PIC, developer mengirim Handover, atau status tugas diubah<br>2. Klik ikon Lonceng di pojok kanan bawah | Badge unread bertambah otomatis; panel menampilkan daftar notifikasi, mendukung **Tandai semua dibaca**, dan klik item menandai dibaca + membuka tiket. | [ ] | Terverifikasi di `NotificationTest` |
| 10.3 | Filter Tersimpan (*Persistent Filter*) | 1. Pilih filter proyek/PIC di `/kanban` atau `/tasks`<br>2. Buka halaman lain lalu tekan tombol **Back** atau **Refresh** | Filter yang dipilih tetap terjaga dan tidak ter-reset ke "Semua", kecuali tombol **Reset** diklik. | [ ] | |
| 10.4 | Peringatan *Unsaved Changes* (`beforeunload`) | 1. Ketik di kolom Root Cause, Solusi Teknis, atau Evaluasi Aplikasi tanpa klik Simpan<br>2. Coba tutup tab atau tekan **Back** | Muncul dialog konfirmasi bawaan browser agar perubahan tidak hilang tanpa sengaja. | [ ] | |

---

## 11. NON-FUNCTIONAL REQUIREMENTS (PERFORMA, KEAMANAN & RESPONSIF)

| No | Skenario Uji | Parameter Uji | Hasil Pengujian Otomatis / Baseline | Status |
| :-: | :--- | :--- | :--- | :-: |
| 11.1 | Optimasi Query & Index Database | Dashboard (5 query agregat) + index pada `bugs`, `tasks`, `users`, `repo_histories`, `notifications` | Migrasi index aktif; query beban kerja PIC menggunakan `withCount` teroptimasi | [ ] |
| 11.2 | Uji Stres 100× Iterasi Fitur & Sub-Fitur | Eksekusi PHPUnit 100× per fitur (`FeatureStress100xTest`) & 100× per sub-fitur (`SubFeatureStress100xTest`) | **18 kelompok × 100 iterasi lulus: 6.813 assertions, 0 gagal** | [ ] |
| 11.3 | Tampilan Responsif & Setengah Layar | Buka di tablet / window setengah layar | Sidebar toggle berfungsi, tabel & modal tetap terbaca rapi | [ ] |
| 11.4 | Keamanan Input (Anti-XSS) & Console | Input `<script>alert(1)</script>` pada judul/komentar & cek Console F12 | Teks di-escape aman (`textContent`), 0 Uncaught Error di Console | [ ] |

---

### 📊 REKAPITULASI PENGUJIAN TERAKHIR
* **Status Database:** Ter-migrasi lengkap (termasuk `comments`, `notifications`, `softDeletes` pada `projects` & `modules`, serta `duplicate_of_bug_id` & status `duplicate` pada `bugs`)
* **Hasil Automated Feature & Stress Test (2 Desember 2026):**
  * `AuthAndAccountManagementTest`: **17 passed (150 assertions)**
  * `CommentTest`, `NotificationTest`, `SoftDeleteProjectModuleTest`, `CopyTicketReferenceTest`, `DuplicateBugClosureTest`, `BugUiTest`, `TaskUiTest`, `KanbanBoardTest`: **lulus seluruhnya**
  * Uji Stres **100× per Fitur** (`9 tests, 3306 assertions`) & **100× per Sub-Fitur** (`9 tests, 3507 assertions`): **total 6.813 assertions, 0 gagal**
* **Catatan Checklist Manual:** Silakan centang kolom **Status** menjadi `[PASS]` / `[FAIL]` saat melakukan pengujian langsung di browser `http://127.0.0.1:8000`.
