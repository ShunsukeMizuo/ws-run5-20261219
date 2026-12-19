<?php
declare(strict_types=1);
require __DIR__ . '/../src/web.php';
require __DIR__ . '/../src/orders.php';
$_SESSION['cart'] ??= [];
$error = '';
if (isPost()) {
    $id = integer(input($_POST, 'id')) ?? 0;
    $item = $id ? product($id) : null;
    $action = input($_POST, 'action');
    $quantity = integer(input($_POST, 'quantity'), 0);
    if ($action === 'gift_wrap' && $_SESSION['cart']) {
        $_SESSION['gift_wrap'] = input($_POST, 'gift_wrap') === '1';
    } elseif ($action === 'remove') {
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
    if ($error === '') {
        if (!$_SESSION['cart']) {
            unset($_SESSION['gift_wrap']);
        }
        unset($_SESSION['checkout']);
        redirect('/cart.php');
    }
}
$rows = cartRows($_SESSION['cart']);
$giftWrap = $_SESSION['gift_wrap'] ?? false;
$amounts = cartAmounts($rows, $giftWrap);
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
<form class="inline" method="post"><?= csrfField() ?>
    <input type="hidden" name="action" value="gift_wrap">
    <span>お歳暮用のし付きギフト包装（1注文につき税込<?= GIFT_FEE ?>円）</span>
    <button class="secondary" name="gift_wrap" value="<?= $giftWrap ? '0' : '1' ?>">
        <?= $giftWrap ? '包装を取り消す' : '包装を追加する' ?>
    </button>
</form>
<section class="summary">
    <p>商品合計 <b><?= yen($amounts['subtotal']) ?></b></p>
    <p>送料 <b><?= yen($amounts['shipping']) ?></b></p>
    <p>ギフト包装料 <b><?= yen($amounts['gift_fee']) ?></b></p>
    <?php if ($amounts['shipping'] > 0): ?>
    <p>あと<?= number_format(5000 - $amounts['subtotal']) ?>円で送料無料</p>
    <?php endif; ?>
    <p>お支払い合計 <strong><?= yen(orderTotal($amounts)) ?></strong></p>
    <a class="button" href="/checkout.php">注文手続きへ</a>
</section>
<?php endif; pageEnd(); ?>
