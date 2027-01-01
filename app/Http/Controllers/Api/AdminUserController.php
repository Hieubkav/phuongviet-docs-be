<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminUserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::query()
            ->orderBy('id')
            ->get()
            ->map(fn (User $u) => $this->serializeUser($u))
            ->values();

        return response()->json(['users' => $users]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[A-Za-z0-9._@-]+$/'],
            'password' => ['required', 'string', 'min:6', 'max:200'],
            'name' => ['nullable', 'string', 'max:255'],
        ], [
            'username.regex' => 'Tên đăng nhập chỉ được chứa chữ, số và ký tự . _ @ -.',
            'password.min' => 'Mật khẩu tối thiểu 6 ký tự.',
        ]);

        $username = trim($validated['username']);
        $exists = User::query()
            ->whereRaw('LOWER(username) = ?', [strtolower($username)])
            ->orWhereRaw('LOWER(email) = ?', [strtolower($username)])
            ->exists();

        if ($exists) {
            return response()->json(['error' => 'Tên đăng nhập đã tồn tại.'], 409);
        }

        $emailBase = Str::slug($username) ?: 'admin';
        $email = "{$emailBase}@pv-hdsd.local";
        $suffix = 2;
        while (User::query()->whereRaw('LOWER(email) = ?', [strtolower($email)])->exists()) {
            $email = "{$emailBase}{$suffix}@pv-hdsd.local";
            $suffix++;
        }

        $user = User::query()->create([
            'name' => trim((string) ($validated['name'] ?? '')) ?: $username,
            'username' => $username,
            'email' => $email,
            'password' => $validated['password'],
        ]);

        return response()->json(['user' => $this->serializeUser($user)], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $user = User::query()->find($id);
        if (! $user) {
            return response()->json(['error' => 'Không tìm thấy tài khoản.'], 404);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'max:200'],
        ], [
            'password.min' => 'Mật khẩu tối thiểu 6 ký tự.',
        ]);

        $user->password = $validated['password'];
        $user->save();

        return response()->json(['ok' => true, 'user' => $this->serializeUser($user)]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $user = User::query()->find($id);
        if (! $user) {
            return response()->json(['error' => 'Không tìm thấy tài khoản.'], 404);
        }

        $current = $request->user();
        if ($current && (string) $current->id === (string) $user->id) {
            return response()->json(['error' => 'Không thể tự xóa tài khoản đang đăng nhập.'], 422);
        }

        if (User::query()->count() <= 1) {
            return response()->json(['error' => 'Không thể xóa tài khoản quản trị cuối cùng.'], 422);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json(['ok' => true]);
    }

    private function serializeUser(User $u): array
    {
        return [
            'id' => (string) $u->id,
            'username' => $u->username ?: $u->email,
            'name' => $u->name,
            'email' => $u->email,
            'role' => 'admin',
            'createdAt' => $u->created_at?->toISOString() ?? now()->toISOString(),
            'updatedAt' => $u->updated_at?->toISOString() ?? now()->toISOString(),
        ];
    }
}
