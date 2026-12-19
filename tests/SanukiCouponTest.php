<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/part2/WorkshopOrderTestCase.php';

final class SanukiCouponTest extends WorkshopOrderTestCase
{
    public static function payments(): array
    {
        return [
            '乾麺とオイル' => [[1 => 2, 4 => 1], false, 475, 5157],
            '地酒と手袋' => [[7 => 1, 9 => 1], false, 440, 6160],
            '送料が発生' => [[9 => 1, 1 => 1], false, 548, 5812],
            '包装あり' => [[1 => 1], true, 108, 2182],
            '地酒のみ' => [[7 => 1], false, 0, 3080],
            '半生麺と醤油の端数を合算' => [[2 => 1, 5 => 1], false, 216, 2824],
        ];
    }

    #[DataProvider('payments')]
    public function testCouponPayment(array $cart, bool $wrap, int $discount, int $total): void
    {
        $rows = cartRows($cart);
        $key = bin2hex(random_bytes(16));
        self::assertSame($total, orderPricing($rows, $wrap, 'SANUKI10')['total']);
        $id = createOrder(1, $cart, $key, cartSignature($rows), '見本', '', '', $wrap, ' SANUKI10 ');
        $order = query('SELECT * FROM orders WHERE id=?', [$id])->fetch();
        self::assertSame('SANUKI10', $order['coupon_code']);
        self::assertSame($discount, (int) $order['discount']);
        self::assertSame($total, orderConfirmation(1, $order)['total']);
        self::assertSame(dummyPayment($key, $total), $order['payment_reference']);
        self::assertStringContainsString("お支払い合計 $total 円", file_get_contents("$this->receipts/order-$id-$key.txt"));
    }

    public function testShippingAfterDiscount(): void
    {
        foreach ([5554 => [4999, 880], 5555 => [5000, 0]] as $unit => [$net, $shipping]) {
            $rows = [['unit' => $unit, 'quantity' => 1, 'tax_class' => '雑貨']];
            $price = orderPricing($rows, true, 'SANUKI10');
            self::assertSame($net, $price['net']);
            self::assertSame($shipping, $price['shipping']);
        }
    }

    public function testNoCouponAndLegacyOrder(): void
    {
        $order = $this->placeOrder([1 => 1]);
        self::assertNull($order['coupon_code']);
        self::assertSame(0, (int) $order['discount']);
        unset($order['coupon_code'], $order['discount']);
        self::assertSame(1960, orderConfirmation(1, $order)['total']);
    }

    public static function rejectedOrders(): array
    {
        return [
            '無効なコード' => ['sanuki10', null],
            '在庫不足' => ['SANUKI10', 'UPDATE products SET stock=0 WHERE id=9'],
            '価格変更' => ['SANUKI10', 'UPDATE products SET base_price=4100 WHERE id=9'],
            '同じ税込単価で対象外に変更' => ['SANUKI10', "UPDATE products SET tax_class='お酒' WHERE id=9"],
        ];
    }

    #[DataProvider('rejectedOrders')]
    public function testRejectedOrder(string $code, ?string $change): void
    {
        $cart = [1 => 1, 9 => 1];
        $quote = cartSignature(cartRows($cart));
        if ($change !== null) {
            query($change);
        }
        $before = cartRows($cart);
        try {
            createOrder(1, $cart, bin2hex(random_bytes(16)), $quote, '見本', '', '', false, $code);
            self::fail('注文が確定しました。');
        } catch (DomainException) {
            self::assertSame($before, cartRows($cart));
            self::assertSame(0, (int) query('SELECT COUNT(*) FROM orders')->fetchColumn());
            self::assertEmpty(glob($this->receipts . '/*'));
        }
    }
}
