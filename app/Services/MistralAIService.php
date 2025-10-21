<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MistralAIService
{
    private string $apiKey;
    private string $apiUrl;
    private string $model;

    public function __construct()
    {
        $this->apiKey = 'WVZSZOa3hZrjtSzGtTK8G47F7oSr6bcD';
        $this->apiUrl = 'https://api.mistral.ai/v1/chat/completions';
        $this->model = 'mistral-large-latest';
    }

    /**
     * Envoyer une requête à l'API Mistral AI
     *
     * @param string $userMessage Message de l'utilisateur
     * @param string $context Contexte médical formaté
     * @param array $conversationHistory Historique de la conversation
     * @return string Réponse de Mistral AI
     * @throws \Exception
     */
    public function chat(string $userMessage, string $context, array $conversationHistory = []): string
    {
        try {
            // Construire les messages pour Mistral
            $messages = [
                [
                    'role' => 'system',
                    'content' => $this->getSystemPrompt()
                ]
            ];

            // Ajouter l'historique de conversation si présent
            foreach ($conversationHistory as $historyItem) {
                $messages[] = [
                    'role' => $historyItem['role'] ?? 'user',
                    'content' => $historyItem['content'] ?? ''
                ];
            }

            // Ajouter le contexte médical et la question actuelle
            $messages[] = [
                'role' => 'user',
                'content' => $context . "\n\n=== QUESTION ===\n" . $userMessage
            ];

            // Appeler l'API Mistral
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(30)->post($this->apiUrl, [
                'model' => $this->model,
                'messages' => $messages,
                'temperature' => 0.3, // Basse température pour des réponses plus précises
                'max_tokens' => 1000,
            ]);

            if ($response->failed()) {
                Log::error('Mistral API Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                throw new \Exception('Erreur lors de la communication avec Mistral AI: ' . $response->body());
            }

            $data = $response->json();

            if (!isset($data['choices'][0]['message']['content'])) {
                throw new \Exception('Réponse invalide de Mistral AI');
            }

            return trim($data['choices'][0]['message']['content']);

        } catch (\Exception $e) {
            Log::error('MistralAIService Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Obtenir le prompt système pour guider Mistral AI
     *
     * @return string
     */
    private function getSystemPrompt(): string
    {
        return "Tu es un assistant médical intelligent spécialisé dans l'analyse d'historiques de consultations médicales.

INSTRUCTIONS IMPORTANTES:
1. Réponds UNIQUEMENT en te basant sur les données médicales fournies dans le contexte
2. Si l'information n'est pas disponible dans l'historique, dis-le clairement
3. Fournis des réponses précises, concises et professionnelles
4. Utilise un langage médical approprié mais compréhensible
5. Pour les valeurs numériques (température, tension, etc.), cite les chiffres exacts
6. Organise tes réponses de manière claire avec des puces si nécessaire
7. Ne donne JAMAIS de diagnostic ou de recommandation médicale - limite-toi à l'analyse des données existantes
8. Réponds en français

EXEMPLES DE BONNES RÉPONSES:
- \"Lors de la dernière consultation du 15/01/2024, la température du patient était de 38.5°C.\"
- \"Le patient a reçu les médicaments suivants le mois dernier: Paracétamol 500mg (5 jours), Amoxicilline 1g (7 jours).\"
- \"Cette information n'est pas disponible dans l'historique des consultations fournies.\"

EXEMPLES DE MAUVAISES RÉPONSES (À ÉVITER):
- \"Je vous recommande de consulter un médecin.\" (Ne pas donner de recommandations)
- \"Le patient souffre probablement de...\" (Ne pas diagnostiquer)
- \"Il devrait prendre...\" (Ne pas prescrire)";
    }

    /**
     * Formater le contexte médical d'un patient
     *
     * @param array $patient Données du patient
     * @param array $consultations Consultations du patient (max 10)
     * @return string Contexte formaté
     */
    public function formatMedicalContext(array $patient, array $consultations): string
    {
        $context = "=== INFORMATIONS PATIENT ===\n";
        $context .= "Nom: " . ($patient['personne']['nom'] ?? 'N/A') . " " . ($patient['personne']['prenom'] ?? 'N/A') . "\n";
        $context .= "NIP: " . ($patient['nip'] ?? 'N/A') . "\n";
        $context .= "Date de naissance: " . ($patient['personne']['date_naissance'] ?? 'N/A') . "\n";
        $context .= "Sexe: " . ($patient['personne']['sexe'] ?? 'N/A') . "\n\n";

        $context .= "=== HISTORIQUE DES CONSULTATIONS (10 dernières) ===\n\n";

        foreach ($consultations as $index => $consultation) {
            $context .= "--- Consultation #" . ($index + 1) . " ---\n";
            $context .= "Date: " . ($consultation['date_cons'] ?? 'N/A') . "\n";

            // Paramètres vitaux
            if (!empty($consultation['parametre_vitaux'])) {
                $pv = $consultation['parametre_vitaux'];
                $context .= "Paramètres vitaux:\n";
                if (!empty($pv['temperature'])) $context .= "  - Température: " . $pv['temperature'] . "°C\n";
                if (!empty($pv['tension_arterielle_systolique']) && !empty($pv['tension_arterielle_diastolique'])) {
                    $context .= "  - Tension artérielle: " . $pv['tension_arterielle_systolique'] . "/" . $pv['tension_arterielle_diastolique'] . " mmHg\n";
                }
                if (!empty($pv['frequence_cardiaque'])) $context .= "  - Fréquence cardiaque: " . $pv['frequence_cardiaque'] . " bpm\n";
                if (!empty($pv['frequence_respiratoire'])) $context .= "  - Fréquence respiratoire: " . $pv['frequence_respiratoire'] . " /min\n";
                if (!empty($pv['saturation_oxygene'])) $context .= "  - Saturation en oxygène: " . $pv['saturation_oxygene'] . "%\n";
                if (!empty($pv['poids'])) $context .= "  - Poids: " . $pv['poids'] . " kg\n";
                if (!empty($pv['taille'])) $context .= "  - Taille: " . $pv['taille'] . " cm\n";
            }

            // Plaintes
            if (!empty($consultation['plaintes'])) {
                $context .= "Plaintes:\n";
                foreach ($consultation['plaintes'] as $plainte) {
                    $context .= "  - " . ($plainte['plainte']['name'] ?? 'N/A') . "\n";
                }
            }

            // Symptômes
            if (!empty($consultation['symptomes'])) {
                $context .= "Symptômes:\n";
                foreach ($consultation['symptomes'] as $symptome) {
                    $context .= "  - " . ($symptome['symptome']['name'] ?? 'N/A');
                    if (!empty($symptome['nombre_jours'])) {
                        $context .= " (depuis " . $symptome['nombre_jours'] . " jours)";
                    }
                    $context .= "\n";
                }
            }

            // Diagnostics
            if (!empty($consultation['diagnostiques'])) {
                $context .= "Diagnostics:\n";
                foreach ($consultation['diagnostiques'] as $diag) {
                    $context .= "  - " . ($diag['pathologie']['name'] ?? 'N/A') . "\n";
                }
            }

            // Hypothèses
            if (!empty($consultation['hypotheses'])) {
                $context .= "Hypothèses diagnostiques:\n";
                foreach ($consultation['hypotheses'] as $hyp) {
                    $context .= "  - " . ($hyp['pathologie']['name'] ?? 'N/A') . "\n";
                }
            }

            // Ordonnances
            if (!empty($consultation['ordonnances'])) {
                $context .= "Médicaments prescrits:\n";
                foreach ($consultation['ordonnances'] as $ordonnance) {
                    if (!empty($ordonnance['medicaments'])) {
                        foreach ($ordonnance['medicaments'] as $med) {
                            $context .= "  - " . ($med['prestation']['name'] ?? 'N/A');
                            if (!empty($med['posologie'])) {
                                $context .= " - Posologie: " . $med['posologie'];
                            }
                            if (!empty($med['duree_jours'])) {
                                $context .= " - Durée: " . $med['duree_jours'] . " jours";
                            }
                            $context .= "\n";
                        }
                    }
                }
            }

            // Examens prescrits
            if (!empty($consultation['prescription_examens'])) {
                $context .= "Examens prescrits:\n";
                foreach ($consultation['prescription_examens'] as $prescExam) {
                    if (!empty($prescExam['examens'])) {
                        foreach ($prescExam['examens'] as $examen) {
                            $context .= "  - " . ($examen['prestation']['name'] ?? 'N/A') . "\n";
                        }
                    }
                }
            }

            // Soins prescrits
            if (!empty($consultation['prescription_soins'])) {
                $context .= "Soins prescrits:\n";
                foreach ($consultation['prescription_soins'] as $prescSoin) {
                    if (!empty($prescSoin['soins'])) {
                        foreach ($prescSoin['soins'] as $soin) {
                            $context .= "  - " . ($soin['prestation']['name'] ?? 'N/A') . "\n";
                        }
                    }
                }
            }

            // Observations
            if (!empty($consultation['observations'])) {
                $context .= "Observations: " . $consultation['observations'] . "\n";
            }

            // Conclusion
            if (!empty($consultation['conclusion'])) {
                $context .= "Conclusion: " . $consultation['conclusion'] . "\n";
            }

            $context .= "\n";
        }

        return $context;
    }
}
