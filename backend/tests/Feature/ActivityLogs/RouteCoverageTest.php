<?php

namespace Tests\Feature\ActivityLogs;

use App\Domains\ActivityLogs\Enums\ActivityAction as A;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** LOG-27: a new route that changes something must say which entry it writes, or why none. */
class RouteCoverageTest extends TestCase
{
    private const READS = 'It only reads or checks.';

    /** @return array<string, A|list<A>|string> */
    private function map(): array
    {
        return [
            'POST auth/login' => [A::AccountLoggedIn, A::AccountLoginFailed, A::AccountLoginBlocked],
            'POST auth/logout' => A::AccountLoggedOut,
            'POST auth/forgot-password' => A::AccountResetLinkAsked,
            'POST auth/reset-password/check' => self::READS,
            'POST auth/reset-password' => A::AccountPasswordReset,
            'POST auth/change-password' => A::AccountPasswordChanged,
            'PATCH auth/me' => A::AccountProfileChanged,
            'POST auth/invite/check' => self::READS,
            'POST auth/invite' => A::AccountFirstPasswordChosen,
            'POST activity-logs/search' => self::READS,
            'POST users/search' => self::READS,
            'POST users' => A::UsersAdded,
            'PATCH users/{user}' => [A::UsersChanged, A::UsersRoleChanged, A::UsersMadeActive, A::UsersMadeInactive],
            'POST users/{user}/deactivate' => A::UsersMadeInactive,
            'POST users/{user}/activate' => A::UsersMadeActive,
            'POST users/{user}/invite' => A::UsersInvited,
            'POST users/{user}/unblock' => A::UsersLoginUnblocked,
            'PUT roles/{role}' => A::UsersPermissionsChanged,
            'PUT settings/patient-messages' => A::SettingsMessagesChanged,
            'POST gp-surgeries' => A::SettingsSurgeryAdded,
            'PATCH gp-surgeries/{surgery}' => A::SettingsSurgeryChanged,
            'POST gp-surgeries/{surgery}/gps' => A::SettingsGpAdded,
            'PATCH gps/{gp}' => A::SettingsGpChanged,
            'POST patients/search' => self::READS,
            'POST patients/export' => A::PatientsExported,
            'POST patients/import/check' => self::READS,
            'POST patients/import' => A::PatientsImported,
            'POST patients' => A::PatientsAdded,
            'PATCH patients/{patient}' => A::PatientsChanged,
            'POST patients/{patient}/addresses' => A::PatientsAddressAdded,
            'PATCH patients/{patient}/addresses/{address}' => A::PatientsAddressChanged,
            'DELETE patients/{patient}/addresses/{address}' => A::PatientsAddressRemoved,
            'POST patients/{patient}/deactivate' => A::PatientsStatusChanged,
            'POST patients/{patient}/activate' => A::PatientsStatusChanged,
            'POST patients/{patient}/link' => A::PatientsLinked,
            'DELETE patients/{patient}/link' => A::PatientsUnlinked,
            'POST patients/{patient}/not-duplicate' => A::PatientsNotDuplicate,
            'POST reminders/search' => self::READS,
            'POST reminders/preview' => self::READS,
            'POST reminders' => A::RemindersAdded,
            'PATCH reminders/{reminder}' => A::RemindersChanged,
            'POST reminders/{reminder}/send-again' => [A::RemindersSent, A::RemindersNotSent],
            'POST reminders/{reminder}/reply' => A::RemindersReplyRecorded,
            'POST reminders/{reminder}/close' => A::RemindersClosed,
            'PUT reminder-settings' => A::RemindersSettingsChanged,
            'POST gp-requests/search' => self::READS,
            'POST gp-requests' => A::GpRequestsCreated,
            'PATCH gp-requests/{gpRequest}' => A::GpRequestsChanged,
            'POST gp-requests/{gpRequest}/copy' => A::GpRequestsCreated,
            'POST gp-requests/{gpRequest}/send' => [A::GpRequestsSent, A::GpRequestsEmailFailed],
            'POST gp-requests/{gpRequest}/mark-sent' => A::GpRequestsSent,
            'PUT gp-requests/{gpRequest}/decision' => [A::GpRequestsDecisionSaved, A::GpRequestsDecisionCorrected],
            'POST gp-requests/{gpRequest}/patient-told' => A::GpRequestsPatientTold,
            'POST orders/search' => self::READS,
            'POST orders' => A::OrdersEntered,
            'PATCH orders/{order}' => A::OrdersChanged,
            'POST orders/{order}/start-dispensing' => A::OrdersDispensingStarted,
            'PUT orders/{order}/checks' => 'A tick on the way to finishing, which has the entry.',
            'POST orders/{order}/finish-dispensing' => A::OrdersDispensingFinished,
            'POST medicines' => A::MedicinesAdded,
            'PATCH medicines/{medicine}' => A::MedicinesChanged,
            'POST inventory/{medicine}/stock-in' => A::InventoryStockAdded,
            'POST inventory/{medicine}/stock-out' => A::InventoryStockTaken,
            'POST inventory/{medicine}/adjustments' => A::InventoryStockCorrected,
            'PATCH inventory/{medicine}/batches/{batch}' => A::InventoryBatchChanged,
            'PUT inventory/settings' => A::InventorySettingsChanged,
            'POST packages/search' => self::READS,
            'POST packages' => A::PackagesPacked,
            'PUT packages/{package}/barcode' => A::PackagesBarcodeChanged,
            'POST deliveries/search' => self::READS,
            'POST deliveries' => A::DeliveriesCreated,
            'PATCH deliveries/{delivery}' => A::DeliveriesChanged,
            'POST deliveries/{delivery}/cancel' => A::DeliveriesCancelled,
            'POST delivery-lists/search' => self::READS,
            'POST delivery-lists' => A::DeliveryListsCreated,
            'POST delivery-lists/{list}/deliveries' => A::DeliveryListsDeliveriesAdded,
            'DELETE delivery-lists/{list}/deliveries/{delivery}' => A::DeliveryListsDeliveryRemoved,
            'POST schedule/assignments' => A::ScheduleRiderAssigned,
            'POST schedule/deliveries/{delivery}/reassign' => A::ScheduleRiderChanged,
            'POST schedule/deliveries/{delivery}/change-date' => A::ScheduleRiderRemoved,
            'POST failed-deliveries/search' => self::READS,
            'POST failed-deliveries' => A::FailedDeliveriesRecorded,
            'POST failed-deliveries/{failure}/reschedule' => A::FailedDeliveriesRescheduled,
            'POST failed-deliveries/{failure}/return' => A::FailedDeliveriesReturnStarted,
            'POST returns/search' => self::READS,
            'POST returns/{return}/confirm' => A::ReturnsConfirmed,
            'POST delivery-history/search' => self::READS,
            'POST riders/search' => self::READS,
            'POST riders' => A::RidersAdded,
            'PATCH riders/{rider}' => A::RidersChanged,
            'POST riders/{rider}/activate' => A::RidersMadeActive,
            'POST riders/{rider}/deactivate' => A::RidersMadeInactive,
            'POST riders/{rider}/reset-pin' => A::RidersPinReset,
        ];
    }

    public function test_every_route_that_changes_something_is_in_the_map(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/v1/') && ! in_array('GET', $route->methods(), true))
            ->map(fn ($route) => $route->methods()[0].' '.substr($route->uri(), 7))
            ->values()
            ->all();

        $this->assertEqualsCanonicalizing($routes, array_keys($this->map()));
    }

    public function test_every_action_belongs_to_a_route_or_the_rider_app(): void
    {
        $used = array_merge(...array_map(fn ($value) => is_array($value) ? $value : ($value instanceof A ? [$value] : []), array_values($this->map())));
        $fromRiderApp = [A::DeliveriesPickedUp, A::DeliveriesDelivered, A::DeliveriesDeliveredToNeighbour, A::DeliveriesCancelledByRider, A::ReturnsBroughtBack];
        $names = fn (array $actions) => array_values(array_unique(array_map(fn (A $action) => $action->value, $actions)));

        $this->assertEqualsCanonicalizing($names(A::cases()), $names([...$used, ...$fromRiderApp]));
    }
}
