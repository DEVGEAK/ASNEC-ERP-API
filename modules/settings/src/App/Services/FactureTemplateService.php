<?php

namespace Asnec\Settings\App\Services;

use Asnec\Settings\App\Models\Entreprise;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class FactureTemplateService
{
    public function __construct(
        private FontEmbedService $fontEmbedService
    ) {}

    // ─────────────────────────────────────────────────────────────────────────
    // Points d'entrée publics
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Rendu HTML du template (web ou PDF selon $forPdf).
     *
     * @param  Entreprise  $entreprise
     * @param  mixed|null  $facture   Modèle Facture ou objet mock
     * @param  bool        $forPdf    true = embed polices + optimise pour dompdf
     */
    public function render(Entreprise $entreprise, mixed $facture = null, bool $forPdf = false): string
    {
        $modele  = $entreprise->modele_facture ?? 1;
        $couleur = $entreprise->couleur_facture ?? '#1d8ce0';

        $palette          = $this->computePalette($couleur);
        $logoUrl          = $this->getLogoUrl($entreprise, $forPdf);
        $lignes           = collect($facture?->lignes ?? []);
        $totaux           = $this->computeTotaux($facture, $entreprise);
        $client           = $facture?->tiers ?? null;
        $embeddedFontsCss = $forPdf ? $this->fontEmbedService->getCssForModel($modele) : '';

        return view("factures.modele-{$modele}", compact(
            'entreprise', 'facture', 'lignes', 'totaux', 'client',
            'palette', 'logoUrl', 'forPdf', 'embeddedFontsCss'
        ))->render();
    }

    /**
     * Génère le PDF à partir d'un vrai modèle Facture Eloquent (module comptabilité).
     * Adapte automatiquement facture_prestations → lignes et normalise les champs.
     */
    public function renderPdfFromRealFacture(Entreprise $entreprise, mixed $realFacture): string
    {
        return $this->renderPdf($entreprise, $this->adaptRealFacture($realFacture));
    }

    /**
     * Génère le PDF binaire prêt à streamer.
     */
    public function renderPdf(Entreprise $entreprise, mixed $facture): string
    {
        $html = $this->render($entreprise, $facture, forPdf: true);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Helvetica');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Rendu HTML de preview pour les paramètres (données mock + override modèle/couleur).
     */
    public function renderPreviewHtml(
        Entreprise $entreprise,
        ?int       $modeleOverride  = null,
        ?string    $couleurOverride = null
    ): string {
        // Override temporaire sans toucher à la DB
        $clone = clone $entreprise;
        if ($modeleOverride !== null)  $clone->modele_facture  = $modeleOverride;
        if ($couleurOverride !== null) $clone->couleur_facture = $couleurOverride;

        $mockFacture = $this->buildMockFacture($clone);

        return $this->render($clone, $mockFacture, forPdf: false);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Palette de couleurs
    // ─────────────────────────────────────────────────────────────────────────

    public function computePalette(string $hex): array
    {
        [$h, $s, $l] = $this->hexToHsl($hex);

        return [
            'primary'   => $hex,
            'secondary' => $this->hslToHex($h, $s,             min(95, $l + 12)),
            'dark'      => $this->hslToHex($h, $s,             max(5,  $l - 25)),
            'deep'      => $this->hslToHex($h, $s,             max(5,  $l - 40)),
            'light'     => $this->hslToHex($h, min(30, $s * 0.5), min(97, max(92, 100 - $s * 0.15))),
            'soft'      => $this->hslToHex($h, min(15, $s * 0.2), 98),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers privés
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Transforme un modèle Facture Eloquent (comptabilité) en objet normalisé
     * compatible avec les templates (lignes, total_ht, total_tva, total_ttc…).
     */
    private function adaptRealFacture(mixed $f): object
    {
        // Client : priorité au tiers, sinon lead
        $tiers = $f->tiers ?? null;
        $lead  = $f->lead  ?? null;

        if ($tiers) {
            $client = (object) [
                'nom'       => $tiers->raison_sociale ?? $tiers->nom ?? '',
                'adresse'   => $tiers->adresse ?? '',
                'email'     => $tiers->email ?? null,
                'telephone' => $tiers->telephone ?? null,
                'rccm'      => $tiers->rccm ?? null,
            ];
        } elseif ($lead) {
            $client = (object) [
                'nom'       => $lead->entreprise ?? $lead->nom_complet ?? '',
                'adresse'   => null,
                'email'     => $lead->email ?? null,
                'telephone' => $lead->telephone ?? null,
                'rccm'      => null,
            ];
        } else {
            $client = null;
        }

        // Lignes depuis facture_prestations
        $lignes = collect($f->facture_prestations ?? [])->map(function ($p) {
            $qty   = $p->quantity ?? 1;
            $total = $p->montant_prestation ?? 0;
            return (object) [
                'designation'      => $p->contenu
                    ?? $p->prestation?->designation_commerciale
                    ?? $p->prestation?->name
                    ?? 'Prestation',
                'quantite'         => $qty,
                'unite'            => 'u',
                'prix_unitaire_ht' => $qty > 0 ? round($total / $qty) : $total,
                'total_ht'         => $total,
            ];
        });

        // Totaux
        $ht  = $f->montant_ht  ?? $lignes->sum('total_ht');
        $ttc = $f->montant_a_payer ?? $f->montant_ttc ?? 0;
        $tva = max(0, $ttc - $ht);

        // Taxes agrégées depuis facture_prestation_taxes (même logique que useTaxesPrestation.ts)
        $taxesMap = [];
        foreach ($f->facture_prestations ?? [] as $prestation) {
            $prestTaxes = $prestation->taxes ?? collect();
            $hasTaxes   = is_countable($prestTaxes) && count($prestTaxes) > 0;

            if ($hasTaxes) {
                // $prestation->taxes retourne TOUS les enregistrements à plat (parents ET enfants).
                // Ne pas itérer enfantsTaxes séparément — les enfants sont déjà dans la liste plate
                // avec leur propre montant_taxe, sinon ils seraient comptés deux fois.
                foreach ($prestTaxes as $taxeRecord) {
                    $montant = (float) ($taxeRecord->montant_taxe ?? 0);
                    $nom     = $taxeRecord->taxe?->nom_taxe
                        ?? $taxeRecord->taxe?->libelle
                        ?? ('Taxe ' . ((float) $taxeRecord->taux) . '%');
                    $key = 'taxe_' . ($taxeRecord->taxe_id ?? $taxeRecord->id);
                    $taxesMap[$key] = [
                        'nom'     => $nom,
                        'montant' => ($taxesMap[$key]['montant'] ?? 0) + $montant,
                    ];
                }
            } elseif (!empty($prestation->taux_tva_vente)) {
                $htLine = (float) ($prestation->montant_prestation ?? 0) * ($prestation->quantity ?? 1);
                $taux   = (float) $prestation->taux_tva_vente;
                $key    = 'tva_' . $taux;
                $taxesMap[$key] = [
                    'nom'    => 'T.V.A ' . $taux . '%',
                    'montant' => ($taxesMap[$key]['montant'] ?? 0) + ($htLine * $taux / 100),
                ];
            }
        }
        $taxesDetails = array_values(array_filter($taxesMap, fn($t) => $t['montant'] > 0));

        // Fallback si aucune taxe trouvée mais montant TVA non nul
        if (empty($taxesDetails) && $tva > 0) {
            $taxesDetails = [['nom' => 'T.V.A', 'montant' => $tva]];
        }

        // Dates
        $fmt = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : null;

        return (object) [
            'code'                => $f->code ?? null,
            'type'                => $f->type ?? 'facture',
            'date_facture'        => $fmt($f->date_facture ?? null),
            'date_proposition'    => $fmt($f->date_proposition ?? null),
            'date_echeance'       => $fmt($f->date_echeance ?? null),
            'date_expedition'     => $fmt($f->date_expedition ?? null),
            'date_livraison'      => $fmt($f->date_livraison ?? null),
            'objet'               => $f->titre ?? $f->objet ?? null,
            'mode_reglement'      => $f->modeReglement?->libelle ?? $f->modeReglement?->nom ?? null,
            'condition_reglement' => $f->conditionReglement?->name ?? $f->conditionReglement?->libelle ?? null,
            'moyen_paiement'      => $f->moyenPaiement?->name ?? $f->moyenPaiement?->libelle ?? null,
            'tiers'               => $client,
            'lignes'              => $lignes,
            'total_ht'            => $ht,
            'total_tva'           => $tva,
            'total_ttc'           => $ttc,
            'taxes_details'       => $taxesDetails,
            'devise'              => $f->devise ?? null,
        ];
    }

    private function buildMockFacture(Entreprise $entreprise): object
    {
        $devise = $entreprise->devise ?? 'XAF';

        return (object) [
            'code'             => 'FA-2026-0001',
            'type'             => 'facture',
            'date_facture'     => now()->format('d/m/Y'),
            'date_echeance'    => now()->addDays(30)->format('d/m/Y'),
            'date_expedition'  => now()->addDay()->format('d/m/Y'),
            'date_livraison'   => now()->addDays(3)->format('d/m/Y'),
            'objet'            => 'Prestations de services informatiques',
            'mode_reglement'   => 'Virement bancaire — ' . ($entreprise->nom_banque ?? 'Banque'),
            'tiers'            => (object) [
                'nom'       => 'Client Exemple SARL',
                'adresse'   => '12, Avenue de la République, Brazzaville',
                'email'     => 'contact@client-exemple.cg',
                'telephone' => '+242 06 123 4567',
                'rccm'      => null,
            ],
            'lignes' => collect([
                (object) ['designation' => 'Développement logiciel ERP', 'quantite' => 10, 'unite' => 'j/h', 'prix_unitaire_ht' => 150000, 'total_ht' => 1500000, 'taux_tva' => 18],
                (object) ['designation' => 'Licence module Comptabilité', 'quantite' => 1,  'unite' => 'u',   'prix_unitaire_ht' => 500000, 'total_ht' => 500000,  'taux_tva' => 18],
                (object) ['designation' => 'Formation utilisateurs',      'quantite' => 2,  'unite' => 'j',   'prix_unitaire_ht' => 200000, 'total_ht' => 400000,  'taux_tva' => 18],
            ]),
            'total_ht'      => 2400000,
            'total_tva'     => 432000,
            'total_ttc'     => 2832000,
            'taxes_details' => [
                ['nom' => 'T.V.A 18%', 'montant' => 432000],
            ],
            'devise'        => $devise,
        ];
    }

    private function computeTotaux(mixed $facture, Entreprise $entreprise): array
    {
        if (!$facture) {
            return ['ht' => 0, 'tva' => 0, 'ttc' => 0, 'taxes' => [], 'devise' => $entreprise->devise ?? 'XAF'];
        }

        $tva          = (float) ($facture->total_tva ?? 0);
        $taxesDetails = $facture->taxes_details ?? null;

        // Fallback : si pas de détail taxes mais TVA non nulle
        if (empty($taxesDetails) && $tva > 0) {
            $taxesDetails = [['nom' => 'T.V.A', 'montant' => $tva]];
        }

        return [
            'ht'     => $facture->total_ht  ?? 0,
            'tva'    => $tva,
            'ttc'    => $facture->total_ttc ?? 0,
            'taxes'  => $taxesDetails ?? [],
            'devise' => $facture->devise    ?? $entreprise->devise ?? 'XAF',
        ];
    }

    private function getLogoUrl(Entreprise $entreprise, bool $forPdf): string
    {
        if (!$entreprise->logo_path) {
            return '';
        }

        $fullPath = storage_path('app/public/' . $entreprise->logo_path);
        if (!file_exists($fullPath)) return '';

        // Base64 pour le PDF et le preview (évite les problèmes d'URL relative dans srcdoc)
        $mime = mime_content_type($fullPath);
        $data = base64_encode(file_get_contents($fullPath));
        return "data:{$mime};base64,{$data}";
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Conversion couleurs HEX ↔ HSL
    // ─────────────────────────────────────────────────────────────────────────

    private function hexToHsl(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;

        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l   = ($max + $min) / 2;

        if ($max === $min) return [0, 0, $l * 100];

        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);

        $h = match ($max) {
            $r      => (($g - $b) / $d + ($g < $b ? 6 : 0)) / 6,
            $g      => (($b - $r) / $d + 2) / 6,
            default => (($r - $g) / $d + 4) / 6,
        };

        return [$h * 360, $s * 100, $l * 100];
    }

    private function hslToHex(float $h, float $s, float $l): string
    {
        $h /= 360;
        $s /= 100;
        $l /= 100;

        if ($s == 0) {
            $v = (int) round($l * 255);
            return sprintf('#%02x%02x%02x', $v, $v, $v);
        }

        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;

        return sprintf(
            '#%02x%02x%02x',
            (int) round($this->hue2rgb($p, $q, $h + 1 / 3) * 255),
            (int) round($this->hue2rgb($p, $q, $h) * 255),
            (int) round($this->hue2rgb($p, $q, $h - 1 / 3) * 255),
        );
    }

    private function hue2rgb(float $p, float $q, float $t): float
    {
        if ($t < 0) $t += 1;
        if ($t > 1) $t -= 1;
        if ($t < 1 / 6) return $p + ($q - $p) * 6 * $t;
        if ($t < 1 / 2) return $q;
        if ($t < 2 / 3) return $p + ($q - $p) * (2 / 3 - $t) * 6;
        return $p;
    }
}
