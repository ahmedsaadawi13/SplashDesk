<?php
// FILE: /app/controllers/AuthController.php

/**
 * SplashDesk - Authentication Controller
 *
 * Handles user authentication (login, logout, registration)
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Tenant.php';

class AuthController extends Controller {

    /**
     * Show login form
     */
    public function login() {
        // Redirect if already logged in
        if ($this->currentUser) {
            $this->redirect('/dashboard');
        }

        $this->view('auth/login', [
            'csrf_token' => $this->generateCsrfToken()
        ], 'auth');
    }

    /**
     * Process login
     */
    public function loginPost() {
        $this->validateCsrf();

        $email = $this->post('email');
        $password = $this->post('password');

        // Validate input
        if (!$email || !$password) {
            $this->setFlash('error', 'Please provide email and password');
            $this->redirect('/login');
        }

        // Authenticate user
        $userModel = new User();
        $user = $userModel->authenticate($email, $password);

        if (!$user) {
            $this->setFlash('error', 'Invalid email or password');
            $this->redirect('/login');
        }

        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];

        // Redirect based on role
        if ($user['role'] === 'platform_admin') {
            $this->redirect('/admin/dashboard');
        } else {
            $this->redirect('/dashboard');
        }
    }

    /**
     * Logout
     */
    public function logout() {
        session_destroy();
        $this->redirect('/login');
    }

    /**
     * Show registration form
     */
    public function register() {
        // Redirect if already logged in
        if ($this->currentUser) {
            $this->redirect('/dashboard');
        }

        $this->view('auth/register', [
            'csrf_token' => $this->generateCsrfToken()
        ], 'auth');
    }

    /**
     * Process registration
     */
    public function registerPost() {
        $this->validateCsrf();

        // Get form data
        $companyName = $this->post('company_name');
        $subdomain = $this->post('subdomain');
        $firstName = $this->post('first_name');
        $lastName = $this->post('last_name');
        $email = $this->post('email');
        $password = $this->post('password');
        $confirmPassword = $this->post('confirm_password');

        // Validate input
        $errors = [];

        if (!$companyName) $errors[] = 'Company name is required';
        if (!$subdomain) $errors[] = 'Subdomain is required';
        if (!$firstName) $errors[] = 'First name is required';
        if (!$lastName) $errors[] = 'Last name is required';
        if (!$email) $errors[] = 'Email is required';
        if (!$password) $errors[] = 'Password is required';
        if ($password !== $confirmPassword) $errors[] = 'Passwords do not match';

        if (!empty($errors)) {
            $this->setFlash('error', implode(', ', $errors));
            $this->redirect('/register');
        }

        // Check if subdomain is available
        $tenantModel = new Tenant();
        if ($tenantModel->findBySubdomain($subdomain)) {
            $this->setFlash('error', 'Subdomain is already taken');
            $this->redirect('/register');
        }

        // Check if email is available
        $userModel = new User();
        if ($userModel->findByEmail($email)) {
            $this->setFlash('error', 'Email is already registered');
            $this->redirect('/register');
        }

        try {
            // Create tenant
            $tenantId = $tenantModel->create([
                'company_name' => $companyName,
                'subdomain' => $subdomain,
                'email' => $email,
                'status' => 'active'
            ]);

            // Create admin user
            $userId = $userModel->create([
                'tenant_id' => $tenantId,
                'email' => $email,
                'password' => $password,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'role' => 'tenant_admin',
                'status' => 'active'
            ]);

            // Create default subscription (Starter plan with trial)
            $subscriptionModel = new Subscription();
            require_once __DIR__ . '/../models/Subscription.php';

            $trialEnd = date('Y-m-d H:i:s', strtotime('+14 days'));
            $periodEnd = date('Y-m-d H:i:s', strtotime('+1 month'));

            $subscriptionModel->create([
                'tenant_id' => $tenantId,
                'plan_id' => 1, // Starter plan
                'status' => 'trialing',
                'trial_ends_at' => $trialEnd,
                'current_period_end' => $periodEnd
            ]);

            // Auto-login
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_role'] = 'tenant_admin';

            $this->setFlash('success', 'Registration successful! Welcome to SplashDesk.');
            $this->redirect('/dashboard');

        } catch (Exception $e) {
            $this->setFlash('error', 'Registration failed. Please try again.');
            $this->redirect('/register');
        }
    }
}
