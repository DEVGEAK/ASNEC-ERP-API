<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\SuiviRelanceTiers;

class SuiviRelanceTiersAgendaObserver
{
    /**
     * Handle the SuiviRelanceTiers "created" event.
     */
    public function created(SuiviRelanceTiers $relance): void
    {
        try {
            // Ne créer l'événement que si la relance est planifiée avec une date prévue
            if (!$relance->date_prevue) {
                return; // Pas de date prévue, pas d'événement agenda
            }

            // Vérifier que le statut est planifié ou reporté
            $statutsValides = ['PLANIFIE', 'REPORTE'];
            if (!in_array($relance->statut, $statutsValides)) {
                return; // Statut non planifié, pas d'événement agenda
            }

            // Conserver l'heure si elle existe, sinon utiliser 09:00:00 par défaut
            $dateDebut = $relance->date_prevue;
            if ($dateDebut instanceof \Carbon\Carbon) {
                // Si l'heure est 00:00:00, c'est probablement une date sans heure, utiliser 09:00:00
                if ($dateDebut->format('H:i:s') === '00:00:00') {
                    $dateDebut = $dateDebut->copy()->setTime(9, 0, 0);
                } else {
                    // Conserver l'heure existante
                    $dateDebut = $dateDebut->copy();
                }
            } elseif ($dateDebut instanceof \DateTime) {
                // Si l'heure est 00:00:00, c'est probablement une date sans heure, utiliser 09:00:00
                if ($dateDebut->format('H:i:s') === '00:00:00') {
                    $dateDebut = (clone $dateDebut)->setTime(9, 0, 0);
                } else {
                    // Conserver l'heure existante
                    $dateDebut = clone $dateDebut;
                }
            } elseif (is_string($dateDebut)) {
                // Vérifier si la chaîne contient déjà une heure
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateDebut)) {
                    // Format date seulement (YYYY-MM-DD), ajouter l'heure par défaut
                    $dateDebut = $dateDebut . ' 09:00:00';
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2} 00:00:00$/', $dateDebut)) {
                    // Format datetime avec heure 00:00:00, remplacer par 09:00:00
                    $dateDebut = str_replace(' 00:00:00', ' 09:00:00', $dateDebut);
                }
                // Sinon, conserver la chaîne telle quelle (elle contient déjà l'heure)
            }

            // Charger la relation objetRelance si nécessaire
            if (!$relance->relationLoaded('objetRelance')) {
                $relance->load('objetRelance');
            }

            // Créer l'événement agenda correspondant
            $relance->createEvenementAgenda([
                'titre' => $relance->objetRelance->name ?? 'Relance',
                'description' => $relance->contenu_echange ?? $relance->description,
                'date_debut' => $dateDebut,
                'date_fin' => null,
                'type' => 'relance',
                'statut' => strtolower($relance->statut),
                'priorite' => strtolower($relance->priorite ?? 'NORMALE'),
                'user_id' => $relance->created_by ?? auth()->id(),
                'lead_id' => $relance->lead_id,
                'opportunite_id' => $relance->opportunite_id,
                'tiers_id' => $relance->tiers_id,
                'couleur' => '#F59E0B', // Orange pour les relances
                'icone' => 'bell',
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la création de l\'événement agenda pour la relance: ' . $e->getMessage());
        }
    }

    /**
     * Handle the SuiviRelanceTiers "updated" event.
     */
    public function updated(SuiviRelanceTiers $relance): void
    {
        try {
            $statutsValides = ['PLANIFIE', 'REPORTE'];
            $evenementExistant = $relance->evenementsAgenda()->first();

            // Si la relance n'a plus de date prévue ou n'est plus planifiée
            if (!$relance->date_prevue || !in_array($relance->statut, $statutsValides)) {
                // Supprimer l'événement agenda s'il existe
                if ($evenementExistant) {
                    $relance->deleteEvenementAgenda();
                }
                return;
            }

            // Conserver l'heure si elle existe, sinon utiliser 09:00:00 par défaut
            $dateDebut = $relance->date_prevue;
            if ($dateDebut instanceof \Carbon\Carbon) {
                // Si l'heure est 00:00:00, c'est probablement une date sans heure, utiliser 09:00:00
                if ($dateDebut->format('H:i:s') === '00:00:00') {
                    $dateDebut = $dateDebut->copy()->setTime(9, 0, 0);
                } else {
                    // Conserver l'heure existante
                    $dateDebut = $dateDebut->copy();
                }
            } elseif ($dateDebut instanceof \DateTime) {
                // Si l'heure est 00:00:00, c'est probablement une date sans heure, utiliser 09:00:00
                if ($dateDebut->format('H:i:s') === '00:00:00') {
                    $dateDebut = (clone $dateDebut)->setTime(9, 0, 0);
                } else {
                    // Conserver l'heure existante
                    $dateDebut = clone $dateDebut;
                }
            } elseif (is_string($dateDebut)) {
                // Vérifier si la chaîne contient déjà une heure
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateDebut)) {
                    // Format date seulement (YYYY-MM-DD), ajouter l'heure par défaut
                    $dateDebut = $dateDebut . ' 09:00:00';
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2} 00:00:00$/', $dateDebut)) {
                    // Format datetime avec heure 00:00:00, remplacer par 09:00:00
                    $dateDebut = str_replace(' 00:00:00', ' 09:00:00', $dateDebut);
                }
                // Sinon, conserver la chaîne telle quelle (elle contient déjà l'heure)
            }

            // Charger la relation objetRelance si nécessaire
            if (!$relance->relationLoaded('objetRelance')) {
                $relance->load('objetRelance');
            }

            // Si l'événement existe, le mettre à jour
            if ($evenementExistant) {
                $relance->updateEvenementAgenda([
                    'titre' => $relance->objetRelance->name ?? 'Relance',
                    'description' => $relance->contenu_echange ?? $relance->description,
                    'date_debut' => $dateDebut,
                    'statut' => strtolower($relance->statut),
                    'priorite' => strtolower($relance->priorite ?? 'NORMALE'),
                ]);
            } else {
                // Si l'événement n'existe pas mais que la relance est maintenant planifiée, le créer
                $this->created($relance);
            }
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la mise à jour de l\'événement agenda pour la relance: ' . $e->getMessage());
        }
    }

    /**
     * Handle the SuiviRelanceTiers "deleted" event.
     */
    public function deleted(SuiviRelanceTiers $relance): void
    {
        try {
            // Supprimer l'événement agenda correspondant
            $relance->deleteEvenementAgenda();
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la suppression de l\'événement agenda pour la relance: ' . $e->getMessage());
        }
    }
}

