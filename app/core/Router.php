<?php
// FILE: /app/core/Router.php

/**
 * SplashDesk - Router
 *
 * Handles URL routing and dispatches requests to appropriate controllers
 *
 * @package SplashDesk
 * @version 1.0.0
 */

class Router {

    /**
     * Registered routes
     * @var array
     */
    private $routes = [];

    /**
     * Current request URI
     * @var string
     */
    private $uri;

    /**
     * Current request method
     * @var string
     */
    private $method;

    /**
     * Constructor
     */
    public function __construct() {
        $this->uri = $this->parseUri();
        $this->method = $_SERVER['REQUEST_METHOD'];
    }

    /**
     * Parse request URI
     *
     * @return string
     */
    private function parseUri() {
        $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';

        // Remove query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }

        return rtrim($uri, '/') ?: '/';
    }

    /**
     * Add GET route
     *
     * @param string $path
     * @param string $controller
     * @param string $action
     */
    public function get($path, $controller, $action = 'index') {
        $this->addRoute('GET', $path, $controller, $action);
    }

    /**
     * Add POST route
     *
     * @param string $path
     * @param string $controller
     * @param string $action
     */
    public function post($path, $controller, $action = 'index') {
        $this->addRoute('POST', $path, $controller, $action);
    }

    /**
     * Add route
     *
     * @param string $method
     * @param string $path
     * @param string $controller
     * @param string $action
     */
    private function addRoute($method, $path, $controller, $action) {
        $path = rtrim($path, '/') ?: '/';

        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'controller' => $controller,
            'action' => $action,
        ];
    }

    /**
     * Dispatch request to controller
     */
    public function dispatch() {
        foreach ($this->routes as $route) {
            // Check if method matches
            if ($route['method'] !== $this->method) {
                continue;
            }

            // Convert route path to regex pattern
            $pattern = $this->convertToPattern($route['path']);

            // Check if URI matches pattern
            if (preg_match($pattern, $this->uri, $matches)) {
                // Remove full match
                array_shift($matches);

                // Load controller
                $controllerName = $route['controller'];
                $controllerFile = __DIR__ . '/../controllers/' . $controllerName . '.php';

                if (!file_exists($controllerFile)) {
                    $this->error404("Controller not found: $controllerName");
                    return;
                }

                require_once $controllerFile;

                if (!class_exists($controllerName)) {
                    $this->error404("Controller class not found: $controllerName");
                    return;
                }

                $controller = new $controllerName();
                $action = $route['action'];

                if (!method_exists($controller, $action)) {
                    $this->error404("Action not found: $action");
                    return;
                }

                // Call controller action with parameters
                call_user_func_array([$controller, $action], $matches);
                return;
            }
        }

        // No route matched
        $this->error404();
    }

    /**
     * Convert route path to regex pattern
     *
     * @param string $path
     * @return string
     */
    private function convertToPattern($path) {
        // Replace :param with regex capture group
        $pattern = preg_replace('/\/:([a-zA-Z0-9_]+)/', '/(?P<$1>[^/]+)', $path);
        $pattern = '#^' . $pattern . '$#';
        return $pattern;
    }

    /**
     * Handle 404 error
     *
     * @param string $message
     */
    private function error404($message = 'Page not found') {
        http_response_code(404);
        echo "<h1>404 - Not Found</h1>";
        echo "<p>" . htmlspecialchars($message) . "</p>";
        exit;
    }
}
