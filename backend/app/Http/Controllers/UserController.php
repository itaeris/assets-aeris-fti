<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\MenuCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        return response()->json([
            'menus' => collect(MenuCatalog::MENUS)->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
            ])->values(),
            'data' => User::query()->orderBy('name')->get()->map->toAccessArray()->values(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin($request);

        $user = User::query()->create($this->validated($request));

        return response()->json($user->toAccessArray(), 201);
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeAdmin($request);

        $data = $this->validated($request, $user);

        if ($user->isAdmin() && ($data['role'] !== 'admin' || ! $data['is_active']) && $this->adminCount() === 1) {
            return response()->json(['message' => 'Admin terakhir tidak bisa dinonaktifkan.'], 422);
        }

        if (($data['password'] ?? null) === null) {
            unset($data['password']);
        }

        $user->update($data);

        return response()->json($user->fresh()->toAccessArray());
    }

    public function destroy(Request $request, User $user)
    {
        $this->authorizeAdmin($request);

        if ($request->user()->is($user)) {
            return response()->json(['message' => 'Akun yang sedang dipakai tidak bisa dihapus.'], 422);
        }

        if ($user->isAdmin() && $this->adminCount() === 1) {
            return response()->json(['message' => 'Admin terakhir tidak bisa dihapus.'], 422);
        }

        $user->delete();

        return response()->json(['message' => 'User dihapus.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['admin', 'user'])],
            'is_active' => ['required', 'boolean'],
            'menu_permissions' => ['required', 'array'],
            'menu_permissions.*' => ['string', Rule::in(MenuCatalog::keys())],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah dipakai.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        if ($data['role'] === 'admin') {
            $data['menu_permissions'] = MenuCatalog::keys();
        }

        return $data;
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin yang bisa mengatur user.');
    }

    private function adminCount(): int
    {
        return User::query()->where('role', 'admin')->where('is_active', true)->count();
    }
}
