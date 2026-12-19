<?php
declare(strict_types=1);
require_once __DIR__ . '/pricing.php';

function orderConfirmation(int $viewerId, array $order): ?array
{
    if ($viewerId < 1) {
        return null;
    }

    return [
        'order' => $order,
        'total' => orderTotal($order),
        'delivery_note' => $order['note'],
    ];
}
