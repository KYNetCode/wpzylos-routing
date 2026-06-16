# WPZylos Routing

[![PHP Version](https://img.shields.io/badge/php-%5E8.0-blue)](https://php.net)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![GitHub](https://img.shields.io/badge/GitHub-KYNetCode-181717?logo=github)](https://github.com/KYNetCode/wpzylos-routing)

Full-featured routing package for WordPress with frontend routes, REST API endpoints, and AJAX actions.

📖 **[Full Documentation](https://wpzylos.com)** | 🐛 **[Report Issues](https://github.com/KYNetCode/wpzylos-routing/issues)**

---

## ✨ Features

- **Frontend Routing** — Custom URL patterns with WordPress rewrite integration
- **REST API Routing** — Fluent API for `/wp-json/` endpoints
- **AJAX Routing** — Automatic action registration with nonce verification
- **Route Groups** — Shared prefixes and middleware
- **Middleware Pipeline** — PSR-15 style middleware support
- **Named Routes** — URL generation from route names
- **Resource Routes** — CRUD endpoint scaffolding

---

## 📋 Requirements

| Requirement | Version |
| ----------- | ------- |
| PHP         | ^8.0    |
| WordPress   | 6.0+    |

---

## 🚀 Installation

```bash
composer require KYNetCode/wpzylos-routing
```

---

## 📖 Quick Start

Register the service provider in your plugin:

```php
use WPZylos\Framework\Routing\RoutingServiceProvider;

$app->register(new RoutingServiceProvider());
```

Create route files in your plugin's `routes/` directory:

| File              | Purpose         |
| ----------------- | --------------- |
| `routes/web.php`  | Frontend routes |
| `routes/api.php`  | REST API routes |
| `routes/ajax.php` | AJAX routes     |

---

## 🌐 Frontend Routing

```php
// routes/web.php
return function (\WPZylos\Framework\Routing\Router $router) {
    $router->get('/products', [ProductController::class, 'index']);
    $router->get('/products/{id}', [ProductController::class, 'show'])
        ->where('id', '[0-9]+');

    $router->group(['prefix' => '/admin', 'middleware' => ['auth']], function ($router) {
        $router->get('/dashboard', [AdminController::class, 'dashboard']);
    });
};
```

---

## 🔌 REST API Routing

```php
// routes/api.php
return function (\WPZylos\Framework\Routing\RestRouter $rest) {
    // GET /wp-json/my-plugin/v1/users
    $rest->get('/users', [UserController::class, 'index']);

    // With permission
    $rest->post('/users', [UserController::class, 'store'])
        ->permission('edit_users');

    // Resource routes (CRUD)
    $rest->resource('posts', PostController::class);
};
```

---

## ⚡ AJAX Routing

```php
// routes/ajax.php
return function (\WPZylos\Framework\Routing\AjaxRouter $ajax) {
    // Private: requires login
    $ajax->private('save_settings', [SettingsController::class, 'save']);

    // Public: works without login
    $ajax->public('search', [SearchController::class, 'handle']);
};
```

---

## 🛡️ Middleware

```php
class AuthMiddleware
{
    public function handle($request, callable $next): mixed
    {
        if (!is_user_logged_in()) {
            return new \WP_Error('unauthorized', 'Login required', ['status' => 401]);
        }
        return $next($request);
    }
}

// Apply to routes
$router->get('/dashboard', [Controller::class, 'index'])
    ->middleware(AuthMiddleware::class);
```

---

## 📦 Related Packages

| Package                                                                  | Description                 |
| ------------------------------------------------------------------------ | --------------------------- |
| [wpzylos-core](https://github.com/KYNetCode/wpzylos-core)           | Application foundation      |
| [wpzylos-container](https://github.com/KYNetCode/wpzylos-container) | PSR-11 dependency injection |
| [wpzylos-http](https://github.com/KYNetCode/wpzylos-http)           | Request/Response handling   |
| [wpzylos-scaffold](https://github.com/KYNetCode/wpzylos-scaffold)   | Plugin template             |

---

## — Documentation

For comprehensive documentation, tutorials, and API reference, visit **[wpzylos.com](https://wpzylos.com)**.

---

## ☕ Support the Project

- [GitHub Sponsors](https://github.com/sponsors/KYNetCode)
- [PayPal Donate](https://www.paypal.com/donate/?hosted_button_id=66U4L3HG4TLCC)

---

## 📄 License

MIT License. See [LICENSE](LICENSE) for details.

---

## 🤝 Contributing

Contributions are welcome! Please see [CONTRIBUTING.md](CONTRIBUTING.md) for guidelines.

---

**Made with ❤️ by [KYNetCode](https://github.com/KYNetCode)**
