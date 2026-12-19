<?php
declare(strict_types=1);

require_once __DIR__ . '/part2/WorkshopOrderTestCase.php';

final class GiftFeeTest extends WorkshopOrderTestCase
{
    public function testGiftFeeDoesNotQualifyOrderForFreeShipping(): void
    {
        // 乾麺2点とオリーブオイル1点。包装料を足すと5,000円を超える。
        $cart = [1 => 2, 4 => 1];
        $amounts = cartAmounts(cartRows($cart), true);
        self::assertSame(4752, $amounts['subtotal']);
        self::assertSame(5962, orderTotal($amounts));

        $order = $this->placeOrder($cart, true);
        self::assertSame(330, (int) $order['gift_fee']);
        self::assertSame(880, (int) $order['shipping']);
        self::assertSame(5962, orderConfirmation(1, $order)['total']);
        $receipt = $this->receipts . '/order-' . $order['id'] . '-' . $order['checkout_key'] . '.txt';
        self::assertStringContainsString('お支払い合計 5962 円', file_get_contents($receipt));
    }

    public function testFreeShippingStillChargesForWrapping(): void
    {
        $order = $this->placeOrder([1 => 5], true);
        self::assertSame(0, (int) $order['shipping']);
        self::assertSame(330, (int) $order['gift_fee']);
        self::assertSame(5730, orderConfirmation(1, $order)['total']);
    }
}
