<?php
declare(strict_types=1);
require __DIR__ . '/../../src/web.php';
requireMember(true);

$months = query(
    "SELECT DATE_FORMAT(ordered_at, '%Y-%m') AS order_month,
            COUNT(*) AS order_count,
            SUM(subtotal) AS subtotal,
            SUM(discount) AS discount,
            SUM(shipping) AS shipping,
            SUM(cold_fee) AS cold_fee,
            SUM(gift_fee) AS gift_fee,
            SUM(subtotal - discount + shipping + cold_fee + gift_fee) AS total
       FROM orders
      GROUP BY order_month
      ORDER BY order_month DESC",
)->fetchAll();

pageStart('月別売上集計');
?>
<p class="kicker">店舗管理</p>
<h1>月別売上集計</h1>
<nav class="actions">
    <a href="/admin/index.php">商品管理に戻る</a>
</nav>
<?php if (!$months): ?>
<p>まだ注文はありません。</p>
<?php else: ?>
<p>注文日をもとに集計しています。金額はすべて税込です。</p>
<div class="tablewrap">
    <table>
        <thead>
            <tr>
                <th scope="col">注文月</th>
                <th scope="col">注文件数</th>
                <th scope="col">商品合計</th>
                <th scope="col">値引き合計</th>
                <th scope="col">通常送料合計</th>
                <th scope="col">クール便料金合計</th>
                <th scope="col">包装料合計</th>
                <th scope="col">お支払い合計</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($months as $month): ?>
            <tr>
                <th scope="row"><?= h($month['order_month']) ?></th>
                <td><?= number_format((int) $month['order_count']) ?>件</td>
                <td><?= yen((int) $month['subtotal']) ?></td>
                <td><?= yen((int) $month['discount']) ?></td>
                <td><?= yen((int) $month['shipping']) ?></td>
                <td><?= yen((int) $month['cold_fee']) ?></td>
                <td><?= yen((int) $month['gift_fee']) ?></td>
                <td><?= yen((int) $month['total']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php pageEnd(); ?>
