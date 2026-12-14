<?php

namespace Tests\Feature;

use App\Models\Bug;
use App\Models\Project;
use App\Models\RepoHistory;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect(route('login'));
    }

    public function test_guest_is_redirected_to_login_from_root(): void
    {
        $response = $this->get('/');
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_dashboard(): void
    {
        $user = User::factory()->create(['name' => 'Raka Pratama', 'role' => 'developer']);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Dashboard');
        $response->assertSee('Raka Pratama');
        $response->assertSee('Developer');
    }

    public function test_dashboard_renders_key_metrics_and_quick_links(): void
    {
        $user = User::factory()->create(['role' => 'developer']);
        $project = Project::factory()->create(['name' => 'Sistem Presensi', 'code' => 'PRESENSI', 'status' => 'active']);

        Task::factory()->create([
            'project_id' => $project->id,
            'title' => 'Integrasi API Geolocation',
            'status' => 'in_progress',
        ]);

        Bug::factory()->create([
            'project_id' => $project->id,
            'title' => 'GPS Mocking Bypass',
            'severity' => 'critical',
            'status' => 'open',
        ]);

        RepoHistory::factory()->create([
            'project_id' => $project->id,
            'release_tags' => 'v2.1.0',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();

        // 1. Stat cards
        $response->assertSee('Proyek Aktif');
        $response->assertSee('Tugas Telah Diselesaikan');
        $response->assertSee('Akun Aktif');
        $response->assertSee('Lihat Akun Aktif');
        $response->assertSee('Jumlah Bug');
        $response->assertSee('Kritis');
        $response->assertSee('v2.1.0');

        // 2. Konten tugas & bug
        $response->assertSee('Integrasi API Geolocation');
        $response->assertSee('GPS Mocking Bypass');
        $response->assertSee('PRESENSI');

        // 3. Pintasan Navigasi
        $response->assertSee('Papan Kanban');
        $response->assertSee('Daftar Tugas');
        $response->assertSee('Pelacak Bug');
        $response->assertSee('Laporan');
    }

    public function test_dashboard_renders_blocker_alert_when_task_has_blocker(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['code' => 'PAYMENT']);

        Task::factory()->create([
            'project_id' => $project->id,
            'title' => 'Sistem Verifikasi Pembayaran',
            'status' => 'in_progress',
            'blocker_notes' => 'API Gateway timeout saat uji sandbox',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Perhatian: Terdapat 1 Tugas Mengalami Kendala (Blocker)');
        $response->assertSee('API Gateway timeout saat uji sandbox');
        $response->assertSee('Tinjau di Kanban');
    }

    public function test_dashboard_does_not_render_blocker_alert_when_task_is_done(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['code' => 'PAYMENT']);

        Task::factory()->create([
            'project_id' => $project->id,
            'title' => 'Sistem Verifikasi Pembayaran Selesai',
            'status' => 'done',
            'blocker_notes' => 'Kendala lama yang sudah terselesaikan',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('Perhatian: Terdapat');
        $response->assertDontSee('Kendala lama yang sudah terselesaikan');
    }

    public function test_dashboard_sidebar_does_not_contain_logout_button(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        // Tombol logout tidak boleh ada di sidebar
        $response->assertDontSee('id="btn-sidebar-logout"');
        $response->assertDontSee('Logout dari Sidebar');
    }

    public function test_dashboard_does_not_contain_nested_tabs(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('tab-content-nested');
        $response->assertDontSee('sub-tab-panel');
        $response->assertDontSee('tablist-nested');
    }

    public function test_dashboard_returns_json_when_requested_via_json(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/dashboard');

        $response->assertOk();
        $response->assertJsonStructure([
            'status',
            'metrics' => [
                'active_projects',
                'total_projects',
                'tasks_in_progress',
                'total_tasks',
                'open_bugs',
                'total_bugs',
                'total_releases',
            ],
            'recent_tasks',
            'urgent_bugs',
        ]);
        $this->assertSame('online', $response->json('status'));
    }

    public function test_admin_sees_master_akun_in_sidebar(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Master Akun');
    }

    public function test_developer_does_not_see_master_akun_in_sidebar(): void
    {
        $dev = User::factory()->create(['role' => 'developer']);

        $response = $this->actingAs($dev)->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('Master Akun');
    }

    public function test_developer_sees_daftar_proyek_and_daftar_modul_in_sidebar(): void
    {
        $dev = User::factory()->create(['role' => 'developer']);

        $response = $this->actingAs($dev)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Daftar Proyek');
        $response->assertSee('Daftar Modul');
        $response->assertSee('Daftar Akun');
    }

    public function test_dashboard_displays_active_and_inactive_accounts_in_modal(): void
    {
        $activeDev = User::factory()->create([
            'name' => 'Budi Developer Aktif',
            'email' => 'budi.aktif@example.com',
            'role' => 'developer',
            'is_active' => true,
            'foto_profil' => 'profile-photos/sample-dev.jpg',
        ]);

        $inactiveDev = User::factory()->create([
            'name' => 'Doni Developer Nonaktif',
            'email' => 'doni.nonaktif@example.com',
            'role' => 'developer',
            'is_active' => false,
        ]);

        $response = $this->actingAs($activeDev)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Daftar Akun Pengguna');
        $response->assertSee('Budi Developer Aktif');
        $response->assertSee('budi.aktif@example.com');
        $response->assertSee('Doni Developer Nonaktif');
        $response->assertSee('doni.nonaktif@example.com');
        $response->assertSee('Aktif');
        $response->assertSee('Nonaktif');
        $response->assertSee('/storage/profile-photos/sample-dev.jpg');
        $response->assertSee('data-status-filter="all"', false);
        $response->assertSee('data-status-filter="active"', false);
        $response->assertSee('data-status-filter="inactive"', false);
    }

    public function test_dashboard_applies_admin_global_vs_developer_personal_and_readonly_permissions(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => true]);
        $dev = User::factory()->create(['role' => 'developer', 'is_active' => true]);
        $otherDev = User::factory()->create(['role' => 'developer', 'is_active' => true]);

        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();

        Task::factory()->create(['project_id' => $projectA->id, 'assigned_to' => $dev->id, 'status' => 'in_progress']);
        Task::factory()->create(['project_id' => $projectB->id, 'assigned_to' => $otherDev->id, 'status' => 'in_progress']);
        Bug::factory()->create(['project_id' => $projectA->id, 'assigned_to' => $dev->id, 'severity' => 'critical', 'status' => 'open']);

        // Admin: Global scope
        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Global (Seluruh Proyek &amp; Tim)', false)
            ->assertSee('Pemantauan Kinerja Tim (Admin)')
            ->assertDontSee('Tugas Pribadi Saya');

        $this->actingAs($admin)->getJson('/dashboard')
            ->assertOk()
            ->assertJsonPath('scope', 'global');

        // Developer: Personal/Tim scope & Read-Only technical metrics
        $this->actingAs($dev)->get('/dashboard')
            ->assertOk()
            ->assertSee('Personal &amp; Tim (Fokus Pekerjaan Pribadi &amp; Proyek Terkait)', false)
            ->assertSee('Tugas Pribadi Saya')
            ->assertSee('Bug Terkait Saya')
            ->assertSee('Proyek Terkait Saya')
            ->assertSee('Read-Only &bull; Transparansi Kualitas Kode', false);

        $this->actingAs($dev)->getJson('/dashboard')
            ->assertOk()
            ->assertJsonPath('scope', 'personal')
            ->assertJsonPath('personal_metrics.my_tasks_in_progress', 1)
            ->assertJsonPath('personal_metrics.my_open_bugs', 1)
            ->assertJsonPath('personal_metrics.related_projects_count', 1);
    }
}
