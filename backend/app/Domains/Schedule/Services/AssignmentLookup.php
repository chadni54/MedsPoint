<?php

namespace App\Domains\Schedule\Services;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Schedule\Repositories\AssignmentRepository;
use Illuminate\Pagination\LengthAwarePaginator;

/** What the Riders module needs to know about assignments. It uses no other module's service. */
class AssignmentLookup
{
    public function __construct(private readonly AssignmentRepository $assignments) {}

    /** Deliveries that the rider still has to finish, on any date. */
    public function openCount(string $riderId): int
    {
        return $this->assignments->openCount($riderId);
    }

    /** Packages of failed deliveries that are not back at the pharmacy, as far as Medspoint knows. */
    public function packagesNotBack(string $riderId): int
    {
        return $this->assignments->failedCount($riderId);
    }

    /**
     * @param  list<string>  $riderIds
     * @return array<string, array{count: int, from: ?string, to: ?string}> Riders without any are left out.
     */
    public function countsFor(array $riderIds, string $date): array
    {
        return $this->assignments->countsFor($riderIds, $date);
    }

    /**
     * @param  ?string  $date  Null for the unfinished deliveries of every date.
     * @return LengthAwarePaginator<int, DeliveryRequest>
     */
    public function ofRider(string $riderId, ?string $date, int $page): LengthAwarePaginator
    {
        return $this->assignments->ofRider($riderId, $date, $page, config('schedule.list.per_page'));
    }
}
