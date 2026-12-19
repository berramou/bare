<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bare PHP Framework</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@300;400;500;600;700&amp;display=swap">
  <link rel="stylesheet" href="<?= $this->asset('/css/home.css') ?>">
  <link rel="icon" href="<?= $this->asset('/images/favicon.ico') ?>">
  <script src="<?= $this->asset('/js/home.js') ?>" defer></script>
</head>
<body>
<!-- Header -->
<header>
  <div class="container">
    <div class="header-content">
      <div class="logo">
        <div class="logo-icon"></div>
        <span>Bare</span>
      </div>

      <nav>
        <a href="#features" class="nav-link">Features</a>
        <a href="#get-started" class="nav-link">Documentation</a>
        <a href="https://github.com/berramou/bare" class="nav-link">Community</a>
      </nav>

      <div class="cta-buttons">
        <a href="https://github.com/berramou/bare" class="github-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M15 22v-4a4.8 4.8 0 0 0-1-3.5c3 0 6-2 6-5.5.08-1.25-.27-2.48-1-3.5.28-1.15.28-2.35 0-3.5 0 0-1 0-3 1.5-2.64-.5-5.36-.5-8 0C6 2 5 2 5 2c-.3 1.15-.3 2.35 0 3.5A5.403 5.403 0 0 0 4 9c0 3.5 3 5.5 6 5.5-.39.49-.68 1.05-.85 1.65-.17.6-.22 1.23-.15 1.85v4"></path>
            <path d="M9 18c-4.51 2-5-2-7-2"></path>
          </svg>
        </a>
        <a href="https://github.com/berramou/bare" class="btn btn-outline">Download</a>
        <a href="#get-started" class="btn btn-primary">Get Started</a>
      </div>
    </div>
  </div>
</header>

<!-- Hero Section -->
<section class="hero">
  <div class="container">
    <h1>Bare PHP Framework</h1>
    <p>A lightweight and minimalistic PHP framework for building elegant web applications</p>

    <div class="hero-buttons">
      <a href="#get-started" class="btn btn-primary">
        Get Started
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-right">
          <path d="M5 12h14"></path>
          <path d="m12 5 7 7-7 7"></path>
        </svg>
      </a>
      <a href="https://github.com/berramou/bare" class="btn btn-outline">View on GitHub</a>
    </div>

    <div class="code-block">
                <pre>
// routes/web.php
return static function (RouteBuilder $router): void {
    $router-&gt;get('/', [HomeController::class, 'index']);
};</pre>
    </div>
  </div>
</section>

<!-- Features Section -->
<section class="features" id="features">
  <div class="container">
    <h2>Why Choose Bare?</h2>

    <div class="features-grid">
      <!-- Feature 1 -->
      <div class="feature-card">
        <div class="feature-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"></path>
          </svg>
        </div>
        <h3>Lightweight</h3>
        <p>A small codebase and a handful of dependencies. Easy to read in an afternoon</p>
      </div>

      <!-- Feature 2 -->
      <div class="feature-card">
        <div class="feature-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
          </svg>
        </div>
        <h3>Safe defaults</h3>
        <p>CSRF protection, hashed passwords, escaped forms and security headers out of the box</p>
      </div>

      <!-- Feature 3 -->
      <div class="feature-card">
        <div class="feature-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="16 18 22 12 16 6"></polyline>
            <polyline points="8 6 2 12 8 18"></polyline>
          </svg>
        </div>
        <h3>Simple API</h3>
        <p>Intuitive and easy-to-learn API that gets out of your way</p>
      </div>

      <!-- Feature 4 -->
      <div class="feature-card">
        <div class="feature-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
          </svg>
        </div>
        <h3>Small Footprint</h3>
        <p>Built on a few proven PHP League, Laminas and Illuminate packages</p>
      </div>

      <!-- Feature 5 -->
      <div class="feature-card">
        <div class="feature-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="3" y1="9" x2="21" y2="9"></line>
            <line x1="9" y1="21" x2="9" y2="9"></line>
          </svg>
        </div>
        <h3>Flexible Views</h3>
        <p>Plain PHP templates powered by Plates</p>
      </div>

      <!-- Feature 6 -->
      <div class="feature-card">
        <div class="feature-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M19.439 7.85c-.049.322.059.648.289.878l1.568 1.568c.47.47.706 1.087.706 1.704s-.235 1.233-.706 1.704l-1.611 1.611a.98.98 0 0 1-.837.276c-.47-.07-.802-.48-.743-.95l.067-.551c.073-.595-.11-1.2-.55-1.64l-1.325-1.325c-.47-.47-1.1-.67-1.71-.55l-.54.09c-.448.072-.846-.224-.89-.672l-.044-.452a1.193 1.193 0 0 1 .325-.937l2.12-2.123c.261-.261.628-.389.989-.357.489.045.848.37.891.86l.8.503zM3 9h6m-6 5h5"></path>
          </svg>
        </div>
        <h3>Extendable</h3>
        <p>Add only what you need with simple extension points</p>
      </div>
    </div>
  </div>
</section>

<!-- Get Started Section -->
<section class="get-started" id="get-started">
  <div class="container">
    <h2>Get Started in Seconds</h2>
    <p class="get-started-desc">Bare's installation is as minimal as its footprint</p>

    <div class="tabs">
      <div class="tab-list">
        <button type="button" class="tab-trigger active" data-tab="composer">Using Git</button>
        <button type="button" class="tab-trigger" data-tab="manual">Manual Download</button>
      </div>

      <div id="composer" class="tab-content active">
        <div class="code-block">
          <pre>git clone https://github.com/berramou/bare.git
cd bare
composer install</pre>
        </div>
        <p class="note">
          Then add a controller for your page:
        </p>
        <div class="code-block">
                        <pre>
// src/Controllers/HomeController.php
class HomeController extends BaseController
{
    public function index(): HtmlResponse
    {
        return $this-&gt;render('home');
    }
}</pre>
        </div>
      </div>

      <div id="manual" class="tab-content">
        <p class="note-intro">
          Download the latest release from GitHub and extract it into your project:
        </p>
        <div class="centered">
          <a href="https://github.com/berramou/bare/releases/latest" class="btn btn-primary">Download Latest Release</a>
        </div>
        <p class="note">
          Run <code>composer install</code>, then point your web root to <code>public/</code>:
        </p>
        <div class="code-block">
                        <pre>
// public/index.php
require_once __DIR__ . '/../vendor/autoload.php';

(new \Bare\Application())-&gt;handleRequest();</pre>
        </div>
      </div>
    </div>

    <div class="get-started-buttons">
      <a href="https://github.com/berramou/bare" class="btn btn-outline">Read Docs</a>
      <a href="https://github.com/berramou/bare" class="btn btn-primary">View Examples</a>
    </div>
  </div>
</section>

<!-- Footer -->
<footer>
  <div class="container">
    <div class="footer-top">
      <div class="footer-logo">
        <div class="footer-logo-icon"></div>
        <span>Bare</span>
      </div>

      <div class="social-links">
        <a href="https://github.com/berramou/bare" class="social-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M15 22v-4a4.8 4.8 0 0 0-1-3.5c3 0 6-2 6-5.5.08-1.25-.27-2.48-1-3.5.28-1.15.28-2.35 0-3.5 0 0-1 0-3 1.5-2.64-.5-5.36-.5-8 0C6 2 5 2 5 2c-.3 1.15-.3 2.35 0 3.5A5.403 5.403 0 0 0 4 9c0 3.5 3 5.5 6 5.5-.39.49-.68 1.05-.85 1.65-.17.6-.22 1.23-.15 1.85v4"></path>
            <path d="M9 18c-4.51 2-5-2-7-2"></path>
          </svg>
        </a>
        <a href="https://github.com/berramou/bare" class="social-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6 2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4-.9-4.2 4-6.6 7-3.8 1.1 0 3-1.2 3-1.2z"></path>
          </svg>
        </a>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="copyright">
        &copy; <?= date('Y') ?> Bare PHP Framework. All rights reserved.
      </div>

      <div class="footer-links">
        <a href="https://github.com/berramou/bare" class="footer-link">Documentation</a>
        <a href="https://github.com/berramou/bare" class="footer-link">Contribute</a>
        <a href="https://github.com/berramou/bare" class="footer-link">License</a>
        <div class="made-with-love">
          Made with
          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="#ef4444" stroke="#ef4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="heart-icon">
            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
          </svg>
          by the community
        </div>
      </div>
    </div>
  </div>
</footer>

</body>
</html>