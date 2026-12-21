<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        return response()->json([
            'token' => $user->issueApiToken(),
            'user' => $user->toAccessArray(),
        ]);
    }

    public function me(Request $request)
    {
        return response()->json($request->user()->toAccessArray());
    }

    public function logout(Request $request)
    {
        $token = $request->bearerToken();

        if (is_string($token) && $token !== '') {
            ApiToken::query()->where('token', hash('sha256', $token))->delete();
        }

        return response()->json(['message' => 'Anda sudah keluar.']);
    }
}
