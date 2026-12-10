<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $role = $request->string('role')->toString();

        $users = User::withCount(['transactions', 'purchases'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($role !== '', fn ($q) => $q->where('role', $role))
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $role,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
            'role' => ['required', 'in:admin,kasir'],
        ], [
            'email.unique' => 'Email sudah terdaftar.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        ActivityLog::record(
            action: 'user.created',
            description: "Menambahkan akun {$user->role}: {$user->name} ({$user->email})",
            userId: $request->user()->id,
            subject: $user
        );

        return redirect()->route('users.index')
            ->with('success', "Akun {$user->name} berhasil dibuat.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'role' => ['required', 'in:admin,kasir'],
        ], [
            'email.unique' => 'Email sudah digunakan akun lain.',
        ]);

        if ($user->isAdmin() && $validated['role'] !== 'admin' && $this->isLastActiveAdmin($user)) {
            return redirect()->route('users.index')
                ->with('error', 'Tidak dapat mengubah role Admin aktif terakhir.');
        }

        $user->update($validated);

        ActivityLog::record(
            action: 'user.updated',
            description: "Memperbarui data akun {$user->name} ({$user->email})",
            userId: $request->user()->id,
            subject: $user
        );

        return redirect()->route('users.index')
            ->with('success', "Data akun {$user->name} berhasil diperbarui.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        ActivityLog::record(
            action: 'user.password_reset',
            description: "Mereset kata sandi akun {$user->name}",
            userId: $request->user()->id,
            subject: $user
        );

        return redirect()->route('users.index')
            ->with('success', "Kata sandi {$user->name} berhasil direset.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->is_active && $user->isAdmin() && $this->isLastActiveAdmin($user)) {
            return redirect()->route('users.index')
                ->with('error', 'Tidak dapat menonaktifkan akun Admin aktif terakhir.');
        }

        if ($user->id === $request->user()->id && $user->is_active) {
            return redirect()->route('users.index')
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        $statusLabel = $user->is_active ? 'mengaktifkan' : 'menonaktifkan';
        ActivityLog::record(
            action: 'user.status_toggled',
            description: ucfirst($statusLabel)." akun {$user->name}",
            userId: $request->user()->id,
            subject: $user
        );

        return redirect()->route('users.index')
            ->with('success', "Berhasil {$statusLabel} akun {$user->name}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()->route('users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->isAdmin() && $this->isLastActiveAdmin($user)) {
            return redirect()->route('users.index')
                ->with('error', 'Tidak dapat menghapus akun Admin aktif terakhir.');
        }

        if ($user->transactions()->exists() || $user->purchases()->exists() || $user->stockMovements()->exists()) {
            return redirect()->route('users.index')
                ->with('error', "Akun {$user->name} tidak dapat dihapus karena masih memiliki riwayat transaksi atau stok. Nonaktifkan akun sebagai gantinya.");
        }

        $userName = $user->name;
        $user->delete();

        ActivityLog::record(
            action: 'user.deleted',
            description: "Menghapus akun {$userName}",
            userId: $request->user()->id
        );

        return redirect()->route('users.index')
            ->with('success', "Akun {$userName} berhasil dihapus.");
    }

    private function isLastActiveAdmin(User $user): bool
    {
        return User::where('role', 'admin')
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->count() === 0;
    }
}
