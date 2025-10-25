<?php

namespace Asnec\Agenda\App\Interfaces;

interface IEvenementAgendaService
{
    public function getAllEvenements(array $filters = []);
    public function getEvenementById(int $id);
    public function createEvenement(array $data);
    public function updateEvenement(int $id, array $data);
    public function deleteEvenement(int $id);
    public function getEvenementsByMonth(int $year, int $month);
    public function getEvenementsByWeek(string $date);
    public function getEvenementsByDay(string $date);
    public function moveEvenement(int $id, array $data);
    public function getStatistiques();
}

