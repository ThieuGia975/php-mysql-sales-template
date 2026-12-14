<?php

require_once '/var/www/src/config/order-tools.php';
require_once '/var/www/src/config/database.php';

require_customer();

$s = $conn->prepare('
    SELECT *
    FROM orders
    WHERE CustomerID = ?
    ORDER BY OrderID DESC
');

$s->bind_param(
    'i',
    $_SESSION['customer_id']
);

$s->execute();

$orders = $s->get_result()->fetch_all(MYSQLI_ASSOC);

$filter = $_GET['status'] ?? '';

$q = trim($_GET['q'] ?? '');

$pageTitle = 'Đơn hàng của tôi';

require '/var/www/src/includes/frontend/header.php';
require '/var/www/src/includes/frontend/navbar.php';

?>

<main class="page-shell">

    <span class="eyebrow">
        TÀI KHOẢN
    </span>

    <h1>Đơn hàng của tôi.</h1>

    <p class="muted">
        Theo dõi và quản lý đơn hàng.
    </p>

    <div class="order-stats">

        <?php foreach ([

            '' => 'Tất cả',

            'Pending' => 'Chờ xác nhận',

            'Shipping' => 'Đang giao',

            'Completed' => 'Hoàn thành'

        ] as $k => $v): ?>

            <a
                class="admin-panel"
                href="?status=<?= e($k) ?>"
            >

                <strong>

                    <?= count(
                        array_filter(
                            $orders,
                            fn($o) => !$k || $o['Status'] === $k
                        )
                    ) ?>

                </strong>

                <span>
                    <?= e($v) ?>
                </span>

            </a>

        <?php endforeach; ?>

    </div>

    <form class="order-actions mb-4">

        <!-- Tim kiem theo ma don hang -->

        <input
            class="form-control"
            name="q"
            placeholder="Tìm mã đơn hàng"
            value="<?= e($q) ?>"
        >

        <!-- Loc theo trang thai don hang -->

        <select
            class="form-select"
            name="status"
        >

            <option value="">
                Tất cả trạng thái
            </option>

            <?php foreach ([

                'Pending',

                'Confirmed',

                'Shipping',

                'Completed',

                'Cancelled'

            ] as $st): ?>

                <option
                    value="<?= $st ?>"
                    <?= $filter === $st ? 'selected' : '' ?>
                >

                    <?= e(order_label($st)) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <!-- Nut tim kiem -->

        <button class="ds-button">
            Tìm kiếm
        </button>

    </form>

    <?php

    $shown = 0;

    foreach ($orders as $o):

        /* Kiem tra dieu kien tim kiem va bo loc */

        if (
            ($filter && $o['Status'] !== $filter)
            || (
                $q !== ''
                && !str_contains(
                    (string) $o['OrderID'],
                    ltrim($q, '#')
                )
            )
        ) {
            continue;
        }

        /* Dem so luong don hang duoc hien thi */

        $shown++;

        /* Lay ma don hang */

        $id = (int) $o['OrderID'];

        /* Lay danh sach san pham trong don hang */

        $items = order_items($conn, $id);

    ?>

        <section class="admin-panel order-card">

            <!-- Ma don hang va trang thai -->

            <div class="order-actions">

                <h2>
                    Đơn #<?= $id ?>
                </h2>

                <span class="order-status">

                    <?= e(order_label($o['Status'])) ?>

                </span>

            </div>

            <!-- Ngay dat hang -->

            <p class="muted">

                <?= e($o['OrderDate']) ?>

            </p>

            <?php foreach ($items as $it): ?>

                <div class="order-line">

                    <!-- Hinh anh san pham -->

                    <?php if ($it['ImageFile']): ?>

                        <img
                            src="/uploads/products/<?= e(rawurlencode($it['ImageFile'])) ?>"
                            alt=""
                        >

                    <?php endif; ?>

                    <!-- Thong tin san pham -->

                    <div>

                        <strong>

                            <?= e($it['ProductName'] ?? 'Sản phẩm') ?>

                        </strong>

                        <p>

                            Số lượng:
                            <?= (int) $it['Quantity'] ?>

                        </p>

                    </div>

                    <!-- Thanh tien san pham -->

                    <strong>

                        <?= money(
                            $it['Quantity'] * $it['UnitPrice']
                        ) ?>

                    </strong>

                </div>

            <?php endforeach; ?>

            <div class="order-actions">

                <strong>

                    Tổng:
                    <?= money($o['TotalAmount']) ?>

                </strong>

                <!-- Lien ket xem chi tiet don hang -->

                <a
                    class="ds-button"
                    href="/order-detail.php?id=<?= $id ?>"
                >

                    Xem chi tiết

                </a>

            </div>

        </section>

    <?php endforeach; ?>

    <?php if (!$shown): ?>

        <section class="admin-panel">

            Không tìm thấy đơn hàng.

            <a href="/products.php">
                Tiếp tục mua sắm
            </a>

        </section>

    <?php endif; ?>

</main>

<?php

require '/var/www/src/includes/frontend/footer.php';

?>
