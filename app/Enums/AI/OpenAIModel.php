<?php

namespace App\Enums\AI;

/**
 * Modèles OpenAI disponibles dans l'ERP ASNEC.
 *
 * Trois familles de modèles couvrant tous les besoins :
 *
 *  ┌─────────────────┬──────────────────────────────────────────────────────┐
 *  │ GPT-3.5 Turbo   │ Textes simples, emails, reformulations — rapide et   │
 *  │                 │ économique, idéal pour les volumes importants         │
 *  ├─────────────────┼──────────────────────────────────────────────────────┤
 *  │ GPT-4o Mini     │ Analyses textuelles complexes, CRM, rapports —       │
 *  │                 │ excellent rapport qualité / prix                      │
 *  ├─────────────────┼──────────────────────────────────────────────────────┤
 *  │ GPT-4o          │ Tâches exigeantes : comptabilité, extraction de       │
 *  │                 │ données, analyse d'images (vision)                    │
 *  └─────────────────┴──────────────────────────────────────────────────────┘
 */
enum OpenAIModel: string
{
    // ─── Famille GPT-3.5 ─────────────────────────────────────────────────────

    /**
     * GPT-3.5 Turbo
     * Modèle léger et rapide, idéal pour les textes simples et les emails.
     * Coût très bas — parfait pour les traitements en volume.
     */
    case GPT_35_TURBO = 'gpt-3.5-turbo';

    // ─── Famille GPT-4o Mini ─────────────────────────────────────────────────

    /**
     * GPT-4o Mini
     * Modèle intermédiaire avec de bonnes capacités de raisonnement.
     * Utilisé pour les analyses CRM et les textes complexes.
     */
    case GPT_4O_MINI = 'gpt-4o-mini';

    // ─── Famille GPT-4o ──────────────────────────────────────────────────────

    /**
     * GPT-4o
     * Modèle haut de gamme avec capacité vision (analyse d'images).
     * Utilisé pour la comptabilité, les factures scannées et les analyses critiques.
     */
    case GPT_4O = 'gpt-4o';

    // ─── Méthodes utilitaires ─────────────────────────────────────────────────

    /**
     * Retourne le label lisible du modèle (pour les logs et le debug).
     */
    public function label(): string
    {
        return match ($this) {
            self::GPT_35_TURBO => 'GPT-3.5 Turbo',
            self::GPT_4O_MINI  => 'GPT-4o Mini',
            self::GPT_4O       => 'GPT-4o',
        };
    }

    /**
     * Indique si ce modèle supporte l'analyse d'images (vision multimodale).
     */
    public function supportsVision(): bool
    {
        return match ($this) {
            self::GPT_4O => true,
            default      => false,
        };
    }

    /**
     * Indique si ce modèle est économique (GPT-3.5).
     * Utile pour des décisions de routage dynamique en production.
     */
    public function isCheap(): bool
    {
        return $this === self::GPT_35_TURBO;
    }
}
