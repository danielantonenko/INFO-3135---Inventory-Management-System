<?php
$nav = ['dashboard' => '▦', 'equipment' => '▣', 'software' => '◇', 'assignments' => '⇄'];
if ($admin) {
    $nav += ['users' => '♙', 'audit' => '≡'];
}
$descriptions = [
    'dashboard' => 'Monitor stock levels and equipment returns.',
    'equipment' => 'Browse devices and track available inventory.',
    'software' => 'Browse software and review license counts.',
    'assignments' => $admin ? 'Manage equipment checkouts and returns.' : 'Review your equipment checkout and return dates.',
    'users' => 'Manage accounts for equipment borrowers.',
    'audit' => 'Review inventory, account, and assignment changes.',
    'search' => 'Find equipment and software by name or type.',
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pages[$page]) ?> · IT Inventory</title>
<link rel="stylesheet" href="assets/style.css">
<script defer src="assets/app.js"></script>
</head>
<body>
<?php if ($authPage): ?>
    <main class="auth">
        <aside class="auth-brand">
            <div class="brand"><span class="brand-icon" aria-hidden="true">▦</span> IT Inventory</div>
            <div><h2>Keep track of your IT inventory.</h2><p>Manage equipment, software licenses, and returns in one place.</p></div>
        </aside>
        <section class="auth-panel">
            <div class="auth-card">
                <h1><?= e($pages[$page]) ?></h1>
                <p class="muted">Explore the frontend with sample data for this browser session.</p>
                <?php require __DIR__ . '/message.php'; ?>
                <form method="post" class="fields">
                     <?php formFields($page === 'register' ? 'register' : 'sign-in'); ?>
                        <?php if ($page === 'register'): ?>
                         <?php require __DIR__ . '/user-fields.php'; ?>
                        <label>Confirm password<input name="confirm" type="password" autocomplete="new-password" minlength="8" required></label>
                        <?php else: ?>
                        <label>Email address<input name="email" type="email" autocomplete="email" maxlength="254" required></label>
                        <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
                    <?php endif; ?>
                <button class="button primary"><?= $page === 'register' ? 'Create account' : 'Sign in' ?></button>
            </form>
                <div class="auth-links">
                    <?php if ($page !== 'login'): ?><a href="?page=login">User sign-in</a><?php endif; ?>
                    <?php if ($page !== 'register'): ?><a href="?page=register">Register</a><?php endif; ?>
                    <?php if ($page !== 'admin-login'): ?><a href="?page=admin-login">Admin sign-in</a><?php endif; ?>
                </div>
            </div>
        </section>
    </main>
<?php else: ?>
    <a class="skip" href="#main">Skip to content</a>
    <div class="shell">
        <aside class="sidebar" id="sidebar">
            <a href="?page=dashboard" class="brand"><span class="brand-icon" aria-hidden="true">▦</span><span>IT Inventory<small>Asset management</small></span></a>
            <nav aria-label="Main navigation">
                <?php foreach ($nav as $key => $icon): ?>
                    <?php if ($key === 'users'): ?><div class="nav-label">Administration</div><?php endif; ?>
                    <a href="?page=<?= e($key) ?>" <?= $page === $key ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><?= e($icon) ?></span><?= e($pages[$key]) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="sidebar-footer"><span class="demo-dot"></span> Demo workspace</div>
        </aside>
        <div class="workspace">
            <header class="topbar">
                <button type="button" class="button menu-toggle" aria-label="Toggle navigation" aria-controls="sidebar" aria-expanded="false">☰</button>
                <form method="get" class="global-search" role="search">
                    <input type="hidden" name="page" value="search">
                    <label class="sr-only" for="global-query">Search inventory</label>
                    <input id="global-query" name="q" type="search" placeholder="Search inventory…" value="<?= e($query) ?>" required>
                    <button type="submit" aria-label="Search inventory">⌕</button>
                </form>
                <div class="account-tools">
                    <details class="popover">
                        <summary aria-label="Notifications">♢ <span class="notification-count"><?= e(count($low) + count($returns)) ?></span></summary>
                        <div class="popover-sheet">
                            <strong>Notifications</strong>
                            <a href="?page=dashboard#stock"><?= e(count($low)) ?> low-stock items</a>
                            <a href="?page=dashboard#returns"><?= e(count($returns)) ?> returns due soon or overdue</a>
                        </div>
                    </details>
                    <details class="popover">
                        <summary class="profile"><span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($account['name'], 0, 1))) ?></span><span class="profile-name"><?= e($account['name']) ?><small><?= $admin ? 'Administrator' : 'Regular user' ?></small></span></summary>
                        <div class="popover-sheet"><form method="post"><?php formFields('logout'); ?><button class="button">Sign out</button></form></div>
                    </details>
                </div>
            </header>
            <main id="main" class="content">
                <div class="page-heading">
                    <div><h1><?= e($pages[$page]) ?></h1><p><?= e($descriptions[$page]) ?></p></div>
                    <?php if ($admin && in_array($page, ['dashboard', 'equipment', 'software', 'assignments', 'users'], true)): ?>
                        <div class="actions">
                            <?php if ($page === 'dashboard'): ?>
                                <a class="button" href="?page=equipment&amp;add=1">Add equipment</a>
                                <a class="button primary" href="?page=assignments&amp;add=1">+ New assignment</a>
                            <?php else: ?>
                                <button class="button primary" type="button" data-open="editor">+ <?= e(['equipment' => 'Add equipment', 'software' => 'Add software', 'assignments' => 'New assignment', 'users' => 'Add user'][$page]) ?></button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php require __DIR__ . '/message.php'; ?>
                <?php require __DIR__ . '/content.php'; ?>
            </main>
        </div>
    </div>
<?php endif; ?>
</body>
</html>