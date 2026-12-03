<?php if ($flash): ?>
    <div class="message <?= $flashError ? 'danger' : 'good' ?>" role="<?= $flashError ? 'alert' : 'status' ?>"><?= e($flash) ?></div>
<?php endif; ?>