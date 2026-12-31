<?php

namespace Tests\Unit\Orders;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\OrderTab;
use App\Domains\Orders\Support\SupplyDates;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class SupplyDatesTest extends TestCase
{
    /** The table of the wireframes: the first and the last day both count. */
    #[TestWith(['2026-12-23', 30, '2027-01-21'])]
    #[TestWith(['2026-12-23', 28, '2027-01-19'])]
    #[TestWith(['2026-12-22', 30, '2027-01-20'])]
    #[TestWith(['2026-12-23', 1, '2026-12-23'])]
    #[TestWith(['2027-03-20', 30, '2027-04-18'])]
    public function test_the_start_date_is_day_one(string $start, int $days, string $end): void
    {
        $this->assertSame($end, SupplyDates::endsOn($start, $days));
    }

    /** OR-01: otherwise the tab counts do not add up to All. */
    public function test_every_status_is_in_exactly_one_tab(): void
    {
        $inTabs = array_merge(...array_map(fn (OrderTab $tab) => $tab->statuses(), OrderTab::cases()));

        $this->assertEqualsCanonicalizing(
            array_column(OrderStatus::cases(), 'value'),
            array_column($inTabs, 'value'),
        );
    }
}
