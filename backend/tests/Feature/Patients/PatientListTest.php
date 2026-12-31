<?php

namespace Tests\Feature\Patients;

use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use Illuminate\Support\Facades\DB;

class PatientListTest extends PatientsTestCase
{
    /** PAT-01, PAT-08, PAT-54 */
    public function test_the_list_shows_25_a_page_in_number_order_with_inactive_patients(): void
    {
        config(['patients.list.per_page' => 2]);
        Patient::factory()->create(['code_number' => 10000, 'patient_code' => 'PT-10000']);
        Patient::factory()->inactive()->create();
        Patient::factory()->create();

        $first = $this->search();
        $this->assertCount(2, $first->json('data.patients'));
        $this->assertSame(['page' => 1, 'per_page' => 2, 'total' => 3, 'last_page' => 2], $first->json('data.meta'));
        $this->assertSame('inactive', $first->json('data.patients.0.status'));
        $this->assertSame(['PT-10000'], $this->search(['page' => 2])->json('data.patients.*.patient_code'));
    }

    /** PAT-02 */
    public function test_search_finds_name_phone_email_and_nhs_number(): void
    {
        Patient::factory()->create([
            'full_name' => 'Ann Example', 'mobile' => '+447700900123', 'email' => 'ann@example.com', 'nhs_number' => '9990000018',
        ]);
        Patient::factory()->create([
            'full_name' => 'Bob Sample', 'mobile' => '+447700900456', 'email' => 'bob@example.org', 'nhs_number' => '9990000026',
        ]);

        foreach (['ann', '  ANN   exam', '900123', '07700 900123', '+44 (0)7700 900123', '0044 7700 900123', 'ann@example.com', '999 000 0018'] as $search) {
            $this->assertSame(['Ann Example'], $this->namesFound($search), $search);
        }

        $this->assertCount(2, $this->namesFound('07700'));
        $this->assertSame([], $this->namesFound('Nobody'));
    }

    public function test_search_text_is_not_read_as_a_pattern_or_as_sql(): void
    {
        Patient::factory()->create(['full_name' => "O'Neil"]);

        foreach (['%', '_', '!', "' or 1=1 --", '\\'] as $search) {
            $this->assertSame([], $this->namesFound($search), $search);
        }

        $this->assertSame(["O'Neil"], $this->namesFound("o'neil"));
    }

    /** PAT-03 */
    public function test_filters_and_search_work_together(): void
    {
        $surgery = GpSurgery::factory()->withGp()->create();
        $match = ['gp_surgery_id' => $surgery->id, 'gp_id' => $surgery->gps->first()->id, 'prescription_type' => 'erd'];
        Patient::factory()->create([...$match, 'full_name' => 'Ann Match']);
        Patient::factory()->inactive()->create([...$match, 'full_name' => 'Ann Inactive']);
        Patient::factory()->create([...$match, 'full_name' => 'Bob Other']);
        Patient::factory()->create([...$match, 'full_name' => 'Ann Type', 'prescription_type' => 'repeat']);
        Patient::factory()->create(['full_name' => 'Ann Surgery', 'prescription_type' => 'erd']);

        $found = $this->search(['search' => 'ann', 'status' => 'active', ...$match])->json('data.patients.*.full_name');

        $this->assertSame(['Ann Match'], $found);
    }

    public function test_wrong_filters_are_refused(): void
    {
        foreach ([['search' => ['x']], ['search' => str_repeat('a', 121)], ['status' => 'gone'], ['page' => 0], ['page' => 'x'], ['gp_id' => 'x']] as $filters) {
            $this->browser->post('/api/v1/patients/search', $filters)->assertUnprocessable();
        }
    }

    /** PAT-06, PAT-43 */
    public function test_flags_show_a_missing_address_and_possible_duplicates(): void
    {
        Patient::factory()->withAddress('1 A Street', 'M1 1AE')->create(['full_name' => 'Same Name']);
        Patient::factory()->withAddress('Flat 2', 'M1 1AE')->create(['full_name' => 'SAME name']);
        Patient::factory()->withAddress('3 B Street', 'M2 2AE')->create(['full_name' => 'Same Name']);
        Patient::factory()->create(['full_name' => 'Shares Mobile', 'mobile' => '+447700900999']);
        Patient::factory()->inactive()->create(['full_name' => 'Shares Mobile Too', 'mobile' => '+447700900999']);

        $patients = $this->search()->json('data.patients');

        $this->assertSame([true, true, false, true, true], array_column($patients, 'is_possible_duplicate'));
        $this->assertSame([true, true, true, false, false], array_column($patients, 'has_address'));
    }

    public function test_the_number_of_queries_does_not_grow_with_the_list(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->search();

            return count(DB::getQueryLog());
        };

        Patient::factory()->withAddress()->create();
        $forOne = $count();
        Patient::factory()->count(9)->withAddress()->create();

        $this->assertSame($forOne, $count());
    }
}
