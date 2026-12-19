# Bare

A small PHP starter for websites that need a few pages, a form or two, and maybe a login,
without the weight of Symfony or Laravel.

Bare is a **project template, not a library**: you copy it and the code becomes yours.
It is built from well-known packages (League Route, Container and Plates, Laminas Diactoros,
Eloquent, phpdotenv) and about 1,400 lines of its own (comments included), in `core/`.

**What you get:** routing, templates, dependency injection, forms with validation, CSRF
protection, flash messages, optional login with roles and permissions, security headers
and a Content-Security-Policy, error pages you can restyle, JSON request bodies, a small
migration runner, tests and static analysis.

**What you do not get:** an admin interface, a mailer, a queue, a cache, file uploads,
or password reset by email. If you need these, use a full framework.

## Requirements

- PHP 8.3 or newer, with the `mbstring` extension
- [Composer](https://getcomposer.org/)
- A database (MySQL 8.4 or newer, or SQLite) only if you use users or Eloquent models

## Quick start

```bash
composer create-project berramou/bare my-site
cd my-site
composer serve
```

Open <http://localhost:8000>. `composer create-project` also copies `.env.example` to `.env`.

Or clone the repository instead:

```bash
git clone https://github.com/berramou/bare.git my-site
cd my-site
composer install
cp .env.example .env
composer serve
```

You can use [Lando](https://docs.lando.dev/) instead of `composer serve`. From a clone:

```bash
cp .env.example .env
lando start
lando composer install
lando composer migrate   # only if you use users or models
```

Then open <https://bare.lndo.site>.

## Configuration

Settings are read from `.env`. A real environment variable wins over the file.

| Setting | Default | Meaning |
|---|---|---|
| `APP_DEBUG` | `false` | Show error details in the browser. Never enable it in production. |
| `APP_URL` | empty | Public address, used by `$this->url()` to build full links. |
| `DB_DRIVER` | `mysql` | `mysql` or `sqlite`. |
| `DB_HOST`, `DB_PORT` | `127.0.0.1`, `3306` | Database server. |
| `DB_DATABASE` | none | Database name, or the file for SQLite. **Without it, no database is used.** |
| `DB_USERNAME`, `DB_PASSWORD` | none | Database credentials. |

## Directory layout

```
config/auth.php      Roles and their permissions
config/theme.php     Stylesheets of the layout
core/                The framework: application, routing, forms, auth, middleware
public/              The web root: index.php and assets (css, js, images)
resources/templates/ Plates templates
routes/              Route files: every *.php file here is loaded
database/migrations/ Migration files, run with `composer migrate`
scripts/             Command line scripts (migrate, create users)
src/                 Your code: controllers, models, services
tests/               PHPUnit tests
var/                 Written at runtime (login attempts). Not in git.
```

## How a request is handled

1. The web server sends the request to `public/index.php`.
2. `Bare\Application` loads `.env`, builds the container and loads every file in `routes/`.
3. Middleware runs: session, JSON body, CSRF check, then the access rule of the route if it has one.
4. The controller is created, with its constructor dependencies injected, and returns a response.
5. Security headers are added and the response is sent.
6. A missing page, a refused request or an exception becomes an error page (see below), and
   exceptions are logged with `error_log`.

## Pages, controllers and routes

A route is a URL, a controller class and a method. Controllers are only created when their
route matches.

```php
// routes/web.php
return static function (RouteBuilder $router, ContainerInterface $container): void {
    $router->get('/about', [AboutController::class, 'index']);
};
```

```php
// src/Controllers/AboutController.php
class AboutController extends BaseController
{
    public function index(): HtmlResponse
    {
        return $this->render('about', ['title' => 'About us']);
    }
}
```

```php
<?php // resources/templates/about.php ?>
<?php $this->layout('layouts/default', ['title' => $title]); ?>

<h1><?= $this->e($title) ?></h1>
```

Always escape values in templates with `$this->e()`.

A page that only shows a template needs no controller:

```php
$router->view('/about', 'about');                       // resources/templates/about.php
$router->view('/contact', 'contact', ['title' => 'Contact']);   // with variables
```

### Error pages

A missing page, a refused request or a crash shows `resources/templates/error/default.php`.
To restyle one status, add `error/404.php`, `error/403.php`, `error/500.php`, and so on: the
template gets `$status`, `$message` and `$debug`. If an error page cannot be rendered (for
example the database is down and the layout needs it), a plain page is sent instead.

Requests under `/api/`, or that send `Accept: application/json`, get `{"error": "..."}`.

### JSON requests

A request with `Content-Type: application/json` is read like a form: use
`$request->getParsedBody()`. The body must be a JSON object of at most 1 MB, or the answer
is 400 (413 when too large). The CSRF token is still required, in the `X-CSRF-Token` header
or the `csrf_token` field. This protects browsers that are logged in; it also means that
a token-less script cannot call a session protected API.

Services are injected the same way: add `ExampleService $service` to a controller
constructor and it is created for you. See `src/Controllers/ExampleController.php`.

## Forms

```php
$form = (new Form())
    ->addField('name', 'text', ['label' => 'Name', 'required' => true, 'max' => 255])
    ->addField('email', 'email', ['label' => 'Email', 'required' => true])
    ->addField('submit', 'submit', ['label' => 'Send']);

$form->setData((array) $request->getParsedBody());

if ($form->validate()) {
    $data = $form->getData(); // Only the fields you declared.
}
```

Field types: `text`, `email`, `password`, `textarea`, `select`, `radio`, `checkbox`, `submit`.
Options: `label`, `required`, `min`, `max`, `choices`.
In a template, `<?= $form->render() ?>` prints the fields, escaped, with the CSRF token.
See `src/Controllers/FormExampleController.php`.

Every POST, PUT, PATCH and DELETE request must carry the token, in the `csrf_token` field or
the `X-CSRF-Token` header. Get it with `Bare\Security\Csrf::token()`.

## Styling

The layout ships with [Simple.css](https://simplecss.org/) (MIT, about 3 KB gzipped), which styles
plain HTML: no classes to add, and no build step. The stylesheets are listed in
`config/theme.php`:

```php
return [
    'stylesheets' => [
        '/css/vendor/simple.min.css',   // remove this line to turn it off
        '/css/style.css',               // your styles, loaded last
    ],
];
```

To use another framework, copy its CSS file into `public/assets/css/vendor/` and list it
instead. Keep the files on your site: the Content-Security-Policy blocks stylesheets from a
CDN. The home page does not use the layout, so it has its own stylesheet.

## Users and permissions

This part is optional and needs a database.

```bash
composer migrate                     # create the users table (php scripts/migrate.php)
php scripts/create_user.php          # first run: the superadmin, user 1
php scripts/create_user.php admin    # another user, with the "admin" role
php scripts/create_user.php --demo   # test accounts, only with APP_DEBUG=true
```

Roles and their permissions are in `config/auth.php`. Logged in users also get the
`authenticated` permissions, and user 1 is allowed everything.

**Routes are public unless you add a rule:**

```php
$access = $container->get(Access::class);

$router->get('/account', [AuthController::class, 'account'])
    ->middleware($access->authenticated());

$router->get('/user/create', [UserController::class, 'create'])
    ->middleware($access->can('user.create'));
```

Protect the POST route as well as the page that shows its form. In templates, use
`$this->can('user.create')` and `$this->isLoggedIn()`.

Logged in users can change their password at `/account/password`. Changing it, or having it
changed in the database, ends every other session of that user.

Anonymous visitors are sent to `/login`, or get a 401 on `/api/` paths. Login is limited to
5 attempts per email and IP address every 15 minutes. A site behind a proxy sees one IP address
for everyone, so the limit then applies per email only.

### Migrations

A migration is a file in `database/migrations/` that returns a function receiving the schema
builder. Files run once, in name order, and are recorded in a `migrations` table.

```php
// database/migrations/0002_create_posts_table.php
return static function (Illuminate\Database\Schema\Builder $schema): void {
    $schema->create('posts', static function ($table): void {
        $table->increments('id');
        $table->string('title');
    });
};
```

There is no rollback: to undo a change, write a new migration.

### Without a database or without users

Nothing needs to be removed. Leave `DB_DATABASE` empty and pages without models work;
the login routes and the user pages are then the only ones that fail. To drop them for good,
delete the routes you do not want in `routes/`, then `AuthController`, `UserController`
and their templates.

## Security

Out of the box, Bare escapes form output, checks CSRF tokens, hashes passwords with
`password_hash`, starts sessions with `HttpOnly`, `SameSite=Lax` and strict mode, renews the
session on login, and sends `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`
and a Content-Security-Policy.

The policy blocks inline scripts and styles: put them in files under `public/assets`.
It is defined in `core/Application.php`.

The login is a starting point, not a complete account system. There is no password reset
by email, no email verification and no "remember me". Rate limiting only covers login and
password change. HSTS is left to your web server, once the site is HTTPS only. To report a vulnerability, read [SECURITY.md](SECURITY.md).

## Deployment

- Point the web server's document root at `public/`, never at the project folder.
- Run `composer install --no-dev --optimize-autoloader`.
- Use real environment variables or a `.env` file that is not readable from the web, with
  `APP_DEBUG=false`.
- Make `var/` writable by the web server.
- Run `php scripts/migrate.php` whenever you deploy a new migration.
- Apache works with the `.htaccess` in `public/`. For nginx, send every request that is not a
  file to `index.php`.

## Tests and code style

```bash
composer test    # PHPUnit
composer lint    # PSR-12 with PHP_CodeSniffer
composer analyse # static analysis with PHPStan
```

The tests run the whole application in memory, on a temporary SQLite database. To run them
on MySQL, create an empty database whose name contains `test` (the tests drop tables), then:

```bash
TEST_DB_DRIVER=mysql TEST_DB_HOST=127.0.0.1 TEST_DB_PORT=3306 \
TEST_DB_DATABASE=bare_test TEST_DB_USERNAME=root TEST_DB_PASSWORD=secret composer test
```

GitHub Actions runs them on PHP 8.3, 8.4 and 8.5, and the tests on MySQL 8.4.

## Updating

Bare is a template: there is no framework update to install. Read the [CHANGELOG](CHANGELOG.md)
and copy the changes you want into your project.

## Contributing

Issues and pull requests are welcome. Keep the framework small: a new feature should be needed
by most sites made of "a few pages". Run `composer lint`, `composer analyse` and `composer test` first, and add a test
for what you change.

## License

[MIT](LICENSE)
