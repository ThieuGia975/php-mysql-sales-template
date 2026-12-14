<header class="admin-topbar">

    <div class="admin-topbar-inner">

        <!-- Thuong hieu -->

        <a class="brand-mark" href="/admin/index.php">
            <span>Sales Management</span>
        </a>

        <span class="admin-context">
            Quản trị cửa hàng
        </span>


        <!-- Thong tin tai khoan -->

        <div class="admin-user">

            <span>
                <?= e($_SESSION['admin_name'] ?? 'Quản trị viên') ?>
            </span>

            <a href="/" target="_blank">
                Xem cửa hàng ↗
            </a>

            <a href="/admin/logout.php">
                Đăng xuất
            </a>

        </div>

    </div>

</header>

<nav class="admin-nav">

    <div class="admin-nav-inner">

        <!-- Khong gian lam viec nhan vien -->

        <?php if ($role !== 'admin'): ?>

            <a href="/admin/staff-home.php">
                Không gian làm việc
            </a>

        <?php endif; ?>


        <!-- Quan ly nhan vien -->

        <?php if ($role === 'admin'): ?>

            <a href="/admin/staff.php">
                Nhân viên
            </a>

        <?php endif; ?>


        <!-- Tong quan he thong -->

        <?php if (role_allows($role, '/admin/index.php')): ?>

            <a href="/admin/index.php">
                Tổng quan
            </a>

        <?php endif; ?>


        <!-- Quan ly san pham -->

        <?php if (role_allows($role, '/admin/products/')): ?>

            <a href="/admin/products/">
                Sản phẩm
            </a>

        <?php endif; ?>


        <!-- Quan ly danh muc -->

        <?php if (role_allows($role, '/admin/categories/')): ?>

            <a href="/admin/categories/">
                Danh mục
            </a>

        <?php endif; ?>


        <!-- Quan ly don hang -->

        <?php if (role_allows($role, '/admin/orders/')): ?>

            <a href="/admin/orders/">
                Đơn hàng
            </a>

        <?php endif; ?>


        <!-- Quan ly van chuyen -->

        <?php if (role_allows($role, '/admin/shippers/')): ?>

            <a href="/admin/shippers/">
                Vận chuyển
            </a>

        <?php endif; ?>


        <!-- Bao cao thong ke -->

        <?php if (role_allows($role, '/admin/reports.php')): ?>

            <a href="/admin/reports.php">
                Báo cáo
            </a>

        <?php endif; ?>

        <?php if (role_allows($role, '/admin/returns.php')): ?>

            <a href="/admin/returns.php">
                Đổi trả
            </a>

        <?php endif; ?>

        <?php if (role_allows($role, '/admin/coupons.php')): ?>

            <a href="/admin/coupons.php">
                Khuyến mãi
            </a>

        <?php endif; ?>

        <?php if (role_allows($role, '/admin/reviews.php')): ?>

            <a href="/admin/reviews.php">
                Đánh giá
            </a>

        <?php endif; ?>

        <?php if (role_allows($role, '/admin/customers.php')): ?>

            <a href="/admin/customers.php">
                Khách hàng
            </a>

        <?php endif; ?>

        <?php if (role_allows($role, '/admin/inventory.php')): ?>

            <a href="/admin/inventory.php">
                Tồn kho
            </a>

        <?php endif; ?>

        <?php if (role_allows($role, "/admin/stock-movements.php")): ?>

            <a href="/admin/stock-movements.php">
                Nhập / xuất kho
            </a>

        <?php endif; ?>

    </div>

</nav>

<div class="admin-workspace">
