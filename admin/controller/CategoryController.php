<?php
/**
 * Controller Quản lý Danh mục phía Admin
 */
include_once __DIR__ . '/../model/Category.php';

class CategoryController
{
    /**
     * Hiển thị danh sách danh mục có tìm kiếm và phân trang
     */
    public function index()
    {
        $keyword    = trim((string) ($_GET['keyword'] ?? ''));
        $categories = getAllCategories($keyword);

        // Phân trang (10 danh mục / trang)
        $perPage     = 10;
        $totalItems  = count($categories);
        $totalPages  = max(1, (int) ceil($totalItems / $perPage));
        $currentPage = max(1, (int) ($_GET['page'] ?? 1));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset     = ($currentPage - 1) * $perPage;
        $categories = array_slice($categories, $offset, $perPage);

        $pageTitle   = 'Quản lý danh mục | ' . APP_NAME;
        $activeMenu  = 'categories';
        $currentUser = viewGetUser();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/categories/index.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Hiển thị form thêm danh mục mới
     */
    public function create()
    {
        $pageTitle   = 'Thêm danh mục | ' . APP_NAME;
        $activeMenu  = 'categories';
        $currentUser = viewGetUser();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/categories/create.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Xử lý lưu danh mục mới
     */
    public function store()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/admin/categories'));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ.');
            header('Location: ' . viewUrl('/admin/categories/create'));
            exit;
        }

        $name        = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $status      = ((string) ($_POST['status'] ?? '1') === '0') ? 0 : 1;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 150) {
            setFlash('danger', 'Vui lòng nhập tên danh mục hợp lệ (tối đa 150 ký tự).');
            header('Location: ' . viewUrl('/admin/categories/create'));
            exit;
        }

        $slug = createUniqueCategorySlug($name);
        createCategory($name, $slug, $status, $description !== '' ? $description : null);

        setFlash('success', 'Thêm danh mục thành công!');
        header('Location: ' . viewUrl('/admin/categories'));
        exit;
    }

    /**
     * Hiển thị form sửa danh mục
     */
    public function edit($id)
    {
        $category = getCategoryById($id);
        if (!$category) {
            setFlash('danger', 'Không tìm thấy danh mục.');
            header('Location: ' . viewUrl('/admin/categories'));
            exit;
        }

        $pageTitle   = 'Sửa danh mục | ' . APP_NAME;
        $activeMenu  = 'categories';
        $currentUser = viewGetUser();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/categories/edit.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Xử lý cập nhật danh mục
     */
    public function update($id)
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/admin/categories'));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ.');
            header('Location: ' . viewUrl('/admin/categories/edit/' . (int) $id));
            exit;
        }

        if (!getCategoryById($id)) {
            setFlash('danger', 'Không tìm thấy danh mục.');
            header('Location: ' . viewUrl('/admin/categories'));
            exit;
        }

        $name        = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $status      = ((string) ($_POST['status'] ?? '1') === '0') ? 0 : 1;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 150) {
            setFlash('danger', 'Vui lòng nhập tên danh mục hợp lệ (tối đa 150 ký tự).');
            header('Location: ' . viewUrl('/admin/categories/edit/' . (int) $id));
            exit;
        }

        $slug = createUniqueCategorySlug($name, $id);
        updateCategory($id, $name, $slug, $status, $description !== '' ? $description : null);

        setFlash('success', 'Cập nhật danh mục thành công!');
        header('Location: ' . viewUrl('/admin/categories'));
        exit;
    }

    /**
     * Xử lý xóa danh mục (chặn nếu danh mục đang chứa sản phẩm)
     */
    public function delete()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/admin/categories'));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ.');
            header('Location: ' . viewUrl('/admin/categories'));
            exit;
        }

        $categoryId = (int) ($_POST['category_id'] ?? 0);
        if ($categoryId <= 0 || !getCategoryById($categoryId)) {
            setFlash('danger', 'Không tìm thấy danh mục.');
            header('Location: ' . viewUrl('/admin/categories'));
            exit;
        }

        if (countProductsInCategory($categoryId) > 0) {
            setFlash('danger', 'Không thể xóa danh mục đang có sản phẩm. Vui lòng ẩn danh mục thay vì xóa.');
            header('Location: ' . viewUrl('/admin/categories'));
            exit;
        }

        if (deleteCategory($categoryId)) {
            setFlash('success', 'Đã xóa danh mục thành công!');
        } else {
            setFlash('danger', 'Không thể xóa danh mục (danh mục đang có sản phẩm hoặc không tồn tại).');
        }
        header('Location: ' . viewUrl('/admin/categories'));
        exit;
    }
}
