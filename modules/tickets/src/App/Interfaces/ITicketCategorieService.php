<?php

namespace Asnec\Tickets\App\Interfaces;

interface ITicketCategorieService
{
    public function lister(): \Illuminate\Database\Eloquent\Collection;
    public function creer(array $data): \Asnec\Tickets\App\Models\TicketCategorie;
    public function modifier(int $id, array $data): \Asnec\Tickets\App\Models\TicketCategorie;
    public function supprimer(int $id): void;
}
