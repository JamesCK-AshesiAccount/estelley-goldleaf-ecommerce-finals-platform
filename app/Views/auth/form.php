<?php
/** I used AI explanations and suggestions to help with this part: accessible account form; all returned input is escaped. */
use App\Core\Security;
$register = $mode === 'register';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Security::escape($title) ?></title>
    <link rel="stylesheet" href="/assets/foundation.css">
    <link rel="stylesheet" href="/assets/brand.css">
    <link rel="stylesheet" href="/assets/experience.css">
<link rel="stylesheet" href="/assets/typography.css">
<?php require dirname(__DIR__).'/shared/favicon.php'; ?>
</head>
<body>
<?php require dirname(__DIR__).'/shared/ai-declaration.php'; ?>
<main class="account-shell">
    <?php require dirname(__DIR__).'/shared/brand.php'; ?>
    <p class="slogan">The art of caring.</p><p><a href="/">← Back to home</a> · <a href="/care">Explore our care</a></p>
    <h1><?= $register ? 'Care begins with you.' : 'Welcome back.' ?></h1>
    <p><?= $register ? 'Create an account to manage future purchases, care requests and quotations.' : 'Sign in to your Estelley Goldleaf account.' ?></p>
    <?php if ($notice): ?><p class="notice" role="status"><?= Security::escape($notice) ?></p><?php endif; ?>
    <?php if ($errors): ?>
        <div class="form-errors" role="alert" tabindex="-1">
            <p>Please check the following:</p>
            <ul><?php foreach ($errors as $message): ?><li><?= Security::escape($message) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>
    <form action="/<?= $register ? 'register' : 'login' ?>" method="post">
        <input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>">
        <?php if ($register): ?>
            <label for="name">Full name</label>
            <input id="name" name="name" autocomplete="name" required minlength="2" maxlength="100" value="<?= Security::escape($old['name'] ?? '') ?>" <?= isset($errors['name']) ? 'aria-invalid="true"' : '' ?>>
        <?php endif; ?>
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" autocomplete="email" required maxlength="254" value="<?= Security::escape($old['email'] ?? '') ?>" <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required <?= $register ? 'minlength="12" pattern="(?=.*[A-Z])(?=.*[\p{P}\p{S}]).{12,}" aria-describedby="password-help" title="Use at least 12 characters, a capital letter and a special character."' : '' ?> <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
        <?php if ($register): ?>
            <p id="password-help" class="field-help">Use a password of at least 12 characters containing a capital letter and a special character, such as %, ^, &amp; or *.</p>
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="12" <?= isset($errors['password_confirmation']) ? 'aria-invalid="true"' : '' ?>>
        <?php endif; ?>
        <button type="submit"><?= $register ? 'Create account' : 'Sign in' ?> <span aria-hidden="true">→</span></button>
    </form>
    <p><?= $register ? 'Already have an account?' : 'New to Estelley Goldleaf?' ?> <a href="/<?= $register ? 'login' : 'register' ?>"><?= $register ? 'Sign in' : 'Create an account' ?></a></p>
    <p class="field-help">Choose a unique password. Never share your sign-in details.</p>
</main>
</body>
</html>
