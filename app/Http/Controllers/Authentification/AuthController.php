<?php

namespace App\Http\Controllers\Authentification;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Models\Entreprise;
use Asnec\Users\App\Models\TokenConfigurationLastAction;
use Asnec\Users\App\Models\User;
use Asnec\Users\App\Models\UserToken;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends ApiResponse
{
    /**
     * Gère le processus d'authentification de l'utilisateur.
     *
     * Cette méthode valide les informations d'identification de l'utilisateur,
     * crée un token d'accès  et renvoie les informations
     * de l'utilisateur authentifié.
     *
     * @param Request $request La requête HTTP contenant les informations d'identification
     * @return JsonResponse
     *
     * @throws Exception Pour toute autre erreur inattendue
     */
    public function login(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                "username" => "required",
                "password" => "required"
            ]);

            $user = User::where("username", $validated['username'])->first();
            if (!$user) {
                return $this->sendErrorResponse("Utilisateur non trouvé", [], 404);
            }

            if (!Hash::check($validated['password'], $user->password)) {
                return $this->sendErrorResponse("Mot de passe incorrect !", [], 401);
            }

            if ($user->status != "active") {
                return $this->sendErrorResponse("Votre compte est désactivé. Veuillez contacter l'administrateur", [], 403);
            }

            if ($user->account_activation_start_date && $user->account_activation_start_date >= now()) {
                return $this->sendErrorResponse("Votre compte n'est pas encore activé. Veuillez réessayer plus tard", [], 403);
            }

            if($user->account_expiration_date && $user->account_expiration_date <= now()){
                return $this->sendErrorResponse("Votre compte a expiré. Veuillez contacter l'administrateur", [], 403);
            }


            $token = $user->createToken("auth_token");
            $accessToken = $token->accessToken;

            if ($accessToken == "" || $accessToken == null) {
                return $this->sendErrorResponse("Erreur lors de la génération du token", 500);
            }

            $tokenConfig = TokenConfigurationLastAction::first();
            $tokenDuration = $tokenConfig ? $tokenConfig->duration : 100; // Durée par défaut: 10 minutes

            // Révoquer tous les tokens existants de l'utilisateur
            UserToken::where('user_id', $user->id)->delete();

            // Créer un nouveau token
            $token = new UserToken();
            $token->user_id = $user->id;
            $token->token = $accessToken;
            $token->expires_at = now()->addMinutes($tokenDuration);
            $token->save();

            // Mettre à jour le statut en ligne et la dernière action de l'utilisateur
            $user->update([
                'last_login_at' => now(),
                'last_action_at' => now(),
            ]);

            // Récupérer l'entreprise active
            $entreprise = Entreprise::where('actif', true)->first();

            return response()->json([
                "status" => true,
                "msg" => "Connexion réussie",
                "data" => [
                    "user" => $user->load("agent.personne", "agent.departments",
                        "agent.departments", "agent.departments"),
                    "current_department" => $user->agent ? $user->agent->currentDepartment() : null,
                    "entreprise" => $entreprise,
                    "permissions" => $user->permissionsList(),
                    "token" => $token->token
                ]
            ], 200);

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function logout(Request $request): JsonResponse
    {
        try {
            $token = UserToken::where('token', $request->bearerToken())->first();
            if ($token) {
                $token->delete();
            }

            return $this->sendSuccessResponse("Déconnexion réussie !");

        } catch (Exception $e) {
            Log::error($e->getMessage());
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Vérifie si le token de l'utilisateur est toujours valide.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function checkToken(Request $request): JsonResponse
    {
        $token = UserToken::where('token', $request->bearerToken())->first();

        if (!$token || $token->expires_at < now()) {
            if ($token) {
                $token->delete();
            }
            return response()->json([
                "msg" => "Token expiré ou invalide",
                "valid" => false
            ], 401);
        }

        return response()->json([
            "msg" => "Token valide",
            "valid" => true,
            "expires_at" => $token->expires_at
        ]);
    }
}
