<?php

require_once '/var/www/src/config/app.php';
require_once '/var/www/src/config/database.php';

/* Quan tri vien da dang nhap */

if (!empty($_SESSION['admin_id'])) {
    redirect('/admin/index.php');
}

/* Nhan vien da dang nhap */

if (!empty($_SESSION['staff_id'])) {
    redirect('/admin/staff-home.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Kiem tra bao mat CSRF */

    verify_csrf();

    /* Lay thong tin dang nhap */

    $email = trim($_POST['email'] ?? '');

    $pass = (string) ($_POST['password'] ?? '');

    $st = $conn->prepare("
        SELECT
            AdminID,
            FullName,
            PasswordHash
        FROM
            admins
        WHERE
            Email = ?
            AND IsActive = 1
        LIMIT 1
    ");

    $st->bind_param('s', $email);

    $st->execute();

    $a = $st->get_result()->fetch_assoc();

    $st->close();

    if ($a && password_verify($pass, $a['PasswordHash'])) {

        /* Tao lai Session ID */

        session_regenerate_id(true);

        /* Luu thong tin quan tri vien */

        $_SESSION['admin_id'] = (int) $a['AdminID'];

        $_SESSION['admin_name'] = $a['FullName'];

        /* Xac dinh trang chuyen huong */

        $to = $_SESSION['admin_redirect']
            ?? '/admin/index.php';

        unset($_SESSION['admin_redirect']);

        /* Chuyen huong den trang quan tri */

        redirect($to);

    } else {

        $st = $conn->prepare('
            SELECT
                StaffID,
                FullName,
                PasswordHash
            FROM
                staff_accounts
            WHERE
                Email = ?
                AND IsActive = 1
        ');

        $st->bind_param('s', $email);

        $st->execute();

        $a = $st->get_result()->fetch_assoc();

        if ($a && password_verify($pass, $a['PasswordHash'])) {

            /* Tao lai Session ID */

            session_regenerate_id(true);

            /* Xoa phien quan tri vien */

            unset($_SESSION['admin_id']);

            /* Luu thong tin nhan vien */

            $_SESSION['staff_id'] = (int) $a['StaffID'];

            $_SESSION['admin_name'] = $a['FullName'];

            /* Chuyen huong den khong gian lam viec */

            redirect('/admin/staff-home.php');

        }

        $error = 'Email hoặc mật khẩu không chính xác.';

    }

}

$pageTitle = 'Đăng nhập quản trị / nhân viên';

require_once '/var/www/src/includes/frontend/header.php';

?>

<main class="auth-shell">

    <section class="auth-card">

        <!-- Thuong hieu cua hang -->

        <a class="brand-mark" href="/">

             <span>commerce</span>

        </a>

        <!-- Tieu de trang dang nhap -->

        <p class="eyebrow">
            KHU VỰC QUẢN TRỊ
        </p>

        <h1>Chào mừng trở lại.</h1>

        <p class="muted">
            Đăng nhập để quản lý cửa hàng.
        </p>

        <?php if ($error): ?>

            <div class="alert alert-danger">

                <?= e($error) ?>

            </div>

        <?php endif; ?>

        <form method="post" class="stack-form">

            <!-- Bao mat CSRF -->

            <?= csrf_field() ?>

            <!-- Dia chi Email -->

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

            <!-- Mat khau -->

            <label>

                Mật khẩu

                <input
                    class="form-control"
                    type="password"
                    name="password"
                    required
                >

            </label>

            <!-- Nut dang nhap -->

            <button class="ds-button w-100">

                Đăng nhập quản trị / nhân viên

            </button>

        </form>

        <!-- Huong dan tai khoan khoi tao -->

        <p class="small muted mt-3">

            Tài khoản khởi tạo trong README.
            Đổi mật khẩu trước khi triển khai thật.

        </p>

    </section>

</main>

<?php

require_once '/var/www/src/includes/frontend/footer.php';

?>
