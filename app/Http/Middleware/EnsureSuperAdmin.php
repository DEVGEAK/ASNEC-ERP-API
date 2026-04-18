<?php

namespace App\Http\Middleware;

use App\Models\AdminToken;
use Closure;
use Illuminate\Http\Request;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $bearer = $request->bearerToken();

        if (!$bearer) {
            return response()->json(['status' => false, 'msg' => 'Token admin manquant.'], 401);
        }

        $token = AdminToken::on('master')->where('token', $bearer)->first();

        if (!$token) {
            return response()->json(['status' => false, 'msg' => 'Token admin invalide.'], 401);
        }

        if ($token->isExpired()) {
            $token->delete();
            return response()->json(['status' => false, 'msg' => 'Session admin expirée.'], 401);
        }

        // Prolonger la session de 8h à chaque requête
        $token->update(['expires_at' => now()->addHours(8)]);

        $request->setUserResolver(fn () => $token->adminUser);

        return $next($request);
    }
}
