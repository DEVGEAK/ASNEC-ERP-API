<?php

namespace Asnec\Agenda\App\Services;

use Asnec\Agenda\App\Interfaces\IRappelService;
use Asnec\Agenda\App\Models\Rappel;
use Asnec\Agenda\App\Models\EvenementAgenda;
use Carbon\Carbon;

class RappelService implements IRappelService
{
    public function getRappelsByEvenement(int $evenementId)
    {
        return Rappel::where('evenement_agenda_id', $evenementId)
            ->orderBy('date_envoi_prevue')
            ->get();
    }

    public function createRappel(int $evenementId, array $data)
    {
        $evenement = EvenementAgenda::findOrFail($evenementId);

        // Calculer la date d'envoi prévue
        $dateEnvoiPrevue = Carbon::parse($evenement->date_debut)
            ->subMinutes($data['minutes_avant']);

        return Rappel::create([
            'evenement_agenda_id' => $evenementId,
            'type' => $data['type'] ?? 'notification',
            'minutes_avant' => $data['minutes_avant'],
            'date_envoi_prevue' => $dateEnvoiPrevue,
            'destinataires' => $data['destinataires'],
            'message' => $data['message'] ?? null,
        ]);
    }

    public function updateRappel(int $id, array $data)
    {
        $rappel = Rappel::findOrFail($id);

        // Recalculer la date d'envoi si minutes_avant change
        if (isset($data['minutes_avant'])) {
            $evenement = $rappel->evenement;
            $data['date_envoi_prevue'] = Carbon::parse($evenement->date_debut)
                ->subMinutes($data['minutes_avant']);
        }

        $rappel->update($data);
        return $rappel;
    }

    public function deleteRappel(int $id)
    {
        $rappel = Rappel::findOrFail($id);
        return $rappel->delete();
    }

    public function getRappelsAEnvoyer()
    {
        return Rappel::with('evenement')
            ->aEnvoyer()
            ->get();
    }

    public function marquerRappelEnvoye(int $id)
    {
        $rappel = Rappel::findOrFail($id);
        $rappel->marquerEnvoye();
        return $rappel;
    }
}

