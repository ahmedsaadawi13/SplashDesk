<?php
// FILE: /app/core/Controller.php

/**
 * SplashDesk - Base Controller
 *
 * All controllers extend this base class
 * Provides common functionality for views, redirects, and session management
 *
 * @package SplashDesk
 * @version 1.0.0
 */

class Controller {

    /**
     * Current user data
     * @var array|null
     */
    protected $currentUser = null;

    /**
     * Current tenant ID
     * @var int|null
     */
    protected $tenantId = null;

    /**
     * Constructor
     */
    public function __construct() {
        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Load current user from session
        if (isset($_SESSION['user_id'])) {
            $this->loadCurrentUser();
        }
    }

    /**
     * Load current user from database
     */
    protected function loadCurrentUser() {
        require_once __DIR__ . '/../models/User.php';
        $userModel = new User();
        $this->currentUser = $userModel->findById($_SESSION['user_id']);

        if ($this->currentUser) {
            $this->tenantId = $this->currentUser['tenant_id'];
        }
    }

    /**
     * Render a view
     *
     * @param string $view View file path (without .php extension)
     * @param array $data Data to pass to view
     * @param string $layout Layout file (default: 'main')
     */
    protected function view($view, $data = [], $layout = 'main') {
        // Extract data to variables
        extract($data);

        // Add current user to view data
        $currentUser = $this->currentUser;
        $tenantId = $this->tenantId;

        // Start output buffering
        ob_start();

        // Include view file
        $viewFile = __DIR__ . '/../views/' . $view . '.php';
        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            echo "View not found: $view";
        }

        // Get view content
        $content = ob_get_clean();

        // Include layout
        if ($layout) {
            $layoutFile = __DIR__ . '/../views/layouts/' . $layout . '.php';
            if (file_exists($layoutFile)) {
                require $layoutFile;
            } else {
                echo $content;
            }
        } else {
            echo $content;
        }
    }

    /**
     * Redirect to URL
     *
     * @param string $url
     */
    protected function redirect($url) {
        header("Location: $url");
        exit;
    }

    /**
     * Return JSON response
     *
     * @param mixed $data
     * @param int $statusCode
     */
    protected function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Check if user is authenticated
     *
     * @param string $redirectUrl URL to redirect if not authenticated
     */
    protected function requireAuth($redirectUrl = '/login') {
        if (!$this->currentUser) {
            $this->redirect($redirectUrl);
        }
    }

    /**
     * Check if user has required role
     *
     * @param string|array $roles Required role(s)
     * @param string $redirectUrl URL to redirect if unauthorized
     */
    protected function requireRole($roles, $redirectUrl = '/') {
        $this->requireAuth();

        if (!is_array($roles)) {
            $roles = [$roles];
        }

        if (!in_array($this->currentUser['role'], $roles)) {
            $this->redirect($redirectUrl);
        }
    }

    /**
     * Get POST data
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    protected function post($key = null, $default = null) {
        if ($key === null) {
            return $_POST;
        }
        return isset($_POST[$key]) ? $_POST[$key] : $default;
    }

    /**
     * Get GET data
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    protected function get($key = null, $default = null) {
        if ($key === null) {
            return $_GET;
        }
        return isset($_GET[$key]) ? $_GET[$key] : $default;
    }

    /**
     * Set flash message
     *
     * @param string $type (success, error, warning, info)
     * @param string $message
     */
    protected function setFlash($type, $message) {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message
        ];
    }

    /**
     * Get and clear flash message
     *
     * @return array|null
     */
    protected function getFlash() {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }

    /**
     * Generate CSRF token
     *
     * @return string
     */
    protected function generateCsrfToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Verify CSRF token
     *
     * @param string $token
     * @return bool
     */
    protected function verifyCsrfToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Validate CSRF token from POST request
     */
    protected function validateCsrf() {
        $token = $this->post('csrf_token');
        if (!$token || !$this->verifyCsrfToken($token)) {
            http_response_code(403);
            die('CSRF token validation failed');
        }
    }
}
