<?php

namespace Tests\Unit\Inventory;

use App\Domains\Inventory\Support\StockDemand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** INV-44, INV-45, INV-50. The numbers are those of the wireframes. */
class StockDemandTest extends TestCase
{
    /** @return array<string, array{int, list<array{int, int, int, int}>}> Stock, then needed, buffer, total and to order for 14, 7, 15 and 30 days. */
    public static function medicines(): array
    {
        return [
            'Atorvastatin' => [120, [[262, 53, 315, 195], [150, 30, 180, 60], [280, 56, 336, 216], [560, 112, 672, 552]]],
            'Amlodipine' => [90, [[110, 22, 132, 42], [58, 12, 70, 0], [118, 24, 142, 52], [235, 47, 282, 192]]],
            'Omeprazole' => [60, [[95, 19, 114, 54], [50, 10, 60, 0], [102, 21, 123, 63], [204, 41, 245, 185]]],
            'Levothyroxine' => [45, [[60, 12, 72, 27], [31, 7, 38, 0], [64, 13, 77, 32], [128, 26, 154, 109]]],
            'Lansoprazole' => [0, [[35, 7, 42, 42], [18, 4, 22, 22], [37, 8, 45, 45], [75, 15, 90, 90]]],
            'Metformin' => [340, [[180, 36, 216, 0], [95, 19, 114, 0], [193, 39, 232, 0], [385, 77, 462, 122]]],
            'Ramipril' => [210, [[120, 24, 144, 0], [64, 13, 77, 0], [129, 26, 155, 0], [257, 52, 309, 99]]],
        ];
    }

    /** @param list<array{int, int, int, int}> $rows */
    #[DataProvider('medicines')]
    public function test_the_sums_of_the_wireframes(int $stock, array $rows): void
    {
        foreach ($rows as [$boxes, $buffer, $total, $toOrder]) {
            $demand = new StockDemand(14, $boxes, $boxes, $stock, 20);
            $this->assertSame([$buffer, $total, $toOrder], [$demand->buffer, $demand->total, $demand->toOrder]);
            $this->assertSame($toOrder > 0, $demand->isLow());
        }
    }

    public function test_another_buffer_and_a_medicine_that_is_not_used_any_more(): void
    {
        $this->assertSame([40, 302], [(new StockDemand(14, 262, 262, 120, 15))->buffer, (new StockDemand(14, 262, 262, 120, 15))->total]);
        $this->assertFalse((new StockDemand(14, 0, 0, 0, 20))->isLow());
        $this->assertFalse((new StockDemand(14, 5, 5, 0, 20, isOrdered: false))->isLow());
    }

    public function test_an_opened_box_is_a_whole_one(): void
    {
        $this->assertSame([1, 1, 2, 30], [StockDemand::boxesFor(1, 28), StockDemand::boxesFor(28, 28), StockDemand::boxesFor(29, 28), StockDemand::boxesFor(30, 1)]);
    }
}
