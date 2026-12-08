<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Helpers\AdminAuth;
use App\Models\AdminModel;

class AuthController extends BaseController
{
    public function loginForm(): void
    {
        if (AdminAuth::current() !== null) {
            redirect('/admin');
        }

        $this->render('admin/auth/login', [
            'pageTitle' => 'Admin Sign In — ' . app_config('name'),
            'hasNoAdmins' => AdminAuth::hasNoAdmins(),
            'setupAvailable' => AdminAuth::isSetupAvailable(),
            'flash' => get_flash('admin_auth'),
            'error' => null,
            'oldUsername' => '',
            'pageStyles' => ['css/pages/admin.css'],
        ], 'layouts/admin-auth');
    }

    public function login(): void
    {
        if (AdminAuth::current() !== null) {
            redirect('/admin');
        }

        $renderError = function (string $error, int $status, string $username = ''): void {
            http_response_code($status);
            $this->render('admin/auth/login', [
                'pageTitle' => 'Admin Sign In — ' . app_config('name'),
                'hasNoAdmins' => AdminAuth::hasNoAdmins(),
                'setupAvailable' => AdminAuth::isSetupAvailable(),
                'flash' => null,
                'error' => $error,
                'oldUsername' => $username,
                'pageStyles' => ['css/pages/admin.css'],
            ], 'layouts/admin-auth');
        };

        if (!verify_csrf_token(isset($_POST['_token']) && is_string($_POST['_token']) ? $_POST['_token'] : null)) {
            $renderError('Security check failed. Please refresh the page and try again.', 403);
            return;
        }

        $rate = AdminAuth::checkLoginRateLimit();
        if (!$rate['allowed']) {
            $minutes = (int) ceil($rate['retry_after'] / 60);
            $renderError(
                sprintf('Too many failed login attempts. Please try again in %d minute(s).', max(1, $minutes)),
                429
            );
            return;
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $renderError('Username and password are required.', 422, $username);
            return;
        }

        $model = new AdminModel();
        $admin = $model->findActiveByUsername($username);

        if ($admin === null || !password_verify($password, (string) $admin['password_hash'])) {
            AdminAuth::recordFailedLogin();
            $renderError('Invalid username or password.', 401, $username);
            return;
        }

        AdminAuth::clearLoginRateLimit();
        AdminAuth::login($admin);

        $model->logAudit(
            (int) $admin['id'],
            'admin.login',
            'admin',
            (int) $admin['id'],
            'CEO signed in to Admin Dashboard'
        );

        redirect('/admin');
    }

    public function setupForm(): void
    {
        if (!AdminAuth::hasNoAdmins()) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $this->render('admin/auth/setup', [
            'pageTitle' => 'Initial CEO Setup — ' . app_config('name'),
            'setupConfigured' => AdminAuth::configuredSetupTokenHash() !== '',
            'error' => null,
            'old' => ['username' => '', 'display_name' => ''],
            'pageStyles' => ['css/pages/admin.css'],
        ], 'layouts/admin-auth');
    }

    public function setup(): void
    {
        if (!AdminAuth::hasNoAdmins()) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $renderError = function (string $error, int $status, array $old = []): void {
            http_response_code($status);
            $this->render('admin/auth/setup', [
                'pageTitle' => 'Initial CEO Setup — ' . app_config('name'),
                'setupConfigured' => AdminAuth::configuredSetupTokenHash() !== '',
                'error' => $error,
                'old' => $old,
                'pageStyles' => ['css/pages/admin.css'],
            ], 'layouts/admin-auth');
        };

        $username = trim((string) ($_POST['username'] ?? ''));
        $displayName = trim((string) ($_POST['display_name'] ?? ''));
        $setupToken = (string) ($_POST['setup_token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
        $old = ['username' => $username, 'display_name' => $displayName];

        if (!verify_csrf_token(isset($_POST['_token']) && is_string($_POST['_token']) ? $_POST['_token'] : null)) {
            $renderError('Security check failed. Please refresh and try again.', 403, $old);
            return;
        }

        $rate = AdminAuth::checkLoginRateLimit();
        if (!$rate['allowed']) {
            $minutes = (int) ceil($rate['retry_after'] / 60);
            $renderError(
                sprintf('Too many setup attempts. Try again in %d minute(s).', max(1, $minutes)),
                429,
                $old
            );
            return;
        }

        if (AdminAuth::configuredSetupTokenHash() === '') {
            $renderError('Setup token is not configured on this server.', 403, $old);
            return;
        }

        if (!AdminAuth::verifySetupToken($setupToken)) {
            AdminAuth::recordFailedLogin();
            $renderError('Invalid one-time setup token.', 403, $old);
            return;
        }

        if (preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $username) !== 1) {
            $renderError('Username must be 3–60 characters (letters, numbers, dots, underscores, hyphens).', 422, $old);
            return;
        }

        $displayLen = function_exists('mb_strlen') ? mb_strlen($displayName, 'UTF-8') : strlen($displayName);
        if ($displayLen < 2 || $displayLen > 100) {
            $renderError('Display name must be between 2 and 100 characters.', 422, $old);
            return;
        }

        if (strlen($password) < 10) {
            $renderError('Password must be at least 10 characters long.', 422, $old);
            return;
        }

        if (!hash_equals($password, $passwordConfirm)) {
            $renderError('Password confirmation does not match.', 422, $old);
            return;
        }

        AdminAuth::clearLoginRateLimit();

        $model = new AdminModel();
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $adminId = $model->createFirstAdmin($username, $displayName, $passwordHash);

        AdminAuth::consumeSetupTokenFile();
        AdminAuth::login([
            'id' => $adminId,
            'username' => $username,
            'display_name' => $displayName,
        ]);

        $model->logAudit(
            $adminId,
            'admin.setup',
            'admin',
            $adminId,
            'Initial CEO account created via one-time setup token'
        );

        set_flash('admin_notice', [
            'type' => 'success',
            'message' => 'Welcome, CEO! Your administrator account is active and one-time setup is now disabled.',
        ]);

        redirect('/admin');
    }

    public function logout(): void
    {
        $admin = AdminAuth::current();

        if (!verify_csrf_token(isset($_POST['_token']) && is_string($_POST['_token']) ? $_POST['_token'] : null)) {
            http_response_code(403);
            $this->render('admin/auth/login', [
                'pageTitle' => 'Security Error — ' . app_config('name'),
                'hasNoAdmins' => AdminAuth::hasNoAdmins(),
                'setupAvailable' => AdminAuth::isSetupAvailable(),
                'flash' => null,
                'error' => 'Invalid security token for logout. Please use the Sign Out button inside the dashboard.',
                'oldUsername' => '',
                'pageStyles' => ['css/pages/admin.css'],
            ], 'layouts/admin-auth');
            return;
        }

        if ($admin !== null) {
            $model = new AdminModel();
            $model->logAudit(
                (int) $admin['id'],
                'admin.logout',
                'admin',
                (int) $admin['id'],
                'CEO signed out'
            );
        }

        AdminAuth::logout();

        set_flash('admin_auth', [
            'type' => 'success',
            'message' => 'You have signed out safely.',
        ]);

        redirect('/admin/login');
    }
}
