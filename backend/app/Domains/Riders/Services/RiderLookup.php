<?php

namespace App\Domains\Riders\Services;

use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Riders\Repositories\RiderRepository;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/** What the Schedule module needs to know about riders. It uses no other module's service. */
class RiderLookup
{
    public function __construct(private readonly RiderRepository $riders) {}

    /**
     * @param  list<string>  $alsoIds  Riders to include, whatever their status.
     * @return Collection<int, User>
     */
    public function active(array $alsoIds = []): Collection
    {
        return $this->riders->active($alsoIds);
    }

    /**
     * Inside a transaction. RiderService locks the same row, so nobody can make this rider
     * inactive until the delivery is assigned.
     */
    public function lockAssignable(string $id): User
    {
        $rider = $this->riders->lock($id);

        if ($rider?->status !== UserStatus::Active || ! $rider->riderProfile->is_available) {
            throw ValidationException::withMessages(['rider_id' => 'This rider is not available. Choose another one.']);
        }

        return $rider;
    }
}
