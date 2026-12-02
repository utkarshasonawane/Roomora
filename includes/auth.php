<?php
/**
 * ROOMORA - Authentication, Role-Based Access Control, CSRF & Upload Security
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

/**
 * Generate or retrieve CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output hidden CSRF input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validate CSRF token from POST or header.
 */
function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Require valid CSRF token or abort with 403.
 */
function require_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        die('Invalid or expired security token. Please refresh the page and try again.');
    }
}

/**
 * Set a one-time flash message.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash message.
 */
function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Fetch the currently authenticated user from DB.
 */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cached = null;
    static $cachedId = null;

    $uid = (int) $_SESSION['user_id'];
    if ($cached !== null && $cachedId === $uid) {
        return $cached;
    }

    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id, name, email, phone, role, college_name, city, profile_image, is_active, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$uid]);
    $user = $stmt->fetch();

    if (!$user || !(int) $user['is_active']) {
        unset($_SESSION['user_id']);
        return null;
    }

    $cached = $user;
    $cachedId = $uid;
    return $cached;
}

/**
 * Log in a user and regenerate session ID.
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = $user['role'];
}

/**
 * Return role-specific dashboard path.
 */
function dashboard_url_for_role(string $role): string
{
    return match ($role) {
        'admin' => 'admin-dashboard.php',
        'owner' => 'owner-dashboard.php',
        default => 'student-dashboard.php',
    };
}

/**
 * Require login (optionally restricted to specific roles).
 */
function require_auth(?array $allowedRoles = null): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Please log in to continue.');
        header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? 'index.php'));
        exit;
    }
    if ($allowedRoles !== null && !in_array($user['role'], $allowedRoles, true)) {
        set_flash('danger', 'You do not have permission to access that section.');
        header('Location: ' . dashboard_url_for_role($user['role']));
        exit;
    }
    return $user;
}

/**
 * Validate and store uploaded images securely.
 * Returns array of relative paths (e.g. 'uploads/properties/img_xxx.jpg').
 */
function handle_image_uploads(array $fileField, string $targetDir, string $relativePrefix): array
{
    if (empty($fileField['name'])) {
        return [];
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $names = is_array($fileField['name']) ? $fileField['name'] : [$fileField['name']];
    $tmps = is_array($fileField['tmp_name']) ? $fileField['tmp_name'] : [$fileField['tmp_name']];
    $errors = is_array($fileField['error']) ? $fileField['error'] : [$fileField['error']];
    $sizes = is_array($fileField['size']) ? $fileField['size'] : [$fileField['size']];

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $saved = [];
    $finfo = new finfo(FILEINFO_MIME_TYPE);

    foreach ($names as $idx => $originalName) {
        if (($errors[$idx] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            continue;
        }
        $tmp = $tmps[$idx] ?? '';
        $size = (int) ($sizes[$idx] ?? 0);
        if (!$tmp || !is_uploaded_file($tmp) || $size <= 0 || $size > MAX_UPLOAD_SIZE) {
            continue;
        }

        $mime = $finfo->file($tmp);
        if (!isset($allowedMimes[$mime])) {
            continue;
        }

        $ext = $allowedMimes[$mime];
        $filename = 'rm_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dest = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

        if (move_uploaded_file($tmp, $dest)) {
            $saved[] = rtrim($relativePrefix, '/') . '/' . $filename;
        }
    }

    return $saved;
}
