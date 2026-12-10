<?php
/**
 * Controller Xác thực tài khoản (Đăng nhập, Đăng ký, Đăng xuất)
 */
include_once __DIR__ . '/../model/Category.php';
include_once __DIR__ . '/../model/User.php';

class AuthController
{
    /**
     * Hiển thị trang đăng nhập
     */
    public function loginForm()
    {
        if (isLoggedIn()) {
            header('Location: ' . viewUrl('/'));
            exit;
        }

        $pageTitle     = 'Đăng nhập | ' . APP_NAME;
        $navCategories = getVisibleCategories();

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/auth/login.php';
        include APP_PATH . '/client/layout/footer.php';
    }

    /**
     * Hiển thị trang đăng ký
     */
    public function registerForm()
    {
        if (isLoggedIn()) {
            header('Location: ' . viewUrl('/'));
            exit;
        }

        $pageTitle     = 'Đăng ký | ' . APP_NAME;
        $navCategories = getVisibleCategories();

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/auth/register.php';
        include APP_PATH . '/client/layout/footer.php';
    }

    /**
     * Xử lý đăng ký tài khoản khách hàng mới
     */
    public function register()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/register'));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ, vui lòng thử lại.');
            header('Location: ' . viewUrl('/register'));
            exit;
        }

        $fullName        = trim((string) ($_POST['full_name'] ?? ''));
        $email           = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
        $phone           = trim((string) ($_POST['phone'] ?? ''));
        $address         = trim((string) ($_POST['address'] ?? ''));
        $password        = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        // Kiểm tra dữ liệu đầu vào
        if ($fullName === '' || $email === '' || $phone === '' || $password === '' || $confirmPassword === '') {
            setFlash('danger', 'Vui lòng nhập đầy đủ thông tin bắt buộc.');
            header('Location: ' . viewUrl('/register'));
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('danger', 'Email không hợp lệ.');
            header('Location: ' . viewUrl('/register'));
            exit;
        }

        if (getUserByEmail($email)) {
            setFlash('danger', 'Email đã được sử dụng.');
            header('Location: ' . viewUrl('/register'));
            exit;
        }

        if (strlen($password) < 6) {
            setFlash('danger', 'Mật khẩu phải có ít nhất 6 ký tự.');
            header('Location: ' . viewUrl('/register'));
            exit;
        }

        if ($password !== $confirmPassword) {
            setFlash('danger', 'Mật khẩu xác nhận không khớp.');
            header('Location: ' . viewUrl('/register'));
            exit;
        }

        // Mã hóa mật khẩu và lưu vào database
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $result = createCustomerUser(
                $fullName,
                $email,
                $passwordHash,
                $phone,
                $address !== '' ? $address : null
            );

            if ($result) {
                setFlash('success', 'Đăng ký thành công. Hãy đăng nhập để mua sắm.');
                header('Location: ' . viewUrl('/login'));
                exit;
            }
        } catch (PDOException $e) {
            error_log('Lỗi đăng ký: ' . $e->getMessage());
        }

        setFlash('danger', 'Đăng ký thất bại. Vui lòng thử lại.');
        header('Location: ' . viewUrl('/register'));
        exit;
    }

    /**
     * Xử lý đăng nhập cho cả Customer, Employee và Admin
     */
    public function login()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/login'));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ, vui lòng thử lại.');
            header('Location: ' . viewUrl('/login'));
            exit;
        }

        $email    = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            setFlash('danger', 'Vui lòng nhập email và mật khẩu.');
            header('Location: ' . viewUrl('/login'));
            exit;
        }

        $user = getUserByEmail($email);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            setFlash('danger', 'Email hoặc mật khẩu không chính xác.');
            header('Location: ' . viewUrl('/login'));
            exit;
        }

        // Kiểm tra tài khoản có đang bị khóa hay không
        $isActive = ($user['status'] === 'hoat_dong' || (int) $user['status'] === 1);
        if (!$isActive) {
            setFlash('danger', 'Tài khoản của bạn đã bị khóa.');
            header('Location: ' . viewUrl('/login'));
            exit;
        }

        // Lưu thông tin đăng nhập vào SESSION
        session_regenerate_id(true);
        $userId = (int) $user['user_id'];
        $_SESSION['user'] = [
            'id'        => $userId,
            'user_id'   => $userId,
            'full_name' => (string) $user['full_name'],
            'email'     => (string) $user['email'],
            'role_id'   => (int) $user['role_id'],
            'role_name' => (string) $user['role_name'],
        ];

        setFlash('success', 'Đăng nhập thành công.');

        // Chuyển hướng theo đúng vai trò tài khoản
        if ($user['role_name'] === 'admin') {
            header('Location: ' . viewUrl('/admin'));
        } elseif ($user['role_name'] === 'employee') {
            header('Location: ' . viewUrl('/employee'));
        } else {
            header('Location: ' . viewUrl('/'));
        }
        exit;
    }

    /**
     * Xử lý đăng xuất
     */
    public function logout()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/'));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu đăng xuất không hợp lệ.');
            header('Location: ' . viewUrl('/'));
            exit;
        }

        unset($_SESSION['user']);
        session_regenerate_id(true);

        setFlash('success', 'Đã đăng xuất thành công.');
        header('Location: ' . viewUrl('/'));
        exit;
    }
}
