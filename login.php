<?php
require_once __DIR__ . '/includes/auth.php';

if ($u = current_user()) {
    header('Location: ' . dashboard_url_for_role($u['role']));
    exit;
}

$error = null;
$redirect = $_GET['redirect'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $redirect = $_POST['redirect'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid email or password.';
        } elseif (!(int) $user['is_active']) {
            $error = 'Your account has been suspended. Please contact support.';
        } else {
            login_user($user);
            set_flash('success', 'Welcome back, ' . $user['name'] . '!');
            $safeRedirect = ($redirect && str_starts_with($redirect, '/') === false && !str_contains($redirect, '://')) ? $redirect : '';
            header('Location: ' . ($safeRedirect ?: dashboard_url_for_role($user['role'])));
            exit;
        }
    }
}

$pageTitle = 'Log In — ROOMORA';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding: 56px 0;">
    <div class="container" style="max-width: 480px;">
        <div class="card" style="padding: 34px; border: 2px solid #171717;">
            <span class="badge badge-yellow" style="margin-bottom: 12px;">Welcome Back</span>
            <h1 style="font-size: 28px; margin-bottom: 6px;">Log in to ROOMORA</h1>
            <p class="text-muted" style="font-size: 14px; margin-bottom: 22px;">Access your Student, Property Owner, or Admin dashboard.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger" style="margin-bottom: 18px;"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" style="display: flex; flex-direction: column; gap: 14px;">
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

                <div class="form-group">
                    <label class="form-label" for="login_email">Email Address</label>
                    <input type="email" id="login_email" name="email" class="form-control" required placeholder="you@example.com">
                </div>

                <div class="form-group">
                    <label class="form-label" for="login_pass">Password</label>
                    <input type="password" id="login_pass" name="password" class="form-control" required placeholder="••••••••">
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 13.5px;">
                    <a href="forgot-password.php" style="text-decoration: underline; color: #525252;">Forgot password?</a>
                    <a href="register.php" style="font-weight: 600;">Create account &rarr;</a>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 6px;">Log In</button>
            </form>

            <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid #E5E5E5;">
                <span class="form-label" style="display: block; margin-bottom: 8px;">Quick Demo Accounts (Password: <code>password</code>)</span>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button type="button" class="btn btn-outline btn-sm" onclick="fillDemo('student@roomora.in')">Student Demo</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="fillDemo('owner@roomora.in')">Owner Demo</button>
                    <button type="button" class="btn btn-dark btn-sm" onclick="fillDemo('admin@roomora.in')">Admin Demo</button>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function fillDemo(email) {
    document.getElementById('login_email').value = email;
    document.getElementById('login_pass').value = 'password';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
