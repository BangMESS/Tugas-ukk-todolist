<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\InvalidFirebaseIdToken;
use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use App\Services\FirebaseIdTokenVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FirebaseSessionController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    // PSAJ-AUTH: validasi ID token, cocokkan akun Firebase, lalu buat session Laravel.
    public function create(Request $request, FirebaseIdTokenVerifier $verifier): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string', 'max:8192'],
        ]);

        try {
            $claims = $verifier->verify($validated['id_token']);
        } catch (InvalidFirebaseIdToken) {
            return response()->json(['message' => 'Sesi login tidak valid. Silakan coba login kembali.'], 401);
        }

        $email = $claims['email'] ?? null;

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['message' => 'Akun Firebase harus memiliki alamat email yang valid.'], 422);
        }

        if (($claims['email_verified'] ?? false) !== true) {
            return response()->json(['message' => 'Verifikasi email Firebase terlebih dahulu sebelum masuk.'], 403);
        }

        $uid = $claims['sub'];
        $name = $claims['name'] ?? Str::before($email, '@');

        $user = DB::transaction(function () use ($uid, $email, $name): User {
            $user = User::query()->where('firebase_uid', $uid)->first();
            $emailOwner = User::query()->where('email', $email)->first();

            if ($emailOwner && $user && $emailOwner->isNot($user)) {
                abort(409, 'Email ini sudah terhubung ke akun aplikasi lain.');
            }

            if (! $user && $emailOwner) {
                if ($emailOwner->firebase_uid && $emailOwner->firebase_uid !== $uid) {
                    abort(409, 'Email ini sudah terhubung ke akun Firebase lain.');
                }

                $user = $emailOwner;
            }

            if (! $user) {
                $user = new User;
                $user->password = Str::random(64);
            }

            $user->fill([
                'firebase_uid' => $uid,
                'name' => is_string($name) && $name !== '' ? $name : Str::before($email, '@'),
                'email' => $email,
            ]);
            $user->email_verified_at ??= now();
            $user->save();

            $isFirstFirebaseAccount = User::query()
                ->whereNotNull('firebase_uid')
                ->where('id', '!=', $user->getKey())
                ->doesntExist();

            if ($isFirstFirebaseAccount) {
                Task::query()
                    ->whereNull('user_id')
                    ->update(['user_id' => $user->id]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json(['redirect' => route('tasks.index')]);
    }

    public function destroy(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['redirect' => route('login')]);
    }
}
