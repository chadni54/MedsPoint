<?php

namespace App\Domains\DeliveryHistory\Services;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\DeliveryHistory\Repositories\DeliveryHistoryRepository;
use App\Domains\DeliveryHistory\Support\HistoryFilters;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class DeliveryHistoryService
{
    public function __construct(private readonly DeliveryHistoryRepository $history) {}

    /** @return LengthAwarePaginator<int, DeliveryRequest> */
    public function search(HistoryFilters $filters, int $page): LengthAwarePaginator
    {
        return $this->history->page($filters, $page, config('delivery_history.list.per_page'));
    }

    /** @return Collection<int, User> */
    public function riders(): Collection
    {
        return $this->history->riders();
    }

    public function details(string $id): DeliveryRequest
    {
        return $this->history->detailsOrFail($id);
    }
}
