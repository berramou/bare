# Bare Framework

**Bare Framework** is a lightweight and minimalistic PHP framework designed for simplicity and speed. It provides essential features like routing, templating with Plates, and database handling with Eloquent ORM.

---

## 🚀 Features

- Simple routing system using `League\Route`
- Lightweight templating with `Plates`
- Eloquent ORM for database interactions
- Dependency Injection with `League\Container`
- `.env` support for configuration
- PSR-7 & PSR-15 middleware compatibility
- CSRF protection on every POST/PUT/PATCH/DELETE request
- Login, roles and per route permissions
- Escaped form rendering and server side validation
- Asset management for CSS, JS, and images

---

## 📦 Installation

### 1. Clone the repository
```sh
git clone https://github.com/berramou/bare.git
cd bare
```

### 2. Install Lando (optional)
Lando is recommended for an easy development environment setup.

Check the [Lando documentation](https://docs.lando.dev/) for installation instructions.

### 3. Install dependencies
```sh
lando composer install
```

### 4. Configure environment variables
Copy `.env.example` to `.env` and update the database credentials as needed.
The database is optional: remove the `DB_*` lines if your pages do not need one.
Set `APP_DEBUG=true` locally to see error details. Never enable it in production.

### 5. Start the development server
```sh
lando start
```

---

## 📜 Routing Example

Routes are defined in the `/routes` directory (`web.php`, `api.php`, etc.).
Controllers are only created when their route matches.

```php
use App\Controllers\HomeController;
use Bare\Routing\RouteBuilder;

return static function (RouteBuilder $router): void {
    $router->get('/', [HomeController::class, 'index']);
};
```

---

## 🔐 Users and permissions

This part needs a database. Pages without access rules work without one.

```bash
php scripts/create_users_table.php
php scripts/create_user.php          # first run: the superadmin, user 1
php scripts/create_user.php admin    # another user with the "admin" role
php scripts/create_user.php --demo   # test accounts, needs APP_DEBUG=true
```

Roles and their permissions are listed in `config/auth.php`. Logged in users also get
the `authenticated` permissions, and user 1 is allowed everything.

**Routes are public unless you add a rule:**

```php
return static function (RouteBuilder $router, ContainerInterface $container): void {
    $access = $container->get(Access::class);

    $router->get('/account', [AuthController::class, 'account'])
        ->middleware($access->authenticated());

    $router->get('/user/create', [UserController::class, 'create'])
        ->middleware($access->can('user.create'));
};
```

Protect the POST route as well as the page showing its form.
In templates, use `$this->can('user.create')` and `$this->isLoggedIn()`.

Anonymous visitors are redirected to `/login`, or get a 401 on `/api/` paths.
Login is limited to 5 attempts per email and IP address every 15 minutes, counted in
`var/`, which the web server must be able to write.

---

## 📌 Example: Creating a Controller, Route, and Form

### 1. Create a Controller
Create it in `src/Controllers`. Constructor dependencies are injected automatically.

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use Bare\Controllers\BaseController;
use Bare\Forms\Form;
use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\Response\RedirectResponse;
use Psr\Http\Message\ServerRequestInterface;

class ContactController extends BaseController
{
    public function show(): HtmlResponse
    {
        return $this->render('form/contact', ['form' => $this->createForm()]);
    }

    public function submit(ServerRequestInterface $request): HtmlResponse|RedirectResponse
    {
        $form = $this->createForm()->setData((array) $request->getParsedBody());

        if (!$form->validate()) {
            return $this->render('form/contact', ['form' => $form], 422);
        }

        // Use $form->getData() here.

        return new RedirectResponse('/contact');
    }

    private function createForm(): Form
    {
        return (new Form())
            ->addField('name', 'text', ['label' => 'Name', 'required' => true, 'max' => 255])
            ->addField('email', 'email', ['label' => 'Email', 'required' => true])
            ->addField('submit', 'submit', ['label' => 'Submit']);
    }
}
```

Field types: `text`, `email`, `password`, `textarea`, `select`, `radio`, `checkbox`, `submit`.
Options: `label`, `required`, `min`, `max`, `choices`.

### 2. Define the Routes
In `routes/web.php`:

```php
$router->get('/contact', [ContactController::class, 'show']);
$router->post('/contact', [ContactController::class, 'submit']);
```

### 3. Create the Form View
In `resources/templates/form/contact.php`:

```php
<?php $this->layout('layouts/default', ['title' => 'Contact']); ?>

<form method="POST" action="/contact">
    <?= $form->render() ?>
</form>
```

`$form->render()` includes the CSRF token. For a hand written form or an AJAX call,
send `Bare\Security\Csrf::token()` as the `csrf_token` field or the `X-CSRF-Token` header.

---

## 🎯 Running & Testing the Application

- Run `lando start` to start the development server.
- Open your browser and visit `https://bare.lndo.site`.

For additional details, check the `src` folder for controllers, models, and services.
Run the tests with `composer test`, and check the coding style (PSR-12) with `composer lint`.
The tests use their own temporary SQLite database, so they need the `pdo_sqlite` extension.

Pages are sent with a strict Content-Security-Policy: put scripts and styles in files under
`public/assets`, not inline. The policy is defined in `core/Application.php`.

To build full links, set `APP_URL` in `.env` and use `$this->url('/path')` in templates or
`Bare\Support\Url::to('/path')` in PHP.

---

Happy coding! 🚀

---

## 📄 License

[MIT](LICENSE)
