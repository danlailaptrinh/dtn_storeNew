<?php
/**
 * Model Tài khoản phía Khách hàng (Client)
 * Bảng sử dụng: users, roles
 */
require_once __DIR__ . '/../config/pdo.php';

/**
 * Tìm người dùng theo địa chỉ email (kèm tên vai trò role_name)
 */
function getUserByEmail($email)
{
    $sql = "SELECT u.*, r.role_name
            FROM users u
            INNER JOIN roles r ON u.role_id = r.role_id
            WHERE u.email = ?
            LIMIT 1";

    return pdo_query_one($sql, $email);
}

/**
 * Lấy thông tin tài khoản theo user_id (kèm tên vai trò role_name)
 */
function getUserById($userId)
{
    $sql = "SELECT u.*, r.role_name
            FROM users u
            INNER JOIN roles r ON u.role_id = r.role_id
            WHERE u.user_id = ?
            LIMIT 1";

    return pdo_query_one($sql, (int) $userId);
}

/**
 * Lấy mã vai trò (role_id) từ tên vai trò (admin, employee, customer)
 */
function getRoleIdByName($roleName)
{
    $sql    = "SELECT role_id FROM roles WHERE role_name = ? LIMIT 1";
    $roleId = pdo_query_value($sql, $roleName);

    return $roleId !== null ? (int) $roleId : null;
}

/**
 * Tạo tài khoản khách hàng mới khi đăng ký
 * Lưu status = '1' (hoạt động) thống nhất với hệ thống quản trị
 */
function createCustomerUser($fullName, $email, $passwordHash, $phone, $address = null)
{
    $roleId = getRoleIdByName('customer');
    if ($roleId === null) {
        return false;
    }

    $sql = "INSERT INTO users
                (role_id, full_name, email, password_hash, phone, address, status)
            VALUES
                (?, ?, ?, ?, ?, ?, '1')";

    return pdo_execute($sql, $roleId, $fullName, $email, $passwordHash, $phone, $address);
}

/**
 * Cập nhật thông tin hồ sơ cá nhân của khách hàng
 */
function updateUserProfile($userId, $fullName, $phone, $address)
{
    $sql = "UPDATE users
            SET full_name = ?, phone = ?, address = ?
            WHERE user_id = ?";

    return pdo_execute($sql, $fullName, $phone, $address, (int) $userId);
}

/**
 * Cập nhật mật khẩu mới (đã được mã hóa bằng password_hash)
 */
function updateUserPassword($userId, $newPasswordHash)
{
    $sql = "UPDATE users
            SET password_hash = ?
            WHERE user_id = ?";

    return pdo_execute($sql, $newPasswordHash, (int) $userId);
}
