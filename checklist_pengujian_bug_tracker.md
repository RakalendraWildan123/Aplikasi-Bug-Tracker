# DOKUMEN CHECKLIST PENGUJIAN APLIKASI (QA TEST PLAN & CHECKLIST)
## APLIKASI MONITORING & MANAJEMEN IT DEVELOPER (BUG TRACKER)

---

### 📋 INFORMASI PENGUJIAN
* **Nama Aplikasi:** Aplikasi Monitoring & Manajemen IT Developer (Bug Tracker)
* **Nomor Dokumen SRS:** SRS-ITDEV-2026-001-REV10 (Dikelompokkan per Sesi Login)
* **Nama Penguji (Tester):** Rakalendra Wildan
* **Tanggal Pembaruan:** 4 Desember 2026
* **Lingkungan Uji (Environment):** Local Development (PHP 8.3 / Laravel 12 / MySQL `aplikasi_bug_tracker` / Chrome / Edge)
* **URL Aplikasi:** `http://127.0.0.1:8000/login`
* **Akun Seeded Default:**
  * **Admin / Kepala IT:** `admin@bugtracker.test` / `password`
  * **Developer 1:** `raka.pratama@bugtracker.test` / `password`
  * **Developer 2:** `dina.kusuma@bugtracker.test` / `password`
  * **Developer 3:** `budi.santoso@bugtracker.test` / `password`

---

### 🎯 PANDUAN PENGUJIAN (ALUR HEMAT LOGIN-LOGOUT)
Checklist ini disusun **berurutan per peran** agar Anda cukup login **1 kali sebagai Admin** untuk menguji seluruh fitur Admin, lalu logout dan login **1 kali sebagai Developer** untuk menguji seluruh fitur & batasan izin Developer:
1. **Status Pengujian:** `[ ]` = Belum diuji | `[PASS]` = Sesuai | `[FAIL]` = Bermasalah.
2. **Kriteria Error:** Tidak ada error merah di *Browser Console (F12)*, tidak ada request `5xx` di tab *Network*, tidak ada exception baru di `storage/logs/laravel.log`, dan layout rapi di desktop maupun tablet/setengah layar.

---

## SESI 1: PENGUJIAN PRA-LOGIN & KEAMANAN HALAMAN LOGIN (`/login`)

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 1.1 | Proteksi Guest | 1. Pastikan belum login<br>2. Akses `/dashboard`, `/tasks`, `/bugs`, `/reports` | Otomatis diarahkan ke `/login`. | [ PASS ] | |
| 1.2 | Tombol Lupa Password (`Lupa password?`) | 1. Buka `/login`, klik **Lupa password?** di bawah kotak Password<br>2. Masukkan email akun lalu klik **Kirim ke Admin** | Muncul modal permintaan reset password; notifikasi permintaan reset password langsung terkirim ke Lonceng Notifikasi Admin. | [ PASS ] | Terverifikasi di `AuthAndAccountManagementTest` |
| 1.3 | Login Password Salah / Kosong | 1. Isi password salah atau kosongkan input<br>2. Klik **Masuk** | Sistem menolak login dengan pesan error jelas tanpa crash. | [ PASS ] | |
| 1.4 | Akun Dinonaktifkan | 1. Uji login dengan akun nonaktif (setelah dibuat/dinonaktifkan di Sesi Admin) | Akses ditolak dengan pesan akun dinonaktifkan. | [ PASS ] | |

---

## SESI 2: PENGUJIAN KHUSUS ADMIN (`admin@bugtracker.test`)
> **Petunjuk:** Login **1 kali** sebagai `admin@bugtracker.test` (`password`), lalu jalankan seluruh poin **2.1 – 2.23** secara berurutan sebelum logout.

### A. Login Pertama, Akun & Master Akun
| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 2.1 | Pop-up Ganti Password Pertama Kali | 1. Login dengan `admin@bugtracker.test` / `password` | Langsung muncul pop-up **Segera Ubah Password Default Anda**; klik **Ubah Password Sekarang** atau **Nanti Saja**. | [ PASS ] | Terverifikasi di `AuthAndAccountManagementTest` |
| 2.2 | Edit Profil, Verifikasi Password & Dark Mode | 1. Di `/account`, klik **Edit Akun**, isi `current_password`, ubah nama/foto<br>2. Aktifkan toggle **Dark Mode** | Profil tersimpan & sinkron di sidebar; tema gelap aktif seketika di seluruh halaman. | [ PASS ] | |
| 2.3 | Master Akun (Full CRUD & Reset Password) | 1. Buka `/admin/accounts`<br>2. Tambah akun baru, edit, toggle aktif/nonaktif, dan reset password akun | Semua aksi berhasil; akun nonaktif tidak dapat dipakai login. | [ PASS ] | |

### B. Dashboard Admin
| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 2.4 | Statistik Global & Metrik Teknis | 1. Buka `/dashboard`<br>2. Periksa badge cakupan & panel **Metrik Performa Teknis** | Tampil badge `Global (Seluruh Proyek & Tim)`, `Pemantauan Kinerja Tim (Admin)`, **MTTR**, **Bug Density**, dan **Re-open Rate**. | [ PASS ] | Terverifikasi di `DashboardUiTest` & `TechnicalPerformanceMetricsTest` |
| 2.5 | Modal Daftar Akun & Alert Blocker | 1. Klik kartu **Akun Aktif**, uji tab & pencarian<br>2. Cek alert blocker jika ada task berstatus bukan `Done` yang punya kendala | Modal daftar akun tersaring real-time; alert blocker tampil dan hilang otomatis saat task jadi `Done`. | [ PASS ] | |

### C. Master Proyek & Modul (Full CRUD + Soft Delete)
| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 2.6 | Master Proyek & API Key | 1. Buka `/projects`, tambah proyek baru<br>2. Coba kode duplikat<br>3. Edit proyek & klik **Regenerate API Key** | Proyek tersimpan, kode duplikat ditolak, API key baru ter-generate. | [ PASS ] | Terverifikasi di `ProjectUiTest` |
| 2.7 | Master Modul | 1. Buka `/modules`, tambah & edit modul di bawah proyek | Modul tersimpan dan langsung muncul di dropdown modul Bug/Task. | [ PASS ] | Terverifikasi di `ModuleUiTest` |
| 2.8 | Soft Delete / Arsip & Pulihkan | 1. Arsipkan proyek/modul yang punya riwayat bug/tugas/rilis<br>2. Cek `/bugs` & `/releases`<br>3. Buka tab **Arsip** lalu klik **Pulihkan** | Riwayat bug, tugas, dan rilis lama tetap aman tanpa error; item arsip kembali aktif setelah dipulihkan. | [ PASS ] | Terverifikasi di `SoftDeleteProjectModuleTest` |

### D. Papan Kanban & Daftar Tugas (Kontrol Penuh Admin)
| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 2.9 | Kanban: Geser, Edit & Reassign Semua Kartu | 1. Buka `/kanban`<br>2. Drag & drop kartu siapa saja antar kolom (`To Do` -> `Done`) & uji panah `◀`/`▶`<br>3. Buka modal kartu, ubah detail, ganti PIC di dropdown **Penanggung Jawab**, dan kirim komentar | Perpindahan mulus tanpa lag (*optimistic UI*); Admin bebas edit & reassign PIC langsung serta berkomentar. | [ PASS ] | Terverifikasi di `KanbanBoardTest` |
| 2.10 | Daftar Tugas: Pilih PIC + Workload Badge | 1. Buka `/tasks`, klik **Tambah Tugas**<br>2. Buka dropdown **Pilih PIC** | Tampil jumlah beban aktif di sebelah nama developer (`Budi (2 tugas aktif)`). Jika kosong, status tetap `Open`. | [ PASS ] | Terverifikasi di `TaskUiTest` |
| 2.11 | Daftar Tugas: Buat Rilis pada Task `Done` | 1. Cek tugas berstatus `To Do`/`In Progress` vs `Done` | Tombol **Buat Rilis** hanya muncul pada tugas `Done` untuk Admin. | [ PASS ] | |
| 2.12 | Daftar Tugas: Full CRUD, Lampiran & Copy Kode | 1. Edit/hapus tugas siapa saja, uji upload lampiran (<= 5 MB) + **Anotasi Gambar**<br>2. Klik **Copy `TASK-xxx`** & **Copy Commit** | Aksi CRUD berhasil, lampiran tervalidasi aman, kode & referensi commit tersalin ke clipboard. | [ PASS ] | Terverifikasi di `CopyTicketReferenceTest` |

### E. Pelacak Bug (Triage & Kontrol Penuh Admin)
| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 2.13 | Lapor Bug: Template, Deteksi Duplikat & Workload PIC | 1. Buka `/bugs`, klik **Laporkan Bug**<br>2. Ketik judul mirip bug terbuka, klik **Isi Template Laporan Bug**, cek dropdown PIC (`N tugas aktif, M bug aktif`), upload gambar + **Anotasi Gambar** | Peringatan duplikat tampil live, template terisi 3 poin baku, hasil anotasi terpasang, PIC bisa langsung ditunjuk. | [ PASS ] | Terverifikasi di `BugUiTest` & `DuplicateCheckAndQuickSearchTest` |
| 2.14 | Konversi Bug ke Tugas (*Triage*) | 1. Klik **Konversi ke Task** pada bug yang belum dikonversi | Tugas baru terbentuk dan badge berubah jadi `✓ Jadi Task`; tidak bisa dikonversi dua kali. | [ PASS ] | Khusus Admin (*Triage*) |
| 2.15 | Tandai Bug Duplikat, Solusi, Diskusi & Hapus | 1. Buka Detail Bug -> ubah status ke **Duplikat** & pilih `#BUG-xxx` asli<br>2. Isi Root Cause/Solusi & kirim komentar<br>3. Uji hapus bug | Badge tautan `Duplikat dari #BUG-xxx ↗` tampil; komentar tersimpan; Admin bisa menghapus bug mana saja. | [ PASS ] | Terverifikasi di `DuplicateBugClosureTest` & `CommentTest` |
| 2.15a | Bentuk Tim & Pilih Penanggung Jawab Langsung (Bug & Task) | 1. Saat membuat/mengedit Bug atau Task sebagai Admin, pilih **Penanggung Jawab (PIC)** dan centang/tambahkan **Anggota Tim**<br>2. Cek daftar tim pada modal detail/edit | Anggota tim yang dipilih Admin **langsung berstatus `Anggota Tim` (`accepted`)** tanpa persetujuan ulang dan menerima notifikasi ditambahkan ke tim. | [ PASS ] | Terverifikasi di `TicketTeamTest` |

### F. Riwayat Rilis, Evaluasi, Laporan & Fitur Global Admin
| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 2.16 | Riwayat Rilis: Catat, Edit, Hapus & Webhook | 1. Buka `/releases`, catat rilis baru, lalu uji tombol **Edit** dan **Hapus**<br>2. (Opsional API) Kirim webhook Git `POST /api/webhooks/git` | Admin dapat mencatat, mengedit, dan menghapus rilis; webhook Git otomatis mencatat rilis ke tabel `repo_histories`. | [ ] | Terverifikasi di `ReleaseHistoryUiTest` |
| 2.17 | Evaluasi Aplikasi & Action Items | 1. Buka `/evaluations`, klik **Auto-Sync** / **Sync**<br>2. Tambah Action Item lalu klik **Konversi ke Task** | Evaluasi tersinkron otomatis dari proyek/bug/task; Action Item dapat dikonversi ke Task. | [ ] | Terverifikasi di `AppEvaluationUiTest` |
| 2.18 | Laporan Periodik & Ekspor Tim Utuh | 1. Buka `/reports`, uji filter **Semua Developer**, preset, dan proyek<br>2. Klik **Ekspor CSV**, **Export Excel**, dan **Cetak / PDF** | Admin bisa memfilter seluruh tim & proyek; file CSV/Excel/PDF memuat laporan manajerial tim lengkap. | [ ] | Terverifikasi di `PeriodicReportUiTest` |
| 2.19 | Quick Command (`Ctrl+K` / `/`) & Lonceng Notifikasi | 1. Tekan `Ctrl+K` atau `/`, cek menu **Master Akun** & cari `BUG-001`, tutup dengan `Esc`<br>2. Klik ikon Lonceng di pojok kanan bawah | Quick Command menampilkan menu Admin (`Master Akun`) & hasil tiket; Lonceng menampilkan notifikasi masuk & tombol tandai dibaca. | [ ] | Terverifikasi di `NotificationTest` |
| 2.20 | Filter Tersimpan, Unsaved Changes & Logout Admin | 1. Pilih filter di `/kanban`, buka halaman lain lalu tekan **Back**<br>2. Ketik di Root Cause/Evaluasi lalu coba tutup tab/Back<br>3. Buka `/account` -> klik **Logout** | Filter tetap terjaga; dialog `beforeunload` muncul saat ada perubahan belum disimpan; logout mengakhiri sesi dengan aman. | [ ] | **Sesi Admin selesai — lanjut ke Sesi Developer** |

---

## SESI 3: PENGUJIAN KHUSUS DEVELOPER (`raka.pratama@bugtracker.test`)
> **Petunjuk:** Login **1 kali** sebagai `raka.pratama@bugtracker.test` (`password`), lalu jalankan seluruh poin **3.1 – 3.13** secara berurutan untuk menguji alur kerja Developer sekaligus pembatasan izin (*Read-Only* / `403`).

### A. Login, Dashboard & Batasan Akses Menu
| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 3.1 | Login Developer & Pengingat Password | 1. Login sebagai `raka.pratama@bugtracker.test` / `password` | Pop-up pengingat ganti password muncul; menu **Master Akun** tidak tampil di sidebar maupun di Quick Command (`Ctrl+K`). | [ ] | |
| 3.2 | Blokir Akses Master Akun | 1. Akses langsung URL `/admin/accounts` di address bar | Ditolak dengan `403 Forbidden`. | [ ] | |
| 3.3 | Dashboard Personal & Metrik Read-Only | 1. Buka `/dashboard`<br>2. Periksa badge cakupan & panel **Metrik Performa Teknis** | Tampil badge `Personal & Tim`, 3 kartu fokus (**Tugas Pribadi Saya**, **Bug Terkait Saya**, **Proyek Terkait Saya**), dan label `Read-Only • Transparansi Kualitas Kode`. | [ ] | Terverifikasi di `DashboardUiTest` |

### B. Master Proyek & Modul (Mode Baca / Read-Only)
| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 3.4 | Master Proyek & Modul Read-Only | 1. Buka `/projects` dan `/modules` | Tampil indikator `Mode Baca (Kelola Proyek/Modul Khusus Admin)`. Tidak ada tombol Tambah, Edit, Arsip, Pulihkan, maupun Regenerate API Key. | [ ] | Terverifikasi di `ProjectUiTest` & `ModuleUiTest` |

### C. Papan Kanban & Daftar Tugas (Miliknya & Handover)
| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 3.5 | Kanban: Geser & Edit Miliknya vs Diskusi Semua | 1. Geser kartu milik sendiri (`To Do` -> `In Progress`)<br>2. Coba geser kartu milik developer lain<br>3. Buka modal kartu milik developer lain, lalu kirim komentar | Kartu sendiri berpindah mulus; kartu orang lain terkunci/ditolak. Di modal kartu orang lain tampil banner **Mode Baca & Diskusi** (form disabled), namun **kolom komentar tetap bisa diisi & dikirim**. | [ ] | Terverifikasi di `KanbanBoardTest` |
| 3.6 | Daftar Tugas: Auto-Assign, Tanpa Pilih PIC & Tanpa Buat Rilis | 1. Buka `/tasks`, klik **Tambah Tugas**<br>2. Cek tab **Tugas Saya** & tugas berstatus `Done` | Tidak ada dropdown Pilih PIC; tugas baru otomatis di-assign ke pembuat; tombol **Buat Rilis** tidak tampil bagi Developer. | [ ] | Terverifikasi di `TaskUiTest` |
| 3.7 | Daftar Tugas: Batasan Edit/Hapus & Alur Handover Aman | 1. Coba buka Edit pada tugas milik developer lain (dan cek tidak bisa hapus milik orang lain)<br>2. Ajukan **Takeover** / **Transfer** ke rekan aktif; coba transfer ke diri sendiri atau tugas `Done` | Tugas orang lain tidak dapat diubah/dihapus; handover valid terkirim ke rekan tujuan (`pending_handover` + notifikasi lonceng); transfer ke diri sendiri/tugas `Done` ditolak. | [ ] | |
| 3.8 | Validasi Lampiran & 1-Klik Copy | 1. Coba upload `.exe` atau file > 5 MB di tugas<br>2. Klik **Copy `TASK-xxx`** & **Copy Commit** | File berbahaya/kebesaran ditolak; kode & commit tersalin ke clipboard. | [ ] | |

### D. Pelacak Bug, Riwayat Rilis & Laporan Periodik
| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan / Temuan |
| :-: | :--- | :--- | :--- | :-: | :--- |
| 3.9 | Pelacak Bug: Auto-Assign, Template, Anotasi & Batasan Triage | 1. Buka `/bugs`, buat bug baru dengan Template & Anotasi Gambar<br>2. Cek tombol aksi di tabel bug | Bug otomatis di-assign ke pelapor; tombol **Konversi ke Task** tidak tampil; tombol **Hapus** hanya muncul pada bug buatan sendiri. | [ ] | Terverifikasi di `BugUiTest` |
| 3.10 | Pelacak Bug: Root Cause, Solusi, Duplikat (PIC) & Diskusi | 1. Pada bug yang ditangani sendiri, isi Root Cause & Solusi atau tandai sebagai **Duplikat**<br>2. Kirim komentar & klik **Copy `BUG-xxx`** | Solusi/duplikat tersimpan (developer non-PIC ditolak saat menandai duplikat); komentar & copy kode berjalan normal. | [ ] | |
| 3.10a | Undang Tim & Terima/Tolak Undangan (Bug & Task) | 1. Developer A membuat Task/Bug lalu mengundang Developer B ke tim<br>2. Login Developer B -> cek status awal (`Menunggu Persetujuan`) & notifikasi lonceng<br>3. Uji **Tolak** (tetap bukan anggota & tidak bisa edit/geser Kanban) vs **Terima Undangan** (resmi bergabung, tampil di **Tugas Saya**, & bisa edit/geser Kanban) | Developer B hanya bergabung jika menekan **Terima Undangan** (`accepted`); jika ditolak (`declined`) atau masih `pending`, tidak bergabung ke tim. | [ ] | Terverifikasi di `TicketTeamTest` |
| 3.11 | Riwayat Rilis (Tanpa Edit/Hapus) | 1. Buka `/releases` | Dapat melihat daftar & mencatat rilis, namun tombol **Edit** dan **Hapus** tidak tampil. | [ ] | Terverifikasi di `ReleaseHistoryUiTest` |
| 3.12 | Laporan Periodik (Rekap Pribadi) | 1. Buka `/reports`<br>2. Klik **Ekspor CSV** dan **Export Excel** | Dropdown `Semua Developer` digantikan indikator `Rekap Pribadi: <Nama>`; data tabel & file ekspor hanya berisi progres pribadi Developer. | [ ] | Terverifikasi di `PeriodicReportUiTest` |
| 3.13 | Lonceng Notifikasi, Persistent Filter, Unsaved Guard & Logout | 1. Cek notifikasi penunjukan PIC / handover di Lonceng<br>2. Uji filter tersimpan, `beforeunload`, lalu **Logout** | Notifikasi muncul & bisa ditandai dibaca; filter terjaga saat tekan Back; logout membersihkan sesi sepenuhnya. | [ ] | **Sesi Developer selesai** |

---

## BAGIAN 4: NON-FUNCTIONAL REQUIREMENTS & REKAPITULASI PENGUJIAN

| No | Skenario Uji | Parameter Uji | Hasil Pengujian Otomatis / Baseline | Status |
| :-: | :--- | :--- | :--- | :-: |
| 4.1 | Optimasi Query & Index Database | Dashboard (5 query agregat) + index pada `bugs`, `tasks`, `users`, `repo_histories`, `notifications` | Migrasi index aktif; query beban kerja PIC menggunakan `withCount` teroptimasi | [ ] |
| 4.2 | Uji Stres 100× Iterasi Fitur & Sub-Fitur | Eksekusi PHPUnit 100× per fitur (`FeatureStress100xTest`) & 100× per sub-fitur (`SubFeatureStress100xTest`) | **18 kelompok × 100 iterasi lulus: 6.813 assertions, 0 gagal** | [ ] |
| 4.3 | Tampilan Responsif & Setengah Layar | Buka di tablet / window setengah layar | Sidebar toggle berfungsi, tabel & modal tetap terbaca rapi | [ ] |
| 4.4 | Keamanan Input (Anti-XSS) & Console | Input `<script>alert(1)</script>` pada judul/komentar & cek Console F12 | Teks di-escape aman (`textContent`), 0 Uncaught Error di Console | [ ] |

### 📊 REKAPITULASI PENGUJIAN OTOMATIS TERAKHIR (4 DESEMBER 2026)
* **Status Database:** Ter-migrasi lengkap (`comments`, `notifications`, `ticket_members`, `softDeletes` pada `projects` & `modules`, `duplicate_of_bug_id` & status `duplicate` pada `bugs`)
* **Hasil Automated Feature & Stress Test:**
  * `TicketTeamTest` (**6 passed**), `AuthAndAccountManagementTest` (**17 passed, 150 assertions**)
  * `DashboardUiTest` (**14 passed**), `KanbanBoardTest` (**16 passed**), `TaskUiTest` (**33 passed**), `BugUiTest` (**27 passed**)
  * `ReleaseHistoryUiTest` & `WebhookAndErrorReceiverApiTest`: **24 passed (129 assertions)**
  * `PeriodicReportUiTest`: **15 passed (101 assertions)**
  * `ProjectUiTest`, `ModuleUiTest`, `SoftDeleteProjectModuleTest`, `DuplicateCheckAndQuickSearchTest`: **40 passed (210 assertions)**
  * `CommentTest`, `NotificationTest`, `CopyTicketReferenceTest`, `DuplicateBugClosureTest`, `TechnicalPerformanceMetricsTest`: **lulus seluruhnya**
  * Uji Stres **100× per Fitur** (`9 tests, 3306 assertions`) & **100× per Sub-Fitur** (`9 tests, 3507 assertions`): **total 6.813 assertions, 0 gagal**
