<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $req)
    {
        User::firstOrCreate(
            ['email' => 'mahasiswa@kampus.ac.id'],
            ['name' => 'Mahasiswa Riset', 'role' => 'mahasiswa',
             'password' => Hash::make('rahasia123')]
        );
        $user = User::where('email', $req->email)->first();
        if (!$user || !Hash::check($req->password, $user->password)) {
            return response()->json(['message' => 'Login salah'], 401);
        }
        $tok = $user->createToken('lab-apk')->plainTextToken;
        return response()->json(['user' => $user, 'token' => $tok]);
    }

    public function register(Request $req)
    {
        $v = $req->validate([
            'name'     => 'required',
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:6',
        ]);
        $u = User::create([
            'name'     => $v['name'],
            'email'    => $v['email'],
            'role'     => 'mahasiswa',
            'password' => Hash::make($v['password']),
        ]);
        return response()->json([
            'user'  => $u,
            'token' => $u->createToken('apk')->plainTextToken,
        ], 201);
    }

    public function logout(Request $req)
    {
        $req->user()?->currentAccessToken()?->delete();
        return response()->json(['message' => 'Logout berhasil']);
    }
}
