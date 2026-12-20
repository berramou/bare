# Changelog

All notable changes are listed here, following [Keep a Changelog](https://keepachangelog.com/).
Bare is a project template: to update, copy the changes you want into your project.

## [Unreleased]

## [0.1.0] - 2026-12-19

First public version. Requires PHP 8.3 or newer.

### Added
- Routing with League Route; controllers and services are autowired and created on demand.
- Plates templates, a layout and flash messages.
- Simple.css 2.3.7 as the default style, listed in `config/theme.php`.
- Error pages that a site can restyle (`error/404.php`, `error/default.php`), JSON errors for
  `/api/` and `Accept: application/json`.
- `$router->view('/about', 'about')` for pages without a controller.
- JSON request bodies, read with `getParsedBody()`.
- Password change at `/account/password`; it ends the user's other sessions.
- A small migration runner (`composer migrate`, files in `database/migrations`).
- Forms with escaped rendering and validation (`text`, `email`, `password`, `textarea`,
  `select`, `radio`, `checkbox`).
- CSRF protection on every state changing request.
- Optional login, roles and per route permissions, with a superadmin (user 1), a login
  throttle and a script to create users.
- Optional database through Eloquent, for MySQL 8.4 or newer, or SQLite.
- Security headers and a Content-Security-Policy.
- `APP_URL` setting and `url()` template function.
- PHPUnit tests, PSR-12 code style, PHPStan (`composer analyse`), GitHub Actions on PHP 8.3
  to 8.5, and MySQL 8.4.
- `composer serve` to start a local server.

[Unreleased]: https://github.com/berramou/bare/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/berramou/bare/releases/tag/v0.1.0
