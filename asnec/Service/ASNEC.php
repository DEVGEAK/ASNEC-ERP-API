<?php

namespace Asnec\Service;

use Asnec\Raa\App\Models\Admission;
use Asnec\Raa\App\Models\Reception;
use Asnec\Laboratoires\App\Models\PrescriptionExamen;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ASNEC
{
    /**
     * Génère un code unique pour un modèle Eloquent.
     *
     * @param Model $model Le modèle Eloquent.
     * @param string $column La colonne où le code sera stocké.
     * @param string $prefix Le préfixe du code.
     * @param int $length La longueur de la partie aléatoire du code.
     * @param string $separator Le séparateur utilisé dans le code.
     * @return string
     */
    public static function generateUniqueCode(
        Model $model,
        string $column,
        string $prefix,
        int $length = 8,
        string $separator = '-'
    ): string
    {
        do {
            $randomPart = Str::random($length);
            $code = $prefix . $separator . $randomPart;
            $exists = $model->newQuery()
                ->where($column, $code)
                ->exists();
        } while ($exists);

        return $code;
    }

    /**
     * Génère un identifiant NEP unique pour le modèle Reception.
     *
     * @param string $separator Le séparateur utilisé dans le format du NEP (optionnel).
     * @return string
     */
    public static function generateNEP(): ?string
    {
        return DB::transaction(function () {
            $now = Carbon::now();
            $year = $now->format('Y');
            $month = $now->format('m');
            $day = $now->format('d');

            // Trouver le plus grand numéro utilisé aujourd'hui
            $pattern = "HGL-{$year}-{$month}-{$day}-%";
            $lastNepToday = Reception::where('nep', 'LIKE', $pattern)
                ->lockForUpdate()
                ->get()
                ->map(function ($reception) {
                    // Extraire le numéro à 4 chiffres
                    preg_match('/(\d{4})$/', $reception->nep, $matches);
                    return isset($matches[1]) ? (int)$matches[1] : 0;
                })
                ->max();

            // Si aucun NEP aujourd'hui, commencer à 1
            $orderNumber = $lastNepToday ? $lastNepToday + 1 : 1;

            // Vérifier si on dépasse 9999
            if ($orderNumber > 9999) {
                throw new \Exception("Le numéro d'ordre maximum pour ce mois a été atteint");
            }

            // Formater le numéro d'ordre sur 4 chiffres
            $orderNumberFormatted = str_pad($orderNumber, 4, '0', STR_PAD_LEFT);

            // Construire le NEP au format HGL-YYYY-MM-DD-XXXX
            return "HGL-{$year}-{$month}-{$day}-{$orderNumberFormatted}";
        });
    }

    public static function generateTicketNumber(): string
    {
        return DB::transaction(function () {
            $now = Carbon::now();
            $year = $now->format('Y');
            $month = $now->format('m');
            $day = $now->format('d');

            // Format proposé : RCP-AAAAMMJJ-XXXXX
            // RCP = Réception
            // AAAAMMJJ = Date
            // XXXXX = Numéro séquentiel sur 5 chiffres réinitialisé chaque jour

            $pattern = "RCP-{$year}{$month}{$day}-%";

            // Rechercher le plus grand numéro de ticket pour aujourd'hui
            $lastTicketNumber = Reception::where('numero_ticket', 'LIKE', $pattern)
                ->lockForUpdate()
                ->get()
                ->map(function ($reception) {
                    // Extraire le numéro à 5 chiffres
                    preg_match('/(\d{5})$/', $reception->numero_ticket, $matches);
                    return isset($matches[1]) ? (int)$matches[1] : 0;
                })
                ->max();

            // Incrémenter le numéro
            $sequentialNumber = ($lastTicketNumber ?? 0) + 1;

            // Vérifier si on dépasse 99999
            if ($sequentialNumber > 99999) {
                throw new \Exception("Le numéro maximum de tickets pour aujourd'hui a été atteint");
            }

            // Formater le numéro séquentiel sur 5 chiffres
            $formattedNumber = str_pad($sequentialNumber, 5, '0', STR_PAD_LEFT);

            // Construire le numéro de ticket complet
            $ticketNumber = "RCP-{$year}{$month}{$day}-{$formattedNumber}";

            return $ticketNumber;
        });
    }

    /**
     * Génère un code de prescription unique
     *
     * @return string
     */
    public static function generatePrescriptionCode(): string
    {
        return DB::transaction(function () {
            $now = Carbon::now();
            $year = $now->format('Y');
            $month = $now->format('m');
            $day = $now->format('d');

            // Format proposé : PRS-AAAAMMJJ-XXXXX
            // PRS = Prescription
            // AAAAMMJJ = Date
            // XXXXX = Numéro séquentiel sur 5 chiffres réinitialisé chaque jour

            $pattern = "PRS-{$year}{$month}{$day}-%";

            // Rechercher le plus grand numéro de prescription pour aujourd'hui
            $lastPrescriptionNumber = PrescriptionExamen::where('code', 'LIKE', $pattern)
                ->lockForUpdate()
                ->get()
                ->map(function ($prescription) {
                    // Extraire le numéro à 5 chiffres
                    preg_match('/(\d{5})$/', $prescription->code, $matches);
                    return isset($matches[1]) ? (int)$matches[1] : 0;
                })
                ->max();

            // Incrémenter le numéro
            $sequentialNumber = ($lastPrescriptionNumber ?? 0) + 1;

            // Vérifier si on dépasse 99999
            if ($sequentialNumber > 99999) {
                throw new \Exception("Le numéro maximum de prescriptions pour aujourd'hui a été atteint");
            }

            // Formater le numéro séquentiel sur 5 chiffres
            $formattedNumber = str_pad($sequentialNumber, 5, '0', STR_PAD_LEFT);

            // Construire le code de prescription complet
            $prescriptionCode = "PRS-{$year}{$month}{$day}-{$formattedNumber}";

            return $prescriptionCode;
        });
    }
}
