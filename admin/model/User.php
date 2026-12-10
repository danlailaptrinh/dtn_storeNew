<?php
/**
 * Model Quản lý Người dùng & Nhân viên phía Admin
 * Bảng sử dụng: users, roles
 */
require_once __DIR__ . '/../../config/pdo.php';

/**
 * Lấy danh sách tất cả tài khoản (kèm tìm kiếm từ khóa và lọc theo vai trò)
 */
function getAllAdminUsers($keyword = '', $roleFilter = '')
{
    $sql = "SELECT
                u.user_id AS id,
                u.role_id,
                u.full_name,
                u.email,
                u.phone,
                u.address,
                CASE WHEN u.status IN ('1', 'hoat_dong') THEN 1 ELSE 0 END AS status,
                u.created_at,
                r.role_name
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.role_id
            WHERE 1 = 1";

    $params = [];

    if ($keyword !== '') {
        $sql     .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
        $like     = '%' . $keyword . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if ($roleFilter !== '') {
        $sql     .= " AND r.role_name = ?";
        $params[] = $roleFilter;
    }

    $sql .= " ORDER BY u.user_id DESC";

    return pdo_query($sql, $params);
}

/**
 * Lấy danh sách tất cả vai trò (admin, employee, customer)
 */
function getAllRoles()
{
    $sql = "SELECT role_id AS id, role_name AS name, description
            FROM roles
            ORDER BY role_id ASC";

    return pdo_query($sql);
}

/**
 * Lấy thông tin chi tiết 1 tài khoản theo ID
 */
function getAdminUserById($id)
{
    $sql = "SELECT
                u.user_id AS id,
                u.role_id,
                u.full_name,
                u.email,
                u.phone,
                u.address,
                CASE WHEN u.status IN ('1', 'hoat_dong') THEN 1 ELSE 0 END AS status,
                u.created_at,
                r.role_name
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.role_id
            WHERE u.user_id = ?
            LIMIT 1";

    return pdo_query_one($sql, (int) $id);
}

/**
 * Kiểm tra email đã tồn tại trong bảng users hay chưa
 */
function adminUserEmailExists($email)
{
    $sql = "SELECT COUNT(*) FROM users WHERE email = ?";
    return (int) pdo_query_value($sql, $email) > 0;
}

/**
 * Tạo tài khoản người dùng / nhân viên mới từ Admin
 */
function createAdminUser($data)
{
    $sql = "INSERT INTO users
                (role_id, full_name, email, password_hash, phone, address, status)
            VALUES
                (?, ?, ?, ?, ?, ?, '1')";

    return pdo_execute_return_id(
        $sql,
        (int) $data['role_id'],
        $data['full_name'],
        $data['email'],
        $data['password_hash'],
        ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
        ($data['address'] ?? '') !== '' ? $data['address'] : null
    );
}

/**
 * Cập nhật vai trò phân quyền cho tài khoản
 */
function updateAdminUserRole($userId, $roleId)
{
    $sql = "UPDATE users SET role_id = ? WHERE user_id = ?";
    return pdo_execute($sql, (int) $roleId, (int) $userId);
}

/**
 * Lấy trạng thái hiện tại của tài khoản theo ID (trả về null nếu không tồn tại)
 */
function getAdminUserStatusById($userId)
{
    $sql    = "SELECT status FROM users WHERE user_id = ? LIMIT 1";
    $status = pdo_query_value($sql, (int) $userId);

    return $status !== null ? (string) $status : null;
}

/**
 * Cập nhật trạng thái tài khoản ('1' = hoạt động, '0' = đã khóa)
 */
function updateAdminUserStatus($userId, $status)
{
    $sql = "UPDATE users SET status = ? WHERE user_id = ?";
    return pdo_execute($sql, (string) $status, (int) $userId);
}
