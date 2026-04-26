<?php

namespace Asnec\Users\App\Http\Middleware;

use Asnec\Tenants\App\Services\TenantManager;
use Asnec\Users\App\Models\UserToken;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;

class AuthenticateWithToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        // Guard défensif : le middleware resolve.tenant doit s'exécuter avant celui-ci
        if (!app(TenantManager::class)->hasTenant()) {
            return response()->json([
                'status' => false,
                'msg'    => 'Contexte tenant manquant.',
            ], 400);
        }

        $bearerToken = $request->bearerToken();

        if (!$bearerToken) {
            return response()->json([
                'status' => false,
                "msg" => "Token manquant. Veuillez vous connecter."
            ], 401);
        }

        $token = UserToken::where('token', $bearerToken)->first();

        if (!$token) {
            return response()->json([
                'status' => false,
                'msg' => 'Token invalide ou expiré. Veuillez vous reconnecter.'
            ], 401);
        }

        if ($token->expires_at < now()) {
            $token->delete();
            return response()->json([
                'status' => false,
                'msg' => 'Votre session a expiré. Veuillez vous reconnecter.'
            ], 401);
        }

        // Prolonger la durée de vie du token (5 minutes d'inactivité)
        $token->expires_at = Carbon::now()->addMinutes(5);
        $token->save();

        // Mise à jour du statut en ligne et de la dernière action de l'utilisateur
        $user = $token->user;
        $user->update([
            'last_action_at' => now(),
        ]);

        // Attacher l'utilisateur à la requête (+ auth()->user() pour les guards Passport)
        $request->setUserResolver(function () use ($token) {
            return $token->user;
        });
        auth()->setUser($token->user);

        return $next($request);
    }
}
