-- Script pour tester les rappels SMS
-- Exécuter dans la base de données pour créer des rendez-vous de test

-- 1. Créer un rendez-vous avec date_rappel = aujourd'hui (pour tester à 12h00)
INSERT INTO rendez_vous (
    patient_id,
    ref,
    date_programme,
    date_rappel,
    heure_debut,
    heure_fin,
    motif,
    statut,
    etat,
    agent_id,
    department_id,
    created_at,
    updated_at
) VALUES (
    1, -- Remplacer par un patient_id existant
    'TEST-RAPPEL-2025-09-27-0001',
    '2025-10-15', -- RDV dans le futur
    CURDATE(), -- date_rappel = aujourd'hui
    '14:30',
    '15:00',
    'Consultation',
    'Prévu',
    'normal',
    1, -- Remplacer par un agent_id existant
    1, -- Remplacer par un department_id existant
    NOW(),
    NOW()
);

-- 2. Créer un rendez-vous avec date_programme = aujourd'hui (pour tester à 07h00)
INSERT INTO rendez_vous (
    patient_id,
    ref,
    date_programme,
    date_rappel,
    heure_debut,
    heure_fin,
    motif,
    statut,
    etat,
    agent_id,
    department_id,
    created_at,
    updated_at
) VALUES (
    1, -- Remplacer par un patient_id existant
    'TEST-JOURJ-2025-09-27-0001',
    CURDATE(), -- date_programme = aujourd'hui
    '2025-09-25', -- date_rappel dans le passé
    '09:00',
    '09:30',
    'Consultation',
    'Prévu',
    'normal',
    1, -- Remplacer par un agent_id existant
    1, -- Remplacer par un department_id existant
    NOW(),
    NOW()
);