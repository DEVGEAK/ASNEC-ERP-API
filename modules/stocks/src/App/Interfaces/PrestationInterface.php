<?php

namespace Asnec\Stocks\App\Interfaces;

interface PrestationInterface
{
    public function getAllPrestations(int $id = null);

    public function getAllPrestationsWithArticlesAndServices();

    public function getAllPrestationMedicaments();

    public function getAllPrestationSoins();

    public function getPrestationsByTypeArticle();

    public function getPrestationsByTypeService();

    public function getPrestationByTypePresation(int $id);
    public function createPrestation(array $data);
    public function updatePrestation(array $data, int $id);
    public function deletePrestation(int $id);
}

