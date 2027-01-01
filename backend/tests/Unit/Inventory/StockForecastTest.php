<?php

namespace Tests\Unit\Inventory;

use App\Domains\Inventory\Enums\StockState;
use App\Domains\Inventory\Support\StockForecast;
use Tests\TestCase;

class StockForecastTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-01 12:00:00');
    }

    /** INV-30 to INV-33: the example of the brief, 100 in stock and 10 a day. */
    public function test_the_example_of_the_brief(): void
    {
        $forecast = StockForecast::of(stock: 100, used: 300, historyDays: 30, waiting: 0, minimum: 20);

        $this->assertSame(10.0, $forecast->averageDailyUse);
        $this->assertSame(10, $forecast->daysLeft);
        $this->assertSame('2027-01-11', $forecast->runsOutOn);
        $this->assertSame(300, $forecast->projectedDemand);
        $this->assertSame(220, $forecast->suggestedQuantity);
        $this->assertNull($forecast->missingReason);
    }

    public function test_the_average_is_not_rounded_before_the_end(): void
    {
        $this->assertSame(42, StockForecast::of(10, 7, 30, 0, null)->daysLeft);
        // 7 in 30 days is 7 in the next 30 days, not 30 times a rounded 0.2.
        $this->assertSame(7, StockForecast::of(10, 7, 30, 0, null)->projectedDemand);
    }

    /** INV-34 */
    public function test_no_forecast_without_history_or_usage(): void
    {
        $short = StockForecast::of(100, 50, 13, 0, 20);
        $this->assertSame(['not_enough_history', null, null, null], [$short->missingReason, $short->averageDailyUse, $short->daysLeft, $short->suggestedQuantity]);
        $this->assertNull(StockForecast::of(100, 50, 14, 0, 20)->missingReason);

        $unused = StockForecast::of(100, 0, 30, 0, 20);
        $this->assertSame(['no_usage', 0.0, null, null], [$unused->missingReason, $unused->averageDailyUse, $unused->daysLeft, $unused->runsOutOn]);
    }

    public function test_waiting_orders_and_edges(): void
    {
        $this->assertSame(500, StockForecast::of(100, 300, 30, 500, null)->projectedDemand);
        $this->assertSame(0, StockForecast::of(1000, 300, 30, 0, 20)->suggestedQuantity);
        $this->assertNull(StockForecast::of(100, 300, 30, 0, 20, isOrdered: false)->suggestedQuantity);
        $this->assertSame('2027-01-01', StockForecast::of(0, 300, 30, 0, 20)->runsOutOn);
        $this->assertNull(StockForecast::of(1_000_000, 1, 30, 0, null)->runsOutOn);
    }

    /** INV-25 */
    public function test_the_first_state_that_fits_wins(): void
    {
        $this->assertSame(StockState::OutOfStock, StockState::of(0, 20, 50, 0));
        $this->assertSame(StockState::BelowMinimum, StockState::of(19, 20, 50, 1));
        $this->assertSame(StockState::Reorder, StockState::of(20, 20, 50, 1));
        $this->assertSame(StockState::Reorder, StockState::of(50, 20, 50, 30));
        $this->assertSame(StockState::RunsOutSoon, StockState::of(51, 20, 50, 7));
        $this->assertSame(StockState::InStock, StockState::of(51, 20, 50, 8));
        $this->assertSame(StockState::LevelsNotSet, StockState::of(51, 20, null, null));
    }
}
