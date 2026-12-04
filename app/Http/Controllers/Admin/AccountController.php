<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAccountRequest;
use App\Http\Requests\Admin\UpdateAccountRequest;
use App\Models\Developer;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $roleFilter = $request->string('role')->toString();
        $statusFilter = $request->string('status')->toString();
        $search = $request->string('search')->toString();

        $accounts = User::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('role_title', 'like', "%{$search}%");
                });
            })
            ->when(in_array($roleFilter, User::ROLES, true), fn ($q) => $q->where('role', $roleFilter))
            ->when($statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        $metrics = [
            'total' => User::query()->count(),
            'admin' => User::query()->where('role', 'admin')->count(),
            'developer' => User::query()->where('role', 'developer')->count(),
            'active' => User::query()->where('is_active', true)->count(),
        ];

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'accounts' => $accounts,
                'role_labels' => User::ROLE_LABELS,
                'role_filter' => $roleFilter,
                'status_filter' => $statusFilter,
                'metrics' => $metrics,
            ]);
        }

        return view('admin.accounts.index', [
            'user' => $request->user(),
            'accounts' => $accounts,
            'roleLabels' => User::ROLE_LABELS,
            'developerRoles' => Developer::ROLES,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'metrics' => $metrics,
        ]);
    }

    public function create(Request $request): View|JsonResponse|RedirectResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'role_labels' => User::ROLE_LABELS,
                'developer_roles' => Developer::ROLES,
            ]);
        }

        return redirect()->route('admin.accounts.index', ['action' => 'create']);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json([
            'account' => $user,
        ]);
    }

    public function edit(Request $request, User $user): View|JsonResponse|RedirectResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'account' => $user,
                'role_labels' => User::ROLE_LABELS,
                'developer_roles' => Developer::ROLES,
            ]);
        }

        return redirect()->route('admin.accounts.index', ['edit' => $user->id]);
    }

    public function store(StoreAccountRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $isActive = array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true;
        $role = $validated['role'];

        $photoPath = null;
        if ($request->hasFile('foto_profil')) {
            $photoPath = \App\Support\MediaStorage::store($request->file('foto_profil'), 'profile-photos');
        }

        $userPayload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => ! empty($validated['password']) ? $validated['password'] : 'password',
            'role' => $role,
            'is_active' => $isActive,
            'foto_profil' => $photoPath,
        ];

        if ($role === 'developer') {
            $avatarInput = trim((string) ($validated['avatar'] ?? ''));
            $userPayload['role_title'] = $validated['role_title'] ?? ($validated['developer_role_title'] ?? 'Backend');
            $userPayload['avatar'] = $avatarInput !== ''
                ? Str::upper(Str::substr($avatarInput, 0, 10))
                : $this->generateInitials($validated['name']);
            $userPayload['avatar_bg'] = ($validated['avatar_bg'] ?? null) ?: '#4F46E5';
        } else {
            $userPayload['role_title'] = null;
            $userPayload['avatar'] = null;
            $userPayload['avatar_bg'] = null;
        }

        $createdUser = User::query()->create($userPayload);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Akun berhasil dibuat.',
                'account' => $createdUser,
            ], 201);
        }

        return redirect()
            ->route('admin.accounts.index')
            ->with('status', 'Akun berhasil dibuat.');
    }

    public function update(UpdateAccountRequest $request, User $user): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $isActive = array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : (bool) $user->is_active;
        $role = $validated['role'];

        $oldPhoto = $user->foto_profil;
        $newPhotoPath = $oldPhoto;
        $shouldDeleteOld = false;

        if ($request->hasFile('foto_profil')) {
            $newPhotoPath = \App\Support\MediaStorage::store($request->file('foto_profil'), 'profile-photos');
            $shouldDeleteOld = $oldPhoto !== null && $oldPhoto !== $newPhotoPath;
        } elseif ($request->boolean('hapus_foto_profil')) {
            $newPhotoPath = null;
            $shouldDeleteOld = $oldPhoto !== null;
        }

        $userPayload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $role,
            'is_active' => $isActive,
            'foto_profil' => $newPhotoPath,
        ];

        if ($role === 'developer') {
            $avatarInput = trim((string) ($validated['avatar'] ?? ''));
            $userPayload['role_title'] = $validated['role_title'] ?? ($validated['developer_role_title'] ?? ($user->role_title ?? 'Backend'));
            $userPayload['avatar'] = $avatarInput !== ''
                ? Str::upper(Str::substr($avatarInput, 0, 10))
                : ($user->avatar ?: $this->generateInitials($validated['name']));
            $userPayload['avatar_bg'] = ($validated['avatar_bg'] ?? null) ?: ($user->avatar_bg ?? '#4F46E5');
        } else {
            $userPayload['role_title'] = null;
            $userPayload['avatar'] = null;
            $userPayload['avatar_bg'] = null;
        }

        $user->update($userPayload);

        if ($shouldDeleteOld && $oldPhoto) {
            \App\Support\MediaStorage::delete($oldPhoto);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Akun berhasil diperbarui.',
                'account' => $user->fresh(),
            ]);
        }

        return redirect()
            ->route('admin.accounts.index')
            ->with('status', 'Akun berhasil diperbarui.');
    }

    public function toggleActive(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Anda tidak dapat menonaktifkan akun sendiri.',
                ], 422);
            }

            return back()->withErrors(['account' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        $nextState = ! $user->is_active;
        $user->update(['is_active' => $nextState]);

        $statusMessage = $nextState
            ? "Akun {$user->name} berhasil diaktifkan."
            : "Akun {$user->name} berhasil dinonaktifkan.";

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $statusMessage,
                'is_active' => $user->fresh()->is_active,
            ]);
        }

        return redirect()
            ->route('admin.accounts.index')
            ->with('status', $statusMessage);
    }

    public function resetPassword(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $hasCustomPassword = $request->filled('password');

        if ($hasCustomPassword) {
            $validated = $request->validate([
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]);
            $newPassword = $validated['password'];
        } else {
            $newPassword = 'password';
        }

        $user->update([
            'password' => $newPassword,
        ]);

        // Tandai notifikasi permintaan reset password untuk akun ini sebagai sudah dibaca
        \App\Models\AppNotification::query()
            ->where('type', \App\Models\AppNotification::TYPE_PASSWORD_RESET_REQUESTED)
            ->whereNull('read_at')
            ->where('message', 'like', "%{$user->email}%")
            ->update(['read_at' => now()]);

        $successMessage = $hasCustomPassword
            ? "Password akun {$user->name} berhasil direset."
            : "Password akun {$user->name} berhasil direset ke default (password).";

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $successMessage,
            ]);
        }

        return redirect()
            ->route($hasCustomPassword ? 'admin.accounts.edit' : 'admin.accounts.index', $hasCustomPassword ? $user : [])
            ->with('status', $successMessage);
    }

    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if ($request->user()->is($user)) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Anda tidak dapat menghapus akun Anda sendiri.',
                ], 422);
            }

            return back()->withErrors(['account' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        $photoToDelete = $user->foto_profil;

        $user->delete();

        if ($photoToDelete) {
            \App\Support\MediaStorage::delete($photoToDelete);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Akun berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('admin.accounts.index')
            ->with('status', 'Akun berhasil dihapus.');
    }

    private function generateInitials(string $name): string
    {
        $initials = collect(preg_split('/\s+/', trim($name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'DV';
    }
}
