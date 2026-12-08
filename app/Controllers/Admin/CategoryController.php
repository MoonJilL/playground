<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Helpers\AdminAuth;
use App\Models\AdminCategoryModel;
use App\Models\AdminModel;
use PDOException;

class CategoryController extends BaseController
{
    public function index(): void
    {
        $admin = AdminAuth::requireAdmin();
        $model = new AdminCategoryModel();

        $this->render('admin/categories/index', [
            'pageTitle' => 'Manage Categories — Admin — ' . app_config('name'),
            'admin' => $admin,
            'categories' => $model->listAll(),
            'flash' => get_flash('admin_notice'),
            'pageStyles' => ['css/pages/admin.css'],
            'pageScripts' => ['js/pages/admin.js'],
        ], 'layouts/admin');
    }

    public function create(): void
    {
        $admin = AdminAuth::requireAdmin();

        $this->render('admin/categories/form', [
            'pageTitle' => 'Add Category — Admin — ' . app_config('name'),
            'admin' => $admin,
            'mode' => 'create',
            'category' => ['id' => 0, 'name' => '', 'slug' => '', 'description' => ''],
            'error' => null,
            'pageStyles' => ['css/pages/admin.css'],
            'pageScripts' => ['js/pages/admin.js'],
        ], 'layouts/admin');
    }

    public function store(): void
    {
        $admin = AdminAuth::requireAdmin();
        $model = new AdminCategoryModel();

        $input = $this->collectInput();

        if (!verify_csrf_token(isset($_POST['_token']) && is_string($_POST['_token']) ? $_POST['_token'] : null)) {
            $this->renderFormError($admin, 'create', $input, 'Security check failed. Please try again.', 403);
            return;
        }

        $validationError = $this->validateInput($model, $input, null);
        if ($validationError !== null) {
            $this->renderFormError($admin, 'create', $input, $validationError, 422);
            return;
        }

        $newId = $model->create((string) $input['name'], (string) $input['slug'], (string) $input['description']);

        $audit = new AdminModel();
        $audit->logAudit(
            (int) $admin['id'],
            'category.create',
            'category',
            $newId,
            sprintf('Created category "%s" (%s)', (string) $input['name'], (string) $input['slug'])
        );

        set_flash('admin_notice', [
            'type' => 'success',
            'message' => sprintf('Category "%s" created successfully.', (string) $input['name']),
        ]);

        redirect('/admin/categories');
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(array $params = []): void
    {
        $admin = AdminAuth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);

        $model = new AdminCategoryModel();
        $category = $id > 0 ? $model->findById($id) : null;

        if ($category === null) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $this->render('admin/categories/form', [
            'pageTitle' => 'Edit Category — Admin — ' . app_config('name'),
            'admin' => $admin,
            'mode' => 'edit',
            'category' => $category,
            'error' => null,
            'pageStyles' => ['css/pages/admin.css'],
            'pageScripts' => ['js/pages/admin.js'],
        ], 'layouts/admin');
    }

    /**
     * @param array<string, string> $params
     */
    public function update(array $params = []): void
    {
        $admin = AdminAuth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);

        $model = new AdminCategoryModel();
        $existing = $id > 0 ? $model->findById($id) : null;
        if ($existing === null) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $input = $this->collectInput();
        $input['id'] = $id;

        if (!verify_csrf_token(isset($_POST['_token']) && is_string($_POST['_token']) ? $_POST['_token'] : null)) {
            $this->renderFormError($admin, 'edit', $input, 'Security check failed. Please try again.', 403);
            return;
        }

        $validationError = $this->validateInput($model, $input, $id);
        if ($validationError !== null) {
            $this->renderFormError($admin, 'edit', $input, $validationError, 422);
            return;
        }

        $model->update($id, (string) $input['name'], (string) $input['slug'], (string) $input['description']);

        $audit = new AdminModel();
        $audit->logAudit(
            (int) $admin['id'],
            'category.update',
            'category',
            $id,
            sprintf('Updated category "%s" (%s)', (string) $input['name'], (string) $input['slug'])
        );

        set_flash('admin_notice', [
            'type' => 'success',
            'message' => sprintf('Category "%s" updated.', (string) $input['name']),
        ]);

        redirect('/admin/categories');
    }

    /**
     * @param array<string, string> $params
     */
    public function destroy(array $params = []): void
    {
        $admin = AdminAuth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);

        if (!verify_csrf_token(isset($_POST['_token']) && is_string($_POST['_token']) ? $_POST['_token'] : null)) {
            http_response_code(403);
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Security check failed.']);
            redirect('/admin/categories');
        }

        $model = new AdminCategoryModel();
        $category = $id > 0 ? $model->findById($id) : null;
        if ($category === null) {
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Category not found.']);
            redirect('/admin/categories');
        }

        $assignedGames = $model->countGames($id);
        if ($assignedGames > 0) {
            set_flash('admin_notice', [
                'type' => 'error',
                'message' => sprintf(
                    'Cannot delete category "%s" because %d game(s) still belong to it. Reassign those games first.',
                    (string) $category['name'],
                    $assignedGames
                ),
            ]);
            redirect('/admin/categories');
        }

        try {
            $model->delete($id);
        } catch (PDOException $e) {
            set_flash('admin_notice', [
                'type' => 'error',
                'message' => 'Cannot delete category while games still reference it.',
            ]);
            redirect('/admin/categories');
        }

        $audit = new AdminModel();
        $audit->logAudit(
            (int) $admin['id'],
            'category.delete',
            'category',
            $id,
            sprintf('Deleted category "%s" (%s)', (string) $category['name'], (string) $category['slug'])
        );

        set_flash('admin_notice', [
            'type' => 'success',
            'message' => sprintf('Category "%s" deleted.', (string) $category['name']),
        ]);

        redirect('/admin/categories');
    }

    /**
     * @return array<string, mixed>
     */
    private function collectInput(): array
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $slug = strtolower((string) preg_replace('/[^a-z0-9-]+/i', '-', $rawSlug));
        $slug = trim($slug, '-');

        if ($slug === '' && $name !== '') {
            $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $name));
            $slug = trim($slug, '-');
        }

        return [
            'name' => $name,
            'slug' => $slug,
            'description' => trim((string) ($_POST['description'] ?? '')),
        ];
    }

    /**
     * @param array<string, mixed> $input
     */
    private function validateInput(AdminCategoryModel $model, array $input, ?int $excludeId): ?string
    {
        $name = (string) $input['name'];
        $slug = (string) $input['slug'];
        $desc = (string) $input['description'];

        $nameLen = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
        if ($nameLen < 2 || $nameLen > 80) {
            return 'Category name must be between 2 and 80 characters.';
        }

        if ($slug === '' || strlen($slug) > 100 || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            return 'Category slug must contain lowercase letters, numbers, and single hyphens only.';
        }

        if ($model->slugExists($slug, $excludeId)) {
            return 'A category with that slug already exists.';
        }

        $descLen = function_exists('mb_strlen') ? mb_strlen($desc, 'UTF-8') : strlen($desc);
        if ($descLen > 255) {
            return 'Description must be 255 characters or fewer.';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $admin
     * @param array<string, mixed> $category
     */
    private function renderFormError(array $admin, string $mode, array $category, string $error, int $status): void
    {
        http_response_code($status);
        $this->render('admin/categories/form', [
            'pageTitle' => ($mode === 'create' ? 'Add Category' : 'Edit Category') . ' — Admin — ' . app_config('name'),
            'admin' => $admin,
            'mode' => $mode,
            'category' => $category,
            'error' => $error,
            'pageStyles' => ['css/pages/admin.css'],
            'pageScripts' => ['js/pages/admin.js'],
        ], 'layouts/admin');
    }
}
