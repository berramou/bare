# Changelog

All notable changes are listed here, following [Keep a Changelog](https://keepachangelog.com/).
Bare is a project template: to update, copy the changes you want into your project.

## [Unreleased]

First public version.

### Added
- Routing with League Route; controllers and services are autowired and created on demand.
- Plates templates, a layout, flash messages and error pages.
- Forms with escaped rendering and validation (`text`, `email`, `password`, `textarea`,
  `select`, `radio`, `checkbox`).
- CSRF protection on every state changing request.
- Optional login, roles and per route permissions, with a superadmin (user 1), a login
  throttle and a script to create users.
- Optional database through Eloquent, for MySQL or SQLite.
- Security headers and a Content-Security-Policy.
- `APP_URL` setting and `url()` template function.
- PHPUnit tests, PSR-12 code style, GitHub Actions on PHP 8.2 to 8.4 and MySQL 5.7 and 8.4.
- `composer serve` to start a local server.
