<?php

require '/var/www/src/config/admin-auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Kiem tra bao mat CSRF */

    verify_csrf();

    /* Lay thong tin nhan vien */

    $id = (int) ($_POST['id'] ?? 0);

    $name = trim($_POST['name'] ?? '');

    $email = trim($_POST['email'] ?? '');

    $r = $_POST['role'] ?? '';

    $pass = $_POST['password'] ?? '';

    $active = isset($_POST['active']) ? 1 : 0;

    if (
        !$name
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || !in_array($r, ['sales', 'warehouse'], true)
        || (!$id && strlen($pass) < 10)
        || ($pass !== '' && strlen($pass) < 10)
    ) {

        $error = 'Thông tin không hợp lệ; mật khẩu tối thiểu 10 ký tự.';

    } else {

        try {

            if ($id) {

                $s = $conn->prepare('
                    UPDATE staff_accounts
                    SET
                        FullName = ?,
                        Email = ?,
                        Role = ?,
                        IsActive = ?
                    WHERE
                        StaffID = ?
                ');

                $s->bind_param(
                    'sssii',
                    $name,
                    $email,
                    $r,
                    $active,
                    $id
                );

                $s->execute();

                if ($pass !== '') {

                    /* Bam mat khau moi */

                    $h = password_hash(
                        $pass,
                        PASSWORD_DEFAULT
                    );


                    /* Cap nhat mat khau vao co so du lieu */

                    $s = $conn->prepare('
                        UPDATE staff_accounts
                        SET PasswordHash = ?
                        WHERE StaffID = ?
                    ');

                    $s->bind_param(
                        'si',
                        $h,
                        $id
                    );

                    $s->execute();

                }

            }

            else {

                /* Bam mat khau */

                $h = password_hash(
                    $pass,
                    PASSWORD_DEFAULT
                );

                $s = $conn->prepare('
                    INSERT INTO staff_accounts (
                        FullName,
                        Email,
                        Role,
                        IsActive,
                        PasswordHash
                    )
                    VALUES (?, ?, ?, ?, ?)
                ');

                $s->bind_param(
                    'sssis',
                    $name,
                    $email,
                    $r,
                    $active,
                    $h
                );

                $s->execute();

            }

            redirect('/admin/staff.php');

        }

        catch (mysqli_sql_exception $ex) {

            $error = 'Không lưu được tài khoản. Kiểm tra email trùng.';

        }

    }

}

$rows = $conn->query('
    SELECT
        StaffID,
        FullName,
        Email,
        Role,
        IsActive
    FROM
        staff_accounts
    ORDER BY
        StaffID
')->fetch_all(MYSQLI_ASSOC);

/* Luu danh sach day du de thong ke */

$all = $rows;

$q = trim($_GET['q'] ?? '');

$filter = $_GET['role'] ?? '';

/* Loc danh sach theo tu khoa va vai tro */

$rows = array_values(
    array_filter(
        $rows,
        fn($a) => (
            $q === ''
            || stripos(
                $a['FullName'] . ' ' . $a['Email'],
                $q
            ) !== false
        )
        && (
            $filter === ''
            || $a['Role'] === $filter
        )
    )
);

$rows[] = [
    'StaffID' => 0,
    'FullName' => '',
    'Email' => '',
    'Role' => 'sales',
    'IsActive' => 1
];

$pageTitle = 'Quản lý nhân viên';

require '/var/www/src/includes/admin/header.php';
require '/var/www/src/includes/admin/navbar.php';

?>

<main class="admin-main">

    <h1>Quản lý tài khoản nhân viên</h1>

    <section class="metric-grid mb-4">

        <?php foreach ([

            'Tổng nhân viên' => count($all),

            'Đang hoạt động' => count(
                array_filter(
                    $all,
                    fn($a) => $a['IsActive']
                )
            ),

            'Bán hàng' => count(
                array_filter(
                    $all,
                    fn($a) => $a['Role'] === 'sales'
                )
            ),

            'Kho' => count(
                array_filter(
                    $all,
                    fn($a) => $a['Role'] === 'warehouse'
                )
            )

        ] as $label => $n): ?>

            <article class="metric-card">

                <span>
                    <?= e($label) ?>
                </span>

                <strong>
                    <?= e($n) ?>
                </strong>

            </article>

        <?php endforeach; ?>

    </section>

    <form
        class="admin-panel row g-2 mb-4"
        method="get"
    >

        <!-- Tim kiem theo ten hoac email -->

        <label class="col-md-6">

            Tìm nhân viên

            <input
                class="form-control"
                name="q"
                value="<?= e($q) ?>"
            >

        </label>

        <!-- Loc theo vai tro -->

        <label class="col-md-4">

            Vai trò

            <select
                class="form-select"
                name="role"
            >

                <option value="">
                    Tất cả
                </option>

                <option
                    value="sales"
                    <?= $filter === 'sales' ? 'selected' : '' ?>
                >
                    Bán hàng
                </option>

                <option
                    value="warehouse"
                    <?= $filter === 'warehouse' ? 'selected' : '' ?>
                >
                    Kho
                </option>

            </select>

        </label>

        <!-- Nut tim kiem -->

        <div class="col-md-2 align-self-end">

            <button class="btn btn-primary">
                Tìm kiếm
            </button>

        </div>

    </form>

    <?php if ($error): ?>

        <p class="alert alert-danger">
            <?= e($error) ?>
        </p>

    <?php endif; ?>

    <?php foreach ($rows as $a): ?>

        <section class="admin-panel mb-3">

            <!-- Tieu de bieu mau -->

            <h2>

                <?= $a['StaffID']
                    ? e($a['FullName'])
                    : 'Thêm nhân viên' ?>

            </h2>

            <form method="post" class="row g-2">

                <!-- Bao mat CSRF -->

                <?= csrf_field() ?>

                <!-- Ma nhan vien -->

                <input
                    type="hidden"
                    name="id"
                    value="<?= e($a['StaffID']) ?>"
                >

                <label class="col-md-3">

                    Họ tên

                    <input
                        class="form-control"
                        name="name"
                        value="<?= e($a['FullName']) ?>"
                        required
                    >

                </label>

                <label class="col-md-3">

                    Email

                    <input
                        class="form-control"
                        type="email"
                        name="email"
                        value="<?= e($a['Email']) ?>"
                        required
                    >

                </label>

                <label class="col-md-3">

                    Vai trò

                    <select
                        class="form-select"
                        name="role"
                    >

                        <option
                            value="sales"
                            <?= $a['Role'] === 'sales'
                                ? 'selected'
                                : '' ?>
                        >
                            Bán hàng
                        </option>

                        <option
                            value="warehouse"
                            <?= $a['Role'] === 'warehouse'
                                ? 'selected'
                                : '' ?>
                        >
                            Kho
                        </option>

                    </select>

                </label>

                <label class="col-md-3">

                    Mật khẩu mới

                    <input
                        class="form-control"
                        type="password"
                        name="password"
                        minlength="10"
                        <?= $a['StaffID'] ? '' : 'required' ?>
                    >

                </label>

                <label>

                    <input
                        type="checkbox"
                        name="active"
                        <?= $a['IsActive'] ? 'checked' : '' ?>
                    >

                    Hoạt động

                </label>

                <div>

                    <button class="ds-button">
                        Lưu
                    </button>

                </div>

            </form>

        </section>

    <?php endforeach; ?>

</main>

<?php

require '/var/www/src/includes/admin/footer.php';

?>
