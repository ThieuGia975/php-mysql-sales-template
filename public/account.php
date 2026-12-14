<?php

require_once '/var/www/src/config/app.php';
require_once '/var/www/src/config/database.php';

require_customer();

$id = (int) $_SESSION['customer_id'];

$s = $conn->prepare('
    SELECT
        CustomerName,
        Email,
        Phone,
        Address,
        PasswordHash
    FROM
        customers
    WHERE
        CustomerID = ?
');

$s->bind_param('i', $id);

$s->execute();

$c = $s->get_result()->fetch_assoc();

/* Kiem tra tai khoan ton tai */

if (!$c) {
    redirect('/logout.php');
}

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Kiem tra bao mat CSRF */

    verify_csrf();

    if (isset($_POST['profile'])) {

        /* Lay du lieu tu form */

        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        /* Kiem tra tinh hop le cua du lieu */

        if (
            $name === ''
            || strlen($name) > 100
            || strlen($phone) > 20
            || strlen($address) > 200
        ) {

            $msg = 'Thông tin không hợp lệ hoặc quá dài.';

        } else {

            /* Cap nhat thong tin khach hang */

            $u = $conn->prepare('
                UPDATE customers
                SET
                    CustomerName = ?,
                    Phone = ?,
                    Address = ?
                WHERE
                    CustomerID = ?
            ');

            $u->bind_param(
                'sssi',
                $name,
                $phone,
                $address,
                $id
            );

            $u->execute();

            /* Cap nhat thong tin Session */

            $_SESSION['customer_name'] = $name;

            /* Thong bao va chuyen huong */

            flash('account', 'Đã cập nhật hồ sơ.');

            redirect('/account.php');

        }

    }

    elseif (isset($_POST['password'])) {

        /* Lay mat khau tu form */

        $old = $_POST['old'] ?? '';
        $new = $_POST['new'] ?? '';

        /* Kiem tra mat khau */

        if (
            !password_verify(
                $old,
                $c['PasswordHash'] ?? ''
            )
            || strlen($new) < 8
            || strlen($new) > 72
            || $new !== ($_POST['confirm'] ?? '')
        ) {

            $msg = 'Kiểm tra mật khẩu hiện tại, mật khẩu mới (8–72 byte) và xác nhận.';

        } else {

            /* Bam mat khau moi */

            $hash = password_hash(
                $new,
                PASSWORD_DEFAULT
            );

            /* Cap nhat mat khau trong co so du lieu */

            $u = $conn->prepare('
                UPDATE customers
                SET
                    PasswordHash = ?
                WHERE
                    CustomerID = ?
            ');

            $u->bind_param(
                'si',
                $hash,
                $id
            );

            $u->execute();

            /* Tao lai Session ID de tang bao mat */

            session_regenerate_id(true);

            /* Thong bao va chuyen huong */

            flash('account', 'Đã đổi mật khẩu.');

            redirect('/account.php');

        }

    }

}

$msg = $msg ?: flash('account');

$pageTitle = 'Tài khoản';

require '/var/www/src/includes/frontend/header.php';
require '/var/www/src/includes/frontend/navbar.php';

?>

<main class="page-shell">

    <h1>Tài khoản của tôi.</h1>

    <!-- Hien thi thong bao -->

    <?php if ($msg): ?>

        <div class="alert alert-info">
            <?= e($msg) ?>
        </div>

    <?php endif; ?>

    <div class="checkout-layout">

        <section class="admin-panel">

            <h2>Hồ sơ cá nhân</h2>

            <form method="post" class="stack-form">

                <?= csrf_field() ?>

                <!-- Ho va ten -->

                <label>

                    Họ tên

                    <input
                        class="form-control"
                        name="name"
                        maxlength="100"
                        required
                        value="<?= e($c['CustomerName']) ?>"
                    >

                </label>

                <!-- Dia chi Email -->

                <label>

                    Email

                    <input
                        class="form-control"
                        readonly
                        value="<?= e($c['Email']) ?>"
                    >

                </label>

                <!-- So dien thoai -->

                <label>

                    Điện thoại

                    <input
                        class="form-control"
                        name="phone"
                        maxlength="20"
                        value="<?= e($c['Phone']) ?>"
                    >

                </label>

                <!-- Dia chi khach hang -->

                <label>

                    Địa chỉ

                    <textarea
                        class="form-control"
                        name="address"
                        maxlength="200"
                    ><?= e($c['Address']) ?></textarea>

                </label>

                <!-- Nut luu ho so -->

                <button
                    class="ds-button"
                    name="profile"
                >
                    Lưu hồ sơ
                </button>

            </form>

        </section>

        <section class="admin-panel">

            <h2>Đổi mật khẩu</h2>

            <form method="post" class="stack-form">

                <?= csrf_field() ?>


                <!-- Danh sach truong nhap mat khau -->

                <?php foreach ([

                    'old' => 'Mật khẩu hiện tại',

                    'new' => 'Mật khẩu mới',

                    'confirm' => 'Xác nhận mật khẩu'

                ] as $k => $v): ?>

                    <label>

                        <?= e($v) ?>

                        <input
                            class="form-control"
                            type="password"
                            name="<?= $k ?>"
                            required
                        >

                    </label>

                <?php endforeach; ?>


                <!-- Nut doi mat khau -->

                <button
                    class="ds-button"
                    name="password"
                >
                    Đổi mật khẩu
                </button>

            </form>

        </section>

    </div>

</main>

<?php

require '/var/www/src/includes/frontend/footer.php';

?>
