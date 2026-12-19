<?php
declare(strict_types=1);

require_once __DIR__ . '/part2/WorkshopOrderTestCase.php';

final class QuantityAndStockTest extends WorkshopOrderTestCase
{
    public function testTenUnitsAreAllowedInEachOrder(): void
    {
        foreach ([40, 30] as $remaining) {
            $order = $this->placeOrder([1 => 10]);
            self::assertSame(10800, orderConfirmation(1, $order)['total']);
            self::assertSame($remaining, (int) query('SELECT stock FROM products WHERE id=1')->fetchColumn());
        }
    }

    public function testElevenUnitsAreRejectedEvenWhenInStock(): void
    {
        $this->assertOrderRejectedWithoutChanges([1 => 11]);
    }

    public function testDifferentProductsMayExceedTenUnitsInTotal(): void
    {
        $order = $this->placeOrder([1 => 10, 2 => 1]);
        self::assertSame(12096, orderConfirmation(1, $order)['total']);
        self::assertSame(40, (int) query('SELECT stock FROM products WHERE id=1')->fetchColumn());
        self::assertSame(29, (int) query('SELECT stock FROM products WHERE id=2')->fetchColumn());
    }

    public function testOrderingExactlyTheRemainingStockIsAllowed(): void
    {
        query('UPDATE products SET stock=2 WHERE id=1');
        $order = $this->placeOrder([1 => 2]);
        self::assertSame(3040, orderConfirmation(1, $order)['total']);
        self::assertSame(0, (int) query('SELECT stock FROM products WHERE id=1')->fetchColumn());
    }

    public function testOneShortageRejectsTheWholeOrder(): void
    {
        query('UPDATE products SET stock=2 WHERE id=2');
        $this->assertOrderRejectedWithoutChanges([1 => 1, 2 => 3]);
    }

    private function assertOrderRejectedWithoutChanges(array $cart): void
    {
        $before = cartRows($cart);
        $total = orderTotal(cartAmounts($before, false));
        try {
            $this->placeOrder($cart);
            self::fail('数量制限または在庫を超えた注文が成立しました。');
        } catch (DomainException) {
            $after = cartRows($cart);
            self::assertSame(array_column($before, 'stock', 'id'), array_column($after, 'stock', 'id'));
            self::assertSame($total, orderTotal(cartAmounts($after, false)));
            self::assertSame(0, (int) query('SELECT COUNT(*) FROM orders')->fetchColumn());
            self::assertSame(0, (int) query('SELECT COUNT(*) FROM order_items')->fetchColumn());
        }
    }
}
