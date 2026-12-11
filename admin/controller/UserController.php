<?php
/**
 * Controller Quản lý Người dùng, Nhân viên & Phân quyền phía Admin
 */
include_once __DIR__ . '/../model/User.php';

class UserController
{
    /**
     * Hiển thị danh sách người dùng có tìm kiếm, lọc vai trò và phân trang
     */
    public function index()
    {
        $keyword    = trim((string) ($_GET['keyword'] ?? ''));
        $roleFilter = trim((string) ($_GET['role'] ?? ''));

        $users = getAllAdminUsers($keyword, $roleFilter);
        $roles = getAllRoles();

        // Phân trang (10 tài khoản / trang)
        $perPage     = 10;
        $totalItems  = count($users);
        $totalPages  = max(1, (int) ceil($totalItems / $perPage));
        $currentPage = max(1, (int) ($_GET['page'] ?? 1));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset = ($currentPage - 1) * $perPage;
        $users  = array_slice($users, $offset, $perPage);

        $pageTitle     = 'Quản lý người dùng & Phân quyền | ' . APP_NAME;
        $activeMenu    = 'users';
        $currentUser   = viewGetUser();
        $currentUserId = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/users/index.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Hiển thị form tạo tài khoản nhân viên / người dùng mới
     */
    public function create()
    {
        $roles       = getAllRoles();
        $pageTitle   = 'Tạo tài khoản mới | ' . APP_NAME;
        $activeMenu  = 'users';
        $currentUser = viewGetUser();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/users/create.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Xử lý lưu tài khoản mới
     */
    public function store()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . viewUrl('/admin/users/create'));
            exit;
        }

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email    = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
        $phone    = trim((string) ($_POST['phone'] ?? ''));
        $address  = trim((string) ($_POST['address'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $roleId   = (int) ($_POST['role_id'] ?? 0);

        if ($fullName === '' || mb_strlen($fullName, 'UTF-8') > 150) {
            setFlash('danger', 'Vui lòng nhập họ và tên hợp lệ (tối đa 150 ký tự).');
            header('Location: ' . viewUrl('/admin/users/create'));
            exit;
        }

        if ($email === '' || mb_strlen($email, 'UTF-8') > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('danger', 'Email không hợp lệ.');
            header('Location: ' . viewUrl('/admin/users/create'));
            exit;
        }

        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{9,15}$/', $phone)) {
            setFlash('danger', 'Số điện thoại không hợp lệ.');
            header('Location: ' . viewUrl('/admin/users/create'));
            exit;
        }

        if ($address !== '' && mb_strlen($address, 'UTF-8') > 255) {
            setFlash('danger', 'Địa chỉ không được vượt quá 255 ký tự.');
            header('Location: ' . viewUrl('/admin/users/create'));
            exit;
        }

        if (adminUserEmailExists($email)) {
            setFlash('danger', 'Email này đã tồn tại trong hệ thống.');
            header('Location: ' . viewUrl('/admin/users/create'));
            exit;
        }

        if (trim($password) === '' || strlen($password) < 6 || strlen($password) > 72) {
            setFlash('danger', 'Mật khẩu phải từ 6 đến 72 ký tự và không được chỉ chứa khoảng trắng.');
            header('Location: ' . viewUrl('/admin/users/create'));
            exit;
        }

        $validRoleIds = array_map('intval', array_column(getAllRoles(), 'id'));
        if (!in_array($roleId, $validRoleIds, true)) {
            setFlash('danger', 'Vai trò phân quyền không hợp lệ.');
            header('Location: ' . viewUrl('/admin/users/create'));
            exit;
        }

        createAdminUser([
            'role_id'       => $roleId,
            'full_name'     => $fullName,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'phone'         => $phone,
            'address'       => $address,
        ]);

        setFlash('success', 'Tạo tài khoản mới thành công!');
        header('Location: ' . viewUrl('/admin/users'));
        exit;
    }

    /**
     * Hiển thị chi tiết tài khoản & form phân quyền
     */
    public function detail($id)
    {
        $targetUser = getAdminUserById($id);
        if (!$targetUser) {
            setFlash('danger', 'Không tìm thấy tài khoản.');
            header('Location: ' . viewUrl('/admin/users'));
            exit;
        }

        $roles         = getAllRoles();
        $pageTitle     = 'Chi tiết tài khoản | ' . APP_NAME;
        $activeMenu    = 'users';
        $currentUser   = viewGetUser();
        $currentUserId = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/users/detail.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Xử lý cập nhật vai trò phân quyền (chặn tự đổi quyền của chính mình)
     */
    public function updateRole()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . viewUrl('/admin/users'));
            exit;
        }

        $userId      = (int) ($_POST['user_id'] ?? 0);
        $roleId      = (int) ($_POST['role_id'] ?? 0);
        $currentUser = viewGetUser();
        $myId        = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);

        $targetUser = ($userId > 0) ? getAdminUserById($userId) : null;
        if (!$targetUser) {
            setFlash('danger', 'Không tìm thấy tài khoản.');
            header('Location: ' . viewUrl('/admin/users'));
            exit;
        }

        if ($userId === $myId) {
            setFlash('danger', 'Không thể tự thay đổi phân quyền của chính mình.');
            header('Location: ' . viewUrl('/admin/users/' . $userId));
            exit;
        }

        $roles        = getAllRoles();
        $selectedRole = null;
        foreach ($roles as $r) {
            if ((int) $r['id'] === $roleId) {
                $selectedRole = $r;
                break;
            }
        }
        if (!$selectedRole) {
            setFlash('danger', 'Vai trò được chọn không hợp lệ.');
            header('Location: ' . viewUrl('/admin/users/' . $userId));
            exit;
        }

        // Không cho phép hạ quyền nếu đây là tài khoản Admin đang hoạt động cuối cùng
        if (($targetUser['role_name'] ?? '') === 'admin' && $selectedRole['name'] !== 'admin' && countActiveAdmins($userId) < 1) {
            setFlash('danger', 'Không thể thay đổi vai trò của tài khoản Admin đang hoạt động cuối cùng trong hệ thống.');
            header('Location: ' . viewUrl('/admin/users/' . $userId));
            exit;
        }

        updateAdminUserRole($userId, $roleId);
        setFlash('success', 'Cập nhật phân quyền thành công!');
        header('Location: ' . viewUrl('/admin/users/' . $userId));
        exit;
    }

    /**
     * Khóa / Mở khóa tài khoản người dùng (chặn tự khóa chính mình)
     */
    public function toggleStatus()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . viewUrl('/admin/users'));
            exit;
        }

        $userId      = (int) ($_POST['user_id'] ?? 0);
        $currentUser = viewGetUser();
        $myId        = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);

        if ($userId <= 0) {
            setFlash('danger', 'Tài khoản không hợp lệ.');
            header('Location: ' . viewUrl('/admin/users'));
            exit;
        }

        if ($userId === $myId) {
            setFlash('danger', 'Không thể tự khóa tài khoản của chính mình.');
            header('Location: ' . viewUrl('/admin/users'));
            exit;
        }

        $targetUser = getAdminUserById($userId);
        if (!$targetUser) {
            setFlash('danger', 'Không tìm thấy tài khoản.');
            header('Location: ' . viewUrl('/admin/users'));
            exit;
        }

        $isActive  = ((int) $targetUser['status'] === 1);
        $newStatus = $isActive ? '0' : '1';

        // Không cho phép khóa tài khoản Admin đang hoạt động cuối cùng của hệ thống
        if ($newStatus === '0' && ($targetUser['role_name'] ?? '') === 'admin' && countActiveAdmins($userId) < 1) {
            setFlash('danger', 'Không thể khóa tài khoản Admin đang hoạt động cuối cùng trong hệ thống.');
            header('Location: ' . viewUrl('/admin/users'));
            exit;
        }

        updateAdminUserStatus($userId, $newStatus);

        setFlash('success', $newStatus === '0' ? 'Đã khóa tài khoản thành công!' : 'Đã mở khóa tài khoản thành công!');
        header('Location: ' . viewUrl('/admin/users'));
        exit;
    }
}
