<?php

namespace Tests\Feature\Inventory;

use App\Domains\Inventory\Models\InventorySettings;
use App\Domains\Patients\Models\Patient;

/** INV-48, INV-49, INV-55. Today is 22/12/2026. */
class ForecastTest extends InventoryTestCase
{
    /** @return array<string, int>|null */
    private function forecast(int $days): ?array
    {
        return collect($this->browser->get("/api/v1/inventory/forecast?days={$days}")->assertOk()->json('data.medicines'))
            ->firstWhere('id', $this->medicine->id)['forecast'];
    }

    /** @return array{int, int} Patients and boxes. */
    private function due(int $days = 7): array
    {
        $forecast = $this->forecast($days);

        return [$forecast['patients'], $forecast['boxes']];
    }

    public function test_counts_who_is_due_up_to_the_last_day(): void
    {
        // Too long ago, still expected, today, the last day, the day after, and after 30 days.
        foreach (['2026-12-07', '2026-12-08', '2026-12-22', '2026-12-29', '2026-12-30', '2027-01-21', '2027-01-22'] as $day) {
            $this->supply($day);
        }

        $this->assertSame([3, 3], $this->due(7));
        $this->assertSame([4, 4], $this->due(15));
        $this->assertSame([5, 5], $this->due(30));
        $this->assertSame(['days' => 7, 'patients' => 3, 'boxes' => 3, 'buffer' => 1, 'total' => 4, 'to_order' => 4], $this->forecast(7));

        foreach (['', '?days=8', '?days=x', '?days[]=7'] as $wrong) {
            $this->browser->get("/api/v1/inventory/forecast{$wrong}")->assertUnprocessable();
        }
    }

    public function test_boxes_are_rounded_up_for_each_patient(): void
    {
        $this->supply('2026-12-24', 28);
        $this->supply('2026-12-24', 28);
        $this->supply('2026-12-24', 56);
        $this->assertSame([3, 4], $this->due());
        // 30 tablets open a second box.
        $this->supply('2026-12-24', 30);
        $this->assertSame([4, 6], $this->due());
    }

    public function test_leaves_out_who_does_not_need_it_again(): void
    {
        $this->supply('2026-12-24', order: ['prescription_type' => 'one_off']);
        $this->supply('2026-12-24', patient: $this->patient);
        Patient::query()->whereKey($this->patient->id)->update(['status' => 'inactive']);
        $this->assertSame([0, 0], $this->due());
        $this->supply('2026-12-24', order: ['prescription_type' => 'erd']);
        $this->assertSame([1, 1], $this->due());
    }

    /** The boxes of a waiting order are still on the shelf. */
    public function test_only_a_dispensed_order_takes_the_place_of_the_last_one(): void
    {
        $this->supply('2026-12-24', patient: $this->patient);
        $this->newOrder(['items' => [$this->item($this->medicine, 28)]]);
        $this->assertSame([1, 1], $this->due());

        $this->travel(1)->minutes();
        $this->supply('2027-01-22', patient: $this->patient);
        $this->assertSame([0, 0], $this->due());
    }

    public function test_a_linked_record_is_the_same_person(): void
    {
        $linked = $this->newPatient();
        $this->supply('2026-12-24', patient: $this->patient);
        $this->supply('2026-12-26', 56, $linked);
        Patient::query()->whereKey($linked->id)->update(['linked_to_patient_id' => $this->patient->id, 'status' => 'inactive']);

        $this->assertSame([1, 2], $this->due());
        $this->browser->get($this->url('patients-due').'?days=7')->assertJsonPath('data.patients.*.id', [$this->patient->id]);
    }

    /** Another brand, or another strength, is its own row. */
    public function test_the_newest_product_of_a_treatment_counts(): void
    {
        $brand = $this->medicine('Paracetamol', '500 mg', 0, 'capsules');
        $brand->forceFill(['pack_size' => 28])->save();
        $this->supply('2026-12-24', patient: $this->patient);
        $this->travel(1)->minutes();
        $this->supply('2026-12-25', patient: $this->patient, medicine: $brand);

        $this->assertSame([0, 0], $this->due());
        $this->browser->get($this->url('', $brand))->assertJsonPath('data.medicine.demand.patients', 1);
    }

    public function test_without_a_pack_size_there_is_no_demand(): void
    {
        $this->supply('2026-12-24');
        $this->medicine->forceFill(['pack_size' => null])->save();
        $this->assertNull($this->forecast(7));
        $this->browser->get($this->url())->assertJsonPath('data.medicine.status', 'no_pack_size');
        $this->browser->get($this->url('patients-due').'?days=7')->assertJsonPath('data.patients.0.boxes', null);
    }

    public function test_shows_the_patients_behind_a_number(): void
    {
        config(['inventory.list.per_page' => 2]);
        $late = $this->newPatient(['full_name' => 'Late Example']);
        $this->supply('2026-12-20', 30, $late);
        $this->supply('2026-12-29');
        $this->supply('2026-12-22');
        $this->supply('2026-12-30');

        $first = $this->browser->get($this->url('patients-due').'?days=7')->assertOk()
            ->assertJsonPath('data.meta.total', 3)
            ->assertJsonPath('data.medicine.forecast', $this->forecast(7))
            ->assertJsonPath('data.patients.0', [
                'id' => $late->id, 'patient_code' => $late->patient_code, 'full_name' => 'Late Example',
                'boxes' => 2, 'due_on' => '2026-12-20', 'is_overdue' => true,
            ])
            ->assertJsonPath('data.patients.1.due_on', '2026-12-22')
            ->assertJsonPath('data.patients.1.is_overdue', false)
            ->json('data.patients');
        $second = $this->browser->get($this->url('patients-due').'?days=7&page=2')->json('data.patients');
        $this->assertSame($this->forecast(7)['boxes'], array_sum(array_column([...$first, ...$second], 'boxes')));
        // The details link here with the days of the alert.
        $this->browser->get($this->url('patients-due').'?days=14')->assertJsonPath('data.meta.total', 4);
        $this->browser->get($this->url('patients-due').'?days=9')->assertUnprocessable();
    }

    public function test_a_new_buffer_counts_at_once(): void
    {
        $url = '/api/v1/inventory/settings';
        $this->browser->get($url)->assertOk()->assertJsonPath('data.settings', [
            'safety_buffer_percent' => 20, 'safety_buffer_choices' => [15, 16, 17, 18, 19, 20], 'low_stock_days' => 14,
            'updated_by' => null, 'updated_at' => null,
        ]);

        foreach ([14, 21, 17.5, 'x', null, [20]] as $wrong) {
            $this->browser->put($url, ['safety_buffer_percent' => $wrong])->assertUnprocessable()
                ->assertJsonPath('errors.safety_buffer_percent.0', 'Select a safety buffer from 15% to 20%.');
        }
        $this->assertSame(20, InventorySettings::query()->sole()->safety_buffer_percent);

        // 6 boxes: 20% is 2, and 15% is 1.
        $this->supply('2026-12-24', 6 * 28);
        $this->assertSame(2, $this->forecast(7)['buffer']);
        $this->browser->put($url, ['safety_buffer_percent' => 15])->assertOk()
            ->assertJsonPath('message', 'Forecast settings are saved')
            ->assertJsonPath('data.settings.updated_by', $this->user->full_name);
        $this->assertSame(1, $this->forecast(7)['buffer']);
    }
}
