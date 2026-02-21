<?php

namespace App\Enums\AI;

/**
 * Types de tâches supportées par l'OpenAIService.
 *
 * Chaque tâche encapsule sa propre configuration (modèle, tokens, température)
 * via la méthode config(). Cela évite toute logique de routage dispersée dans
 * l'application — tout changement de modèle se fait ici, en un seul endroit.
 *
 *  ┌──────────────────────┬──────────────────┬───────────┬─────────────┐
 *  │ Tâche                │ Modèle           │ Max tokens│ Température │
 *  ├──────────────────────┼──────────────────┼───────────┼─────────────┤
 *  │ SIMPLE_TEXT          │ GPT-3.5 Turbo    │ 500       │ 0.5         │
 *  │ EMAIL_GENERATION     │ GPT-3.5 Turbo    │ 1000      │ 0.7         │
 *  │ COMPLEX_TEXT         │ GPT-4o Mini      │ 2 000     │ 0.4         │
 *  │ CRM_ANALYSIS         │ GPT-4o Mini      │ 2 500     │ 0.3         │
 *  │ ACCOUNTING_ANALYSIS  │ GPT-4o           │ 4 000     │ 0.2         │
 *  │ IMAGE_INVOICE        │ GPT-4o           │ 1 500     │ 0.1         │
 *  │ IMAGE_DOCUMENT       │ GPT-4o           │ 2 000     │ 0.2         │
 *  └──────────────────────┴──────────────────┴───────────┴─────────────┘
 */
enum OpenAITask: string
{
    // ─── Texte simple (GPT-3.5 Turbo) ────────────────────────────────────────

    /**
     * Texte simple : emails courts, reformulations, résumés, réponses rapides.
     * Modèle économique suffisant — éviter pour les analyses complexes.
     */
    case SIMPLE_TEXT = 'simple_text';

    /**
     * Génération d'email commercial complet (objet + corps).
     * Température plus haute pour permettre une rédaction fluide et naturelle.
     */
    case EMAIL_GENERATION = 'email_generation';

    // ─── Texte complexe (GPT-4o Mini) ────────────────────────────────────────

    /**
     * Texte complexe : rapports narratifs, synthèses longues, analyses multi-critères.
     * GPT-4o Mini offre un bon raisonnement sans le coût de GPT-4o.
     */
    case COMPLEX_TEXT = 'complex_text';

    /**
     * Analyse CRM : scoring de leads, recommandations commerciales,
     * identification de patterns, analyse de pipeline d'opportunités.
     */
    case CRM_ANALYSIS = 'crm_analysis';

    // ─── Analyse métier avancée (GPT-4o) ─────────────────────────────────────

    /**
     * Analyse comptable : rapprochements, détection d'anomalies,
     * analyse de postes comptables, aide à l'audit.
     * Température très basse pour maximiser la précision des chiffres.
     */
    case ACCOUNTING_ANALYSIS = 'accounting_analysis';

    // ─── Vision / Images (GPT-4o avec capacité vision) ───────────────────────

    /**
     * Analyse de facture image : extraction structurée (numéro, date, montants,
     * TVA, lignes d'articles, fournisseur, client…) depuis un scan ou photo.
     * Retourne un tableau JSON structuré.
     */
    case IMAGE_INVOICE = 'image_invoice';

    /**
     * Analyse générique de document scanné : bon de commande, contrat, relevé…
     * Extraction libre selon les instructions passées en prompt.
     */
    case IMAGE_DOCUMENT = 'image_document';

    // ─── Méthodes utilitaires ─────────────────────────────────────────────────

    /**
     * Retourne la configuration complète pour cette tâche.
     *
     * Utilisée par OpenAIService pour construire le payload API.
     *
     * @return array{model: OpenAIModel, max_output_tokens: int, temperature: float}
     */
    public function config(): array
    {
        return match ($this) {

            // ── GPT-3.5 Turbo : rapide et économique ─────────────────────────
            self::SIMPLE_TEXT => [
                'model'             => OpenAIModel::GPT_35_TURBO,
                'max_output_tokens' => 500,
                'temperature'       => 0.5,
            ],

            self::EMAIL_GENERATION => [
                'model'             => OpenAIModel::GPT_35_TURBO,
                'max_output_tokens' => 1000,
                // Température plus élevée pour un style d'écriture fluide et naturel
                'temperature'       => 0.7,
            ],

            // ── GPT-4o Mini : bon rapport qualité / prix ──────────────────────
            self::COMPLEX_TEXT => [
                'model'             => OpenAIModel::GPT_4O_MINI,
                'max_output_tokens' => 2000,
                'temperature'       => 0.4,
            ],

            self::CRM_ANALYSIS => [
                'model'             => OpenAIModel::GPT_4O_MINI,
                'max_output_tokens' => 2500,
                // Température basse pour des recommandations factuelles et fiables
                'temperature'       => 0.3,
            ],

            // ── GPT-4o : précision maximale et vision ─────────────────────────
            self::ACCOUNTING_ANALYSIS => [
                'model'             => OpenAIModel::GPT_4O,
                'max_output_tokens' => 4000,
                // Quasi-déterministe pour les chiffres et les montants
                'temperature'       => 0.2,
            ],

            self::IMAGE_INVOICE => [
                'model'             => OpenAIModel::GPT_4O,
                'max_output_tokens' => 1500,
                // Extraction de données : température minimale pour éviter les hallucinations
                'temperature'       => 0.1,
            ],

            self::IMAGE_DOCUMENT => [
                'model'             => OpenAIModel::GPT_4O,
                'max_output_tokens' => 2000,
                'temperature'       => 0.2,
            ],
        };
    }

    /**
     * Indique si cette tâche nécessite un modèle avec capacité vision (image).
     * Utilisé pour valider l'appel dans OpenAIService.
     */
    public function requiresVision(): bool
    {
        return match ($this) {
            self::IMAGE_INVOICE,
            self::IMAGE_DOCUMENT => true,
            default              => false,
        };
    }

    /**
     * Retourne le label lisible de la tâche (pour les logs et le debug).
     */
    public function label(): string
    {
        return match ($this) {
            self::SIMPLE_TEXT         => 'Texte simple',
            self::EMAIL_GENERATION    => "Génération d'email",
            self::COMPLEX_TEXT        => 'Texte complexe',
            self::CRM_ANALYSIS        => 'Analyse CRM',
            self::ACCOUNTING_ANALYSIS => 'Analyse comptable',
            self::IMAGE_INVOICE       => 'Analyse facture image',
            self::IMAGE_DOCUMENT      => 'Analyse document image',
        };
    }
}
