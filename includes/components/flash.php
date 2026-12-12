<?php $flash = get_flash(); ?>
<?php if ($flash): ?>
    <?php $alertType = $flash['type'] === 'error' ? 'danger' : $flash['type']; ?>
    <div class="container mt-3">
        <div class="alert alert-<?= e($alertType) ?> mb-0" role="alert">
            <?= e($flash['message']) ?>
        </div>
    </div>
<?php endif; ?>
