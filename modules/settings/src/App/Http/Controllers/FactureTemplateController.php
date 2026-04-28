<?php

namespace Asnec\Settings\App\Http\Controllers;

use Asnec\Settings\App\Models\Entreprise;
use Asnec\Settings\App\Services\FactureTemplateService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class FactureTemplateController extends Controller
{
    public function __construct(
        private FactureTemplateService $templateService
    ) {}

    /**
     * Sauvegarde le modèle et la couleur de facture de l'entreprise active.
     * POST /api/v1/settings/facture-template/save
     */
    public function save(Request $request)
    {
        $data = $request->validate([
            'modele'  => 'required|integer|between:1,6',
            'couleur' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $entreprise = Entreprise::where('actif', true)->first();
        if (!$entreprise) {
            return response()->json(['status' => false, 'msg' => 'Aucune entreprise active configurée.'], 400);
        }

        $entreprise->update([
            'modele_facture'  => $data['modele'],
            'couleur_facture' => $data['couleur'],
        ]);

        return response()->json(['status' => true, 'msg' => 'Modèle de facture sauvegardé.', 'data' => $entreprise]);
    }

    /**
     * Rendu HTML de preview (utilisé par l'iframe dans /parametres/modele-facture).
     * POST /api/v1/settings/facture-template/preview
     */
    public function preview(Request $request)
    {
        $request->validate([
            'modele'  => 'required|integer|between:1,6',
            'couleur' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $entreprise = Entreprise::where('actif', true)->first();
        if (!$entreprise) {
            return response()->json([
                'status' => false,
                'msg'    => 'Aucune entreprise active configurée.',
            ], 400);
        }

        $html = $this->templateService->renderPreviewHtml(
            $entreprise,
            modeleOverride:  $request->integer('modele'),
            couleurOverride: $request->string('couleur'),
        );

        return response($html, 200)
            ->header('Content-Type', 'text/html; charset=utf-8');
    }
}
