<?php $this->layout('layouts/default', ['title' => 'Log in']); ?>

<h1>Log in</h1>

<form method="POST" action="/login">
    <?= $form->render() ?>
</form>
