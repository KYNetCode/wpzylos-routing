<?php

declare(strict_types=1);

namespace WPZylos\Framework\Routing;

use WPZylos\Framework\Core\Contracts\ContextInterface;

/**
 * WordPress rewrite rules adapter.
 *
 * Converts framework routes to WordPress rewrite rules and handles
 * the integration with WordPress's URL rewriting system.
 *
 * @package WPZylos\Framework\Routing
 */
class WPAdapter
{
    /**
     * @var ContextInterface Plugin context
     */
    private ContextInterface $context;

    /**
     * Create adapter.
     *
     * @param ContextInterface $context Plugin context
     */
    public function __construct(ContextInterface $context)
    {
        $this->context = $context;
    }

    /**
     * Register rewrite rules from routes.
     *
     * Should be called during plugin activation.
     *
     * @param Route[] $routes Routes to register
     * @return void
     */
    public function registerRewriteRules(array $routes): void
    {
        foreach ($routes as $route) {
            $this->registerRouteRewrite($route);
        }

        // Register query var
        add_filter('query_vars', [$this, 'addQueryVars']);
    }

    /**
     * Register a single route's rewrite rule.
     *
     * @param Route $route Route to register
     * @return void
     */
    private function registerRouteRewrite(Route $route): void
    {
        $pattern = $route->getPattern();

        // Skip if a pattern starts with admin routes
        if (str_starts_with($pattern, '/wp-admin')) {
            return;
        }

        // Convert FastRoute pattern to regex
        $regex = $this->patternToRegex($pattern);
        $queryVar = $this->context->prefix() . 'route';

        // Generate rewrite target
        $rewriteTarget = 'index.php?' . $queryVar . '=' . urlencode($pattern);

        add_rewrite_rule($regex, $rewriteTarget, 'top');
    }

    /**
     * Convert FastRoute pattern to WordPress regex.
     *
     * @param string $pattern FastRoute pattern
     * @return string WordPress rewrite regex
     */
    private function patternToRegex(string $pattern): string
    {
        // Remove the leading slash
        $pattern = ltrim($pattern, '/');

        // Convert {param} to (.*?) capture groups
        $regex = preg_replace('/\{([a-zA-Z_]+)\}/', '([^/]+)', $pattern);

        // Convert {param:regex} to custom capture groups
        $regex = preg_replace('/\{[a-zA-Z_]+:([^}]+)\}/', '($1)', $regex);

        return '^' . $regex . '/?$';
    }

    /**
     * Add plugin query vars.
     *
     * @param string[] $vars Existing query vars
     * @return string[]
     */
    public function addQueryVars(array $vars): array
    {
        $vars[] = $this->context->prefix() . 'route';
        return $vars;
    }

    /**
     * Check if the current request matches a plugin route.
     *
     * @return bool
     */
    public function isPluginRoute(): bool
    {
        $queryVar = $this->context->prefix() . 'route';
        return get_query_var($queryVar, null) !== null;
    }

    /**
     * Get the matched route pattern from query var.
     *
     * @return string|null
     */
    public function getMatchedPattern(): ?string
    {
        $queryVar = $this->context->prefix() . 'route';
        $value = get_query_var($queryVar, null);

        return $value !== null ? urldecode($value) : null;
    }

    /**
     * Flush rewrite rules.
     *
     * Should be called during activation/deactivation.
     *
     * @return void
     */
    public static function flush(): void
    {
        flush_rewrite_rules();
    }
}
