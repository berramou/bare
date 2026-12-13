<?php $this->layout('layouts/default', ['title' => 'Create User']); ?>

<h1>Create User</h1>

<form method="POST" action="/user/store">
  <?= $form->render() ?>
</form>
