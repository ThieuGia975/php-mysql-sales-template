
<?php

$pageTitle = 'Quản lý đơn hàng';

require_once '/var/www/src/config/database.php';

// Truy vấn danh sách đơn hàng
$sql = "
    SELECT
        o.OrderID,
        o.OrderDate,
        o.TotalAmount,
        o.Status,
        c.CustomerName
    FROM orders AS o
    INNER JOIN customers AS c
        ON o.CustomerID = c.CustomerID
    ORDER BY o.OrderID DESC
";

$result = $conn->query($sql);

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';

?>

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Quản lý đơn hàng</h2>
    </div>

    <div class="table-responsive">

        <table class="table table-bordered table-striped align-middle">

            <thead class="table-dark">
                <tr>
                    <th>Mã đơn</th>
                    <th>Ngày đặt</th>
                    <th>Khách hàng</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($result && $result->num_rows > 0): ?>

                <?php while ($order = $result->fetch_assoc()): ?>

                    <tr>

                        <td>
                            #<?= (int) $order['OrderID'] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($order['OrderDate'] ?? '') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($order['CustomerName'] ?? '') ?>
                        </td>

                        <td class="text-end">
                            <?= number_format(
                                (float) $order['TotalAmount'],
                                0,
                                ',',
                                '.'
                            ) ?> đ
                        </td>

                        <td>

                            <?php

                            $status = $order['Status'];

                            $badgeClass = match ($status) {
                                'Pending'   => 'bg-warning text-dark',
                                'Confirmed' => 'bg-primary',
                                'Shipping'  => 'bg-info text-dark',
                                'Completed' => 'bg-success',
                                'Cancelled' => 'bg-secondary',
                                default     => 'bg-secondary'
                            };

                            $statusLabels = [
                                'Pending'   => 'Chờ xác nhận',
                                'Confirmed' => 'Đã xác nhận',
                                'Shipping'  => 'Đang giao',
                                'Completed' => 'Hoàn thành',
                                'Cancelled' => 'Đã hủy'
                            ];

                            ?>

                            <span class="badge <?= $badgeClass ?>">
                                <?= htmlspecialchars(
                                    $statusLabels[$status] ?? $status
                                ) ?>
                            </span>

                        </td>

                        <td>
                            <a
                                href="/admin/orders/detail.php?id=<?= (int) $order['OrderID'] ?>"
                                class="btn btn-sm btn-primary"
                            >
                                Xem
                            </a>
                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="text-center">
                        Chưa có đơn hàng nào.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php

require_once '/var/www/src/includes/admin/footer.php';

$conn->close();

?>
