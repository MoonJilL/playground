<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Helpers\AdminAuth;
use App\Helpers\BombPartyConfig;
use App\Models\AdminCategoryModel;
use App\Models\AdminGameModel;
use App\Models\AdminModel;
use PDOException;

class GameController extends BaseController
{
    private const MAX_THUMBNAIL_BYTES = 2097152; // 2 MB

    public function index(): void
    {
        $admin = AdminAuth::requireAdmin();

        $search = substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
        $rawCategory = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;
        $categoryId = $rawCategory > 0 ? $rawCategory : null;

        $gameModel = new AdminGameModel();
        $categoryModel = new AdminCategoryModel();

        $games = $gameModel->listGames($search, $categoryId);
        $categories = $categoryModel->listAll();

        $this->render('admin/games/index', [
            'pageTitle' => 'Manage Games — Admin — ' . app_config('name'),
            'admin' => $admin,
            'games' => $games,
            'categories' => $categories,
            'activeSearch' => $search,
            'activeCategoryId' => $categoryId ?? 0,
            'flash' => get_flash('admin_notice'),
            'pageStyles' => ['css/pages/admin.css'],
            'pageScripts' => ['js/pages/admin.js'],
        ], 'layouts/admin');
    }

    public function create(): void
    {
        $admin = AdminAuth::requireAdmin();
        $categoryModel = new AdminCategoryModel();

        $this->render('admin/games/form', [
            'pageTitle' => 'Add Game — Admin — ' . app_config('name'),
            'admin' => $admin,
            'mode' => 'create',
            'game' => [
                'id' => 0,
                'category_id' => 0,
                'title' => '',
                'slug' => '',
                'description' => '',
                'instructions' => '',
                'controls' => '',
                'thumbnail' => '',
                'game_path' => '',
                'is_active' => 1,
                'is_featured' => 0,
                'sort_order' => 0,
            ],
            'categories' => $categoryModel->listAll(),
            'error' => null,
            'pageStyles' => ['css/pages/admin.css'],
            'pageScripts' => ['js/pages/admin.js'],
        ], 'layouts/admin');
    }

    public function store(): void
    {
        $admin = AdminAuth::requireAdmin();
        $gameModel = new AdminGameModel();
        $categoryModel = new AdminCategoryModel();

        $input = $this->collectInput();

        if (!verify_csrf_token(isset($_POST['_token']) && is_string($_POST['_token']) ? $_POST['_token'] : null)) {
            $this->renderFormError($admin, 'create', $input, $categoryModel->listAll(), 'Security check failed. Please try again.', 403);
            return;
        }

        $validationError = $this->validateGameInput($gameModel, $input, null);
        if ($validationError !== null) {
            $this->renderFormError($admin, 'create', $input, $categoryModel->listAll(), $validationError, 422);
            return;
        }

        $uploadResult = $this->handleThumbnailUpload((string) $input['slug']);
        if (!$uploadResult['ok']) {
            $this->renderFormError($admin, 'create', $input, $categoryModel->listAll(), (string) $uploadResult['error'], 422);
            return;
        }

        if ($uploadResult['path'] !== null) {
            $input['thumbnail'] = $uploadResult['path'];
        }

        $newId = $gameModel->create($input);

        $audit = new AdminModel();
        $audit->logAudit(
            (int) $admin['id'],
            'game.create',
            'game',
            $newId,
            sprintf('Created game "%s" (%s)', (string) $input['title'], (string) $input['slug']),
            ['slug' => $input['slug'], 'is_active' => $input['is_active'], 'is_featured' => $input['is_featured']]
        );

        set_flash('admin_notice', [
            'type' => 'success',
            'message' => sprintf('Game "%s" created successfully.', (string) $input['title']),
        ]);

        redirect('/admin/games');
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(array $params = []): void
    {
        $admin = AdminAuth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);

        $gameModel = new AdminGameModel();
        $game = $id > 0 ? $gameModel->findById($id) : null;

        if ($game === null) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $categoryModel = new AdminCategoryModel();

        $this->render('admin/games/form', [
            'pageTitle' => 'Edit Game — Admin — ' . app_config('name'),
            'admin' => $admin,
            'mode' => 'edit',
            'game' => $game,
            'categories' => $categoryModel->listAll(),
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

        $gameModel = new AdminGameModel();
        $existing = $id > 0 ? $gameModel->findById($id) : null;
        if ($existing === null) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $categoryModel = new AdminCategoryModel();
        $input = $this->collectInput((string) ($existing['thumbnail'] ?? ''));
        $input['id'] = $id;

        if (!verify_csrf_token(isset($_POST['_token']) && is_string($_POST['_token']) ? $_POST['_token'] : null)) {
            $this->renderFormError($admin, 'edit', $input, $categoryModel->listAll(), 'Security check failed. Please try again.', 403);
            return;
        }

        $validationError = $this->validateGameInput($gameModel, $input, $id);
        if ($validationError !== null) {
            $this->renderFormError($admin, 'edit', $input, $categoryModel->listAll(), $validationError, 422);
            return;
        }

        $existingSlug = (string) ($existing['slug'] ?? '');
        $touchesBombParty = $existingSlug === 'bomb-party' || (string) $input['slug'] === 'bomb-party';
        if ($touchesBombParty && (int) $input['is_active'] === 1 && !BombPartyConfig::enabled()) {
            $this->renderFormError(
                $admin,
                'edit',
                $input,
                $categoryModel->listAll(),
                'Bomb Party cannot be activated while its public feature flag is disabled.',
                409
            );
            return;
        }

        $uploadResult = $this->handleThumbnailUpload((string) $input['slug']);
        if (!$uploadResult['ok']) {
            $this->renderFormError($admin, 'edit', $input, $categoryModel->listAll(), (string) $uploadResult['error'], 422);
            return;
        }

        if ($uploadResult['path'] !== null) {
            $input['thumbnail'] = $uploadResult['path'];
        }

        $gameModel->update($id, $input);

        $audit = new AdminModel();
        $audit->logAudit(
            (int) $admin['id'],
            'game.update',
            'game',
            $id,
            sprintf('Updated game "%s" (%s)', (string) $input['title'], (string) $input['slug']),
            ['slug' => $input['slug'], 'is_active' => $input['is_active'], 'is_featured' => $input['is_featured']]
        );

        set_flash('admin_notice', [
            'type' => 'success',
            'message' => sprintf('Game "%s" updated.', (string) $input['title']),
        ]);

        redirect('/admin/games');
    }

    /**
     * @param array<string, string> $params
     */
    public function toggleActive(array $params = []): void
    {
        $this->handleToggle($params, 'is_active', 'game.toggle_active', 'Active status updated.');
    }

    /**
     * @param array<string, string> $params
     */
    public function toggleFeatured(array $params = []): void
    {
        $this->handleToggle($params, 'is_featured', 'game.toggle_featured', 'Featured status updated.');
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
            redirect('/admin/games');
        }

        $gameModel = new AdminGameModel();
        $game = $id > 0 ? $gameModel->findById($id) : null;
        if ($game === null) {
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Game not found.']);
            redirect('/admin/games');
        }

        $scoreCount = $gameModel->countScores($id);
        if ($scoreCount > 0) {
            set_flash('admin_notice', [
                'type' => 'error',
                'message' => sprintf(
                    'Cannot delete "%s" because %d recorded score(s) depend on it. Deactivate the game instead.',
                    (string) $game['title'],
                    $scoreCount
                ),
            ]);
            redirect('/admin/games');
        }

        try {
            $gameModel->delete($id);
        } catch (PDOException $e) {
            set_flash('admin_notice', [
                'type' => 'error',
                'message' => 'Cannot delete this game because related records exist. Deactivate it instead.',
            ]);
            redirect('/admin/games');
        }

        $audit = new AdminModel();
        $audit->logAudit(
            (int) $admin['id'],
            'game.delete',
            'game',
            $id,
            sprintf('Deleted game "%s" (%s)', (string) $game['title'], (string) $game['slug'])
        );

        set_flash('admin_notice', [
            'type' => 'success',
            'message' => sprintf('Game "%s" deleted.', (string) $game['title']),
        ]);

        redirect('/admin/games');
    }

    /**
     * @param array<string, string> $params
     */
    private function handleToggle(array $params, string $column, string $auditAction, string $successMsg): void
    {
        $admin = AdminAuth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);

        if (!verify_csrf_token(isset($_POST['_token']) && is_string($_POST['_token']) ? $_POST['_token'] : null)) {
            http_response_code(403);
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Security check failed.']);
            redirect('/admin/games');
        }

        $gameModel = new AdminGameModel();
        $game = $id > 0 ? $gameModel->findById($id) : null;
        if ($game === null) {
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Game not found.']);
            redirect('/admin/games');
        }

        $newVal = ((int) ($game[$column] ?? 0) === 1) ? 0 : 1;
        if (
            $column === 'is_active'
            && $newVal === 1
            && (string) ($game['slug'] ?? '') === 'bomb-party'
            && !BombPartyConfig::enabled()
        ) {
            set_flash('admin_notice', [
                'type' => 'error',
                'message' => 'Bomb Party cannot be activated while its public feature flag is disabled.',
            ]);
            redirect('/admin/games');
        }

        $gameModel->setFlag($id, $column, $newVal);

        $audit = new AdminModel();
        $audit->logAudit(
            (int) $admin['id'],
            $auditAction,
            'game',
            $id,
            sprintf('Set %s = %d on "%s"', $column, $newVal, (string) $game['title'])
        );

        set_flash('admin_notice', ['type' => 'success', 'message' => $successMsg]);
        redirect('/admin/games');
    }

    /**
     * @return array<string, mixed>
     */
    private function collectInput(string $existingThumb = ''): array
    {
        $title = trim((string) ($_POST['title'] ?? ''));
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $slug = strtolower((string) preg_replace('/[^a-z0-9-]+/i', '-', $rawSlug));
        $slug = trim($slug, '-');

        if ($slug === '' && $title !== '') {
            $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $title));
            $slug = trim($slug, '-');
        }

        $gamePath = trim((string) ($_POST['game_path'] ?? ''));
        if ($gamePath === '' && $slug !== '') {
            $gamePath = 'games/' . $slug . '/index.php';
        }

        return [
            'category_id' => (int) ($_POST['category_id'] ?? 0),
            'title' => $title,
            'slug' => $slug,
            'description' => trim((string) ($_POST['description'] ?? '')),
            'instructions' => trim((string) ($_POST['instructions'] ?? '')),
            'controls' => trim((string) ($_POST['controls'] ?? '')),
            'thumbnail' => $existingThumb,
            'game_path' => $gamePath,
            'is_active' => isset($_POST['is_active']) && $_POST['is_active'] === '1' ? 1 : 0,
            'is_featured' => isset($_POST['is_featured']) && $_POST['is_featured'] === '1' ? 1 : 0,
            'sort_order' => max(0, (int) ($_POST['sort_order'] ?? 0)),
        ];
    }

    /**
     * @param array<string, mixed> $input
     */
    private function validateGameInput(AdminGameModel $gameModel, array $input, ?int $excludeId): ?string
    {
        $title = (string) $input['title'];
        $slug = (string) $input['slug'];
        $categoryId = (int) $input['category_id'];
        $gamePath = (string) $input['game_path'];

        $titleLen = function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title);
        if ($titleLen < 2 || $titleLen > 120) {
            return 'Game title is required and must be between 2 and 120 characters.';
        }

        if ($slug === '' || strlen($slug) > 140 || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            return 'Slug must contain lowercase letters, numbers, and single hyphens only.';
        }

        if ($gameModel->slugExists($slug, $excludeId)) {
            return 'A game with that slug already exists. Choose a unique slug.';
        }

        if ($categoryId <= 0 || !$gameModel->categoryExists($categoryId)) {
            return 'Please select a valid category.';
        }

        if ((string) $input['description'] === '') {
            return 'Description is required.';
        }

        if ($gamePath === '' || strpos($gamePath, '..') !== false || preg_match('/^games\/[a-z0-9\/._-]+$/i', $gamePath) !== 1) {
            return 'Game path must be a safe relative path under games/ (e.g., games/my-game/index.php).';
        }

        return null;
    }

    /**
     * Strict server-side validation for raster thumbnail uploads (WebP, PNG, JPG).
     * Rejects PHP, SVG, executables, mismatched MIME/extensions, and oversized files.
     *
     * @return array{ok: bool, path: ?string, error: ?string}
     */
    private function handleThumbnailUpload(string $slug): array
    {
        if (!isset($_FILES['thumbnail_file']) || !is_array($_FILES['thumbnail_file'])) {
            return ['ok' => true, 'path' => null, 'error' => null];
        }

        $file = $_FILES['thumbnail_file'];
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($errorCode === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'path' => null, 'error' => null];
        }

        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'path' => null, 'error' => 'Thumbnail upload failed. Please try a smaller valid image.'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        $originalName = (string) ($file['name'] ?? '');

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'path' => null, 'error' => 'Invalid file upload source.'];
        }

        if ($size <= 0 || $size > self::MAX_THUMBNAIL_BYTES) {
            return ['ok' => false, 'path' => null, 'error' => 'Thumbnail size must be greater than 0 bytes and at most 2 MB.'];
        }

        $ext = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedMap = [
            'webp' => ['mime' => 'image/webp', 'imagetype' => IMAGETYPE_WEBP, 'ext' => 'webp'],
            'png' => ['mime' => 'image/png', 'imagetype' => IMAGETYPE_PNG, 'ext' => 'png'],
            'jpg' => ['mime' => 'image/jpeg', 'imagetype' => IMAGETYPE_JPEG, 'ext' => 'jpg'],
            'jpeg' => ['mime' => 'image/jpeg', 'imagetype' => IMAGETYPE_JPEG, 'ext' => 'jpg'],
        ];

        if (!isset($allowedMap[$ext])) {
            return ['ok' => false, 'path' => null, 'error' => 'Only WebP, PNG, and JPG thumbnail images are allowed.'];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo !== false ? (string) finfo_file($finfo, $tmpPath) : '';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        $rule = $allowedMap[$ext];
        if ($detectedMime !== $rule['mime']) {
            return ['ok' => false, 'path' => null, 'error' => 'Uploaded file MIME type does not match its file extension.'];
        }

        $imageInfo = @getimagesize($tmpPath);
        if (!is_array($imageInfo) || (int) ($imageInfo[2] ?? 0) !== $rule['imagetype']) {
            return ['ok' => false, 'path' => null, 'error' => 'Uploaded file is not a valid raster image.'];
        }

        $targetDir = (string) app_config('paths.public') . '/assets/images/games';
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return ['ok' => false, 'path' => null, 'error' => 'Thumbnail storage directory is unavailable.'];
        }

        $safeBase = preg_replace('/[^a-z0-9-]+/', '-', strtolower($slug));
        $generatedName = trim((string) $safeBase, '-') . '-' . bin2hex(random_bytes(6)) . '.' . $rule['ext'];
        $destination = $targetDir . '/' . $generatedName;

        if (!@move_uploaded_file($tmpPath, $destination)) {
            return ['ok' => false, 'path' => null, 'error' => 'Unable to save uploaded thumbnail file.'];
        }

        return [
            'ok' => true,
            'path' => 'public/assets/images/games/' . $generatedName,
            'error' => null,
        ];
    }

    /**
     * @param array<string, mixed> $admin
     * @param array<string, mixed> $game
     * @param array<int, array<string, mixed>> $categories
     */
    private function renderFormError(
        array $admin,
        string $mode,
        array $game,
        array $categories,
        string $error,
        int $status
    ): void {
        http_response_code($status);
        $this->render('admin/games/form', [
            'pageTitle' => ($mode === 'create' ? 'Add Game' : 'Edit Game') . ' — Admin — ' . app_config('name'),
            'admin' => $admin,
            'mode' => $mode,
            'game' => $game,
            'categories' => $categories,
            'error' => $error,
            'pageStyles' => ['css/pages/admin.css'],
            'pageScripts' => ['js/pages/admin.js'],
        ], 'layouts/admin');
    }
}
