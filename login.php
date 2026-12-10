<?php
require_once __DIR__ . '/includes/init.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$email = '';
$returnTo = safe_local_return_path($_GET['return'] ?? $_SESSION['return_to'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = strtolower(post_str('email'));
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $stmt = db()->prepare('select user_id, full_name, password_hash, role from user where email = ?');
        $stmt->execute([$email]);
        $found = $stmt->fetch();

        if ($found && password_verify($password, $found['password_hash'])) {
            session_regenerate_id(true);            // new session id after login (stops session fixation)
            $_SESSION['user_id']   = (int) $found['user_id'];
            $_SESSION['full_name'] = $found['full_name'];
            $_SESSION['role']      = $found['role'];
            $destination = safe_local_return_path($_SESSION['return_to'] ?? post_str('return'));
            unset($_SESSION['return_to']);
            redirect($destination);
        }
        // Same message whether the email or the password was wrong, so emails cannot be guessed.
        $errors[] = 'Wrong email or password.';
    }
}

$page_title = 'Sign in – Halukay';
require __DIR__ . '/includes/header.php';
?>
<div class="formwrap">
    <h1>Sign in</h1>
    <nav class="auth-switch" aria-label="Account access">
        <a href="<?= e(BASE_URL) ?>login.php" aria-current="page">Sign in</a>
        <a href="<?= e(BASE_URL) ?>register.php">Register</a>
    </nav>

    <?php if (isset($_GET['registered'])) { ?>
        <div class="msg ok" role="status">Account created. You can sign in now.</div>
    <?php } ?>

    <?php if ($errors) { ?>
        <div class="msg err" role="alert">
            <ul><?php foreach ($errors as $msg) { ?><li><?= e($msg) ?></li><?php } ?></ul>
        </div>
    <?php } ?>

    <form action="<?= e(BASE_URL) ?>login.php" method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="return" value="<?= e($returnTo) ?>">
        <label class="field">Email
            <input type="email" name="email" value="<?= e($email) ?>" maxlength="100" autocomplete="email" required>
        </label>
        <label class="field">Password
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button class="btn" type="submit">Sign in</button>
    </form>

</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
