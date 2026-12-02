<?php
require_once __DIR__ . '/includes/auth.php';

$message = null;
$error = null;
$resetLink = null;
$token = $_GET['token'] ?? $_POST['token'] ?? '';

$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? 'request';

    if ($action === 'request') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $uid = $stmt->fetchColumn();

        if ($uid) {
            $tok = bin2hex(random_bytes(24));
            $exp = date('Y-m-d H:i:s', time() + 3600);
            $pdo->prepare('UPDATE users SET reset_token = ?, reset_expires_at = ? WHERE id = ?')->execute([$tok, $exp, $uid]);
            $resetLink = 'forgot-password.php?token=' . $tok;
            $message = 'Password reset link generated (valid for 1 hour).';
        } else {
            $message = 'If that email is registered, a password reset link has been generated.';
        }
    } elseif ($action === 'reset') {
        $newPass = $_POST['password'] ?? '';
        if (strlen($newPass) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE reset_token = ? AND reset_expires_at > ? LIMIT 1');
            $stmt->execute([$token, date('Y-m-d H:i:s')]);
            $uid = $stmt->fetchColumn();
            if (!$uid) {
                $error = 'Reset token is invalid or has expired.';
            } else {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires_at = NULL WHERE id = ?')->execute([$hash, $uid]);
                set_flash('success', 'Password updated! You can now log in.');
                header('Location: login.php');
                exit;
            }
        }
    }
}

$pageTitle = 'Reset Password — ROOMORA';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding: 56px 0;">
    <div class="container" style="max-width: 480px;">
        <div class="card" style="padding: 32px; border: 2px solid #171717;">
            <h1 style="font-size: 24px; margin-bottom: 8px;"><?= $token ? 'Choose New Password' : 'Reset Password' ?></h1>

            <?php if ($error): ?>
                <div class="alert alert-danger" style="margin: 14px 0;"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if ($message): ?>
                <div class="alert alert-success" style="margin: 14px 0;"><?= e($message) ?></div>
            <?php endif; ?>
            <?php if ($resetLink): ?>
                <div class="alert alert-info" style="margin-bottom: 16px;">
                    <a href="<?= e($resetLink) ?>" style="font-weight: 700; text-decoration: underline;">Click here to reset password now (Local Demo)</a>
                </div>
            <?php endif; ?>

            <?php if ($token): ?>
                <form method="POST" style="display: flex; flex-direction: column; gap: 14px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reset">
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                    </div>
                    <button type="submit" class="btn btn-primary">Update Password</button>
                </form>
            <?php else: ?>
                <form method="POST" style="display: flex; flex-direction: column; gap: 14px; margin-top: 12px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="request">
                    <div class="form-group">
                        <label class="form-label">Registered Email</label>
                        <input type="email" name="email" class="form-control" required placeholder="you@example.com">
                    </div>
                    <button type="submit" class="btn btn-primary">Generate Reset Link</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
