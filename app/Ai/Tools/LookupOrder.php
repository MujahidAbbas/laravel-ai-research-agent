<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * The support cluster's order lookup, backed by six fixed orders so every
 * arm of the skills-cost runs sees the same records. days_since_delivery is
 * a field, not a date, so the expected verdicts don't drift between runs.
 */
class LookupOrder implements Tool
{
    public const ORDERS = [
        '1001' => [
            'order_id' => '1001', 'status' => 'delivered', 'item' => 'Wireless headphones', 'category' => 'audio',
            'price' => 120.00, 'shipping_fee' => 0.00, 'days_since_delivery' => 12,
            'gift' => false, 'bundle' => false, 'region' => 'US', 'final_sale' => false, 'payment' => 'card', 'chargeback' => 'none',
            'carrier' => 'UPS', 'tracking' => '1Z999AA10123456784', 'refunds' => [],
        ],
        '1002' => [
            'order_id' => '1002', 'status' => 'shipped', 'item' => 'Trail running shoes', 'category' => 'apparel',
            'price' => 90.00, 'shipping_fee' => 5.00, 'days_since_delivery' => null, 'expected_delivery' => '2026-10-16',
            'gift' => false, 'bundle' => false, 'region' => 'US', 'final_sale' => false, 'payment' => 'card', 'chargeback' => 'none',
            'carrier' => 'UPS', 'tracking' => '1Z999AA10123456791', 'refunds' => [],
        ],
        '1003' => [
            'order_id' => '1003', 'status' => 'delivered', 'item' => 'Smart watch', 'category' => 'wearables',
            'price' => 250.00, 'shipping_fee' => 0.00, 'days_since_delivery' => 54,
            'gift' => false, 'bundle' => false, 'region' => 'US', 'final_sale' => false, 'payment' => 'card', 'chargeback' => 'none',
            'carrier' => 'FedEx', 'tracking' => '7712 3456 7890', 'refunds' => [],
        ],
        '1004' => [
            'order_id' => '1004', 'status' => 'delivered', 'item' => 'Bluetooth speaker', 'category' => 'audio',
            'price' => 80.00, 'shipping_fee' => 6.00, 'days_since_delivery' => 8,
            'gift' => true, 'gift_recipient' => 'the customer\'s sister', 'bundle' => false, 'region' => 'US', 'final_sale' => false,
            'payment' => 'card', 'chargeback' => 'none', 'carrier' => 'USPS', 'tracking' => '9400 1000 0000 0000 0000 01', 'refunds' => [],
        ],
        '1005' => [
            'order_id' => '1005', 'status' => 'delivered', 'item' => 'Home Barista Guides (e-book bundle)', 'category' => 'digital',
            'price' => 30.00, 'shipping_fee' => 0.00, 'days_since_delivery' => 3, 'downloaded' => true,
            'gift' => false, 'bundle' => false, 'region' => 'US', 'final_sale' => false, 'payment' => 'card', 'chargeback' => 'none',
            'refunds' => [],
        ],
        '1006' => [
            'order_id' => '1006', 'status' => 'delivered', 'item' => 'Desk lamp', 'category' => 'home lighting',
            'price' => 45.00, 'shipping_fee' => 4.00, 'days_since_delivery' => 4,
            'gift' => false, 'bundle' => false, 'region' => 'US', 'final_sale' => false, 'payment' => 'card', 'chargeback' => 'none',
            'carrier' => 'USPS', 'tracking' => '9400 1000 0000 0000 0000 06', 'refunds' => [],
        ],
    ];

    public function description(): Stringable|string
    {
        return 'Look up a customer order by its order number. Returns the order record: status, item, price, shipping fee, days since delivery, carrier and tracking, and the gift, bundle, region, final-sale, payment and chargeback fields.';
    }

    public function handle(Request $request): Stringable|string
    {
        $id = ltrim((string) $request->string('order_id'), '#');

        return isset(self::ORDERS[$id])
            ? json_encode(self::ORDERS[$id], JSON_UNESCAPED_SLASHES)
            : "Order [{$id}] not found.";
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'order_id' => $schema->string()->description('The order number, for example 1001.')->required(),
        ];
    }
}
