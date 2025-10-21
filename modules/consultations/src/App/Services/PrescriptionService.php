<?php

namespace Asnec\Consultations\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Consultations\App\Interfaces\PrescriptionInterface;
use Asnec\Consultations\App\Models\Consultation;
use Asnec\Consultations\App\Models\Ordonnance;
use Asnec\Consultations\App\Models\PrescriptionExamen;
use Asnec\Consultations\App\Models\PrescriptionSoin;
use Illuminate\Support\Facades\Log;

class PrescriptionService implements PrescriptionInterface
{
    use AuthUserTrait;

    /**
     * Relations pour les ordonnances
     */
    private array $ordonnanceRelations = [
        'medicaments.prestation',
        'prescripteur.personne',
        'reception',
        'created_by',
        'updated_by'
    ];

    /**
     * Relations pour les prescriptions d'examens
     */
    private array $prescriptionExamenRelations = [
        'examens.prestation',
        'prescripteur.personne',
        'reception',
        'created_by',
        'updated_by'
    ];

    /**
     * Relations pour les prescriptions de soins
     */
    private array $prescriptionSoinRelations = [
        'soins.prestation',
        'prescripteur.personne',
        'reception',
        'created_by',
        'updated_by'
    ];

    /**
     * Récupérer toutes les prescriptions d'une consultation
     *
     * @param int $consultationId
     * @return array
     */
    public function getAllPrescriptions(int $consultationId): array
    {
        try {
            Log::channel('asnec-health')->info('Récupération de toutes les prescriptions', [
                'consultation_id' => $consultationId
            ]);

            $consultation = Consultation::findOrFail($consultationId);

            $ordonnances = $this->getOrdonnances($consultationId);
            $prescriptionExamens = $this->getPrescriptionExamens($consultationId);
            $prescriptionSoins = $this->getPrescriptionSoins($consultationId);

            return [
                'consultation_id' => $consultationId,
                'consultation_ref' => $consultation->ref,
                'consultation_date' => $consultation->date_cons,
                'ordonnances' => $ordonnances,
                'prescription_examens' => $prescriptionExamens,
                'prescription_soins' => $prescriptionSoins,
                'total_ordonnances' => count($ordonnances),
                'total_examens' => count($prescriptionExamens),
                'total_soins' => count($prescriptionSoins)
            ];
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    /**
     * Récupérer les ordonnances d'une consultation
     *
     * @param int $consultationId
     * @return array
     */
    public function getOrdonnances(int $consultationId): array
    {
        try {
            Log::channel('asnec-health')->info('Récupération des ordonnances', [
                'consultation_id' => $consultationId
            ]);

            $ordonnances = Ordonnance::with($this->ordonnanceRelations)
                ->where('consultation_id', $consultationId)
                ->orderBy('created_at', 'desc')
                ->get();

            return $ordonnances->toArray();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    /**
     * Récupérer les prescriptions d'examens d'une consultation
     *
     * @param int $consultationId
     * @return array
     */
    public function getPrescriptionExamens(int $consultationId): array
    {
        try {
            Log::channel('asnec-health')->info('Récupération des prescriptions d\'examens', [
                'consultation_id' => $consultationId
            ]);

            $prescriptionExamens = PrescriptionExamen::with($this->prescriptionExamenRelations)
                ->where('consultation_id', $consultationId)
                ->orderBy('created_at', 'desc')
                ->get();

            return $prescriptionExamens->toArray();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    /**
     * Récupérer les prescriptions de soins d'une consultation
     *
     * @param int $consultationId
     * @return array
     */
    public function getPrescriptionSoins(int $consultationId): array
    {
        try {
            Log::channel('asnec-health')->info('Récupération des prescriptions de soins', [
                'consultation_id' => $consultationId
            ]);

            $prescriptionSoins = PrescriptionSoin::with($this->prescriptionSoinRelations)
                ->where('consultation_id', $consultationId)
                ->orderBy('created_at', 'desc')
                ->get();

            return $prescriptionSoins->toArray();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }
}
