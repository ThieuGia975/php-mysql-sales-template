<?php

require_once '/var/www/src/config/app.php';
require_once '/var/www/src/config/database.php';

$cart = $_SESSION['cart'] ?? [];

if (!$cart) {
    redirect('/cart.php');
}

$isLoggedIn = is_customer_logged_in();

$customerID = null;
$customerName = '';
$email = '';
$phone = '';
$address = '';
$errorMessage = '';

if ($isLoggedIn) {

    $customerID = (int) $_SESSION['customer_id'];

    $s = $conn->prepare("
        SELECT
            CustomerID,
            CustomerName,
            Email,
            Phone,
            Address
        FROM
            customers
        WHERE
            CustomerID = ?
            AND Email IS NOT NULL
    ");

    $s->bind_param('i', $customerID);

    $s->execute();

    $customer = $s->get_result()->fetch_assoc();

    /* Kiem tra tai khoan ton tai */

    if (!$customer) {

        unset(
            $_SESSION['customer_id'],
            $_SESSION['customer_name']
        );

        redirect('/login.php');

    }

    /* Lay thong tin khach hang */

    $customerName = $customer['CustomerName'];
    $email = $customer['Email'];
    $phone = $customer['Phone'] ?? '';
    $address = $customer['Address'] ?? '';

}

function checkout_cart(mysqli $conn, array $cart): array
{

    $items = [];
    $total = 0.0;

    $stmt = $conn->prepare("
        SELECT
            p.ProductID,
            p.ProductName,
            p.Price,
            p.StockQuantity,

            (
                SELECT ImageFile
                FROM product_images pi
                WHERE pi.ProductID = p.ProductID
                  AND pi.IsPrimary = 1
                LIMIT 1
            ) ImageFile

        FROM products p

        WHERE p.ProductID = ?
          AND p.IsActive = 1
    ");

    /* Duyet danh sach san pham trong gio hang */

    foreach ($cart as $id => $qty) {

        $id = (int) $id;
        $qty = (int) $qty;

        if ($id <= 0 || $qty <= 0) {
            continue;
        }

        $stmt->bind_param('i', $id);

        $stmt->execute();

        $p = $stmt->get_result()->fetch_assoc();

        if (!$p) {
            continue;
        }

        /* Tinh thanh tien tung san pham */

        $p['Quantity'] = $qty;

        $p['Subtotal'] = (float) $p['Price'] * $qty;

        $items[] = $p;

        $total += $p['Subtotal'];

    }

    $stmt->close();

    /* Tra ve ket qua gio hang */

    return [
        'items' => $items,
        'total' => $total
    ];

}

$cartData = checkout_cart($conn, $cart);

$cartItems = $cartData['items'];

$total = $cartData['total'];

if (!$cartItems) {
    redirect('/cart.php');
}

$coupon = null;

$discount = 0.0;

if (!empty($_SESSION['coupon_code'])) {

    $code = $_SESSION['coupon_code'];

    $s = $conn->prepare("
        SELECT *
        FROM coupons
        WHERE Code = ?
          AND IsActive = 1
          AND (
              StartsAt IS NULL
              OR StartsAt <= NOW()
          )
          AND (
              ExpiresAt IS NULL
              OR ExpiresAt >= NOW()
          )
          AND (
              UsageLimit IS NULL
              OR UsedCount < UsageLimit
          )
    ");

    $s->bind_param('s', $code);

    $s->execute();

    $coupon = $s->get_result()->fetch_assoc();

    /* Kiem tra dieu kien ap dung ma giam gia */

    if (
        $coupon
        && $total >= (float) $coupon['MinOrderAmount']
    ) {

        $discount = $coupon['DiscountType'] === 'percent'
            ? $total * (float) $coupon['DiscountValue'] / 100
            : (float) $coupon['DiscountValue'];

        /* Gioi han muc giam gia toi da */

        if ($coupon['MaxDiscount'] !== null) {

            $discount = min(
                $discount,
                (float) $coupon['MaxDiscount']
            );

        }

        $discount = min($discount, $total);

    } else {

        $coupon = null;

        unset($_SESSION['coupon_code']);

    }

}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['place_order'])
) {

    verify_csrf();

    if ($isLoggedIn) {

        $phone = trim($_POST['phone'] ?? '');

        $address = trim($_POST['address'] ?? '');

    } else {

        $customerName = trim($_POST['customer_name'] ?? '');

        $email = trim($_POST['email'] ?? '');

        $phone = trim($_POST['phone'] ?? '');

        $address = trim($_POST['address'] ?? '');

    }

    if (
        $customerName === ''
        || $phone === ''
        || $address === ''
        || (
            !$isLoggedIn
            && !filter_var($email, FILTER_VALIDATE_EMAIL)
        )
    ) {

        $errorMessage = 'Vui lòng nhập họ tên, email hợp lệ (nếu chưa đăng nhập), số điện thoại và địa chỉ.';

    } else {

        $started = false;

        try {

            $conn->begin_transaction();

            $started = true;

            $lockedItems = [];

            $subtotal = 0.0;

            $lock = $conn->prepare("
                SELECT
                    ProductID,
                    ProductName,
                    Price,
                    StockQuantity
                FROM products
                WHERE ProductID = ?
                  AND IsActive = 1
                FOR UPDATE
            ");

            foreach ($cart as $id => $qty) {

                $id = (int) $id;

                $qty = (int) $qty;

                /* Kiem tra gio hang hop le */

                if ($id <= 0 || $qty <= 0) {

                    throw new Exception(
                        'Giỏ hàng không hợp lệ.'
                    );

                }

                $lock->bind_param('i', $id);

                $lock->execute();

                $p = $lock->get_result()->fetch_assoc();

                /* Kiem tra san pham con kha dung */

                if (!$p) {

                    throw new Exception(
                        'Một sản phẩm không còn khả dụng.'
                    );

                }

                /* Kiem tra so luong ton kho */

                if ($qty > (int) $p['StockQuantity']) {

                    throw new Exception(
                        'Sản phẩm '
                        . $p['ProductName']
                        . ' không đủ tồn kho.'
                    );

                }

                /* Tinh lai thanh tien */

                $line = (float) $p['Price'] * $qty;

                $subtotal += $line;

                $lockedItems[] = [
                    'id' => $id,
                    'qty' => $qty,
                    'price' => (float) $p['Price']
                ];

            }

            $lock->close();

            if ($isLoggedIn) {

                /* Cap nhat thong tin giao hang */

                $up = $conn->prepare("
                    UPDATE customers
                    SET
                        Phone = ?,
                        Address = ?
                    WHERE CustomerID = ?
                ");

                $up->bind_param(
                    'ssi',
                    $phone,
                    $address,
                    $customerID
                );

                $up->execute();

                $up->close();

            } else {

                /* Tao khach hang mua hang khong dang nhap */

                $ins = $conn->prepare("
                    INSERT INTO customers (
                        CustomerName,
                        Email,
                        Phone,
                        Address
                    )
                    VALUES (?, ?, ?, ?)
                ");

                $ins->bind_param(
                    'ssss',
                    $customerName,
                    $email,
                    $phone,
                    $address
                );

                $ins->execute();

                $customerID = $conn->insert_id;

                $ins->close();

            }

            $discountNow = 0.0;

            $couponNow = null;

            if (!empty($_SESSION['coupon_code'])) {

                $code = $_SESSION['coupon_code'];

                $cs = $conn->prepare("
                    SELECT *
                    FROM coupons
                    WHERE Code = ?
                      AND IsActive = 1
                      AND (
                          StartsAt IS NULL
                          OR StartsAt <= NOW()
                      )
                      AND (
                          ExpiresAt IS NULL
                          OR ExpiresAt >= NOW()
                      )
                      AND (
                          UsageLimit IS NULL
                          OR UsedCount < UsageLimit
                      )
                    FOR UPDATE
                ");

                $cs->bind_param('s', $code);

                $cs->execute();

                $couponNow = $cs->get_result()->fetch_assoc();

                $cs->close();

                /* Tinh lai muc giam gia */

                if (
                    $couponNow
                    && (float) $subtotal >=
                       (float) $couponNow['MinOrderAmount']
                ) {

                    $discountNow =
                        $couponNow['DiscountType'] === 'percent'

                        ? $subtotal
                            * (float) $couponNow['DiscountValue']
                            / 100

                        : (float) $couponNow['DiscountValue'];

                    /* Gioi han muc giam gia */

                    if ($couponNow['MaxDiscount'] !== null) {

                        $discountNow = min(
                            $discountNow,
                            (float) $couponNow['MaxDiscount']
                        );

                    }

                    $discountNow = min(
                        $discountNow,
                        $subtotal
                    );

                } else {

                    $couponNow = null;

                }

            }

            $orderTotal = max(
                0,
                $subtotal - $discountNow
            );

            $status = 'Pending';

            $os = $conn->prepare("
                INSERT INTO orders (
                    TotalAmount,
                    Status,
                    CustomerID
                )
                VALUES (?, ?, ?)
            ");

            $os->bind_param(
                'dsi',
                $orderTotal,
                $status,
                $customerID
            );

            $os->execute();

            $orderID = $conn->insert_id;

            $os->close();

            $detail = $conn->prepare("
                INSERT INTO orderdetail (
                    Quantity,
                    UnitPrice,
                    OrderID,
                    ProductID
                )
                VALUES (?, ?, ?, ?)
            ");


            /* Chuan bi cap nhat ton kho */

            $stock = $conn->prepare("
                UPDATE products
                SET StockQuantity = StockQuantity - ?
                WHERE ProductID = ?
            ");

            /* Luu chi tiet va tru so luong ton kho */

            foreach ($lockedItems as $it) {

                $detail->bind_param(
                    'idii',
                    $it['qty'],
                    $it['price'],
                    $orderID,
                    $it['id']
                );

                $detail->execute();


                $stock->bind_param(
                    'ii',
                    $it['qty'],
                    $it['id']
                );

                $stock->execute();

            }

            $detail->close();

            $stock->close();

            if ($couponNow && $discountNow > 0) {

                $usage = $conn->prepare("
                    INSERT INTO coupon_usages (
                        CouponID,
                        OrderID,
                        CustomerID,
                        DiscountAmount
                    )
                    VALUES (?, ?, ?, ?)
                ");

                $usage->bind_param(
                    'iiid',
                    $couponNow['CouponID'],
                    $orderID,
                    $customerID,
                    $discountNow
                );

                $usage->execute();

                $usage->close();

                /* Tang so lan su dung ma giam gia */

                $inc = $conn->prepare("
                    UPDATE coupons
                    SET UsedCount = UsedCount + 1
                    WHERE CouponID = ?
                ");

                $inc->bind_param(
                    'i',
                    $couponNow['CouponID']
                );

                $inc->execute();

                $inc->close();

            }

            $conn->commit();

            $_SESSION['last_order_id'] = $orderID;

            $started = false;

            /* Lam rong gio hang */

            $_SESSION['cart'] = [];

            unset($_SESSION['coupon_code']);

            /* Chuyen huong dat hang thanh cong */

            redirect(
                '/order-success.php?id=' . $orderID
            );

        }

        catch (Throwable $ex) {

            if ($started) {

                $conn->rollback();

            }

            /* Ghi nhat ky loi */

            error_log(
                'Checkout failed: ' . $ex->getMessage()
            );

            /* Hien thi thong bao loi */

            $errorMessage = $ex instanceof Exception

                ? $ex->getMessage()

                : 'Không thể hoàn tất đơn hàng. Vui lòng thử lại.';

        }

    }

}

$pageTitle = 'Thanh toán';

require_once '/var/www/src/includes/frontend/header.php';

require_once '/var/www/src/includes/frontend/navbar.php';

?>

<main class="page-shell">

    <!-- Tieu de trang -->

    <div class="section-heading">

        <div>

            <span class="eyebrow">
                HOÀN TẤT ĐƠN HÀNG
            </span>

            <h1>Thanh toán.</h1>

            <p class="muted">
                Kiểm tra thông tin giao hàng trước khi xác nhận.
            </p>

        </div>

    </div>

    <!-- Hien thi thong bao loi -->

    <?php if ($errorMessage): ?>

        <div class="alert alert-danger">

            <?= e($errorMessage) ?>

        </div>

    <?php endif; ?>

    <div class="checkout-layout">

        <section class="admin-panel">

            <h2>Thông tin nhận hàng</h2>

            <form method="post" class="stack-form">

                <?= csrf_field() ?>

                <!-- Khach hang chua dang nhap -->

                <?php if (!$isLoggedIn): ?>

                    <label>

                        Họ và tên

                        <input
                            class="form-control"
                            name="customer_name"
                            value="<?= e($customerName) ?>"
                            required
                        >

                    </label>

                    <label>

                        Email

                        <input
                            class="form-control"
                            type="email"
                            name="email"
                            value="<?= e($email) ?>"
                            required
                        >

                    </label>

                <!-- Khach hang da dang nhap -->

                <?php else: ?>

                    <p class="muted">

                        Đặt hàng với tài khoản
                        <?= e($email) ?>.

                    </p>

                <?php endif; ?>

                <!-- So dien thoai -->

                <label>

                    Số điện thoại

                    <input
                        class="form-control"
                        name="phone"
                        value="<?= e($phone) ?>"
                        required
                    >

                </label>

                <!-- Dia chi giao hang -->

                <label>

                    Địa chỉ giao hàng

                    <textarea
                        class="form-control"
                        name="address"
                        rows="3"
                        required
                    ><?= e($address) ?></textarea>

                </label>

                <!-- Phuong thuc thanh toan -->

                <div class="payment-note">

                    <strong>
                        Phương thức thanh toán
                    </strong>

                    <p>
                        Thanh toán khi nhận hàng (COD)
                        · Mô phỏng cho đồ án.
                    </p>

                </div>

                <!-- Nut xac nhan dat hang -->

                <button
                    class="ds-button w-100"
                    type="submit"
                    name="place_order"
                >

                    Xác nhận đặt hàng ·
                    <?= money($total - $discount) ?>

                </button>

            </form>

        </section>

        <aside class="admin-panel order-summary">

            <h2>Đơn hàng của bạn</h2>

            <!-- Danh sach san pham -->

            <?php foreach ($cartItems as $item): ?>

                <div class="summary-item">

                    <span>

                        <?= e($item['ProductName']) ?>

                        × <?= (int) $item['Quantity'] ?>

                    </span>

                    <strong>

                        <?= money($item['Subtotal']) ?>

                    </strong>

                </div>

            <?php endforeach; ?>

            <!-- Tong tien tam tinh -->

            <div class="summary-item">

                <span>Tạm tính</span>

                <strong>

                    <?= money($total) ?>

                </strong>

            </div>

            <!-- Thong tin ma giam gia -->

            <?php if ($coupon): ?>

                <div class="summary-item discount-line">

                    <span>

                        Mã <?= e($coupon['Code']) ?>

                    </span>

                    <strong>

                        −<?= money($discount) ?>

                    </strong>

                </div>

            <?php endif; ?>

            <!-- Tong tien thanh toan -->

            <div class="summary-total">

                <span>Tổng thanh toán</span>

                <strong>

                    <?= money($total - $discount) ?>

                </strong>

            </div>

            <!-- Quay lai gio hang -->

            <a class="text-link" href="/cart.php">

                ← Quay lại giỏ hàng

            </a>

        </aside>

    </div>

</main>

<?php

require_once '/var/www/src/includes/frontend/footer.php';

?>
