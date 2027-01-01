<?php

namespace App\Domains\Inventory\Support;

/**
 * What repeat patients need in some days, in whole boxes. The only place with these sums, so that
 * the lists, the details and the alert always agree.
 */
readonly class StockDemand
{
    public int $buffer;

    public int $total;

    public int $toOrder;

    /**
     * @param  int  $days  Looked ahead.
     * @param  int  $patients  Who are due.
     * @param  int  $boxes  What they need.
     * @param  int  $stock  Whole boxes that can be dispensed.
     * @param  bool  $isOrdered  False for a medicine that the pharmacy does not use any more.
     */
    public function __construct(
        public int $days,
        public int $patients,
        public int $boxes,
        public int $stock,
        int $bufferPercent,
        bool $isOrdered = true,
    ) {
        // Rounded up: 20% of 262 is 53.
        $this->buffer = intdiv($boxes * $bufferPercent + 99, 100);
        $this->total = $boxes + $this->buffer;
        $this->toOrder = $isOrdered ? max(0, $this->total - $stock) : 0;
    }

    /** Equal is enough. */
    public function isLow(): bool
    {
        return $this->toOrder > 0;
    }

    /** A box that is opened for a patient is a whole one. */
    public static function boxesFor(int $quantity, int $boxSize): int
    {
        return intdiv($quantity + $boxSize - 1, $boxSize);
    }
}
