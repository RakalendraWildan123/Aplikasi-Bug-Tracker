<?php

namespace App\Http\Controllers;

use App\Models\AppComplaint;
use App\Models\AppNotification;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AboutController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $statusFilter = $request->string('status')->toString();
        $search = $request->string('search')->toString();

        $complaints = collect();
        $metrics = null;

        if ($user->isAdmin()) {
            $complaints = AppComplaint::query()
                ->with(['reporter:id,name,role,avatar,avatar_bg,foto_profil', 'responder:id,name,role'])
                ->when(in_array($statusFilter, AppComplaint::STATUSES, true), fn ($q) => $q->where('status', $statusFilter))
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('title', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%")
                            ->orWhere('feature_area', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->get();

            $metrics = [
                'total' => AppComplaint::query()->count(),
                'open' => AppComplaint::query()->where('status', 'open')->count(),
                'in_review' => AppComplaint::query()->where('status', 'in_review')->count(),
                'resolved' => AppComplaint::query()->whereIn('status', ['resolved', 'closed'])->count(),
            ];
        }

        $appInfo = [
            'name' => config('app.name', 'Aplikasi Monitoring & Manajemen IT Developer'),
            'version' => config('app.version', 'v2.5.1'),
            'release_date' => '15 Desember 2026',
            'environment' => app()->environment(),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'database_driver' => config('database.default', 'mysql'),
            'storage_mode' => MediaStorage::diskName() === 'minio'
                ? 'MinIO Object Storage (account-profile & bugs-report)'
                : 'Local Public Storage',
        ];

        $changelog = [
            [
                'version' => 'v2.5.1',
                'date' => '15 Desember 2026',
                'highlights' => [
                    'Penerapan Laravel Reverb real-time pada Notifikasi Lonceng di seluruh halaman dan pembaruan kartu Papan Kanban antar pengguna.',
                    'Penambahan sidebar geser Ruang Obrolan ala WhatsApp khusus mode setengah layar / mobile pada halaman Chat Tim tanpa mengubah tampilan fullscreen PC.',
                    'Penyederhanaan navigasi sidebar operasional ke komponen bersama dan perbaikan UI responsif.',
                ],
            ],
            [
                'version' => 'v2.5.0',
                'date' => '14 Desember 2026',
                'highlights' => [
                    'Penambahan fitur Chat Tim Real-Time menggunakan Laravel Reverb (Obrolan Tim Umum & Pesan Langsung / DM) beserta indikator anggota online.',
                    'Menu klik kanan ala WhatsApp pada gelembung chat (Balas, Salin, Teruskan, Edit, Hapus) serta notifikasi lonceng otomatis untuk DM pribadi.',
                    'Integrasi Laravel Reverb pada komentar Papan Kanban, Daftar Tugas, dan Pelacak Bug secara real-time dengan lazy-load Echo agar perpindahan halaman tetap cepat.',
                    'Penambahan menu Daftar Proyek, Daftar Modul, dan Daftar Akun (Mode Baca) khusus Developer serta ikon lingkaran aplikasi BT dan optimalisasi Dark Mode.',
                ],
            ],
            [
                'version' => 'v2.4.1',
                'date' => '8 Desember 2026',
                'highlights' => [
                    'Perbaikan layout fullscreen & mode setengah layar pada halaman Tentang Aplikasi agar menu navigasi tidak menumpuk.',
                    'Pemindahan daftar fitur ke bawah navigasi internal dengan detail Cara Kerja, Langkah-Langkah, dan Hak Akses per peran.',
                    'Pembatasan daftar & total komplain masalah aplikasi khusus untuk Admin.',
                    'Optimasi kecepatan loading aplikasi (file session/cache driver, compiled config/route/view cache, dan build aset produksi).',
                ],
            ],
            [
                'version' => 'v2.4.0',
                'date' => '8 Desember 2026',
                'highlights' => [
                    'Penambahan halaman Tentang Aplikasi (Info Versi, Panduan Cara Kerja Fitur, dan Komplain Masalah Aplikasi).',
                    'Pemisahan bucket MinIO menjadi account-profile (foto profil) dan bugs-report (lampiran bug/tugas).',
                    'Ekspor Laporan Periodik Excel (.xlsx) 4 sheet dengan formula otomatis serta format Cetak PDF formal.',
                    'Pop-up 403 Forbidden, tombol Lihat Deskripsi Proyek/Modul untuk Developer, dan bubble chat diskusi kanan-kiri.',
                ],
            ],
            [
                'version' => 'v2.3.0',
                'date' => '4 Desember 2026',
                'highlights' => [
                    'Fitur Tim & Kolaborasi Tiket (penunjukan langsung Admin & undangan terima/tolak Developer).',
                    'Dark Mode tersimpan per akun, Quick Reassign PIC di Kanban, dan deteksi duplikat bug (5 kata kunci).',
                    'Metrik Performa Teknis (MTTR, Bug Density per Modul, dan Re-open Rate).',
                ],
            ],
        ];

        $featureGuides = [
            [
                'slug' => 'dashboard',
                'name' => 'Dashboard & Metrik Teknis',
                'role' => 'Admin & Developer',
                'summary' => 'Pusat pemantauan progres proyek, tugas, bug aktif, dan kualitas rekayasa perangkat lunak secara real-time.',
                'how_it_works' => 'Sistem menghitung agregasi data langsung dari tabel tugas dan bug sesuai peran pengguna. Admin melihat statistik global seluruh tim, sedangkan Developer melihat statistik tugas dan bug yang ditugaskan kepadanya atau timnya.',
                'steps' => [
                    'Buka menu Dashboard pada sidebar.',
                    'Periksa kartu ringkasan tugas selesai, bug aktif, dan proyek terkait.',
                    'Pantau panel Metrik Performa Teknis: MTTR (rata-rata jam/hari penyelesaian bug), Bug Density per Modul, dan Re-open Rate.',
                    'Jika ada Alert Blocker (tugas belum Done yang memiliki kendala), klik item terkait untuk segera ditindaklanjuti.',
                ],
                'permissions' => [
                    'Admin' => 'Melihat metrik global seluruh proyek & developer, membuka modal daftar akun aktif/nonaktif, dan memantau semua alert blocker.',
                    'Developer' => 'Melihat metrik personal & timnya (Read-Only) pada 3 kartu fokus (Tugas Pribadi, Bug Terkait, Proyek Terkait).',
                ],
            ],
            [
                'slug' => 'projects',
                'name' => 'Master Proyek',
                'role' => 'Admin (Full) • Developer (Read-Only)',
                'summary' => 'Pengelolaan proyek induk, kode proyek unik, repositori Git, status siklus hidup, dan API Key untuk integrasi webhook.',
                'how_it_works' => 'Setiap proyek memiliki kode unik, warna identitas, status siklus (Active, Maintenance, Archived), dan API Key acak. Proyek yang berstatus Archived disembunyikan dari tab Aktif dan hanya tampil di tab Arsip atau filter Diarsipkan.',
                'steps' => [
                    'Buka menu Master Proyek pada sidebar.',
                    'Admin: Klik Tambah Proyek untuk mendaftarkan proyek baru, atau Edit untuk mengubah detail, status siklus, dan menyalin/me-regenerate API Key.',
                    'Admin: Gunakan tombol Arsipkan (Soft Delete) untuk memindahkan proyek ke tab Arsip, atau Pulihkan untuk mengaktifkannya kembali.',
                    'Developer: Gunakan pencarian/filter lalu klik tombol Lihat Deskripsi pada baris proyek untuk membaca deskripsi lengkap dan link repositori Git.',
                ],
                'permissions' => [
                    'Admin' => 'Tambah proyek, Edit proyek, Lihat/Salin & Regenerate API Key, Arsipkan (Soft Delete), dan Pulihkan dari Arsip.',
                    'Developer' => 'Mode Baca: melihat daftar proyek aktif, memfilter data, dan membuka pop-up Lihat Deskripsi (tidak bisa mengubah data atau melihat API Key).',
                ],
            ],
            [
                'slug' => 'modules',
                'name' => 'Master Modul',
                'role' => 'Admin (Full) • Developer (Read-Only)',
                'summary' => 'Pemecahan proyek induk menjadi modul-modul fungsional agar pelacakan bug dan tugas lebih terstruktur.',
                'how_it_works' => 'Setiap modul terikat ke satu proyek induk. Jumlah tugas dan bug per modul dihitung otomatis untuk menghasilkan metrik Bug Density di Dashboard.',
                'steps' => [
                    'Buka menu Master Modul pada sidebar.',
                    'Admin: Klik Tambah Modul, pilih Proyek Induk, isi nama modul dan deskripsinya.',
                    'Admin: Edit, Arsipkan, atau Pulihkan modul dari tab Arsip sesuai kebutuhan.',
                    'Developer: Klik tombol Lihat Deskripsi untuk memahami ruang lingkup modul yang sedang dikerjakan.',
                ],
                'permissions' => [
                    'Admin' => 'Tambah modul, Edit modul, Arsipkan (Soft Delete), dan Pulihkan modul.',
                    'Developer' => 'Mode Baca: melihat daftar modul, memfilter per proyek, dan membuka pop-up Lihat Deskripsi.',
                ],
            ],
            [
                'slug' => 'kanban',
                'name' => 'Papan Kanban',
                'role' => 'Admin & Developer',
                'summary' => 'Visualisasi alur kerja tugas secara real-time dalam 4 kolom status: To Do, In Progress, Review, dan Done.',
                'how_it_works' => 'Perpindahan status menggunakan Optimistic UI + AJAX PATCH ke server. Kartu menampilkan seluruh anggota tim secara seragam, deadline, dan tombol diskusi komentar bergaya bubble chat.',
                'steps' => [
                    'Buka menu Papan Kanban dan pilih filter Proyek, Tipe Tugas, atau Developer jika diperlukan.',
                    'Geser kartu antar kolom (drag & drop) atau gunakan tombol panah kiri/kanan dan dropdown status.',
                    'Admin dapat mengganti PIC langsung dari dropdown di kartu (Quick Reassign).',
                    'Klik ikon komentar pada kartu mana saja untuk berdiskusi melalui pop-up bubble chat.',
                ],
                'permissions' => [
                    'Admin' => 'Menggeser, mengedit, dan mengganti PIC (Quick Reassign) pada semua kartu tugas serta berkomentar di semua kartu.',
                    'Developer' => 'Menggeser & mengedit kartu miliknya atau yang ia ikuti sebagai anggota tim; pada kartu orang lain hanya Mode Baca & tetap bisa mengirim komentar.',
                ],
            ],
            [
                'slug' => 'tasks',
                'name' => 'Daftar Tugas',
                'role' => 'Admin & Developer',
                'summary' => 'Pengelolaan tugas harian dalam mode Mandiri atau Tim, lampiran file, anotasi gambar, dan serah terima (Handover).',
                'how_it_works' => 'Admin dapat menunjuk PIC dan tim secara langsung. Developer otomatis ditugaskan ke tugas buatannya sendiri dan dapat mengundang rekan tim (status menunggu persetujuan hingga diterima). Tugas non-Done bisa dialihkan (Transfer) atau diambil alih (Takeover) dengan persetujuan pemilik.',
                'steps' => [
                    'Buka Daftar Tugas, klik Tambah Tugas, lalu pilih mode Mandiri atau Tim.',
                    'Isi proyek, modul, judul, tipe tugas, tanggal target, dan lampiran/anotasi jika ada.',
                    'Gunakan tombol Ambil Alih pada tugas milik rekan lain (non-Done & bukan tim Anda), atau Alihkan untuk menyerahkan tugas Anda.',
                    'Jika tugas sudah berstatus Done, Admin dapat menekan Buat Rilis untuk mencatat rilis.',
                ],
                'permissions' => [
                    'Admin' => 'Memilih PIC & anggota tim langsung, Edit/Hapus semua tugas, Alihkan tugas, dan membuat Riwayat Rilis dari tugas Done.',
                    'Developer' => 'Membuat tugas (auto-assign ke diri sendiri), mengundang rekan tim, Edit/Hapus & Alihkan tugas miliknya/tim (Edit/Hapus tugas orang lain dibatasi), serta mengajukan Takeover.',
                ],
            ],
            [
                'slug' => 'bugs',
                'name' => 'Pelacak Bug & Triage',
                'role' => 'Admin & Developer',
                'summary' => 'Pelaporan bug dengan template 3 poin, deteksi duplikat otomatis, anotasi screenshot, dan konversi bug menjadi tugas.',
                'how_it_works' => 'Saat mengetik judul bug (minimal 5 kata kunci yang cocok), sistem otomatis mendeteksi bug terbuka yang mirip untuk mencegah laporan ganda. Bug yang sudah tervalidasi dapat dikonversi oleh Admin menjadi Task bertipe Maintenance ([Bug Fix]).',
                'steps' => [
                    'Buka Pelacak Bug lalu klik Laporkan Bug.',
                    'Klik Isi Template Laporan Bug, isi judul, pilih modul & keparahan, serta unggah screenshot + anotasi jika perlu.',
                    'PIC atau Admin mengisi Root Cause & Solusi saat bug ditangani, atau menandainya sebagai Duplikat dari #BUG-xxx.',
                    'Admin klik Konversi ke Task untuk membuat tiket pengerjaan di Daftar Tugas & Kanban.',
                ],
                'permissions' => [
                    'Admin' => 'Melaporkan bug, menunjuk PIC & tim langsung, Konversi ke Task (Triage), mengisi solusi/duplikat, dan menghapus bug mana saja.',
                    'Developer' => 'Melaporkan bug (auto-assign ke pelapor), mengundang tim, mengisi Root Cause/Solusi & menandai Duplikat pada bug yang ditangani, dan menghapus bug buatannya sendiri.',
                ],
            ],
            [
                'slug' => 'releases',
                'name' => 'Riwayat Rilis & API Webhook',
                'role' => 'Admin (Full) • Developer (Catat Rilis)',
                'summary' => 'Pencatatan tag versi rilis, commit hash, branch, serta integrasi otomatis dari Git dan aplikasi klien.',
                'how_it_works' => 'Rilis dapat dicatat manual atau otomatis via POST /api/webhooks/git menggunakan X-API-Key proyek. Commit yang menyebut [TASK-xxx] atau [BUG-xxx] otomatis memindahkan status tiket ke Review (kecuali yang sudah Done/Resolved).',
                'steps' => [
                    'Buka Riwayat Rilis untuk melihat log deployment dan commit per proyek.',
                    'Klik Catat Rilis Baru untuk mencatat tag rilis, branch, commit hash, dan ringkasan perubahan.',
                    'Untuk integrasi otomatis, kirim webhook Git ke POST /api/webhooks/git atau exception ke POST /api/errors dengan header X-API-Key.',
                ],
                'permissions' => [
                    'Admin' => 'Melihat, mencatat, mengedit, dan menghapus riwayat rilis serta mengelola API Key proyek.',
                    'Developer' => 'Melihat daftar riwayat rilis dan mencatat rilis baru (tombol Edit & Hapus disembunyikan).',
                ],
            ],
            [
                'slug' => 'evaluations',
                'name' => 'Evaluasi Aplikasi & Tindak Lanjut',
                'role' => 'Admin & Developer',
                'summary' => 'Pemantauan kendala operasional periodik proyek dan pengelolaan rencana tindak lanjut (Action Items).',
                'how_it_works' => 'Tombol Auto-Sync menyinkronkan ringkasan kendala operasional (bug kritis/tinggi & tugas terhambat) serta performa penyelesaian per proyek tanpa menduplikasi bug ke daftar tindak lanjut. Tindak lanjut yang sudah selesai (completed / Task Done) otomatis hilang dari daftar aktif.',
                'steps' => [
                    'Buka menu Evaluasi Aplikasi dan klik Auto-Sync untuk memperbarui ringkasan proyek.',
                    'Klik detail evaluasi pada proyek untuk menambahkan Rencana Tindak Lanjut (Action Item) baru.',
                    'Klik Konversi ke Task agar tindak lanjut masuk ke Daftar Tugas & Papan Kanban sebagai tugas Peningkatan.',
                ],
                'permissions' => [
                    'Admin' => 'Menjalankan Auto-Sync, menambah/mengedit/menghapus evaluasi, menambah Action Item, mengubah status, dan mengonversi ke Task.',
                    'Developer' => 'Melihat hasil evaluasi, menjalankan sinkronisasi, serta mencatat dan menindaklanjuti Action Item.',
                ],
            ],
            [
                'slug' => 'reports',
                'name' => 'Laporan Periodik (CSV, .xlsx, PDF)',
                'role' => 'Admin (Tim Utuh) • Developer (Rekap Pribadi)',
                'summary' => 'Penyusunan laporan kinerja berdasarkan rentang tanggal, proyek, dan developer dalam format CSV, Excel (.xlsx), dan PDF.',
                'how_it_works' => 'Admin dapat memfilter seluruh developer dan proyek, sedangkan Developer otomatis dibatasi pada aktivitas pribadinya. Ekspor Excel menggunakan PhpSpreadsheet (.xlsx) 4 sheet dengan formula otomatis, dan Cetak PDF menggunakan template dokumen formal ber-kop putih bersih.',
                'steps' => [
                    'Buka Laporan Periodik dan pilih preset periode (7 Hari, Bulan Ini, Kuartal Ini, atau Custom).',
                    'Pilih filter Proyek atau Developer (khusus Admin).',
                    'Klik Ekspor CSV, Export Excel (.xlsx), atau Cetak / Simpan PDF.',
                ],
                'permissions' => [
                    'Admin' => 'Melihat dan mengekspor laporan seluruh tim dan semua proyek.',
                    'Developer' => 'Melihat dan mengekspor laporan rekap pribadi (aktivitas tugas & bug miliknya sendiri).',
                ],
            ],
            [
                'slug' => 'chat',
                'name' => 'Chat Tim & Komentar Real-Time',
                'role' => 'Admin & Developer',
                'summary' => 'Komunikasi instan antar anggota tim melalui Obrolan Tim (Umum), Pesan Langsung (DM), serta komentar tiket real-time berbasis Laravel Reverb.',
                'how_it_works' => 'Pesan chat dan komentar tiket dikirim lewat HTTP lalu disiarkan seketika oleh Laravel Reverb ke browser penerima melalui WebSocket (Presence Channel team-chat untuk status online & obrolan umum, serta Private Channel untuk DM dan komentar tiket).',
                'steps' => [
                    'Buka menu Chat Tim pada sidebar di bawah kategori Komunikasi & Informasi.',
                    'Pilih Obrolan Tim (Umum) untuk diskusi semua anggota, atau klik nama anggota tim di daftar Pesan Langsung (DM) untuk obrolan pribadi.',
                    'Ketik pesan lalu tekan Enter atau klik Kirim; penerima DM akan mendapat notifikasi lonceng yang langsung mengarah ke obrolan terkait.',
                    'Klik kanan pada gelembung pesan mana saja untuk Balas (Reply), Salin (Copy), Teruskan (Forward), Edit (pesan sendiri), atau Hapus.',
                ],
                'permissions' => [
                    'Admin' => 'Mengirim pesan di Obrolan Tim & DM, melihat status online anggota, membalas/meneruskan/mengedit pesan sendiri, dan menghapus pesan mana saja.',
                    'Developer' => 'Mengirim pesan di Obrolan Tim & DM, melihat status online anggota, membalas/meneruskan/mengedit pesan sendiri, dan menghapus pesan miliknya sendiri.',
                ],
            ],
        ];

        return view('about.index', [
            'user' => $user,
            'appInfo' => $appInfo,
            'changelog' => $changelog,
            'featureGuides' => $featureGuides,
            'complaints' => $complaints,
            'metrics' => $metrics,
            'statusFilter' => $statusFilter,
            'search' => $search,
        ]);
    }

    public function storeComplaint(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'category' => ['required', 'string', Rule::in(AppComplaint::CATEGORIES)],
            'feature_area' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:3000'],
            'priority' => ['required', 'string', Rule::in(AppComplaint::PRIORITIES)],
        ], [
            'title.required' => 'Judul keluhan wajib diisi.',
            'description.required' => 'Deskripsi masalah wajib diisi.',
        ]);

        $complaint = AppComplaint::query()->create([
            'user_id' => $user->id,
            'category' => $validated['category'],
            'feature_area' => trim($validated['feature_area']),
            'title' => trim($validated['title']),
            'description' => trim($validated['description']),
            'priority' => $validated['priority'],
            'status' => 'open',
        ]);

        // Kirim notifikasi lonceng ke seluruh Admin aktif (kecuali pelapor sendiri)
        $adminIds = User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->pluck('id');

        foreach ($adminIds as $adminId) {
            AppNotification::query()->create([
                'user_id' => $adminId,
                'title' => 'Komplain Masalah Aplikasi Baru',
                'message' => "{$user->name} melaporkan masalah [{$complaint->feature_area}]: {$complaint->title}",
                'type' => 'warning',
                'url' => route('about.index') . '#complaints',
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Komplain masalah aplikasi berhasil dikirim.',
                'complaint' => $complaint->load(['reporter:id,name,role']),
            ], 201);
        }

        return redirect(route('about.index') . '#complaints')
            ->with('status', 'Komplain masalah aplikasi berhasil dikirim dan diteruskan ke Admin.');
    }

    public function updateComplaint(Request $request, AppComplaint $complaint): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat menanggapi atau mengubah status komplain aplikasi.');
        }

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(AppComplaint::STATUSES)],
            'admin_response' => ['nullable', 'string', 'max:3000'],
        ]);

        $complaint->update([
            'status' => $validated['status'],
            'admin_response' => isset($validated['admin_response']) ? trim((string) $validated['admin_response']) : $complaint->admin_response,
            'responded_by' => $user->id,
            'responded_at' => now(),
        ]);

        if ((int) $complaint->user_id !== (int) $user->id) {
            AppNotification::query()->create([
                'user_id' => $complaint->user_id,
                'title' => 'Tanggapan Komplain Aplikasi',
                'message' => "Admin memperbarui status komplain '{$complaint->title}' menjadi " . strtoupper(str_replace('_', ' ', $complaint->status)) . '.',
                'type' => $complaint->status === 'resolved' ? 'success' : 'info',
                'url' => route('about.index') . '#complaints',
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tanggapan & status komplain berhasil diperbarui.',
                'complaint' => $complaint->fresh(['reporter:id,name,role', 'responder:id,name,role']),
            ]);
        }

        return redirect(route('about.index') . '#complaints')
            ->with('status', 'Tanggapan & status komplain berhasil diperbarui.');
    }

    public function destroyComplaint(Request $request, AppComplaint $complaint): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && (int) $complaint->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus komplain ini.');
        }

        $complaint->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Komplain berhasil dihapus.',
            ]);
        }

        return redirect(route('about.index') . '#complaints')
            ->with('status', 'Komplain berhasil dihapus.');
    }
}
