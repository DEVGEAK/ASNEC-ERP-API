Table : categorie_prestations

➡️ Représente les grandes familles de prestations offertes dans le système (ex. : Consultation, Examen, Soin…).
Elles définissent la nature générale de la prestation médicale ou de service.

Jeux de données (5 exemples)
id	libelle	description
1	Consultation	Services liés aux consultations médicales.
2	Examen de laboratoire	Analyses et tests effectués en laboratoire.
3	Imagerie médicale	Prestations de radiologie et échographie.
4	Soins infirmiers	Actes de soins prodigués aux patients.
5	Services administratifs	Prestations non médicales internes.
Table : categorie_biens_services

➡️ Représente les sous-catégories spécifiques de chaque catégorie de prestation.
Chaque enregistrement est lié à une categorie_prestation_id.

Jeux de données (5 exemples)
id	libelle	categorie_prestation_id
1	Consultation générale	1
2	Consultation spécialisée	1
3	Analyses biologiques	2
4	Radiographie	3
5	Pansement et injection	4
Table : prestations

➡️ Représente les prestations individuelles concrètes offertes par l’hôpital ou l’entreprise.
Chaque prestation est liée à une categorie_bien_service_id.

Jeux de données (5 exemples)
id	libelle	categorie_bien_service_id
1	Consultation de médecine interne	1
2	Consultation de pédiatrie	2
3	Test de glycémie	3
4	Radiographie thoracique	4
5	Pansement simple	5