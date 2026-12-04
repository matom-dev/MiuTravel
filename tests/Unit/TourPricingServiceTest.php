<?php

namespace Tests\Unit;

use App\Models\Tour;
use App\Models\TourSchedule;
use App\Services\TourPricingService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TourPricingServiceTest extends TestCase
{
    #[DataProvider('departurePrices')]
    public function test_only_the_entered_departure_code_discounts_prices(
        int $sale, ?int $adult, ?int $child, ?string $code, array $expected
    ): void {
        $tour = new Tour(['t_price_adults' => 4500000, 't_price_children' => 2000000, 't_sale' => 50]);
        $schedule = (new TourSchedule)->forceFill(['adult_price' => $adult, 'child_price' => $child,
            'discount_code' => 'HOLIDAY27', 'discount_percent' => $sale]);

        $this->assertSame($expected, array_values((new TourPricingService)->prices($tour, $schedule, $code)));
    }

    public static function departurePrices(): array
    {
        return [
            'no code means no automatic reduction' => [20, 4500000, 2000000, null, [4500000, 2000000, 1000000, 500000]],
            'correct code applies five percent once' => [5, 4500000, 2000000, 'HOLIDAY27', [4275000, 1900000, 950000, 475000]],
            'holiday rate is independent' => [15, 4500000, 2000000, 'HOLIDAY27', [3825000, 1700000, 850000, 425000]],
            'different departure base prices' => [5, 6000000, 1000000, 'HOLIDAY27', [5700000, 950000, 475000, 237500]],
            'fallback to base tour prices' => [5, null, null, 'HOLIDAY27', [4275000, 1900000, 950000, 475000]],
            'free children with adult fallback' => [5, null, 0, 'HOLIDAY27', [4275000, 0, 0, 0]],
            'free adults with child fallback' => [5, 0, null, 'HOLIDAY27', [0, 1900000, 950000, 475000]],
            'full promotion' => [100, 4500000, 2000000, 'HOLIDAY27', [0, 0, 0, 0]],
            'round each unit price down' => [5, 999, 101, 'HOLIDAY27', [949, 95, 47, 23]],
            'code ignores case and outer spaces' => [5, 4500000, 2000000, ' holiday27 ', [4275000, 1900000, 950000, 475000]],
        ];
    }
}
