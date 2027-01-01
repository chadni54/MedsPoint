<?php

namespace App\Domains\Riders\Services;

use App\Domains\Authentication\Enums\AuthEventType;
use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Authentication\Models\UserType;
use App\Domains\Authentication\Repositories\AuthEventRepository;
use App\Domains\Authentication\Repositories\SessionRepository;
use App\Domains\Authentication\Repositories\UserRepository;
use App\Domains\Riders\Models\RiderProfile;
use App\Domains\Riders\Repositories\RiderRepository;
use App\Domains\Riders\Support\RiderFilters;
use App\Domains\Riders\Support\RiderPin;
use App\Domains\Riders\Support\SavedRider;
use App\Domains\Schedule\Services\AssignmentLookup;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\NumberSequence;
use App\Shared\Support\UkDate;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RiderService
{
    public function __construct(
        private readonly RiderRepository $riders,
        private readonly UserRepository $users,
        private readonly SessionRepository $sessions,
        private readonly AuthEventRepository $events,
        private readonly AssignmentLookup $assignments,
    ) {}

    /** @return LengthAwarePaginator<int, User> */
    public function search(RiderFilters $filters, int $page): LengthAwarePaginator
    {
        return $this->riders->page($filters, $page, config('riders.list.per_page'));
    }

    /** @return array{all: int, active: int, inactive: int} */
    public function tabCounts(RiderFilters $filters): array
    {
        $found = $this->riders->countByStatus($filters);

        return [
            'all' => array_sum($found),
            'active' => $found[UserStatus::Active->value] ?? 0,
            'inactive' => $found[UserStatus::Inactive->value] ?? 0,
        ];
    }

    /**
     * @param  list<string>  $riderIds
     * @return array<string, int> Rider ID => deliveries of today. Riders without any are left out.
     */
    public function deliveriesToday(array $riderIds): array
    {
        return array_map(fn (array $day) => $day['count'], $this->assignments->countsFor($riderIds, UkDate::today()));
    }

    public function details(string $id): User
    {
        return $this->riders->findOrFail($id);
    }

    public function openDeliveries(User $rider): int
    {
        return $this->assignments->openCount($rider->id);
    }

    /** @param array{full_name: string, phone: string, rider_type: string, status: string} $input */
    public function add(array $input, User $staff, string $ip): SavedRider
    {
        $pin = RiderPin::temporary();
        // Slow on purpose, so not while the number is locked.
        $hash = Hash::make($pin);
        $isActive = $input['status'] === UserStatus::Active->value;

        $rider = DB::transaction(function () use ($input, $hash, $staff, $ip): User {
            $rider = $this->users->save(new User, [
                ...Arr::only($input, ['full_name', 'phone', 'status']),
                'user_type' => UserType::DELIVERY_RIDER,
                'created_by' => $staff->id,
            ]);
            $number = NumberSequence::next('riders');
            $this->riders->saveProfile(new RiderProfile, [
                'user_id' => $rider->id,
                'rider_number' => $number,
                'rider_code' => "RD-{$number}",
                'rider_type' => $input['rider_type'],
                'pin_hash' => $hash,
            ]);
            $this->events->record(AuthEventType::UserCreated, $rider, $staff, ['user_type' => UserType::DELIVERY_RIDER], $ip);

            return $this->riders->findOrFail($rider->id);
        });

        // An inactive rider cannot use it, and gets another one when they become active.
        return new SavedRider($rider, $isActive ? $pin : null);
    }

    /**
     * Also the status: it goes through the same checks as the buttons.
     *
     * @param  array{full_name: string, phone: string, rider_type: string, status: string}  $input
     */
    public function edit(string $id, int $version, array $input, User $staff, string $ip): SavedRider
    {
        return $this->change($id, $version, $staff, $ip, $input);
    }

    public function deactivate(string $id, int $version, User $staff, string $ip): SavedRider
    {
        return $this->change($id, $version, $staff, $ip, ['status' => UserStatus::Inactive->value]);
    }

    /** The old PIN may be known to others by now, so the rider gets a new one. */
    public function activate(string $id, int $version, User $staff, string $ip): SavedRider
    {
        return $this->change($id, $version, $staff, $ip, ['status' => UserStatus::Active->value]);
    }

    public function resetPin(string $id, User $staff, string $ip): SavedRider
    {
        $pin = RiderPin::temporary();
        $hash = Hash::make($pin);

        $rider = DB::transaction(function () use ($id, $hash, $staff, $ip): User {
            $rider = $this->lockOrFail($id);

            if ($rider->status !== UserStatus::Active) {
                throw new ApiException('This rider is inactive. Mark the rider active to get a new PIN.', 409, errorCode: 'WRONG_STATUS');
            }

            $this->givePin($rider, $hash);
            $this->riders->saveProfile($rider->riderProfile, ['version' => $rider->riderProfile->version + 1]);
            $this->events->record(AuthEventType::PinReset, $rider, $staff, ip: $ip);

            return $rider;
        });

        return new SavedRider($rider, $pin);
    }

    /** @param array<string, string> $input Only the fields to change. */
    private function change(string $id, int $version, User $staff, string $ip, array $input): SavedRider
    {
        $isForActive = $input['status'] === UserStatus::Active->value;
        // Only used if the rider was inactive. It is made here, because the hash is slow.
        $pin = $isForActive && $this->riders->findOrFail($id)->status !== UserStatus::Active ? RiderPin::temporary() : null;
        $hash = $pin === null ? null : Hash::make($pin);

        return DB::transaction(function () use ($id, $version, $staff, $ip, $input, $isForActive, $pin, $hash): SavedRider {
            $rider = $this->lockOrFail($id);
            $profile = $rider->riderProfile;

            $status = UserStatus::from($input['status']);
            $statusChanges = $rider->status !== $status;

            // Without a PIN, the rider became inactive since the check above.
            if ($profile->version !== $version || ($statusChanges && $isForActive && $hash === null)) {
                throw new ApiException(
                    'This rider was changed by someone else. Reload the page to see the latest details.',
                    409,
                    errorCode: 'VERSION_CONFLICT',
                );
            }

            $details = $this->changes($rider, Arr::except($input, 'status'));

            if (! $statusChanges && $details === []) {
                return new SavedRider($rider);
            }

            if ($statusChanges && $status === UserStatus::Inactive) {
                $this->refuseWithOpenDeliveries($rider);
                $this->sessions->endAll($rider);
            }

            $this->users->save($rider, Arr::only($input, ['full_name', 'phone', 'status']));
            $this->riders->saveProfile($profile, [
                ...Arr::only($input, 'rider_type'),
                'version' => $version + 1,
            ]);

            if ($details !== []) {
                $this->events->record(AuthEventType::UserUpdated, $rider, $staff, $details, $ip);
            }

            if (! $statusChanges) {
                return new SavedRider($rider);
            }

            if ($status === UserStatus::Inactive) {
                $this->events->record(AuthEventType::UserDeactivated, $rider, $staff, ip: $ip);

                return new SavedRider($rider);
            }

            $this->givePin($rider, $hash);
            $this->events->record(AuthEventType::UserActivated, $rider, $staff, ip: $ip);

            return new SavedRider($rider, $pin);
        });
    }

    private function lockOrFail(string $id): User
    {
        return $this->riders->lock($id) ?? throw (new ModelNotFoundException)->setModel(User::class, [$id]);
    }

    /** Also ends the lock and every session, so that the old PIN is of no use. */
    private function givePin(User $rider, #[\SensitiveParameter] string $hash): void
    {
        $this->users->save($rider, ['failed_login_count' => 0]);
        $this->riders->saveProfile($rider->riderProfile, [
            'pin_hash' => $hash,
            'must_change_pin' => true,
            'pin_locked_at' => null,
        ]);
        $this->sessions->endAll($rider);
    }

    /** Assigning locks the rider too, so the number cannot go up after this. */
    private function refuseWithOpenDeliveries(User $rider): void
    {
        $open = $this->assignments->openCount($rider->id);

        if ($open > 0) {
            throw new ApiException(
                $open === 1
                    ? '1 delivery is not finished. Reassign it first.'
                    : "{$open} deliveries are not finished. Reassign them first.",
                409,
                errorCode: 'OPEN_DELIVERIES',
            );
        }

        $packages = $this->assignments->packagesNotBack($rider->id);

        if ($packages > 0) {
            throw new ApiException(
                $packages === 1
                    ? '1 package of a failed delivery is still with this rider. Reschedule it or confirm its return first.'
                    : "{$packages} packages of failed deliveries are still with this rider. Reschedule them or confirm their return first.",
                409,
                errorCode: 'OPEN_DELIVERIES',
            );
        }
    }

    /**
     * @param  array<string, string>  $input
     * @return array<string, array{old: ?string, new: string}>
     */
    private function changes(User $rider, array $input): array
    {
        $changes = [];

        foreach ($input as $field => $new) {
            $old = $field === 'rider_type' ? $rider->riderProfile->rider_type->value : $rider->{$field};

            if ($old !== $new) {
                $changes[$field] = ['old' => $old, 'new' => $new];
            }
        }

        return $changes;
    }
}
