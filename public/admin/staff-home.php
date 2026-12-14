<?php

require '/var/www/src/config/admin-auth.php';

if ($role === 'admin') {
    redirect('/admin/index.php');
}

$pageTitle = 'Không gian nhân viên';

require '/var/www/src/includes/admin/header.php';
require '/var/www/src/includes/admin/navbar.php';

?>

<main class="admin-main">

    <!-- Tieu de va loi chao nhan vien -->

    <div class="admin-page-heading">

        <h1>
            Xin chào, <?= e($_SESSION['admin_name']) ?>
        </h1>

    </div>

    <!-- Hien thi vai tro nhan vien -->

    <p>

        <?= $role === 'sales'
            ? 'Nhân viên bán hàng'
            : 'Nhân viên kho' ?>

    </p>

    <section class="metric-grid">

        <?php if ($role === 'sales'): ?>

            <?php

            /* Dem so don hang cho xac nhan */

            $n = $conn->query("
                SELECT
                    COUNT(*) n
                FROM
                    orders
                WHERE
                    Status = 'Pending'
            ")->fetch_assoc()['n'];

            ?>

            <!-- Thong ke don hang cho xac nhan -->

            <article class="metric-card">

                <span>
                    Đơn chờ xác nhận
                </span>

                <strong>
                    <?= e($n) ?>
                </strong>

                <a href="/admin/orders/">
                    Xử lý đơn hàng
                </a>

            </article>

            <!-- Cac chuc nang ho tro khach hang -->

            <article class="metric-card">

                <a href="/admin/customers.php">
                    Khách hàng
                </a>

                <a href="/admin/returns.php">
                    Đổi trả
                </a>

            </article>

        <?php else: ?>

            <?php

            /* Dem so san pham sap het hang */

            $n = $conn->query('
                SELECT
                    COUNT(*) n
                FROM
                    products
                WHERE
                    StockQuantity <= 5
            ')->fetch_assoc()['n'];

            ?>

            <!-- Thong ke san pham sap het hang -->

            <article class="metric-card">

                <span>
                    Sản phẩm sắp hết
                </span>

                <strong>
                    <?= e($n) ?>
                </strong>


                <!-- Quan ly ton kho -->

                <a href="/admin/inventory.php">
                    Quản lý tồn kho
                </a>

                <!-- Lap phieu nhap va xuat kho -->

                <a href="/admin/stock-movements.php">
                    Lập phiếu nhập / xuất kho
                </a>

            </article>

        <?php endif; ?>

    </section>

    <section class="admin-panel mt-4">

        <h2>Công việc cần xử lý</h2>

        <?php if ($role === 'sales'): ?>

            <?php

            /* Truy van danh sach don hang can xu ly */

            $rows = $conn->query("
                SELECT
                    OrderID,
                    OrderDate,
                    Status,
                    TotalAmount

                FROM orders

                WHERE Status IN (
                    'Pending',
                    'Confirmed',
                    'Shipping'
                )

                ORDER BY OrderDate

                LIMIT 30
            ");

            ?>

            <!-- Bang danh sach don hang -->

            <div class="table-responsive">

                <table class="table">

                    <!-- Tieu de bang -->

                    <tr>

                        <th>Đơn hàng</th>

                        <th>Ngày đặt</th>

                        <th>Trạng thái</th>

                        <th>Tổng tiền</th>

                    </tr>

                    <!-- Hien thi danh sach don hang -->

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <!-- Ma don hang va lien ket chi tiet -->

                            <td>

                                <a href="/admin/orders/detail.php?id=<?= (int) $r['OrderID'] ?>">

                                    #<?= e($r['OrderID']) ?>

                                </a>

                            </td>

                            <!-- Ngay dat hang -->

                            <td>
                                <?= e($r['OrderDate']) ?>
                            </td>

                            <!-- Trang thai don hang -->

                            <td>
                                <?= e($r['Status']) ?>
                            </td>

                            <!-- Tong tien don hang -->

                            <td>

                                <?= number_format($r['TotalAmount']) ?> đ

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </table>

            </div>

        <?php else: ?>

            <?php

            /* Truy van san pham can nhap them */

            $rows = $conn->query('
                SELECT
                    ProductName,
                    StockQuantity

                FROM products

                WHERE StockQuantity <= 5

                ORDER BY StockQuantity

                LIMIT 30
            ');

            ?>

            <!-- Bang danh sach san pham can nhap -->

            <div class="table-responsive">

                <table class="table">

                    <!-- Tieu de bang -->

                    <tr>

                        <th>Sản phẩm cần nhập</th>

                        <th>Tồn kho</th>

                    </tr>

                    <!-- Hien thi danh sach san pham -->

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <!-- Ten san pham -->

                            <td>
                                <?= e($r['ProductName']) ?>
                            </td>

                            <!-- So luong ton kho -->

                            <td>
                                <?= e($r['StockQuantity']) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </table>

            </div>

            <!-- Nut nhap hang -->

            <a
                class="btn btn-primary"
                href="/admin/stock-movements.php"
            >
                Nhập hàng
            </a>

        <?php endif; ?>

    </section>

</main>

<?php

require '/var/www/src/includes/admin/footer.php';

?>
