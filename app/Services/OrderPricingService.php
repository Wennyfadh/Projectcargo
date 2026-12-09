<?php

namespace App\Services;

use App\Models\Location;

class OrderPricingService
{
    public const ORIGIN_LAT = -6.1018;
    public const ORIGIN_LON = 106.8837;

    public const DEFAULT_UNIT_PRICE_IDR = 225000;

    /**
     * Product catalog with realistic wholesale/export carton prices (IDR).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function productCatalog(): array
    {
        return [
            [
                'sku' => 'KPK-100-POUCH',
                'name' => 'Kopiko Real Coffee Candy 100g Pouch',
                'unit_price_idr' => 185000,
                'weight_per_carton_kg' => 5.0,
            ],
            [
                'sku' => 'BNG-20-BOX',
                'name' => 'Beng-Beng 4-in-1 Chocolate Wafer 20g',
                'unit_price_idr' => 210000,
                'weight_per_carton_kg' => 4.5,
            ],
            [
                'sku' => 'AST-330-TIN',
                'name' => 'Astor Chocolate Wafer Stick 330g Tin',
                'unit_price_idr' => 295000,
                'weight_per_carton_kg' => 6.0,
            ],
            [
                'sku' => 'TRB-CAP-20S',
                'name' => 'Torabika Cappuccino Instant Coffee',
                'unit_price_idr' => 240000,
                'weight_per_carton_kg' => 5.0,
            ],
            [
                'sku' => 'DNS-454-TIN',
                'name' => 'Danisa Traditional Butter Cookies 454g Tin',
                'unit_price_idr' => 465000,
                'weight_per_carton_kg' => 7.0,
            ],
        ];
    }

    public static function unitPriceForSku(string $sku): float
    {
        $normalized = strtoupper(trim($sku));
        foreach (self::productCatalog() as $item) {
            if ($item['sku'] === $normalized) {
                return (float) $item['unit_price_idr'];
            }
        }

        return (float) self::DEFAULT_UNIT_PRICE_IDR;
    }

    public static function calculateDistanceKm(?Location $destination): float
    {
        if (! $destination || $destination->latitude === null || $destination->longitude === null) {
            return 1200.0;
        }

        $lat1 = deg2rad(self::ORIGIN_LAT);
        $lon1 = deg2rad(self::ORIGIN_LON);
        $lat2 = deg2rad((float) $destination->latitude);
        $lon2 = deg2rad((float) $destination->longitude);

        $dLat = $lat2 - $lat1;
        $dLon = $lon2 - $lon1;

        $a = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLon / 2) ** 2;
        $c = 2 * asin(min(1.0, sqrt($a)));
        $km = 6371.0 * $c;

        return round(max(150.0, $km), 2);
    }

    /**
     * Calculate realistic item subtotal, shipping cost, and grand total in IDR.
     *
     * @return array<string, float>
     */
    public function calculate(
        string $sku,
        int $quantity,
        float $grossWeightKg,
        string $transportMode,
        ?Location $destination
    ): array {
        $unitPrice = self::unitPriceForSku($sku);
        $itemsSubtotal = round($unitPrice * max(1, $quantity), 2);
        $distanceKm = self::calculateDistanceKm($destination);
        $weight = max(10.0, $grossWeightKg);

        if ($transportMode === 'ROAD') {
            $baseHandling = 850000.0;
            $ratePerKg = 2800.0 + ($distanceKm * 1.20);
        } else {
            // SEA freight
            $baseHandling = 1750000.0;
            $ratePerKg = 3500.0 + ($distanceKm * 0.85);
        }

        $shippingCost = round($baseHandling + ($weight * $ratePerKg), -3);
        $totalAmount = round($itemsSubtotal + $shippingCost, 2);

        return [
            'unit_price_idr' => $unitPrice,
            'items_subtotal_idr' => $itemsSubtotal,
            'shipping_base_idr' => $baseHandling,
            'shipping_variable_idr' => max(0.0, $shippingCost - $baseHandling),
            'shipping_cost_idr' => $shippingCost,
            'shipping_distance_km' => $distanceKm,
            'total_amount_idr' => $totalAmount,
        ];
    }

    public function generatePaymentCode(string $paymentMethod, ?string $channel, int $orderSeq): string
    {
        if ($paymentMethod === 'VIRTUAL_ACCOUNT') {
            $prefix = match (strtoupper((string) $channel)) {
                'MANDIRI' => '88912',
                'BNI' => '82412',
                'BRI' => '26212',
                default => '39012', // BCA
            };

            return sprintf('%s0000%06d', $prefix, $orderSeq);
        }

        return sprintf('QRIS-MYR-%s-%05d', now()->format('Ymd'), $orderSeq);
    }
}
