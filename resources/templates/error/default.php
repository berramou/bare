<?php $this->layout('layouts/default', ['title' => 'Error ' . $status]); ?>

<h1>Error <?= $this->e((string) $status) ?></h1>

<?php if ($debug) : ?>
    <pre><?= $this->e($message) ?></pre>
<?php elseif ($status >= 500) : ?>
    <p>Something went wrong on our side. Please try again later.</p>
<?php else : ?>
    <p><?= $this->e($message) ?></p>
<?php endif; ?>
<p><a href="/">Back to the home page</a></p>
