<?php
declare(strict_types=1);

function orderConfirmation(int $viewerId, array $order): ?array
{
    if ($viewerId < 1 || $viewerId !== (int) ($order['member_id'] ?? 0)) {
        return null;
    }

    return [
        'order' => $order,
        'total' => $order['subtotal'] - ($order['discount'] ?? 0) + $order['shipping']
            + ($order['cold_fee'] ?? 0) + ($order['gift_fee'] ?? 0),
        'delivery_note' => $order['note'],
    ];
}
