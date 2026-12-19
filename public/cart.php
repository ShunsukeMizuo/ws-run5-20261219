<?php
declare(strict_types=1);
require __DIR__ . '/../src/web.php';
require __DIR__ . '/../src/orders.php';
$_SESSION['cart'] ??= [];
$error = '';
if (isPost()) {
    $action = input($_POST, 'action');
    if ($action === 'apply_coupon') {
        if (!$_SESSION['cart'] || input($_POST, 'coupon_code') !== YEAR_END_COUPON) {
            $error = 'クーポンコードを確認してください。';
        } else {
            $_SESSION['coupon_code'] = YEAR_END_COUPON;
        }
    } elseif ($action === 'remove_coupon') {
        unset($_SESSION['coupon_code']);
    } else {
        $id = integer(input($_POST, 'id')) ?? 0;
        $item = product($id);
        $quantity = integer(input($_POST, 'quantity'), 0);
        if ($action === 'remove') {
            unset($_SESSION['cart'][$id]);
        } elseif (
            !$item ||
            $quantity === null ||
            $quantity < 1 ||
            !in_array($action, ['add', 'set'], true)
        ) {
            $error = '商品と数量を確認してください。';
        } else {
            $new = $action === 'add' ? ($_SESSION['cart'][$id] ?? 0) + $quantity : $quantity;
            if ($new > MAX_QUANTITY_PER_PRODUCT) {
                $error = '同じ商品は1注文につき' . MAX_QUANTITY_PER_PRODUCT . '個までです。';
            } elseif ($new > $item['stock']) {
                $error = '在庫を超える数量は指定できません。';
            } else {
                $_SESSION['cart'][$id] = $new;
            }
        }
    }
    if ($error === '') {
        unset($_SESSION['checkout']);
        if (!$_SESSION['cart']) {
            unset($_SESSION['gift_wrap'], $_SESSION['coupon_code']);
        }
        redirect('/cart.php');
    }
}
$rows = cartRows($_SESSION['cart']);
$couponCode = $_SESSION['coupon_code'] ?? '';
$price = orderPricing($rows, $_SESSION['gift_wrap'] ?? false, $couponCode);
pageStart('カート');
?>
<h1>カート</h1><?php if ($error): ?>
<p class="error" role="alert"><?= h($error) ?></p>
<?php endif; ?>
<?php if (!$rows): ?><p>カートは空です。</p>
<a href="/">商品を探す</a>
<?php else: foreach ($rows as $row): ?>
<article class="cartrow">
    <div class="photo thumb <?= h($row['photo']) ?>"></div>
    <div>
        <a href="/product.php?id=<?= $row['id'] ?>"><?= h($row['name']) ?></a>
        <p><?= yen($row['unit']) ?> / 点</p>
    </div>
    <form class="inline" method="post"><?= csrfField() ?>
        <input type="hidden" name="id" value="<?= $row['id'] ?>">
        <label>数量
            <input type="number" name="quantity" min="1" max="<?= min($row['stock'], MAX_QUANTITY_PER_PRODUCT) ?>" value="<?= $row['quantity'] ?>" required>
        </label>
        <button name="action" value="set" class="secondary">更新</button>
        <button name="action" value="remove" class="link" formnovalidate>削除</button>
    </form>
</article>
<?php endforeach; ?>
<form method="post" class="inline"><?= csrfField() ?>
    <?php if ($couponCode === ''): ?>
        <label>クーポンコード <input name="coupon_code" required></label>
        <button name="action" value="apply_coupon">適用</button>
    <?php else: ?>
        <span><?= h($couponCode) ?> 適用中（お酒を除く商品が10%引き）</span>
        <button name="action" value="remove_coupon" class="secondary">解除</button>
    <?php endif; ?>
</form>
<section class="summary">
    <p>商品合計 <b><?= yen($price['subtotal']) ?></b></p>
    <?php if ($couponCode !== ''): ?>
        <p>クーポン値引き <b>−<?= yen($price['discount']) ?></b></p>
        <p>値引き後の商品合計 <b><?= yen($price['net']) ?></b></p>
        <?php if ($price['shipping'] > shippingFee($price['subtotal'])): ?>
            <p role="status">値引き後の商品合計が5,000円を下回るため、送料がかかります。</p>
        <?php endif; ?>
    <?php endif; ?>
    <p>通常送料 <b><?= yen($price['shipping']) ?></b></p>
    <?php if (!empty($price['cold_fee'])): ?>
        <p>クール便料金 <b><?= yen((int) $price['cold_fee']) ?></b></p>
    <?php endif; ?>
    <?php if (!$price['shipping']): ?>
        <p>通常送料は無料です。</p>
    <?php elseif ($couponCode !== ''): ?>
        <p>通常送料が無料になる基準まで値引き後の金額であと<?= yen(5000 - $price['net']) ?>です。</p>
    <?php else: ?>
        <p>あと<?= yen(5000 - $price['net']) ?>で通常送料が無料になります。</p>
    <?php endif; ?>
    <?php if ($price['gift_fee']): ?><p>のし付きギフト包装 <b><?= yen($price['gift_fee']) ?></b></p><?php endif; ?>
    <p>お支払い合計 <strong><?= yen($price['total']) ?></strong></p>
    <a class="button" href="/checkout.php">注文手続きへ</a>
</section>
<?php endif; pageEnd(); ?>
