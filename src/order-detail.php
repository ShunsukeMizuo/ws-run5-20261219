<?php
declare(strict_types=1);
require_once __DIR__ . '/../database/review-orders.php';

function loadOrderDetail(array $member, int $orderId): ?array
{
    $archive = workshopOrderArchive();
    $isWorkshopMember = ($archive['accounts'][$member['id']] ?? null) === $member['email'];
    $sample = $archive['orders'][$orderId] ?? null;
    if (!$isWorkshopMember || ($sample['member_id'] ?? null) !== (int) $member['id']) {
        $sample = null;
    }

    // DBに保存された住所・メモ・明細は、ログイン中の本人の注文からのみ取得する。
    $order = query('SELECT * FROM orders WHERE id=? AND member_id=?', [$orderId, $member['id']])->fetch();
    if (!$order) {
        // 同じ番号の注文が別の会員に属する場合、見本にも切り替えない。
        if ($sample === null || query('SELECT 1 FROM orders WHERE id=?', [$orderId])->fetchColumn()) {
            return null;
        }
        return $sample;
    }

    $order['customer'] = $member['name'];
    $order['items'] = query('SELECT * FROM order_items WHERE order_id=? ORDER BY product_id', [$orderId])->fetchAll();
    // 以前の初期データでは空欄だった見本のメモも、DBを作り直さずに使える。
    if ($sample !== null && $order['note'] === '') {
        $order['note'] = $sample['note'];
    }
    return $order;
}
