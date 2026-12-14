<?php

require_once '/var/www/src/config/app.php';
require_once '/var/www/src/config/database.php';

require_customer();

$oid = (int) (
    $_GET['order_id']
    ?? $_POST['order_id']
    ?? 0
);

$s = $conn->prepare("
    SELECT
        OrderID
    FROM
        orders
    WHERE
        OrderID = ?
        AND CustomerID = ?
        AND Status = 'Completed'
");

$s->bind_param(
    'ii',
    $oid,
    $_SESSION['customer_id']
);

$s->execute();

/* Kiem tra don hang hop le */

if (!$s->get_result()->fetch_assoc()) {

    http_response_code(404);

    exit('Không tìm thấy đơn hàng hoàn tất phù hợp.');

}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Kiem tra bao mat CSRF */

    verify_csrf();

    /* Lay thong tin tu form */

    $reason = trim($_POST['reason'] ?? '');

    $details = trim($_POST['details'] ?? '');

    if (!$reason) {

        $error = 'Vui lòng chọn lý do.';

    } else {

        $d = $conn->prepare("
            SELECT
                ReturnID
            FROM
                order_returns
            WHERE
                OrderID = ?
                AND CustomerID = ?
                AND Status IN (
                    'Requested',
                    'Approved'
                )
        ");

        $d->bind_param(
            'ii',
            $oid,
            $_SESSION['customer_id']
        );

        $d->execute();

        /* Kiem tra yeu cau dang duoc xu ly */

        if ($d->get_result()->fetch_assoc()) {

            $error = 'Đơn hàng đang có yêu cầu xử lý.';

        } else {

            $i = $conn->prepare("
                INSERT INTO order_returns (
                    OrderID,
                    CustomerID,
                    Reason,
                    Details
                )
                VALUES (?, ?, ?, ?)
            ");

            $i->bind_param(
                'iiss',
                $oid,
                $_SESSION['customer_id'],
                $reason,
                $details
            );

            $i->execute();

            /* Chuyen huong ve danh sach don hang */

            redirect('/orders.php');

        }

    }

}

$pageTitle = 'Yêu cầu đổi trả';

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';

?>

<main class="auth-shell">

    <section class="auth-card">

        <!-- Tieu de trang -->

        <span class="eyebrow">
            HỖ TRỢ SAU MUA HÀNG
        </span>

        <h1>
            Yêu cầu đổi trả #<?= $oid ?>.
        </h1>

        <!-- Hien thi thong bao loi -->

        <?php if ($error): ?>

            <div class="alert alert-danger">

                <?= e($error) ?>

            </div>

        <?php endif; ?>

        <form method="post" class="stack-form">

            <!-- Bao mat CSRF -->

            <?= csrf_field() ?>

            <!-- Ma don hang -->

            <input
                type="hidden"
                name="order_id"
                value="<?= $oid ?>"
            >

            <!-- Ly do doi tra -->

            <label>

                Lý do

                <select
                    class="form-select"
                    name="reason"
                    required
                >

                    <option value="">
                        Chọn lý do
                    </option>

                    <option>
                        Sản phẩm lỗi
                    </option>

                    <option>
                        Giao sai sản phẩm
                    </option>

                    <option>
                        Sản phẩm không đúng mô tả
                    </option>

                    <option>
                        Khác
                    </option>

                </select>

            </label>

            <!-- Mo ta chi tiet yeu cau -->

            <label>

                Mô tả thêm

                <textarea
                    class="form-control"
                    name="details"
                    rows="4"
                    maxlength="2000"
                ></textarea>

            </label>

            <!-- Nut gui yeu cau -->

            <button class="ds-button">

                Gửi yêu cầu

            </button>

        </form>

    </section>

</main>

<?php

require_once '/var/www/src/includes/frontend/footer.php';

?>
