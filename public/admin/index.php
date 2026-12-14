<?php

require_once '/var/www/src/config/admin-auth.php';

$pageTitle = 'Tổng quan cửa hàng';

$today = $conn->query("
    SELECT
        COUNT(*) OrdersCount,
        COALESCE(SUM(TotalAmount), 0) Revenue
    FROM
        orders
    WHERE
        DATE(OrderDate) = CURDATE()
        AND Status <> 'Cancelled'
")->fetch_assoc();

$month = $conn->query("
    SELECT
        COUNT(*) OrdersCount,
        COALESCE(SUM(TotalAmount), 0) Revenue
    FROM
        orders
    WHERE
        YEAR(OrderDate) = YEAR(CURDATE())
        AND MONTH(OrderDate) = MONTH(CURDATE())
        AND Status <> 'Cancelled'
")->fetch_assoc();

$pc = (int) $conn->query("
    SELECT
        COUNT(*) n
    FROM
        products
")->fetch_assoc()['n'];

$cc = (int) $conn->query("
    SELECT
        COUNT(*) n
    FROM
        customers
")->fetch_assoc()['n'];

$low = $conn->query("
    SELECT
        ProductID,
        ProductName,
        StockQuantity
    FROM
        products
    WHERE
        IsActive = 1
        AND StockQuantity <= 5
    ORDER BY
        StockQuantity
    LIMIT 6
")->fetch_all(MYSQLI_ASSOC);

$recent = $conn->query("
    SELECT
        o.OrderID,
        o.OrderDate,
        o.TotalAmount,
        o.Status,
        c.CustomerName

    FROM orders o

    JOIN customers c
        ON c.CustomerID = o.CustomerID

    ORDER BY o.OrderID DESC

    LIMIT 8

")->fetch_all(MYSQLI_ASSOC);

$daily = $conn->query("
    SELECT
        DATE(OrderDate) day,
        SUM(TotalAmount) revenue

    FROM orders

    WHERE
        OrderDate >= DATE_SUB(
            CURDATE(),
            INTERVAL 6 DAY
        )
        AND Status <> 'Cancelled'

    GROUP BY DATE(OrderDate)

    ORDER BY day

")->fetch_all(MYSQLI_ASSOC);

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';

?>

<main class="admin-main">

    <div class="admin-page-heading">

        <div>

            <span class="eyebrow">
                TỔNG QUAN
            </span>

            <h1>
                Xin chào,
                <?= e($_SESSION['admin_name'] ?? 'Quản trị viên') ?>.
            </h1>

            <p>
                Theo dõi hoạt động kinh doanh của cửa hàng.
            </p>

        </div>

        <!-- Nut them san pham -->

        <a
            class="ds-button"
            href="/admin/products/create.php"
        >
            + Thêm sản phẩm
        </a>

    </div>

    <section class="metric-grid">


        <!-- Doanh thu hom nay -->

        <article class="metric-card">

            <span>
                Doanh thu hôm nay
            </span>

            <strong>
                <?= money($today['Revenue']) ?>
            </strong>

            <small>
                <?= (int) $today['OrdersCount'] ?> đơn hàng
            </small>

        </article>

        <!-- Doanh thu thang nay -->

        <article class="metric-card">

            <span>
                Doanh thu tháng này
            </span>

            <strong>
                <?= money($month['Revenue']) ?>
            </strong>

            <small>
                <?= (int) $month['OrdersCount'] ?> đơn hàng
            </small>

        </article>

        <!-- Tong so san pham -->

        <article class="metric-card">

            <span>
                Sản phẩm
            </span>

            <strong>
                <?= number_format($pc) ?>
            </strong>

            <small>
                Trong cửa hàng
            </small>

        </article>

        <!-- Tong so khach hang -->

        <article class="metric-card">

            <span>
                Khách hàng
            </span>

            <strong>
                <?= number_format($cc) ?>
            </strong>

            <small>
                Tài khoản đăng ký
            </small>

        </article>

    </section>

    <section class="admin-content-grid">

        <article class="admin-panel">

            <div class="panel-heading">

                <div>

                    <h2>
                        Doanh thu 7 ngày gần nhất
                    </h2>

                    <p>
                        Đơn hàng không bị hủy
                    </p>

                </div>

                <a href="/admin/reports.php">
                    Báo cáo →
                </a>

            </div>

            <!-- Bieu do Chart.js -->

            <canvas
                id="revenueChart"
                height="120"
                data-labels="<?= e(
                    json_encode(
                        array_column($daily, 'day')
                    )
                ) ?>"
                data-values="<?= e(
                    json_encode(
                        array_map(
                            'floatval',
                            array_column($daily, 'revenue')
                        )
                    )
                ) ?>"
            ></canvas>

            <!-- Thong bao khi khong co du lieu -->

            <p
                id="chartEmpty"
                class="muted"
                hidden
            >
                Chưa có dữ liệu doanh thu.
            </p>

        </article>

        <article class="admin-panel">

            <div class="panel-heading">

                <div>

                    <h2>
                        Cần nhập thêm hàng
                    </h2>

                    <p>
                        Tồn kho từ 5 trở xuống
                    </p>

                </div>

            </div>

            <!-- Kiem tra san pham sap het hang -->

            <?php if (!$low): ?>

                <p class="muted">
                    Không có sản phẩm sắp hết hàng.
                </p>

            <?php else: ?>

                <!-- Danh sach san pham sap het hang -->

                <div class="stock-list">

                    <?php foreach ($low as $x): ?>

                        <div>

                            <span>
                                <?= e($x['ProductName']) ?>
                            </span>

                            <strong>
                                <?= (int) $x['StockQuantity'] ?> còn
                            </strong>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </article>

    </section>

    <section class="admin-panel mt-4">

        <!-- Tieu de danh sach don hang -->

        <div class="panel-heading">

            <div>

                <h2>
                    Đơn hàng gần đây
                </h2>

                <p>
                    Các giao dịch mới nhất
                </p>

            </div>

            <a href="/admin/orders/">
                Tất cả đơn hàng →
            </a>

        </div>

        <div class="table-responsive">

            <table class="table ds-table">

                <!-- Tieu de bang -->

                <thead>

                    <tr>

                        <th>Mã đơn</th>

                        <th>Khách hàng</th>

                        <th>Ngày đặt</th>

                        <th>Giá trị</th>

                        <th>Trạng thái</th>

                        <th></th>

                    </tr>

                </thead>

                <!-- Noi dung bang -->

                <tbody>

                    <?php foreach ($recent as $o): ?>

                        <tr>

                            <!-- Ma don hang -->

                            <td>
                                #<?= (int) $o['OrderID'] ?>
                            </td>

                            <!-- Ten khach hang -->

                            <td>
                                <?= e($o['CustomerName']) ?>
                            </td>

                            <!-- Ngay dat hang -->

                            <td>
                                <?= e($o['OrderDate']) ?>
                            </td>

                            <!-- Tong gia tri don hang -->

                            <td>
                                <?= money($o['TotalAmount']) ?>
                            </td>

                            <!-- Trang thai don hang -->

                            <td>

                                <span class="status-pill">
                                    <?= e($o['Status']) ?>
                                </span>

                            </td>

                            <!-- Xem chi tiet don hang -->

                            <td>

                                <a href="/admin/orders/detail.php?id=<?= (int) $o['OrderID'] ?>">
                                    Chi tiết
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>


                    <!-- Thong bao khi chua co don hang -->

                    <?php if (!$recent): ?>

                        <tr>

                            <td
                                colspan="6"
                                class="text-center muted"
                            >
                                Chưa có đơn hàng.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<?php

require_once '/var/www/src/includes/admin/footer.php';

?>
