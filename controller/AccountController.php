<?php
/**
 * Controller Quản lý thông tin tài khoản cá nhân phía Khách hàng (Client)
 */
include_once __DIR__ . '/../model/Category.php';
include_once __DIR__ . '/../model/User.php';

class AccountController
{
    /**
     * Hiển thị trang thông tin cá nhân (/account)
     */
    public function profile()
    {
        requireClientLogin();

        $sessionUser   = viewGetUser();
        $userId        = (int) ($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);
        $user          = getUserById($userId);
        $navCategories = getVisibleCategories();

        if (!$user) {
            unset($_SESSION['user']);
            setFlash('danger', 'Tài khoản không tồn tại, vui lòng đăng nhập lại.');
            header('Location: ' . viewUrl('/login'));
            exit;
        }

        $pageTitle = 'Thông tin tài khoản | ' . APP_NAME;

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/account/profile.php';
        include APP_PATH . '/client/layout/footer.php';
    }

    /**
     * Hiển thị form chỉnh sửa thông tin cá nhân & đổi mật khẩu (/account/edit)
     */
    public function edit()
    {
        requireClientLogin();

        $sessionUser   = viewGetUser();
        $userId        = (int) ($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);
        $user          = getUserById($userId);
        $navCategories = getVisibleCategories();

        if (!$user) {
            unset($_SESSION['user']);
            setFlash('danger', 'Tài khoản không tồn tại, vui lòng đăng nhập lại.');
            header('Location: ' . viewUrl('/login'));
            exit;
        }

        $pageTitle = 'Cập nhật hồ sơ & Đổi mật khẩu | ' . APP_NAME;

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/account/edit.php';
        include APP_PATH . '/client/layout/footer.php';
    }

    /**
     * Xử lý cập nhật hồ sơ cá nhân và đổi mật khẩu (/account/update)
     */
    public function update()
    {
        requireClientLogin();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/account/edit'));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ, vui lòng thử lại.');
            header('Location: ' . viewUrl('/account/edit'));
            exit;
        }

        $sessionUser = viewGetUser();
        $userId      = (int) ($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);
        $user        = getUserById($userId);

        if (!$user) {
            unset($_SESSION['user']);
            setFlash('danger', 'Không tìm thấy tài khoản.');
            header('Location: ' . viewUrl('/login'));
            exit;
        }

        $fullName           = trim((string) ($_POST['full_name'] ?? ''));
        $phone              = trim((string) ($_POST['phone'] ?? ''));
        $address            = trim((string) ($_POST['address'] ?? ''));
        $currentPassword    = (string) ($_POST['current_password'] ?? '');
        $newPassword        = (string) ($_POST['new_password'] ?? '');
        $confirmNewPassword = (string) ($_POST['confirm_new_password'] ?? '');

        if ($fullName === '' || mb_strlen($fullName, 'UTF-8') > 150) {
            setFlash('danger', 'Họ và tên không được để trống (tối đa 150 ký tự).');
            header('Location: ' . viewUrl('/account/edit'));
            exit;
        }

        // Kiểm tra đổi mật khẩu nếu người dùng có nhập vào bất kỳ ô mật khẩu nào
        $wantChangePassword = ($currentPassword !== '' || $newPassword !== '' || $confirmNewPassword !== '');
        if ($wantChangePassword) {
            if ($currentPassword === '' || !password_verify($currentPassword, $user['password_hash'])) {
                setFlash('danger', 'Mật khẩu hiện tại không chính xác.');
                header('Location: ' . viewUrl('/account/edit'));
                exit;
            }

            if (strlen($newPassword) < 6) {
                setFlash('danger', 'Mật khẩu mới phải có ít nhất 6 ký tự.');
                header('Location: ' . viewUrl('/account/edit'));
                exit;
            }

            if ($newPassword !== $confirmNewPassword) {
                setFlash('danger', 'Mật khẩu mới xác nhận không khớp.');
                header('Location: ' . viewUrl('/account/edit'));
                exit;
            }
        }

        // Lưu thông tin hồ sơ
        updateUserProfile($userId, $fullName, $phone !== '' ? $phone : null, $address !== '' ? $address : null);

        // Cập nhật tên mới vào SESSION để thanh header hiển thị ngay
        $_SESSION['user']['full_name'] = $fullName;

        // Cập nhật mật khẩu mới nếu có yêu cầu
        if ($wantChangePassword) {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            updateUserPassword($userId, $newHash);
            setFlash('success', 'Cập nhật hồ sơ và đổi mật khẩu thành công!');
        } else {
            setFlash('success', 'Cập nhật thông tin cá nhân thành công!');
        }

        header('Location: ' . viewUrl('/account'));
        exit;
    }
}
