<?php
require_once __DIR__ . '/includes/auth.php';

if ($u = current_user()) {
    header('Location: ' . dashboard_url_for_role($u['role']));
    exit;
}

$error = null;
$selectedRole = ($_GET['role'] ?? 'student') === 'owner' ? 'owner' : 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $role = ($_POST['role'] ?? 'student') === 'owner' ? 'owner' : 'student';
    $college = trim($_POST['college_name'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $selectedRole = $role;

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $error = 'Please provide a valid name, email, and password (at least 6 characters).';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $pdo = get_db();
        $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $dup->execute([$email]);
        if ($dup->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare('INSERT INTO users (name, email, phone, password_hash, role, college_name, city) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $ins->execute([$name, $email, $phone, $hash, $role, $role === 'student' ? $college : null, $city]);
            $newId = (int) $pdo->lastInsertId();

            create_notification(
                $pdo,
                $newId,
                'Welcome to ROOMORA!',
                $role === 'owner' ? 'Start by adding your PG, hostel, or room listing.' : 'Explore verified student stays near your college.',
                dashboard_url_for_role($role)
            );

            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$newId]);
            login_user($stmt->fetch());

            set_flash('success', 'Account created! Welcome to ROOMORA.');
            header('Location: ' . dashboard_url_for_role($role));
            exit;
        }
    }
}

$pageTitle = 'Create Account — ROOMORA';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding: 48px 0;">
    <div class="container" style="max-width: 540px;">
        <div class="card" style="padding: 34px; border: 2px solid #171717;">
            <span class="badge badge-yellow" style="margin-bottom: 12px;">Join ROOMORA</span>
            <h1 style="font-size: 28px; margin-bottom: 6px;">Create Your Account</h1>
            <p class="text-muted" style="font-size: 14px; margin-bottom: 22px;">Choose whether you're a student looking for stays or a property owner listing PGs/hostels.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger" style="margin-bottom: 18px;"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" style="display: flex; flex-direction: column; gap: 14px;">
                <?= csrf_field() ?>

                <div class="grid-2" style="gap: 10px;">
                    <label style="border: 2px solid #171717; border-radius: 10px; padding: 12px; cursor: pointer; display: flex; align-items: center; gap: 8px; background: <?= $selectedRole === 'student' ? '#FEF9C3' : '#fff' ?>;">
                        <input type="radio" name="role" value="student" <?= $selectedRole === 'student' ? 'checked' : '' ?> onchange="toggleRoleField(this.value)">
                        <div>
                            <strong>Student</strong>
                            <div style="font-size: 12px; color: #737373;">Find &amp; review stays</div>
                        </div>
                    </label>
                    <label style="border: 2px solid #171717; border-radius: 10px; padding: 12px; cursor: pointer; display: flex; align-items: center; gap: 8px; background: <?= $selectedRole === 'owner' ? '#FEF9C3' : '#fff' ?>;">
                        <input type="radio" name="role" value="owner" <?= $selectedRole === 'owner' ? 'checked' : '' ?> onchange="toggleRoleField(this.value)">
                        <div>
                            <strong>Property Owner</strong>
                            <div style="font-size: 12px; color: #737373;">List PGs &amp; hostels</div>
                        </div>
                    </label>
                </div>

                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. Aarav Sharma" value="<?= e($_POST['name'] ?? '') ?>">
                </div>

                <div class="grid-2" style="gap: 12px;">
                    <div class="form-group">
                        <label class="form-label">Email Address *</label>
                        <input type="email" name="email" class="form-control" required placeholder="you@example.com" value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone / WhatsApp</label>
                        <input type="text" name="phone" class="form-control" placeholder="10-digit number" value="<?= e($_POST['phone'] ?? '') ?>">
                    </div>
                </div>

                <div class="grid-2" style="gap: 12px;">
                    <div class="form-group">
                        <label class="form-label">City</label>
                        <select name="city" class="form-control">
                            <?php foreach (ROOMORA_CITIES as $c): ?>
                                <option value="<?= e($c) ?>"><?= e($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" id="collegeGroup" style="display: <?= $selectedRole === 'student' ? 'flex' : 'none' ?>;">
                        <label class="form-label">College / University</label>
                        <input type="text" name="college_name" class="form-control" placeholder="e.g. NMIMS Shirpur" value="<?= e($_POST['college_name'] ?? '') ?>">
                    </div>
                </div>

                <div class="grid-2" style="gap: 12px;">
                    <div class="form-group">
                        <label class="form-label">Password *</label>
                        <input type="password" name="password" class="form-control" required minlength="6" placeholder="Min 6 characters">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm Password *</label>
                        <input type="password" name="confirm_password" class="form-control" required minlength="6" placeholder="Re-enter password">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 6px;">Create Account</button>
                <p style="text-align: center; font-size: 14px; color: #737373;">
                    Already registered? <a href="login.php" style="color: #171717; font-weight: 700;">Log In</a>
                </p>
            </form>
        </div>
    </div>
</section>

<script>
function toggleRoleField(role) {
    document.getElementById('collegeGroup').style.display = role === 'student' ? 'flex' : 'none';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
