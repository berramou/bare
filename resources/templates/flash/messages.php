<?php foreach ($this->flashMessages() as $type => $messages) : ?>
    <div class="alert alert-<?= $this->e($type) ?>" role="alert">
        <?php foreach ($messages as $message) : ?>
            <p><?= $this->e($message) ?></p>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
