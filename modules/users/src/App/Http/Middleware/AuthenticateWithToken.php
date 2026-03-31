<?php

namespace Asnec\Users\App\Http\Middleware;

use Asnec\Tenants\App\Services\TenantManager;
use Asnec\Users\App\Models\TokenConfigurationLastAction;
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

        // Récupérer la configuration de durée du token
        $tokenConfig = TokenConfigurationLastAction::first();
        $tokenLifetime = $tokenConfig ? $tokenConfig->duration : 100; // 100 minutes par défaut

        // Prolonger la durée de vie du token
        $token->expires_at = Carbon::now()->addMinutes($tokenLifetime);
        $token->save();

        // Mise à jour du statut en ligne et de la dernière action de l'utilisateur
        $user = $token->user;
        $user->update([
            'last_action_at' => now(),
        ]);

        // Attacher l'utilisateur à la requête
        $request->setUserResolver(function () use ($token) {
            return $token->user;
        });

        return $next($request);
    }
}
