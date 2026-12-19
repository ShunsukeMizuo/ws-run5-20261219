<?php
declare(strict_types=1);

require_once __DIR__ . '/part2/WorkshopOrderTestCase.php';

final class ChilledOrderTest extends WorkshopOrderTestCase
{
    public function testTwoChilledProductsWithWrappingAndCouponKeepOriginalCharges(): void
    {
        query('UPDATE products SET chilled=1 WHERE id=1');
        $cart = [1 => 1, 3 => 2];
        $rows = cartRows($cart);
        $price = orderPricing($rows, true, 'SANUKI10');
        // 商品4,320円 − 値引き432円 ＋ 通常送料880円 ＋ クール便330円 ＋ 包装330円
        self::assertSame(5428, $price['total']);
        $key = bin2hex(random_bytes(16));
        $id = createOrder(1, $cart, $key, cartSignature($rows), '見本', '', '', true, 'SANUKI10');

        query('UPDATE products SET chilled=0, base_price=100 WHERE id IN (1, 3)');
        $order = query('SELECT * FROM orders WHERE id=?', [$id])->fetch();
        self::assertSame(330, (int) $order['cold_fee']);
        self::assertSame(432, (int) $order['discount']);
        self::assertSame(330, (int) $order['gift_fee']);
        self::assertSame(880, (int) $order['shipping']);
        self::assertSame(5428, orderConfirmation(1, $order)['total']);
        self::assertSame(dummyPayment($key, 5428), $order['payment_reference']);
        self::assertStringContainsString('お支払い合計 5428 円', file_get_contents("$this->receipts/order-$id-$key.txt"));
    }

    public function testColdFeeDoesNotQualifyForFreeShipping(): void
    {
        $order = $this->placeOrder([3 => 3]);
        self::assertSame(4860, (int) $order['subtotal']);
        self::assertSame(880, (int) $order['shipping']);
        self::assertSame(6070, orderConfirmation(1, $order)['total']);
    }

    public function testChangedChilledFlagRequiresNewQuote(): void
    {
        $cart = [1 => 1];
        $quote = cartSignature(cartRows($cart));
        query('UPDATE products SET chilled=1 WHERE id=1');
        try {
            createOrder(1, $cart, bin2hex(random_bytes(16)), $quote, '見本', '', '');
            self::fail('クール便料金の変更を確認せず注文が確定しました。');
        } catch (DomainException) {
            self::assertSame(0, (int) query('SELECT COUNT(*) FROM orders')->fetchColumn());
            self::assertSame(50, (int) query('SELECT stock FROM products WHERE id=1')->fetchColumn());
        }
    }
}
