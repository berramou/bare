<?php $this->layout('layouts/default', ['title' => 'Change password']); ?>

<h1>Change password</h1>

<form method="POST" action="/account/password">
    <?= $form->render() ?>
</form>
