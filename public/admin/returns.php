<?php

require_once '/var/www/src/config/admin-auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Kiem tra bao mat CSRF */

    verify_csrf();

    /* Lay thong tin tu form */

    $id = (int) ($_POST['return_id'] ?? 0);

    $status = $_POST['status'] ?? '';

    /* Kiem tra trang thai hop le */

    if (
        in_array(
            $status,
            ['Approved', 'Rejected', 'Refunded'],
            true
        )
    ) {

        /* Cap nhat trang thai yeu cau doi tra */

        $s = $conn->prepare("
            UPDATE order_returns
            SET Status = ?
            WHERE ReturnID = ?
        ");

        $s->bind_param(
            'si',
            $status,
            $id
        );

        $s->execute();

    }

}

$rows = $conn->query("
    SELECT
        r.*,
        c.CustomerName

    FROM order_returns r

    JOIN customers c
        ON c.CustomerID = r.CustomerID

    ORDER BY r.CreatedAt DESC

")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Quản lý đổi trả';

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';

?>

<main class="admin-main">

    <!-- Tieu de trang -->

    <div class="admin-page-heading">

        <div>

            <span class="eyebrow">
                CHĂM SÓC KHÁCH HÀNG
            </span>

            <h1>Yêu cầu đổi trả.</h1>

            <p>
                Tiếp nhận và cập nhật trạng thái yêu cầu.
            </p>

        </div>

    </div>

    <section class="admin-panel">

        <div class="table-responsive">

            <table class="table ds-table">

                <!-- Tieu de bang -->

                <thead>

                    <tr>

                        <th>Đơn hàng</th>

                        <th>Khách hàng</th>

                        <th>Lý do</th>

                        <th>Chi tiết</th>

                        <th>Trạng thái</th>

                        <th>Cập nhật</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <!-- Ma don hang -->

                            <td>
                                #<?= (int) $r['OrderID'] ?>
                            </td>

                            <!-- Ten khach hang -->

                            <td>
                                <?= e($r['CustomerName']) ?>
                            </td>

                            <!-- Ly do doi tra -->

                            <td>
                                <?= e($r['Reason']) ?>
                            </td>


                            <!-- Mo ta chi tiet -->

                            <td>
                                <?= e($r['Details']) ?>
                            </td>

                            <!-- Trang thai hien tai -->

                            <td>
                                <?= e($r['Status']) ?>
                            </td>

                            <td>

                                <form method="post">

                                    <!-- Bao mat CSRF -->

                                    <?= csrf_field() ?>

                                    <!-- Ma yeu cau doi tra -->

                                    <input
                                        type="hidden"
                                        name="return_id"
                                        value="<?= (int) $r['ReturnID'] ?>"
                                    >

                                    <!-- Lua chon trang thai -->

                                    <select
                                        name="status"
                                        class="form-select form-select-sm"
                                    >

                                        <option value="Approved">
                                            Duyệt
                                        </option>

                                        <option value="Rejected">
                                            Từ chối
                                        </option>

                                        <option value="Refunded">
                                            Đã hoàn tiền
                                        </option>

                                    </select>

                                    <!-- Nut luu trang thai -->

                                    <button class="btn btn-sm btn-primary mt-1">
                                        Lưu
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$rows): ?>

                        <tr>

                            <td
                                colspan="6"
                                class="text-center muted"
                            >
                                Chưa có yêu cầu đổi trả.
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
