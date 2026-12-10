<?php
/**
 * Kết nối Database và các hàm truy vấn PDO cơ bản (phong cách DuAnMau)
 * Database: dtd_shop_en
 */

/**
 * Tạo và trả về kết nối PDO tới MySQL (dùng chung 1 kết nối trong mỗi request)
 */
function pdo_get_connection()
{
    static $conn = null;

    if ($conn === null) {
        $host     = '127.0.0.1';
        $port     = '3306';
        $dbname   = 'dtd_shop_en';
        $username = 'root';
        $password = '';

        try {
            $dburl = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
            $conn  = new PDO($dburl, $username, $password);

            // Bật chế độ báo lỗi ngoại lệ và mặc định trả về mảng kết hợp
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Lỗi kết nối database: ' . $e->getMessage());
            die('Không thể kết nối database.');
        }
    }

    return $conn;
}

/**
 * Chuẩn hóa danh sách tham số truyền vào các hàm pdo_*
 * Hỗ trợ cả 2 cách gọi:
 *   - Truyền rời từng tham số: pdo_query($sql, $a, $b)
 *   - Truyền 1 mảng tham số:   pdo_query($sql, [$a, $b])
 */
function pdo_normalize_args($allArgs)
{
    $params = array_slice($allArgs, 1);

    if (count($params) === 1 && is_array($params[0])) {
        return $params[0];
    }

    return $params;
}

/**
 * Thực thi câu lệnh INSERT, UPDATE, DELETE
 * Trả về true nếu thành công
 */
function pdo_execute($sql)
{
    $params = pdo_normalize_args(func_get_args());
    $conn   = pdo_get_connection();
    $stmt   = $conn->prepare($sql);

    return $stmt->execute($params);
}

/**
 * Thực thi câu lệnh INSERT và trả về ID vừa thêm
 */
function pdo_execute_return_id($sql)
{
    $params = pdo_normalize_args(func_get_args());
    $conn   = pdo_get_connection();
    $stmt   = $conn->prepare($sql);
    $stmt->execute($params);

    return (int) $conn->lastInsertId();
}

/**
 * Thực thi câu lệnh SELECT lấy nhiều dòng dữ liệu
 * Trả về mảng các bản ghi (mảng rỗng nếu không có dữ liệu)
 */
function pdo_query($sql)
{
    $params = pdo_normalize_args(func_get_args());
    $conn   = pdo_get_connection();
    $stmt   = $conn->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Thực thi câu lệnh SELECT lấy 1 dòng dữ liệu duy nhất
 * Trả về mảng thông tin bản ghi hoặc null nếu không tìm thấy
 */
function pdo_query_one($sql)
{
    $params = pdo_normalize_args(func_get_args());
    $conn   = pdo_get_connection();
    $stmt   = $conn->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

/**
 * Thực thi câu lệnh SELECT lấy 1 giá trị duy nhất (VD: COUNT(*), SUM(...))
 * Trả về giá trị đó hoặc null nếu không có dòng nào
 */
function pdo_query_value($sql)
{
    $params = pdo_normalize_args(func_get_args());
    $conn   = pdo_get_connection();
    $stmt   = $conn->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();

    return $value !== false ? $value : null;
}

// Giữ biến $pdo để tương thích với các file Router hiện tại
$pdo = pdo_get_connection();
