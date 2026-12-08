<?php

namespace Tests\Feature;

use App\Models\AppComplaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_about_page(): void
    {
        $this->get('/about')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_about_page_with_version_guides_and_sidebar(): void
    {
        $user = User::factory()->create(['role' => 'developer']);

        $response = $this->actingAs($user)->get('/about');

        $response->assertOk();
        $response->assertSee('Tentang Aplikasi');
        $response->assertSee(config('app.version', 'v2.4.0'));
        $response->assertSee('Informasi &amp; Versi', false);
        $response->assertSee('Cara Kerja Setiap Fitur');
        $response->assertSee('Komplain Aplikasi');
        $response->assertSee('Master Proyek');
        $response->assertSee('Hak Akses &amp; Perizinan', false);
        $response->assertSee('Dashboard &amp; Metrik Teknis', false);
        $response->assertSee('Papan Kanban');
        $response->assertSee('Pelacak Bug &amp; Triage', false);
    }

    public function test_sidebar_includes_tentang_aplikasi_link_on_main_pages(): void
    {
        $user = User::factory()->create(['role' => 'developer']);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Tentang Aplikasi');
    }

    public function test_developer_can_submit_complaint_and_notify_admins(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => true]);
        $dev = User::factory()->create(['role' => 'developer', 'name' => 'Dev Pelapor']);

        $response = $this->actingAs($dev)->post('/about/complaints', [
            'category' => 'tampilan_ui',
            'feature_area' => 'Papan Kanban',
            'priority' => 'high',
            'title' => 'Kartu Kanban kurang lebar di tablet',
            'description' => 'Saat dibuka di layar tablet, judul kartu terpotong.',
        ]);

        $response->assertRedirect(route('about.index') . '#complaints');

        $this->assertDatabaseHas('app_complaints', [
            'user_id' => $dev->id,
            'category' => 'tampilan_ui',
            'feature_area' => 'Papan Kanban',
            'priority' => 'high',
            'status' => 'open',
            'title' => 'Kartu Kanban kurang lebar di tablet',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'title' => 'Komplain Masalah Aplikasi Baru',
            'url' => route('about.index') . '#complaints',
        ]);
    }

    public function test_only_admin_can_respond_and_update_complaint_status(): void
    {
        $admin = User::factory()->admin()->create();
        $dev = User::factory()->create(['role' => 'developer']);

        $complaint = AppComplaint::query()->create([
            'user_id' => $dev->id,
            'category' => 'bug_aplikasi',
            'feature_area' => 'Laporan Periodik',
            'title' => 'Filter tanggal reset saat pindah halaman',
            'description' => 'Filter tanggal tidak tersimpan.',
            'priority' => 'medium',
            'status' => 'open',
        ]);

        $this->actingAs($dev)->patch("/about/complaints/{$complaint->id}", [
            'status' => 'resolved',
            'admin_response' => 'Coba ubah sendiri',
        ])->assertForbidden();

        $this->actingAs($admin)->patch("/about/complaints/{$complaint->id}", [
            'status' => 'resolved',
            'admin_response' => 'Sudah diperbaiki pada rilis v2.4.0.',
        ])->assertRedirect(route('about.index') . '#complaints');

        $this->assertDatabaseHas('app_complaints', [
            'id' => $complaint->id,
            'status' => 'resolved',
            'admin_response' => 'Sudah diperbaiki pada rilis v2.4.0.',
            'responded_by' => $admin->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $dev->id,
            'title' => 'Tanggapan Komplain Aplikasi',
        ]);
    }

    public function test_owner_or_admin_can_delete_complaint_but_other_developer_cannot(): void
    {
        $owner = User::factory()->create(['role' => 'developer']);
        $otherDev = User::factory()->create(['role' => 'developer']);

        $complaint = AppComplaint::query()->create([
            'user_id' => $owner->id,
            'category' => 'lainnya',
            'feature_area' => 'Lainnya',
            'title' => 'Komplain Uji Hapus',
            'description' => 'Detail komplain.',
            'priority' => 'low',
            'status' => 'open',
        ]);

        $this->actingAs($otherDev)
            ->delete("/about/complaints/{$complaint->id}")
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete("/about/complaints/{$complaint->id}")
            ->assertRedirect(route('about.index') . '#complaints');

        $this->assertDatabaseMissing('app_complaints', ['id' => $complaint->id]);
    }

    public function test_developer_cannot_view_complaint_list_or_totals_while_admin_can(): void
    {
        $admin = User::factory()->admin()->create();
        $dev = User::factory()->create(['role' => 'developer']);

        AppComplaint::query()->create([
            'user_id' => $dev->id,
            'category' => 'bug_aplikasi',
            'feature_area' => 'Pelacak Bug',
            'title' => 'Komplain Rahasia Internal',
            'description' => 'Detail komplain hanya untuk Admin.',
            'priority' => 'high',
            'status' => 'open',
        ]);

        $devRes = $this->actingAs($dev)->get('/about');
        $devRes->assertOk();
        $devRes->assertSee('Kirim Komplain / Laporan Masalah Aplikasi Bug Tracker');
        $devRes->assertDontSee('Total Komplain');
        $devRes->assertDontSee('Daftar Komplain Masalah Aplikasi');
        $devRes->assertDontSee('Komplain Rahasia Internal');

        $adminRes = $this->actingAs($admin)->get('/about');
        $adminRes->assertOk();
        $adminRes->assertSee('Total Komplain');
        $adminRes->assertSee('Daftar Komplain Masalah Aplikasi');
        $adminRes->assertSee('Komplain Rahasia Internal');
    }
}
