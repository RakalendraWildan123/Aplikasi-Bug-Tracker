<?php

use App\Http\Controllers\AccountProfileController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::model('release', \App\Models\RepoHistory::class);
Route::model('evaluation', \App\Models\AppEvaluation::class);
Route::model('actionItem', \App\Models\ActionItem::class);

Route::middleware(['guest', 'prevent-back-history'])->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
    Route::post('/forgot-password-request', [LoginController::class, 'requestPasswordReset'])->name('login.forgot-password');
});

Route::middleware(['auth', 'role', 'prevent-back-history'])->group(function () {
    Route::get('/', [\App\Http\Controllers\DashboardController::class, 'index'])->name('home');
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/account', [AccountProfileController::class, 'edit'])->name('account.edit');
    Route::post('/account/verify-password', [AccountProfileController::class, 'verifyPassword'])->name('account.verify-password');
    Route::put('/account/profile', [AccountProfileController::class, 'updateProfile'])->name('account.profile.update');
    Route::put('/account/password', [AccountProfileController::class, 'updatePassword'])->name('account.password.update');

    Route::get('/kanban', [\App\Http\Controllers\KanbanController::class, 'index'])->name('kanban.index');
    Route::put('/kanban/tasks/{task}', [\App\Http\Controllers\KanbanController::class, 'update'])->name('kanban.tasks.update');
    Route::patch('/kanban/tasks/{task}/status', [\App\Http\Controllers\KanbanController::class, 'updateStatus'])->name('kanban.tasks.update-status');
    Route::patch('/kanban/tasks/{task}/reassign', [\App\Http\Controllers\KanbanController::class, 'reassign'])->name('kanban.tasks.reassign');

    Route::get('/tasks', [\App\Http\Controllers\TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [\App\Http\Controllers\TaskController::class, 'store'])->name('tasks.store');
    Route::put('/tasks/{task}', [\App\Http\Controllers\TaskController::class, 'update'])->name('tasks.update');
    Route::delete('/tasks/{task}', [\App\Http\Controllers\TaskController::class, 'destroy'])->name('tasks.destroy');
    Route::post('/tasks/{task}/takeover', [\App\Http\Controllers\TaskController::class, 'takeover'])->name('tasks.takeover');
    Route::post('/tasks/{task}/transfer', [\App\Http\Controllers\TaskController::class, 'transfer'])->name('tasks.transfer');
    Route::post('/tasks/{task}/handover/approve', [\App\Http\Controllers\TaskController::class, 'approveHandover'])->name('tasks.handover.approve');
    Route::post('/tasks/{task}/handover/reject', [\App\Http\Controllers\TaskController::class, 'rejectHandover'])->name('tasks.handover.reject');
    Route::post('/tasks/{task}/handover/cancel', [\App\Http\Controllers\TaskController::class, 'cancelHandover'])->name('tasks.handover.cancel');
    Route::post('/kanban/tasks/{task}/takeover', [\App\Http\Controllers\TaskController::class, 'takeover'])->name('kanban.tasks.takeover');
    Route::post('/kanban/tasks/{task}/transfer', [\App\Http\Controllers\TaskController::class, 'transfer'])->name('kanban.tasks.transfer');
    Route::post('/kanban/tasks/{task}/handover/approve', [\App\Http\Controllers\TaskController::class, 'approveHandover'])->name('kanban.tasks.handover.approve');
    Route::post('/kanban/tasks/{task}/handover/reject', [\App\Http\Controllers\TaskController::class, 'rejectHandover'])->name('kanban.tasks.handover.reject');
    Route::post('/kanban/tasks/{task}/handover/cancel', [\App\Http\Controllers\TaskController::class, 'cancelHandover'])->name('kanban.tasks.handover.cancel');

    Route::get('/quick-search', \App\Http\Controllers\QuickSearchController::class)->name('quick-search');
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::delete('/notifications/{notification}', [\App\Http\Controllers\NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::delete('/notifications', [\App\Http\Controllers\NotificationController::class, 'destroyAll'])->name('notifications.destroy-all');

    Route::get('/bugs', [\App\Http\Controllers\BugController::class, 'index'])->name('bugs.index');
    Route::get('/bugs/check-duplicate', [\App\Http\Controllers\BugController::class, 'checkDuplicate'])->name('bugs.check-duplicate');
    Route::post('/bugs', [\App\Http\Controllers\BugController::class, 'store'])->name('bugs.store');
    Route::get('/bugs/{bug}', [\App\Http\Controllers\BugController::class, 'show'])->name('bugs.show');
    Route::put('/bugs/{bug}', [\App\Http\Controllers\BugController::class, 'update'])->name('bugs.update');
    Route::delete('/bugs/{bug}', [\App\Http\Controllers\BugController::class, 'destroy'])->name('bugs.destroy');
    Route::post('/bugs/{bug}/takeover', [\App\Http\Controllers\BugController::class, 'takeover'])->name('bugs.takeover');
    Route::post('/bugs/{bug}/convert-to-task', [\App\Http\Controllers\BugController::class, 'convertToTask'])->name('bugs.convert-to-task');
    Route::get('/bugs/{bug}/comments', [\App\Http\Controllers\CommentController::class, 'indexBug'])->name('bugs.comments.index');
    Route::post('/bugs/{bug}/comments', [\App\Http\Controllers\CommentController::class, 'storeBug'])->name('bugs.comments.store');
    Route::get('/tasks/{task}/comments', [\App\Http\Controllers\CommentController::class, 'indexTask'])->name('tasks.comments.index');
    Route::post('/tasks/{task}/comments', [\App\Http\Controllers\CommentController::class, 'storeTask'])->name('tasks.comments.store');
    Route::delete('/comments/{comment}', [\App\Http\Controllers\CommentController::class, 'destroy'])->name('comments.destroy');

    // Tim & Undangan Tim pada Bug / Task
    Route::get('/bugs/{bug}/team', [\App\Http\Controllers\TicketTeamController::class, 'indexBug'])->name('bugs.team.index');
    Route::post('/bugs/{bug}/team', [\App\Http\Controllers\TicketTeamController::class, 'inviteBug'])->name('bugs.team.invite');
    Route::get('/tasks/{task}/team', [\App\Http\Controllers\TicketTeamController::class, 'indexTask'])->name('tasks.team.index');
    Route::post('/tasks/{task}/team', [\App\Http\Controllers\TicketTeamController::class, 'inviteTask'])->name('tasks.team.invite');
    Route::post('/team-members/{member}/respond', [\App\Http\Controllers\TicketTeamController::class, 'respond'])->name('team-members.respond');
    Route::delete('/team-members/{member}', [\App\Http\Controllers\TicketTeamController::class, 'destroy'])->name('team-members.destroy');

    // Riwayat Rilis & Repo Modul
    Route::get('/releases', [\App\Http\Controllers\RepoHistoryController::class, 'index'])->name('releases.index');
    Route::post('/releases', [\App\Http\Controllers\RepoHistoryController::class, 'store'])->name('releases.store');
    Route::get('/releases/{release}', [\App\Http\Controllers\RepoHistoryController::class, 'show'])->name('releases.show');
    Route::put('/releases/{release}', [\App\Http\Controllers\RepoHistoryController::class, 'update'])->name('releases.update');
    Route::delete('/releases/{release}', [\App\Http\Controllers\RepoHistoryController::class, 'destroy'])->name('releases.destroy');

    // Evaluasi Aplikasi & Rencana Tindak Lanjut
    Route::get('/evaluations', [\App\Http\Controllers\AppEvaluationController::class, 'index'])->name('evaluations.index');
    Route::post('/evaluations', [\App\Http\Controllers\AppEvaluationController::class, 'store'])->name('evaluations.store');
    Route::post('/evaluations/auto-sync', [\App\Http\Controllers\AppEvaluationController::class, 'autoSync'])->name('evaluations.auto-sync');
    Route::post('/evaluations/{evaluation}/sync', [\App\Http\Controllers\AppEvaluationController::class, 'syncSingle'])->name('evaluations.sync');
    Route::get('/evaluations/{evaluation}', [\App\Http\Controllers\AppEvaluationController::class, 'show'])->name('evaluations.show');
    Route::put('/evaluations/{evaluation}', [\App\Http\Controllers\AppEvaluationController::class, 'update'])->name('evaluations.update');
    Route::delete('/evaluations/{evaluation}', [\App\Http\Controllers\AppEvaluationController::class, 'destroy'])->name('evaluations.destroy');

    Route::post('/evaluations/{evaluation}/action-items', [\App\Http\Controllers\AppEvaluationController::class, 'storeActionItem'])->name('evaluations.action-items.store');
    Route::post('/evaluations/action-items/{actionItem}/convert-to-task', [\App\Http\Controllers\AppEvaluationController::class, 'convertToTask'])->name('evaluations.action-items.convert-to-task');
    Route::patch('/evaluations/action-items/{actionItem}/status', [\App\Http\Controllers\AppEvaluationController::class, 'updateActionItemStatus'])->name('evaluations.action-items.update-status');
    Route::delete('/evaluations/action-items/{actionItem}', [\App\Http\Controllers\AppEvaluationController::class, 'destroyActionItem'])->name('evaluations.action-items.destroy');

    // Laporan Periodik
    Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/csv', [\App\Http\Controllers\ReportController::class, 'exportCsv'])->name('reports.export.csv');
    Route::get('/reports/export/excel', [\App\Http\Controllers\ReportController::class, 'exportExcel'])->name('reports.export.excel');

    // Tentang Aplikasi (Informasi Versi, Panduan Fitur & Komplain Masalah Aplikasi)
    Route::get('/about', [\App\Http\Controllers\AboutController::class, 'index'])->name('about.index');
    Route::post('/about/complaints', [\App\Http\Controllers\AboutController::class, 'storeComplaint'])->name('about.complaints.store');
    Route::patch('/about/complaints/{complaint}', [\App\Http\Controllers\AboutController::class, 'updateComplaint'])->name('about.complaints.update');
    Route::delete('/about/complaints/{complaint}', [\App\Http\Controllers\AboutController::class, 'destroyComplaint'])->name('about.complaints.destroy');

    // Chat Real-Time Tim (Laravel Reverb)
    Route::get('/chat', [\App\Http\Controllers\ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/messages', [\App\Http\Controllers\ChatController::class, 'messages'])->name('chat.messages');
    Route::post('/chat/messages', [\App\Http\Controllers\ChatController::class, 'store'])->name('chat.messages.store');
    Route::put('/chat/messages/{chatMessage}', [\App\Http\Controllers\ChatController::class, 'update'])->name('chat.messages.update');
    Route::post('/chat/messages/{chatMessage}/forward', [\App\Http\Controllers\ChatController::class, 'forward'])->name('chat.messages.forward');
    Route::delete('/chat/messages/{chatMessage}', [\App\Http\Controllers\ChatController::class, 'destroy'])->name('chat.messages.destroy');

    // Fitur Master Data (Developer Read-Only; Mutasi khusus Admin)
    Route::get('/projects', [\App\Http\Controllers\ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/{project}', [\App\Http\Controllers\ProjectController::class, 'show'])->name('projects.show');

    Route::get('/modules', [\App\Http\Controllers\ModuleController::class, 'index'])->name('modules.index');
    Route::get('/modules/{module}', [\App\Http\Controllers\ModuleController::class, 'show'])->name('modules.show');

    Route::get('/accounts', [\App\Http\Controllers\Admin\AccountController::class, 'index'])->name('accounts.index');

    // Fitur Master Data Khusus Atasan / Admin
    Route::middleware('role:admin')->group(function () {
        Route::post('/projects', [\App\Http\Controllers\ProjectController::class, 'store'])->name('projects.store');
        Route::put('/projects/{project}', [\App\Http\Controllers\ProjectController::class, 'update'])->name('projects.update');
        Route::post('/projects/{project}/regenerate-key', [\App\Http\Controllers\ProjectController::class, 'regenerateApiKey'])->name('projects.regenerate-key');
        Route::post('/projects/{project}/restore', [\App\Http\Controllers\ProjectController::class, 'restore'])->withTrashed()->name('projects.restore');
        Route::delete('/projects/{project}', [\App\Http\Controllers\ProjectController::class, 'destroy'])->name('projects.destroy');

        Route::post('/modules', [\App\Http\Controllers\ModuleController::class, 'store'])->name('modules.store');
        Route::put('/modules/{module}', [\App\Http\Controllers\ModuleController::class, 'update'])->name('modules.update');
        Route::post('/modules/{module}/restore', [\App\Http\Controllers\ModuleController::class, 'restore'])->withTrashed()->name('modules.restore');
        Route::delete('/modules/{module}', [\App\Http\Controllers\ModuleController::class, 'destroy'])->name('modules.destroy');
        // Master Akun / CRUD Akun (Khusus Atasan / Admin)
        Route::prefix('admin/accounts')
            ->name('admin.accounts.')
            ->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\AccountController::class, 'index'])->name('index');
                Route::get('/create', [\App\Http\Controllers\Admin\AccountController::class, 'create'])->name('create');
                Route::post('/', [\App\Http\Controllers\Admin\AccountController::class, 'store'])->name('store');
                Route::get('/{user}', [\App\Http\Controllers\Admin\AccountController::class, 'show'])->name('show');
                Route::get('/{user}/edit', [\App\Http\Controllers\Admin\AccountController::class, 'edit'])->name('edit');
                Route::put('/{user}', [\App\Http\Controllers\Admin\AccountController::class, 'update'])->name('update');
                Route::patch('/{user}/toggle-active', [\App\Http\Controllers\Admin\AccountController::class, 'toggleActive'])->name('toggle-active');
                Route::patch('/{user}/reset-password', [\App\Http\Controllers\Admin\AccountController::class, 'resetPassword'])->name('reset-password');
                Route::delete('/{user}', [\App\Http\Controllers\Admin\AccountController::class, 'destroy'])->name('destroy');
            });
    });

    Route::get('/exports/sample-pdf', [\App\Http\Controllers\ExportController::class, 'samplePdf'])->name('exports.sample-pdf');

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});

if (app()->environment('local')) {
    Route::get('/preview-dashboard', function (\Illuminate\Http\Request $request) {
        $user = \App\Models\User::first() ?? \App\Models\User::factory()->create();
        auth()->login($user);
        return app(\App\Http\Controllers\DashboardController::class)->index($request);
    });

    Route::get('/preview-kanban', function (\Illuminate\Http\Request $request) {
        $user = \App\Models\User::first() ?? \App\Models\User::factory()->create();
        auth()->login($user);
        return app(\App\Http\Controllers\KanbanController::class)->index($request);
    });
}
