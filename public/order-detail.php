<?php

require_once '/var/www/src/config/order-tools.php';
require_once '/var/www/src/config/database.php';

require_customer();

$id = (int) ($_GET['id'] ?? 0);

$o = owned_order($conn, $id);

if (!$o) {

    http_response_code(404);

    exit('Không tìm thấy đơn hàng.');

}

$items = order_items($conn, $id);

$pageTitle = 'Chi tiết đơn hàng';

$msg = flash('order');

require '/var/www/src/includes/frontend/header.php';
require '/var/www/src/includes/frontend/navbar.php';

?>

<main class="page-shell">

    <!-- Quay lai danh sach don hang -->

    <a href="/orders.php">
        ← Đơn hàng của tôi
    </a>

    <!-- Thong tin co ban cua don hang -->

    <h1>Đơn hàng #<?= $id ?>.</h1>

    <p>
        <?= e($o['OrderDate']) ?>
        ·
        <?= e(order_label($o['Status'])) ?>
    </p>

    <!-- Hien thi thong bao -->

    <?php if ($msg): ?>

        <div class="alert alert-info">
            <?= e($msg) ?>
        </div>

    <?php endif; ?>

    <section class="admin-panel order-card">

        <h2>Tiến trình đơn hàng</h2>

        <!-- Kiem tra don hang da huy -->

        <?php if ($o['Status'] === 'Cancelled'): ?>

            <p>Đơn hàng đã hủy.</p>

        <?php else: ?>

            <?php

            /* Danh sach cac buoc xu ly don hang */

            $steps = [
                'Pending',
                'Confirmed',
                'Shipping',
                'Completed'
            ];

            /* Xac dinh vi tri trang thai hien tai */

            $pos = array_search(
                $o['Status'],
                $steps,
                true
            );

            ?>

            <!-- Hien thi tien trinh don hang -->

            <div class="order-stats">

                <?php foreach ($steps as $i => $st): ?>

                    <div class="order-step <?= $pos !== false && $i <= $pos ? 'done' : '' ?>">

                        <?= e(order_label($st)) ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <section class="admin-panel order-card">

        <h2>Sản phẩm</h2>

        <?php

        $subtotal = 0;

        foreach ($items as $it):

            /* Tinh tong tien tam tinh */

            $subtotal += $it['Quantity'] * $it['UnitPrice'];

        ?>

            <div class="order-line">

                <!-- Ten va so luong san pham -->

                <div>

                    <?= e($it['ProductName']) ?>

                    × <?= (int) $it['Quantity'] ?>

                </div>

                <!-- Thanh tien san pham -->

                <strong>

                    <?= money(
                        $it['Quantity'] * $it['UnitPrice']
                    ) ?>

                </strong>

            </div>

        <?php endforeach; ?>

        <p>

            Tạm tính:

            <?= money($subtotal) ?>

        </p>

        <!-- Chenh lech giam gia -->

        <p>

            Chênh lệch giảm giá:

            <?= money(
                max(
                    0,
                    $subtotal - $o['TotalAmount']
                )
            ) ?>

        </p>

        <!-- Tong tien thanh toan -->

        <h2>

            Tổng cộng:

            <?= money($o['TotalAmount']) ?>

        </h2>

        <!-- Phuong thuc thanh toan -->

        <p>
            Thanh toán khi nhận hàng (COD)
        </p>

        <div class="order-actions">

            <form
                method="post"
                action="/order-action.php"
            >

                <?= csrf_field() ?>

                <!-- Ma don hang -->

                <input
                    type="hidden"
                    name="id"
                    value="<?= $id ?>"
                >

                <!-- Mua lai don hang -->

                <button
                    class="ds-button"
                    name="action"
                    value="rebuy"
                >
                    Mua lại
                </button>

                <!-- Huy don hang dang cho xac nhan -->

                <?php if ($o['Status'] === 'Pending'): ?>

                    <button
                        class="btn btn-outline-danger"
                        name="action"
                        value="cancel"
                    >
                        Hủy đơn hàng
                    </button>

                <?php endif; ?>

            </form>

            <!-- Yeu cau doi tra don hang da hoan thanh -->

            <?php if ($o['Status'] === 'Completed'): ?>

                <a href="/return-request.php?order_id=<?= $id ?>">

                    Yêu cầu đổi trả

                </a>

            <?php endif; ?>

            <!-- In thong tin don hang -->

            <button
                class="btn btn-outline-dark"
                onclick="window.print()"
            >
                In đơn hàng
            </button>

        </div>

    </section>

    <?php

    $r = $conn->prepare('
        SELECT
            Reason,
            Status,
            CreatedAt
        FROM
            order_returns
        WHERE
            OrderID = ?
            AND CustomerID = ?
        ORDER BY
            ReturnID DESC
    ');

    $r->bind_param(
        'ii',
        $id,
        $_SESSION['customer_id']
    );

    $r->execute();

    $returns = $r->get_result()->fetch_all(MYSQLI_ASSOC);

    ?>

    <?php if ($returns): ?>

        <section class="admin-panel">

            <h2>Lịch sử đổi trả</h2>

            <?php foreach ($returns as $v): ?>

                <p>

                    <?= e($v['CreatedAt']) ?>

                    ·

                    <?= e($v['Reason']) ?>

                    ·

                    <?= e([

                        'Requested' => 'Đang xử lý',

                        'Approved' => 'Đã duyệt',

                        'Rejected' => 'Từ chối',

                        'Refunded' => 'Đã hoàn tiền'

                    ][$v['Status']] ?? $v['Status']) ?>

                </p>

            <?php endforeach; ?>

        </section>

    <?php endif; ?>

</main>

<?php

require '/var/www/src/includes/frontend/footer.php';

?>
