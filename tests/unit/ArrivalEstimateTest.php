<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Arrival-promise helpers: Sunday-skipping day math and label formatting.
 *
 * @internal
 */
final class ArrivalEstimateTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper('catalog');
    }

    public function testCountsDeliveryDaysAndSkipsSundays(): void
    {
        // Wednesday: +2 delivery days lands Friday, +4 skips the weekend
        // to Monday (Nov 29 is a Sunday).
        [$earliest, $latest] = estimatedArrivalRange(new DateTimeImmutable('2026-11-25'));

        $this->assertSame('2026-11-27', $earliest->format('Y-m-d'));
        $this->assertSame('2026-11-30', $latest->format('Y-m-d'));
    }

    public function testOrderPlacedOnSundayDoesNotCountIt(): void
    {
        // Sunday order: counting starts the next day.
        [$earliest, $latest] = estimatedArrivalRange(new DateTimeImmutable('2026-11-29'));

        $this->assertSame('2026-12-01', $earliest->format('Y-m-d'));
        $this->assertSame('2026-12-03', $latest->format('Y-m-d'));
    }

    public function testLateUtcEveningResolvesToNextDayInManila(): void
    {
        // 20:00 UTC is already 04:00 the next day in Asia/Manila, so the
        // window must start from the Manila calendar date, not the server's.
        // +2 from Thursday Nov 26: Fri 27 (1), Sat 28 (2). A UTC-based
        // calculation would wrongly land on Friday the 27th.
        [$earliest] = estimatedArrivalRange(new DateTimeImmutable('2026-11-25 20:00:00'));

        $this->assertSame('2026-11-28', $earliest->format('Y-m-d'));
    }

    public function testLabelWithinSameMonth(): void
    {
        $label = estimatedArrivalLabel(
            new DateTimeImmutable('2026-11-27'),
            new DateTimeImmutable('2026-11-30'),
        );

        $this->assertSame('Nov 27–30', $label);
    }

    public function testLabelCrossMonth(): void
    {
        $label = estimatedArrivalLabel(
            new DateTimeImmutable('2026-11-30'),
            new DateTimeImmutable('2026-12-01'),
        );

        $this->assertSame('Nov 30 – Dec 1', $label);
    }

    public function testLabelCrossYearSpellsOutYears(): void
    {
        $label = estimatedArrivalLabel(
            new DateTimeImmutable('2026-12-30'),
            new DateTimeImmutable('2027-01-02'),
        );

        $this->assertSame('Dec 30, 2026 – Jan 2, 2027', $label);
    }

    public function testLabelFromRowIsBlankWithoutSnapshot(): void
    {
        // Legacy orders predate the promise columns entirely.
        $this->assertSame('', arrivalRangeFromRow([]));
        $this->assertSame('', arrivalRangeFromRow([
            'estimated_arrival_from' => '2026-11-27',
            'estimated_arrival_to'   => null,
        ]));
    }

    public function testLabelFromRowFormatsSnapshot(): void
    {
        $label = arrivalRangeFromRow([
            'estimated_arrival_from' => '2026-11-27',
            'estimated_arrival_to'   => '2026-11-30',
        ]);

        $this->assertSame('Nov 27–30', $label);
    }
}
