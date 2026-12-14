<?php

require_once '/var/www/src/config/app.php';
require_once '/var/www/src/config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['update_cart'])) {

        $quantities = $_POST['quantities'] ?? [];

        foreach ($quantities as $productID => $quantity) {

            $productID = (int) $productID;
            $quantity = (int) $quantity;

            if ($productID <= 0) {
                continue;
            }

            if ($quantity <= 0) {
                unset($_SESSION['cart'][$productID]);
                continue;
            }

            $sqlStock = "
                SELECT StockQuantity
                FROM products
                WHERE ProductID = ?
                  AND IsActive = 1
            ";

            $stmtStock = $conn->prepare($sqlStock);
            $stmtStock->bind_param('i', $productID);
            $stmtStock->execute();

            $stockResult = $stmtStock->get_result();
            $stockRow = $stockResult->fetch_assoc();

            $stockResult->free();
            $stmtStock->close();

            if (!$stockRow) {
                unset($_SESSION['cart'][$productID]);
                continue;
            }

            $stockQuantity =
                (int) $stockRow['StockQuantity'];

            if ($stockQuantity <= 0) {
                unset($_SESSION['cart'][$productID]);
                continue;
            }

            $_SESSION['cart'][$productID] =
                min($quantity, $stockQuantity);
        }

        header('Location: /cart.php');
        exit;
    }

    if (isset($_POST['remove_product'])) {

        $productID =
            (int) $_POST['remove_product'];

        if ($productID > 0) {
            unset($_SESSION['cart'][$productID]);
        }

        header('Location: /cart.php');
        exit;
    }
}

$cart = $_SESSION['cart'] ?? [];

$cartItems = [];
$totalAmount = 0;

if (!empty($cart)) {

    foreach ($cart as $productID => $quantity) {

        $sql = "
            SELECT
                p.ProductID,
                p.ProductCode,
                p.ProductName,
                p.Price,
                p.StockQuantity,

                (
                    SELECT pi.ImageFile
                    FROM product_images pi
                    WHERE pi.ProductID = p.ProductID
                      AND pi.IsPrimary = 1
                    LIMIT 1
                ) AS ImageFile

            FROM products p

            WHERE
                p.ProductID = ?
                AND p.IsActive = 1
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $productID);
        $stmt->execute();

        $result = $stmt->get_result();
        $product = $result->fetch_assoc();

        $result->free();
        $stmt->close();

        if ($product) {

            $quantity = (int) $quantity;

            $subtotal =
                (float) $product['Price'] * $quantity;

            $product['Quantity'] = $quantity;
            $product['Subtotal'] = $subtotal;

            $cartItems[] = $product;
            $totalAmount += $subtotal;
        }
    }
}


if ($_SERVER['REQUEST_METHOD']==='POST' && (isset($_POST['apply_coupon']) || isset($_POST['remove_coupon']))) {
    require_once '/var/www/src/config/app.php';
    verify_csrf();
    if (isset($_POST['remove_coupon'])) { unset($_SESSION['coupon_code']); }
    else {
        $code=strtoupper(trim($_POST['coupon_code']??''));
        $st=$conn->prepare("SELECT CouponID,Code,DiscountType,DiscountValue,MinOrderAmount,MaxDiscount FROM coupons WHERE Code=? AND IsActive=1 AND (StartsAt IS NULL OR StartsAt<=NOW()) AND (ExpiresAt IS NULL OR ExpiresAt>=NOW()) AND (UsageLimit IS NULL OR UsedCount<UsageLimit)");
        $st->bind_param('s',$code);$st->execute();$coupon=$st->get_result()->fetch_assoc();
        if($coupon && $totalAmount >= (float)$coupon['MinOrderAmount']) $_SESSION['coupon_code']=$code;
        else unset($_SESSION['coupon_code']);
    }
    header('Location: /cart.php');exit;
}


$coupon = null; $discountAmount = 0;
if (!empty($_SESSION['coupon_code'])) {
    $code=$_SESSION['coupon_code'];
    $st=$conn->prepare("SELECT CouponID,Code,DiscountType,DiscountValue,MinOrderAmount,MaxDiscount FROM coupons WHERE Code=? AND IsActive=1 AND (StartsAt IS NULL OR StartsAt<=NOW()) AND (ExpiresAt IS NULL OR ExpiresAt>=NOW()) AND (UsageLimit IS NULL OR UsedCount<UsageLimit)");
    $st->bind_param('s',$code);$st->execute();$coupon=$st->get_result()->fetch_assoc();
    if($coupon && $totalAmount >= (float)$coupon['MinOrderAmount']) {
        $discountAmount=$coupon['DiscountType']==='percent' ? $totalAmount*(float)$coupon['DiscountValue']/100 : (float)$coupon['DiscountValue'];
        if($coupon['MaxDiscount']!==null)$discountAmount=min($discountAmount,(float)$coupon['MaxDiscount']);
        $discountAmount=min($discountAmount,$totalAmount);
    } else { unset($_SESSION['coupon_code']); $coupon=null; }
}

$pageTitle = 'Giỏ hàng';

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';

?>

<main class="container py-5">

    <div class="mb-4">

        <h1>Giỏ hàng</h1>

        <p class="text-muted">
            Các sản phẩm bạn đã chọn.
        </p>

    </div>

    <?php if (empty($cartItems)): ?>

        <div class="alert alert-info">
            Giỏ hàng của bạn đang trống.
        </div>

        <div
            class="d-flex
                justify-content-between
                align-items-center
                mt-4"
        >
            <a
                href="/products.php"
                class="btn btn-outline-secondary"
            >
                Tiếp tục mua hàng
            </a>

        </div>
    <?php else: ?>

        <div class="coupon-box my-3">
            <?php if ($coupon): ?>
                <div><strong><?= e($coupon['Code']) ?></strong> · Đã áp dụng mã giảm giá</div>
                <form method="post"><?= csrf_field() ?><button class="text-button" name="remove_coupon" value="1">Gỡ mã</button></form>
            <?php else: ?>
                <form method="post" class="coupon-form"><?= csrf_field() ?><label for="coupon_code">Mã giảm giá</label><input id="coupon_code" name="coupon_code" class="form-control" placeholder="Nhập mã ưu đãi"><button class="btn btn-outline-primary" name="apply_coupon" value="1">Áp dụng</button></form>
            <?php endif; ?>
        </div>
        <div
            class="d-flex justify-content-end mt-3"
        >
            <a
                href="/checkout.php"
                class="btn btn-success"
            >
                Tiến hành đặt hàng
    </a>

    </div>

        <form method="post" action="/cart.php">
            <?= csrf_field() ?>

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>

                        <tr>
                            <th>Sản phẩm</th>
                            <th class="text-end">Đơn giá</th>
                            <th class="text-center">Số lượng</th>
                            <th class="text-end">Thành tiền</th>
                            <th class="text-center">Thao tác</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($cartItems as $item): ?>

                            <tr>

                                <td>

                                    <div
                                        class="d-flex
                                               align-items-center
                                               gap-3"
                                    >

                                        <?php if (!empty($item['ImageFile'])): ?>

                                            <img
                                                src="/uploads/products/<?=
                                                    htmlspecialchars(
                                                        $item['ImageFile']
                                                    )
                                                ?>"
                                                alt="<?=
                                                    htmlspecialchars(
                                                        $item['ProductName']
                                                    )
                                                ?>"
                                                style="
                                                    width: 80px;
                                                    height: 80px;
                                                    object-fit: contain;
                                                "
                                            >

                                        <?php endif; ?>

                                        <div>

                                            <strong>
                                                <?=
                                                    htmlspecialchars(
                                                        $item['ProductName']
                                                    )
                                                ?>
                                            </strong>

                                            <div class="text-muted small">
                                                <?=
                                                    htmlspecialchars(
                                                        $item['ProductCode']
                                                    )
                                                ?>
                                            </div>

                                        </div>

                                    </div>

                                </td>

                                <td class="text-end">

                                    <?=
                                        number_format(
                                            (float) $item['Price'],
                                            0,
                                            ',',
                                            '.'
                                        )
                                    ?> đ

                                </td>

                                <td class="text-center">

                                    <input
                                        type="number"
                                        name="quantities[<?=
                                            (int) $item['ProductID']
                                        ?>]"
                                        value="<?=
                                            (int) $item['Quantity']
                                        ?>"
                                        min="1"
                                        max="<?=
                                            (int) $item['StockQuantity']
                                        ?>"
                                        class="form-control mx-auto"
                                        style="width: 90px;"
                                    >

                                </td>

                                <td class="text-end fw-bold">

                                    <?=
                                        number_format(
                                            (float) $item['Subtotal'],
                                            0,
                                            ',',
                                            '.'
                                        )
                                    ?> đ

                                </td>

                                <td class="text-center">

                                    <button
                                        type="submit"
                                        name="remove_product"
                                        value="<?=
                                            (int) $item['ProductID']
                                        ?>"
                                        class="btn btn-sm btn-outline-danger"
                                        formnovalidate
                                    >
                                        Xóa
                                    </button>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                    <tfoot>

                        <?php if ($discountAmount > 0): ?>
                        <tr><th colspan="3" class="text-end">Giảm giá (<?= e($coupon['Code'] ?? '') ?>)</th><th class="text-end text-success">−<?= number_format($discountAmount, 0, ',', '.') ?> đ</th><th></th></tr>
                        <?php endif; ?>

                        <tr>

                            <th
                                colspan="3"
                                class="text-end"
                            >
                                Tổng thanh toán
                            </th>

                            <th class="text-end fs-5">

                                <?=
                                    number_format(
                                        max(0, $totalAmount - $discountAmount),
                                        0,
                                        ',',
                                        '.'
                                    )
                                ?> đ

                            </th>

                            <th></th>

                        </tr>

                    </tfoot>

                </table>

            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">

                <a
                    href="/products.php"
                    class="btn btn-outline-secondary"
                >
                    <i class="bi bi-arrow-left"></i>
                    Tiếp tục mua hàng
                </a>

                <button
                    type="submit"
                    name="update_cart"
                    class="btn btn-primary"
                >
                    Cập nhật giỏ hàng
                </button>
</div>

</form>

    <?php endif; ?>

</main>

<?php

require_once '/var/www/src/includes/frontend/footer.php';