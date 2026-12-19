<?php
declare(strict_types=1);

function unitPrice(int $base, string $taxClass): int
{
    return intdiv($base * ($taxClass === '食品' ? 108 : 110), 100);
}

function giftFee(bool $giftWrap): int
{
    return $giftWrap ? 330 : 0;
}

function shippingFee(int $subtotal): int
{
    return $subtotal >= 5000 ? 0 : 880;
}

const YEAR_END_COUPON = 'SANUKI10';

function orderPricing(array $rows, bool $giftWrap, string $couponCode = ''): array
{
    if ($couponCode !== '' && $couponCode !== YEAR_END_COUPON) {
        throw new DomainException('クーポンコードを確認してください。');
    }
    $subtotal = $eligible = 0;
    foreach ($rows as $row) {
        $amount = $row['unit'] * $row['quantity'];
        $subtotal += $amount;
        if ($row['tax_class'] !== 'お酒') {
            $eligible += $amount;
        }
    }
    $discount = $couponCode === YEAR_END_COUPON ? intdiv($eligible, 10) : 0;
    $net = $subtotal - $discount;
    $shipping = shippingFee($net);
    $giftFee = giftFee($giftWrap);
    return [
        'subtotal' => $subtotal,
        'discount' => $discount,
        'net' => $net,
        'shipping' => $shipping,
        'gift_fee' => $giftFee,
        'total' => $net + $shipping + $giftFee,
    ];
}
