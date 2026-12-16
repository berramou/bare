<?php $this->layout('layouts/default', ['title' => 'My account']); ?>

<h1>My account</h1>

<p><?= $this->e($user->name) ?> (<?= $this->e($user->email) ?>), role: <?= $this->e($user->role) ?></p>

<p><a href="/account/password">Change my password</a></p>

<?php if ($this->can('user.create')) : ?>
    <p><a href="/user/create">Create a user</a></p>
<?php endif; ?>
