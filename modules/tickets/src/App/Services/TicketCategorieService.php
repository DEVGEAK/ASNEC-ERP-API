<?php

namespace Asnec\Tickets\App\Services;

use Asnec\Tickets\App\Interfaces\ITicketCategorieService;
use Asnec\Tickets\App\Models\TicketCategorie;
use Illuminate\Database\Eloquent\Collection;

class TicketCategorieService implements ITicketCategorieService
{
    public function lister(): Collection
    {
        return TicketCategorie::orderBy('ordre')->orderBy('nom')->get();
    }

    public function creer(array $data): TicketCategorie
    {
        return TicketCategorie::create($data);
    }

    public function modifier(int $id, array $data): TicketCategorie
    {
        $categorie = TicketCategorie::findOrFail($id);
        $categorie->update($data);
        return $categorie->fresh();
    }

    public function supprimer(int $id): void
    {
        TicketCategorie::findOrFail($id)->delete();
    }
}
