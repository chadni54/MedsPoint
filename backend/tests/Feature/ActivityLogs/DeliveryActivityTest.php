<?php

namespace Tests\Feature\ActivityLogs;

use App\Domains\ActivityLogs\Models\ActivityLog;
use Tests\Feature\FailedDeliveries\FailuresTestCase;
use Tests\Support\ReadsActivityLog;

/** From order to return. */
class DeliveryActivityTest extends FailuresTestCase
{
    use ReadsActivityLog;

    public function test_orders_and_packages(): void
    {
        config(['packages.limits.writes_per_minute' => 1000]);
        $order = null;
        $entries = $this->logOf(function () use (&$order): void {
            $order = $this->newOrder();
        });
        $this->assertSame(['orders.entered'], $entries->map(fn ($entry) => $entry->action->value)->all());
        $code = $order->order_code;
        $this->assertSame([$code, 'order', $order->id], [$entries[0]->record_label, $entries[0]->record_type, $entries[0]->record_id]);

        $this->assertLogs('orders.dispensing_started', $code, fn () => $this->act($order, 'start-dispensing')->assertOk());
        $this->assertCount(0, $this->logOf(fn () => $this->checkAll($order)));
        // The stock that it takes is part of it.
        $this->assertLogs('orders.dispensing_finished', $code, fn () => $this->act($order, 'finish-dispensing')->assertOk());

        $id = null;
        $entries = $this->logOf(function () use ($order, &$id): void {
            $id = $this->browser->post('/api/v1/packages', ['order_id' => $order->id, 'item_ids' => $order->items->modelKeys(), 'barcode' => '7805001'])
                ->assertCreated()->json('data.package.id');
        });
        $this->assertSame(['packages.packed'], $entries->map(fn ($entry) => $entry->action->value)->all());
        $this->assertSame($id, $entries[0]->record_id);
        $this->assertLogs('packages.barcode_changed', $entries[0]->record_label, fn () => $this->browser
            ->put("/api/v1/packages/{$id}/barcode", ['barcode' => '7805002'])->assertOk());
    }

    public function test_deliveries_lists_and_riders(): void
    {
        $order = $this->orderIn('packed');
        $delivery = null;
        $entry = $this->logOf(function () use ($order, &$delivery): void {
            $delivery = $this->newDelivery($order);
        })->sole();
        $code = $delivery->request_code;
        $this->assertSame(['deliveries.created', $code], [$entry->action->value, $entry->record_label]);

        $entry = $this->assertLogs('deliveries.changed', $code, fn () => $this->editing($delivery, ['delivery_date' => '2026-12-29', 'address' => '9 Hidden Road'])->assertOk());
        $changes = $this->changesOf($entry);
        $this->assertSame(['28/12/2026 > 29/12/2026', 'changed'], [$changes['Delivery date'], $changes['Address']]);

        $entry = $this->logOf(fn () => $this->browser->post(self::LISTS, [
            'delivery_type' => 'normal', 'delivery_date' => '2026-12-29', 'delivery_ids' => [$delivery->id],
        ])->assertCreated())->sole();
        $this->assertSame(['delivery_lists.created', ['Deliveries' => "- > {$code}"]], [$entry->action->value, $this->changesOf($entry)]);

        $leila = $this->newRider();
        $entry = $this->assertLogs('schedule.rider_assigned', $code, fn () => $this->assigning([$delivery->refresh()], $leila)->assertCreated());
        $this->assertSame(['Rider' => '- > Leila Hassan'], $this->changesOf($entry));
        $entry = $this->assertLogs('schedule.rider_changed', $code, fn () => $this->reassigning($delivery->refresh(), $this->sam)->assertOk());
        $this->assertSame(['Rider' => 'Leila Hassan > Sam Carter'], $this->changesOf($entry));
        $entry = $this->assertLogs('schedule.rider_removed', $code, fn () => $this->browser->post(
            self::SCHEDULE."/deliveries/{$delivery->id}/change-date", ['version' => $delivery->refresh()->version, 'delivery_date' => '2026-12-30'],
        )->assertOk());
        $this->assertSame(['Rider' => 'Sam Carter > -', 'Delivery date' => '29/12/2026 > 30/12/2026'], $this->changesOf($entry));
        $this->assertLogs('deliveries.cancelled', $code, fn () => $this->cancelling($delivery->refresh())->assertOk());

        $this->assertStringNotContainsString('Hidden Road', ActivityLog::query()->get()->toJson());
    }

    public function test_failed_deliveries_and_returns(): void
    {
        $delivery = $this->outForDelivery();
        $code = $delivery->request_code;
        $failure = null;
        $entry = $this->logOf(function () use ($delivery, &$failure): void {
            $this->recording($delivery)->assertCreated();
            $failure = $delivery->failures()->sole();
        })->sole();
        $this->assertSame(['failed_deliveries.recorded', $code, 'failed_delivery', $failure->id], [$entry->action->value, $entry->record_label, $entry->record_type, $entry->record_id]);

        $return = null;
        $entry = $this->assertLogs('failed_deliveries.return_started', $code, function () use ($failure, &$return): void {
            $return = $this->startedReturn($failure);
        });
        $this->assertSame('return', $entry->record_type);
        $this->assertLogs('returns.confirmed', $delivery->package->package_code, fn () => $this->confirming($return, ['comment' => 'Box is open'])->assertOk());
        $entry = $this->assertLogs('failed_deliveries.rescheduled', $code, fn () => $this->rescheduling($failure, $this->sam)->assertOk());
        $this->assertSame(['Rider' => '- > Sam Carter', 'Delivery date' => '28/12/2026 > 23/12/2026'], $this->changesOf($entry));

        foreach (['side door', 'Box is open', 'Ann Example', '9990000018', 'Amlodipine'] as $private) {
            $this->assertStringNotContainsString($private, ActivityLog::query()->get()->toJson());
        }
    }
}
