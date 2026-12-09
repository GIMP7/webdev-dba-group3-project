<?php
// Profile: account details, password, and (for buyers) saved delivery addresses.
require_once __DIR__ . '/includes/init.php';
require_role(['Buyer', 'Seller', 'Admin']);
$userId = (int) $_SESSION['user_id'];
$role = $_SESSION['role'];
$errors = ['details' => [], 'password' => [], 'address' => []];
$posted = ['action' => '', 'full_name' => '', 'contact' => '', 'street' => '', 'city' => '', 'province' => '', 'postal_code' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_str('action');
    $posted['action'] = $action;
    if (!csrf_valid()) {
        $errors['details'][] = 'Your session expired. Please try again.';
    } elseif ($action === 'details') {
        $posted['full_name'] = post_str('full_name');
        $posted['contact'] = post_str('contact');
        if (mb_strlen($posted['full_name']) < 2 || mb_strlen($posted['full_name']) > 100) $errors['details'][] = 'Name must be 2 to 100 characters.';
        if ($posted['contact'] !== '' && !preg_match('/^[0-9+() -]{7,15}$/', $posted['contact'])) $errors['details'][] = 'Enter a contact number of 7 to 15 characters, or leave it blank.';
        if (!$errors['details']) {
            $stmt = db()->prepare('update user set full_name = ?, contact = ? where user_id = ?');
            $stmt->execute([$posted['full_name'], $posted['contact'] ?: null, $userId]);
            $_SESSION['full_name'] = $posted['full_name'];
            redirect('profile.php?saved=details');
        }
    } elseif ($action === 'password') {
        $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
        $stmt = db()->prepare('select password_hash from user where user_id = ?');
        $stmt->execute([$userId]);
        $hash = $stmt->fetchColumn();
        if (!$hash || !password_verify($current, $hash)) $errors['password'][] = 'Your current password is wrong.';
        if (strlen($new) < 8 || strlen($new) > 72) $errors['password'][] = 'New password must be 8 to 72 characters.';
        elseif ($new !== $confirm) $errors['password'][] = 'The new passwords do not match.';
        elseif ($new === $current) $errors['password'][] = 'Choose a password different from your current one.';
        if (!$errors['password']) {
            $stmt = db()->prepare('update user set password_hash = ? where user_id = ?');
            $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
            session_regenerate_id(true);
            redirect('profile.php?saved=password');
        }
    } elseif ($action === 'address_add' && in_array($role, ['Buyer', 'Admin'], true)) {
        foreach (['street', 'city', 'province', 'postal_code'] as $field) $posted[$field] = post_str($field);
        if ($posted['street'] === '' || mb_strlen($posted['street']) > 150) $errors['address'][] = 'Enter a street address (up to 150 characters).';
        if ($posted['city'] === '' || mb_strlen($posted['city']) > 50) $errors['address'][] = 'Enter a city (up to 50 characters).';
        if ($posted['province'] === '' || mb_strlen($posted['province']) > 50) $errors['address'][] = 'Enter a province (up to 50 characters).';
        if ($posted['postal_code'] !== '' && !preg_match('/^[0-9]{4}$/', $posted['postal_code'])) $errors['address'][] = 'Postal code must be 4 digits.';
        if (!$errors['address']) {
            $stmt = db()->prepare('insert into address (user_id, street, city, province, postal_code) values (?, ?, ?, ?, ?)');
            $stmt->execute([$userId, $posted['street'], $posted['city'], $posted['province'], $posted['postal_code'] ?: null]);
            redirect('profile.php?saved=address');
        }
    } elseif ($action === 'address_delete' && in_array($role, ['Buyer', 'Admin'], true)) {
        $addressId = ctype_digit(post_str('address_id')) ? (int) post_str('address_id') : 0;
        try {
            $stmt = db()->prepare('delete from address where address_id = ? and user_id = ?');
            $stmt->execute([$addressId, $userId]);
            redirect('profile.php?saved=removed');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') $errors['address'][] = 'This address is used by an order, so it cannot be removed.';
            else { error_log('Address delete failed: ' . $ex->getMessage()); $errors['address'][] = 'Could not remove the address. Please try again.'; }
        }
    }
}

$stmt = db()->prepare('select full_name, email, contact, role, created_at from user where user_id = ?');
$stmt->execute([$userId]);
$account = $stmt->fetch();
$addresses = [];
if (in_array($role, ['Buyer', 'Admin'], true)) {
    $stmt = db()->prepare('select address_id, street, city, province, postal_code from address where user_id = ? order by address_id desc');
    $stmt->execute([$userId]);
    $addresses = $stmt->fetchAll();
}
$nameValue = $posted['action'] === 'details' ? $posted['full_name'] : $account['full_name'];
$contactValue = $posted['action'] === 'details' ? $posted['contact'] : (string) $account['contact'];
$saved = is_string($_GET['saved'] ?? null) ? $_GET['saved'] : '';
$notice = ['details' => 'Details saved.', 'password' => 'Password changed.', 'address' => 'Address added.', 'removed' => 'Address removed.'][$saved] ?? '';
$showErrors = function (array $list) {
    if ($list) {
        echo '<div class="msg err" role="alert"><ul>';
        foreach ($list as $message) echo '<li>', e($message), '</li>';
        echo '</ul></div>';
    }
};

$page_title = 'Profile – Halukay';
require __DIR__ . '/includes/header.php';
?>
<section class="sec">
    <h1>Profile</h1>
    <?php if ($notice): ?><div class="msg" role="status"><?= e($notice) ?></div><?php endif; ?>

    <h2>Account details</h2>
    <dl class="details">
        <dt>Email</dt><dd><?= e($account['email']) ?></dd>
        <dt>Account type</dt><dd><?= e($account['role']) ?></dd>
        <dt>Member since</dt><dd><?= e($account['created_at']) ?></dd>
    </dl>
    <?php $showErrors($errors['details']); ?>
    <form class="profile-form" method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="details">
        <label class="field">Name<input name="full_name" maxlength="100" autocomplete="name" value="<?= e($nameValue) ?>" required></label>
        <label class="field">Contact number <span class="hint">optional</span><input name="contact" maxlength="15" autocomplete="tel" inputmode="tel" value="<?= e($contactValue) ?>"></label>
        <button class="btn" type="submit">Save details</button>
    </form>

    <h2>Password</h2>
    <?php $showErrors($errors['password']); ?>
    <form class="profile-form" method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <label class="field">Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
        <label class="field">New password <span class="hint">8 to 72 characters</span><input type="password" name="new_password" autocomplete="new-password" required></label>
        <label class="field">Confirm new password<input type="password" name="confirm_password" autocomplete="new-password" required></label>
        <button class="btn" type="submit">Change password</button>
    </form>

    <?php if (in_array($role, ['Buyer', 'Admin'], true)): ?>
    <h2>Delivery addresses</h2>
    <?php if ($addresses): ?>
        <div class="listing-list">
        <?php foreach ($addresses as $address): ?>
            <div class="listing-row">
                <span><?= e($address['street'] . ', ' . $address['city'] . ', ' . $address['province'] . ($address['postal_code'] ? ' ' . $address['postal_code'] : '')) ?></span>
                <form method="post" onsubmit="return confirm('Remove this address?')"><?= csrf_field() ?><input type="hidden" name="action" value="address_delete"><input type="hidden" name="address_id" value="<?= (int) $address['address_id'] ?>"><button class="linkbtn" type="submit">Remove</button></form>
            </div>
        <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="empty">No saved addresses.</p>
    <?php endif; ?>
    <h2>Add an address</h2>
    <?php $showErrors($errors['address']); ?>
    <form class="profile-form" method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="address_add">
        <label class="field">Street<input name="street" maxlength="150" autocomplete="street-address" value="<?= e($posted['street']) ?>" required></label>
        <label class="field">City<input name="city" maxlength="50" autocomplete="address-level2" value="<?= e($posted['city']) ?>" required></label>
        <label class="field">Province<input name="province" maxlength="50" autocomplete="address-level1" value="<?= e($posted['province']) ?>" required></label>
        <label class="field">Postal code <span class="hint">optional, 4 digits</span><input name="postal_code" maxlength="4" inputmode="numeric" autocomplete="postal-code" value="<?= e($posted['postal_code']) ?>"></label>
        <button class="btn" type="submit">Add address</button>
    </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
