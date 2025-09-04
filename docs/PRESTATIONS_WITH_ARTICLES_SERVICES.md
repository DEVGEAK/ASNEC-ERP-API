# Exemple d'utilisation de l'endpoint Prestations avec Articles et Services

## Endpoint

```
GET /api/referentiels/prestations/with-articles-services
```

## Description

Cet endpoint récupère toutes les prestations avec leurs articles ou services associés (relation 1:1). Une prestation ne peut avoir qu'un seul article OU un seul service, pas les deux en même temps.

## Réponse attendue

```json
{
    "success": true,
    "message": "Liste des prestations avec articles et services",
    "data": [
        {
            "id": 1,
            "code_prestation": "PREST000001",
            "name": "Stéthoscope Littmann",
            "description": "Stéthoscope de qualité professionnelle",
            "type": "ARTICLE",
            "tag": "ARTICLE",
            "is_active": true,
            "destine_vente": true,
            "acompte_autorise": true,
            "categorie_prestation_id": 1,
            "created_by": 1,
            "updated_by": null,
            "created_at": "2024-01-01T00:00:00.000000Z",
            "updated_at": "2024-01-01T00:00:00.000000Z",
            "categorie_prestation": {
                "id": 1,
                "name": "Équipements médicaux",
                "code_categorie_prestation_sys": "CAT_PREST000001"
            },
            "departments": [],
            "tarifications": [],
            "current_tarification": [],
            "article": {
                "id": 1,
                "code_article": "ART001",
                "code_article_sys": "ART000001",
                "designation": "Stéthoscope",
                "designation_commerciale": "Stéthoscope professionnel",
                "modele": "Classic III",
                "marque": "Littmann",
                "conditionnement": 1,
                "description": "Stéthoscope de qualité professionnelle",
                "prestation_id": 1,
                "categories_bien_service_id": 1,
                "destine_vente": true,
                "perissable": false,
                "acompte_autorise": true,
                "stock_minimum": 5,
                "unite_mesure": "PCS",
                "is_active": true,
                "created_by": 1,
                "updated_by": null,
                "created_at": "2024-01-01T00:00:00.000000Z",
                "updated_at": "2024-01-01T00:00:00.000000Z",
                "category_bien_service": {
                    "id": 1,
                    "name": "Équipements médicaux",
                    "code_categorie_bien_service_sys": "CAT_BIEN000001"
                },
                "created_by": {
                    "id": 1,
                    "name": "Admin User"
                },
                "updated_by": null
            },
            "service": null
        },
        {
            "id": 2,
            "code_prestation": "PREST000002",
            "name": "Consultation médicale",
            "description": "Consultation médicale générale",
            "type": "SERVICE",
            "tag": "PRESTATION",
            "is_active": true,
            "destine_vente": true,
            "acompte_autorise": true,
            "categorie_prestation_id": 2,
            "created_by": 1,
            "updated_by": null,
            "created_at": "2024-01-01T00:00:00.000000Z",
            "updated_at": "2024-01-01T00:00:00.000000Z",
            "categorie_prestation": {
                "id": 2,
                "name": "Consultations",
                "code_categorie_prestation_sys": "CAT_PREST000002"
            },
            "departments": [],
            "tarifications": [],
            "current_tarification": [],
            "article": null,
            "service": {
                "id": 1,
                "code_service": "SRV001",
                "code_service_sys": "SRV000001",
                "designation": "Consultation générale",
                "description": "Consultation médicale générale",
                "categories_bien_service_id": 2,
                "destine_vente": true,
                "acompte_autorise": true,
                "is_active": true,
                "is_free": false,
                "prestation_id": 2,
                "created_by": 1,
                "updated_by": null,
                "created_at": "2024-01-01T00:00:00.000000Z",
                "updated_at": "2024-01-01T00:00:00.000000Z",
                "category_bien_service": {
                    "id": 2,
                    "name": "Services médicaux",
                    "code_categorie_bien_service_sys": "CAT_BIEN000002"
                },
                "created_by": {
                    "id": 1,
                    "name": "Admin User"
                },
                "updated_by": null
            }
        }
    ]
}
```

## Utilisation avec JavaScript/Fetch

```javascript
// Récupérer toutes les prestations avec articles et services
async function getPrestationsWithArticlesAndServices() {
    try {
        const response = await fetch('/api/referentiels/prestations/with-articles-services', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + token // Si authentification requise
            }
        });

        if (!response.ok) {
            throw new Error('Erreur lors de la récupération des prestations');
        }

        const data = await response.json();
        
        if (data.success) {
            console.log('Prestations récupérées:', data.data);
            
            // Exemple d'utilisation des données
            data.data.forEach(prestation => {
                console.log(`Prestation: ${prestation.name} (Type: ${prestation.type})`);
                
                if (prestation.article) {
                    console.log(`  - Article associé: ${prestation.article.designation}`);
                }
                
                if (prestation.service) {
                    console.log(`  - Service associé: ${prestation.service.designation}`);
                }
            });
        } else {
            console.error('Erreur:', data.message);
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}

// Appeler la fonction
getPrestationsWithArticlesAndServices();
```

## Utilisation avec Axios

```javascript
import axios from 'axios';

// Configuration de base
const api = axios.create({
    baseURL: '/api/referentiels',
    headers: {
        'Content-Type': 'application/json',
        'Authorization': 'Bearer ' + token // Si authentification requise
    }
});

// Fonction pour récupérer les prestations
async function getPrestationsWithArticlesAndServices() {
    try {
        const response = await api.get('/prestations/with-articles-services');
        
        if (response.data.success) {
            const prestations = response.data.data;
            
            // Traitement des données
            prestations.forEach(prestation => {
                console.log(`Prestation: ${prestation.name} (Type: ${prestation.type})`);
                
                // Traitement de l'article (si présent)
                if (prestation.article) {
                    console.log(`  - Article: ${prestation.article.designation}`);
                    console.log(`    Code: ${prestation.article.code_article_sys}`);
                    console.log(`    Catégorie: ${prestation.article.category_bien_service.name}`);
                }
                
                // Traitement du service (si présent)
                if (prestation.service) {
                    console.log(`  - Service: ${prestation.service.designation}`);
                    console.log(`    Code: ${prestation.service.code_service_sys}`);
                    console.log(`    Catégorie: ${prestation.service.category_bien_service.name}`);
                }
            });
            
            return prestations;
        }
    } catch (error) {
        console.error('Erreur lors de la récupération des prestations:', error);
        throw error;
    }
}
```

## Utilisation avec PHP/cURL

```php
<?php

function getPrestationsWithArticlesAndServices($baseUrl, $token = null) {
    $url = $baseUrl . '/api/referentiels/prestations/with-articles-services';
    
    $headers = [
        'Content-Type: application/json',
        'Accept: application/json'
    ];
    
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_HTTPGET, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $data = json_decode($response, true);
        
        if ($data['success']) {
            return $data['data'];
        } else {
            throw new Exception('Erreur: ' . $data['message']);
        }
    } else {
        throw new Exception('Erreur HTTP: ' . $httpCode);
    }
}

// Exemple d'utilisation
try {
    $prestations = getPrestationsWithArticlesAndServices('http://localhost:8000');
    
    foreach ($prestations as $prestation) {
        echo "Prestation: " . $prestation['name'] . " (Type: " . $prestation['type'] . ")\n";
        
        if ($prestation['article']) {
            echo "  - Article: " . $prestation['article']['designation'] . "\n";
        }
        
        if ($prestation['service']) {
            echo "  - Service: " . $prestation['service']['designation'] . "\n";
        }
        
        echo "---\n";
    }
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
}
?>
```

## Notes importantes

1. **Relations 1:1** : 
   - Une prestation ne peut avoir qu'un seul article OU un seul service
   - Si une prestation a un article, son service sera `null`
   - Si une prestation a un service, son article sera `null`

2. **Relations chargées** : L'endpoint charge automatiquement les relations suivantes :
   - `departments` : Départements associés
   - `tarifications` : Tarifications associées
   - `categorie_prestation` : Catégorie de prestation
   - `current_tarification` : Tarification actuelle
   - `article` : Article associé (si présent) avec sa catégorie et créateur
   - `service` : Service associé (si présent) avec sa catégorie et créateur

3. **Performance** : L'endpoint utilise le eager loading pour éviter le problème N+1 et optimiser les performances.

4. **Filtrage** : Pour filtrer les prestations par type, vous pouvez utiliser les endpoints existants :
   - `/api/referentiels/prestations/medicaments` : Prestations de type médicament
   - `/api/referentiels/prestations/soins` : Prestations de type soin

5. **Authentification** : Assurez-vous d'inclure le token d'authentification si l'endpoint le requiert.
