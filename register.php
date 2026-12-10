<?php
require_once __DIR__ . '/includes/init.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$old = ['full_name' => '', 'email' => '', 'contact' => '', 'role' => 'Buyer'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['full_name'] = post_str('full_name');
    $old['email']     = strtolower(post_str('email'));
    $old['contact']   = post_str('contact');
    $old['role']      = post_str('role');
    $password         = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $confirm          = isset($_POST['confirm']) && is_string($_POST['confirm']) ? $_POST['confirm'] : '';

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if (mb_strlen($old['full_name']) < 2 || mb_strlen($old['full_name']) > 100) {
        $errors[] = 'Enter your full name (2 to 100 characters).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 100) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($old['contact'] !== '' && !preg_match('/^[0-9+\- ]{7,15}$/', $old['contact'])) {
        $errors[] = 'Contact number must be 7 to 15 digits (you can leave it blank).';
    }
    if (!in_array($old['role'], ['Buyer', 'Seller'], true)) {
        $errors[] = 'Choose whether you are a buyer or a seller.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Password must be 72 characters or fewer.';
    } elseif ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        $stmt = db()->prepare('select user_id from user where email = ?');
        $stmt->execute([$old['email']]);
        if ($stmt->fetch()) {
            $errors[] = 'That email is already registered. Try logging in.';
        }
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare(
                'insert into user (full_name, email, password_hash, contact, role) values (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $old['full_name'],
                $old['email'],
                password_hash($password, PASSWORD_DEFAULT),
                $old['contact'] === '' ? null : $old['contact'],
                $old['role'],
            ]);
            redirect('login.php?registered=1');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {      // unique(email) hit by a simultaneous sign-up
                $errors[] = 'That email is already registered. Try logging in.';
            } else {
                error_log('Register failed: ' . $ex->getMessage());
                $errors[] = 'Something went wrong. Please try again.';
            }
        }
    }
}

$page_title = 'Sign up – Halukay';
require __DIR__ . '/includes/header.php';
?>
<div class="formwrap">
    <h1>Create your account</h1>
    <nav class="auth-switch" aria-label="Account access">
        <a href="<?= e(BASE_URL) ?>login.php">Sign in</a>
        <a href="<?= e(BASE_URL) ?>register.php" aria-current="page">Register</a>
    </nav>

    <?php if ($errors) { ?>
        <div class="msg err" role="alert">
            <ul><?php foreach ($errors as $msg) { ?><li><?= e($msg) ?></li><?php } ?></ul>
        </div>
    <?php } ?>

    <form action="<?= e(BASE_URL) ?>register.php" method="post" novalidate>
        <?= csrf_field() ?>
        <label class="field">Full name
            <input type="text" name="full_name" value="<?= e($old['full_name']) ?>" maxlength="100" autocomplete="name" required>
        </label>
        <label class="field">Email
            <input type="email" name="email" value="<?= e($old['email']) ?>" maxlength="100" autocomplete="email" required>
        </label>
        <label class="field">Contact number <span class="hint">optional</span>
            <input type="tel" name="contact" value="<?= e($old['contact']) ?>" maxlength="15" autocomplete="tel">
        </label>
        <label class="field">I want to
            <select name="role">
                <option value="Buyer"<?= $old['role'] === 'Buyer' ? ' selected' : '' ?>>Buy items</option>
                <option value="Seller"<?= $old['role'] === 'Seller' ? ' selected' : '' ?>>Sell items (open a shop)</option>
            </select>
        </label>
        <label class="field">Password <span class="hint">at least 8 characters</span>
            <input type="password" name="password" autocomplete="new-password" required>
        </label>
        <label class="field">Confirm password
            <input type="password" name="confirm" autocomplete="new-password" required>
        </label>
        <button class="btn" type="submit">Sign up</button>
    </form>

</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
