<?php


$flash      = viewGetFlash();
$activeMenu = $activeMenu ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= viewE($pageTitle ?? 'Nhân viên | ' . APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= viewAsset('css/dashboard.css') ?>" rel="stylesheet">
</head>
<body>
<div class="d-flex flex-column flex-lg-row dashboard-wrapper">
    <!-- SIDEBAR NHÂN VIÊN (chỉ hiển thị chức năng được phép) -->
    <aside class="dashboard-sidebar p-3 d-flex flex-column">
        <div class="brand-box pb-3 mb-3 d-flex align-items-center justify-content-between gap-2">
            <a href="<?= viewUrl('/employee') ?>" class="text-white text-decoration-none fw-bold fs-5 d-inline-flex align-items-center flex-wrap gap-1">
                <span><i class="bi bi-phone-fill text-danger me-2"></i><?= viewE(APP_NAME) ?></span>
                <span class="ui-style-2 badge bg-primary ms-1">NHÂN VIÊN</span>
            </a>
            <button
                class="btn btn-outline-light btn-sm d-lg-none dashboard-menu-toggle"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#employeeSidebarNav"
                aria-controls="employeeSidebarNav"
                aria-expanded="false"
                aria-label="Mở menu nhân viên"
            >
                <i class="bi bi-list fs-5"></i>
            </button>
        </div>

        <div id="employeeSidebarNav" class="collapse d-lg-flex flex-column flex-grow-1 dashboard-sidebar-nav-collapse">
            <nav class="nav flex-column flex-grow-1">
                <a class="nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= viewUrl('/employee') ?>">
                    <i class="bi bi-speedometer2 me-2"></i>Tổng quan công việc
                </a>
                <a class="nav-link <?= $activeMenu === 'orders' ? 'active' : '' ?>" href="<?= viewUrl('/employee/orders') ?>">
                    <i class="bi bi-clipboard-check me-2"></i>Đơn hàng được giao
                </a>
                <a class="nav-link <?= $activeMenu === 'reviews' ? 'active' : '' ?>" href="<?= viewUrl('/employee/reviews') ?>">
                    <i class="bi bi-chat-left-text me-2"></i>Đánh giá khách hàng
                </a>
            </nav>

            <div class="border-top border-secondary pt-3 mt-3">
                <a class="nav-link" href="<?= viewUrl('/') ?>">
                    <i class="bi bi-shop me-2"></i>Xem trang bán hàng
                </a>
                <form action="<?= viewUrl('/logout') ?>" method="POST" class="mt-1">
                    <?= viewCsrfField() ?>
                    <button type="submit" class="btn btn-outline-light btn-sm w-100 text-start">
                        <i class="bi bi-box-arrow-right me-2"></i>Đăng xuất
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- KHU VỰC NỘI DUNG CHÍNH -->
    <div class="dashboard-main d-flex flex-column">
        <header class="dashboard-topbar px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="fw-semibold text-secondary small dashboard-topbar-subtitle">
                Khu vực xử lý đơn hàng dành cho Nhân viên <?= viewE(APP_NAME) ?>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary">NHÂN VIÊN</span>
                <span class="fw-semibold small"><?= viewE($currentUser['full_name'] ?? '') ?></span>
            </div>
        </header>

        <main class="p-4 flex-grow-1">
            <?php if ($flash): ?>
                <div class="alert alert-<?= viewE($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                    <?= viewE($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            <?php endif; ?>

            