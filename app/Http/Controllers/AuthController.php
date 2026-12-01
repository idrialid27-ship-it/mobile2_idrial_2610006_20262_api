<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'no_hp' => 'nullable|string|max:20',
        ]);
        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);
        $token = $user->createToken('mobile-token')->plainTextToken;
        return response()->json([
            'message' => 'Registrasi berhasil',
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);
        $user = User::where('email', $request->email)->first();
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Email atau password salah'], 401);
        }
        return response()->json([
            'message' => 'Login berhasil',
            'user' => $user,
            'token' => $user->createToken('mobile-token')->plainTextToken,
        ]);
    }

    public function profile(Request $request)
    {
        return response()->json(['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => 'nullable|string|max:20',
        ]);
        $user->update($data);
        return response()->json([
            'message' => 'Profil berhasil diperbarui',
            'user' => $user->fresh(),
        ]);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $user = $request->user();
        if (!Hash::check($data['current_password'], $user->password)) {
            return response()->json(['message' => 'Password lama salah'], 422);
        }
        $user->password = Hash::make($data['password']);
        $user->save();
        return response()->json(['message' => 'Password berhasil diperbarui']);
    }

    public function uploadFoto(Request $request)
    {
        $request->validate([
            'foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=6000,max_height=6000',
        ]);
        $user = $request->user();
        $fotoLama = $user->foto;
        $file = $request->file('foto');
        $image = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if ($image === false) {
            return response()->json(['message' => 'Foto tidak dapat diproses'], 422);
        }
        if (!imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);
        $temp = tempnam(sys_get_temp_dir(), 'profil_');
        if ($temp === false) {
            return response()->json(['message' => 'Gagal memproses foto'], 500);
        }
        $path = 'foto-profil/' . Str::uuid() . '.webp';
        try {
            if (!imagewebp($image, $temp, 85) || filesize($temp) === 0) {
                return response()->json(['message' => 'Gagal mengonversi foto'], 500);
            }
            if (!Storage::disk('public')->put($path, file_get_contents($temp))) {
                return response()->json(['message' => 'Gagal menyimpan foto'], 500);
            }
            try {
                $user->foto = $path;
                $user->save();
            } catch (\Throwable $e) {
                Storage::disk('public')->delete($path);
                throw $e;
            }
            if ($fotoLama && str_starts_with($fotoLama, 'foto-profil/')) {
                Storage::disk('public')->delete($fotoLama);
            }
            return response()->json([
                'message' => 'Foto profil berhasil diperbarui',
                'user' => $user->fresh(),
                'foto_url' => asset('storage/' . $path),
            ]);
        } finally {
            unlink($temp);
        }
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout berhasil']);
    }
}
