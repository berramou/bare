<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php foreach ($this->stylesheets() as $stylesheet) : ?>
  <link rel="stylesheet" href="<?= $this->e($this->asset($stylesheet)) ?>">
<?php endforeach; ?>
  <link rel="icon" href="<?= $this->asset('/images/favicon.ico') ?>"/>
  <title><?= $this->e($title) ?></title>
</head>
<body>
<?php if ($this->isLoggedIn()) : ?>
<nav>
    <a href="/account">My account</a>
    <form method="POST" action="/logout">
        <input type="hidden" name="csrf_token" value="<?= $this->e($this->csrfToken()) ?>">
        <button type="submit">Log out</button>
    </form>
</nav>
<?php endif; ?>
<?= $this->insert('flash/messages') ?>
<?= $this->section('content') ?>
</body>
</html>