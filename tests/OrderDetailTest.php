<?php
declare(strict_types=1);

require_once __DIR__ . '/part2/WorkshopOrderTestCase.php';
require_once __DIR__ . '/../src/order-detail.php';
require_once __DIR__ . '/../src/html.php';

final class OrderDetailTest extends WorkshopOrderTestCase
{
    private const MEMBER_A = ['id' => 1, 'email' => 'member-a@example.test', 'name' => '会員A'];
    private const MEMBER_B = ['id' => 2, 'email' => 'member-b@example.test', 'name' => '会員B'];

    public function testOnlyOwnerCanOpenArchivedSample(): void
    {
        self::assertNull(loadOrderDetail(self::MEMBER_A, 2));
        self::assertNull(loadOrderDetail(self::MEMBER_B, 99999));
        $order = loadOrderDetail(self::MEMBER_B, 2);
        self::assertNotNull($order);
        self::assertNull(orderConfirmation(1, $order));
        $this->assertNoteDisplayedAsText($order, '<b>不在時は宅配ボックスへ</b>');
    }

    public function testSampleStoredInDatabaseAndLegacyBlankNote(): void
    {
        $note = '<b>不在時は宅配ボックスへ</b>';
        query(
            'INSERT INTO orders (id, member_id, checkout_key, payment_reference, ordered_at, address, note, subtotal, shipping)
             VALUES (2, 2, ?, ?, NOW(), ?, ?, 1296, 880)',
            [bin2hex(random_bytes(16)), 'DEMO-sample', '見本', $note],
        );
        foreach ([$note, ''] as $storedNote) {
            query('UPDATE orders SET note=? WHERE id=2', [$storedNote]);
            self::assertNull(loadOrderDetail(self::MEMBER_A, 2));
            $order = loadOrderDetail(self::MEMBER_B, 2);
            self::assertNotNull($order);
            $this->assertNoteDisplayedAsText($order, $note);
        }
    }

    public function testOnlyOwnerCanOpenNewOrderAndTagsRemainLiteral(): void
    {
        $note = '<b>玄関</b> & <em>受付</em> &lt;b&gt; </b>';
        $cart = [1 => 1];
        $id = createOrder(2, $cart, bin2hex(random_bytes(16)), cartSignature(cartRows($cart)), '見本', '', $note);
        self::assertNull(loadOrderDetail(self::MEMBER_A, $id));
        $order = loadOrderDetail(self::MEMBER_B, $id);
        self::assertNotNull($order);
        self::assertCount(1, $order['items']);
        self::assertNull(orderConfirmation(1, $order));
        self::assertNull(orderConfirmation(0, $order));
        $this->assertNoteDisplayedAsText($order, $note);
    }

    public function testExistingOrderTakesPrecedenceOverSameNumberedSample(): void
    {
        $order = $this->placeOrder([1 => 1]);
        query('UPDATE orders SET id=2 WHERE id=?', [$order['id']]);
        self::assertNull(loadOrderDetail(self::MEMBER_B, 2));
    }

    private function assertNoteDisplayedAsText(array $order, string $expected): void
    {
        $confirmation = orderConfirmation(2, $order);
        self::assertNotNull($confirmation);
        self::assertSame($expected, $confirmation['delivery_note']);
        ob_start();
        try {
            require __DIR__ . '/../templates/order-confirmation.php';
            $html = (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
        self::assertSame(1, preg_match('~<p class="delivery-note">配送メモ　(.*?)</p>~s', $html, $matches));
        self::assertStringNotContainsString('<', $matches[1]);
        self::assertSame($expected, htmlspecialchars_decode($matches[1], ENT_QUOTES));
    }
}
