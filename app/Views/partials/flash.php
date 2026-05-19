<?php $flash = \App\Core\Flash::get(); ?>
<?php if ($flash): ?>
    <div class="flash flash-<?= e($flash['type']) ?>">
        <?= e($flash['message']) ?>
    </div>
<?php endif; ?>
