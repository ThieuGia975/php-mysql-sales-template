<?php

require_once '/var/www/src/config/admin-auth.php';

$pageTitle = 'Tồn kho';

$rows = $conn->query('
    SELECT
        ProductID,
        ProductCode,
        ProductName,
        StockQuantity,
        IsActive

    FROM products

    ORDER BY
        StockQuantity,
        ProductName
');

require '/var/www/src/includes/admin/header.php';
require '/var/www/src/includes/admin/navbar.php';

?>

<main class="admin-main">


    <!-- Tieu de trang -->

    <div class="admin-page-heading">

        <h1>Quản lý tồn kho</h1>

    </div>

    <section class="admin-panel">

        <div class="table-responsive">

            <table class="table">

                <!-- Tieu de bang -->

                <thead>

                    <tr>

                        <th>Mã SKU</th>

                        <th>Sản phẩm</th>

                        <th>Tồn kho</th>

                        <th>Cảnh báo</th>

                        <th>Thao tác</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <!-- Ma SKU san pham -->

                            <td>
                                <?= e($r['ProductCode']) ?>
                            </td>

                            <!-- Ten san pham -->

                            <td>
                                <?= e($r['ProductName']) ?>
                            </td>

                            <!-- So luong ton kho -->

                            <td>
                                <?= e($r['StockQuantity']) ?>
                            </td>

                            <td>

                                <?= $r['StockQuantity'] <= 5
                                    ? 'Cần nhập hàng'
                                    : 'Đủ hàng' ?>

                            </td>

                            <td>

                                <a href="/admin/stock-movements.php">

                                    Cập nhật

                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<?php

require '/var/www/src/includes/admin/footer.php';

?>
