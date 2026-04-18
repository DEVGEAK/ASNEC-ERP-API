<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiResponse;
use App\Models\AdminToken;
use App\Models\AdminUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends ApiResponse
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $admin = AdminUser::on('master')->where('email', $validated['email'])->first();

        if (!$admin || !Hash::check($validated['password'], $admin->password)) {
            return $this->sendErrorResponse('Identifiants invalides.', [], 401);
        }

        if (!$admin->is_active) {
            return $this->sendErrorResponse('Compte admin désactivé.', [], 403);
        }

        $token = $admin->createAdminToken();

        $admin->update(['last_login_at' => now()]);

        return $this->sendSuccessResponse('Connexion réussie.', [
            'token' => $token,
            'user'  => [
                'name'  => $admin->name,
                'email' => $admin->email,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        AdminToken::on('master')->where('token', $request->bearerToken())->delete();

        return $this->sendSuccessResponse('Déconnexion réussie.');
    }

    public function me(Request $request): JsonResponse
    {
        $admin = $request->user();

        return $this->sendSuccessResponse('Profil admin.', [
            'name'          => $admin->name,
            'email'         => $admin->email,
            'last_login_at' => $admin->last_login_at,
        ]);
    }
}
