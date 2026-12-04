<?php if (in_array($page, ['equipment', 'software', 'users', 'assignments'], true)): ?>
    <?php $inventoryEditor = in_array($page, ['equipment', 'software'], true);
    $formAction = $inventoryEditor ? 'save-item' : ($page === 'users' ? 'add-user' : 'assign');
    $heading = ['equipment' => 'Add equipment', 'software' => 'Add software', 'assignments' => 'New assignment', 'users' => 'Add user'][$page];
    $available = array_filter($data['equipment'], fn ($item) => $item['count'] > 0);
    $canAssign = $available && $data['users']; ?>
    <dialog id="editor" aria-labelledby="editor-title" <?= ($_GET['add'] ?? null) === '1' || ($page === 'assignments' && isset($available[$preselected])) ? 'data-auto-open' : '' ?>>
        <div class="dialog-heading"><h2 id="editor-title" data-default="<?= e($heading) ?>"><?= e($heading) ?></h2><button class="button close" type="button" data-close aria-label="Close">×</button></div>
        <form method="post" class="fields">
            <?php formFields($formAction); ?>
            <?php if ($inventoryEditor): ?>
                <label>Name<input name="name" maxlength="120" required></label>
                <label>Type<input name="type" maxlength="80" required></label>
                <label><?= $page === 'equipment' ? 'Available units' : 'License count' ?><input name="count" type="number" min="0" max="1000000" required></label>
            <?php elseif ($page === 'users'): ?>
                <?php require __DIR__ . '/user-fields.php'; ?>
            <?php elseif ($canAssign): ?>
                <label>Equipment<select name="item" required>
                    <option value="">Select equipment</option>
                    <?php foreach ($available as $id => $row): ?><option value="<?= e($id) ?>" <?= $id === $preselected ? 'selected' : '' ?>><?= e($row['name']) ?> (<?= e($row['count']) ?> available)</option><?php endforeach; ?>
                </select></label>
                <label>User<select name="user" required>
                    <option value="">Select a user</option>
                    <?php foreach ($data['users'] as $id => $user): ?><option value="<?= e($id) ?>"><?= e(nameOf($user)) ?></option><?php endforeach; ?>
                </select></label>
                <label>Expected return date<input name="due" type="date" min="<?= e($today) ?>" max="9999-12-31" required></label>
            <?php else: ?>
                <p class="muted">An assignment requires available equipment and at least one user account.</p>
            <?php endif; ?>
            <div class="dialog-actions"><button class="button" type="button" data-close>Cancel</button><?php if ($page !== 'assignments' || $canAssign): ?><button class="button primary"><?= $page === 'assignments' ? 'Create assignment' : 'Save' ?></button><?php endif; ?></div>
        </form>
    </dialog>
<?php endif; ?>
<?php if (in_array($page, ['equipment', 'software', 'users'], true)): ?>
    <dialog id="remove-dialog" aria-labelledby="remove-title">
        <div class="dialog-heading"><h2 id="remove-title">Remove record</h2><button class="button close" type="button" data-close aria-label="Close">×</button></div>
        <form method="post" class="fields">
            <?php formFields($page === 'users' ? 'remove-user' : 'remove-item'); ?>
            <p>Remove <strong data-remove-name></strong>?</p>
            <div class="dialog-actions"><button class="button" type="button" data-close>Cancel</button><button class="button destructive">Remove</button></div>
        </form>
    </dialog>
<?php endif; ?>