<?php
declare(strict_types=1);

function unitPrice(int $base, string $taxClass): int
{
    return intdiv($base * ($taxClass === '食品' ? 108 : 110), 100);
}

function shippingFee(int $subtotal): int
{
    return $subtotal >= 5000 ? 0 : 880;
}

const GIFT_FEE = 330; // 税込（10%）

function orderTotal(array $order): int
{
    return $order['subtotal'] + $order['shipping'] + ($order['gift_fee'] ?? 0);
}

function cartAmounts(array $rows, bool $giftWrap): array
{
    $subtotal = 0;
    foreach ($rows as $row) {
        $subtotal += $row['unit'] * $row['quantity'];
    }
    return [
        'subtotal' => $subtotal,
        'shipping' => shippingFee($subtotal),
        'gift_fee' => $giftWrap ? GIFT_FEE : 0,
    ];
}
