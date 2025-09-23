<?php

namespace Asnec\Referentiels\App\Interfaces;

interface TypeTicketInterface
{
    public function getAllTypeTickets();
    public function getTypeTicketById(int $id);
    public function createTypeTicket(array $data);
    public function updateTypeTicket(array $data, int $id);
    public function deleteTypeTicket(int $id): bool;
}