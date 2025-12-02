<?php

namespace App\Core;

use App\Models\User;
use Exception;

class Auth {
    private static ?Auth $instance = null;
    private ?array $user = null;
    private User $userModel;

    private function __construct() {
        $this->userModel = new User();
        $this->startSession();
        $this->loadUser();
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Start or resume session
     */
    private function startSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Load user from session
     */
    private function loadUser(): void {
        if (isset($_SESSION['user_id'])) {
            try {
                $this->user = $this->userModel->find($_SESSION['user_id']);
                if ($this->user) {
                    unset($this->user['password']);
                    $_SESSION['user'] = $this->user;
                }
            } catch (Exception $e) {
                error_log("Failed to load user: " . $e->getMessage());
                $this->user = null;
                unset($_SESSION['user']);
            }
        }
    }

    /**
     * Attempt to log in a user
     */
    public function login(string $email, string $password): bool {
        try {
            $user = $this->userModel->authenticate($email, $password);
            
            if ($user) {
                // Remove sensitive data
                unset($user['password']);
                
                // Store user data in session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user'] = $user;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                
                $this->user = $user;
                return true;
            }
            
            return false;
        } catch (Exception $e) {
            error_log("Login failed: " . $e->getMessage());
            throw new Exception('Invalid credentials');
        }
    }

    /**
     * Log out the current user
     */
    public function logout(): void {
        session_unset();
        session_destroy();
        $this->user = null;
    }

    /**
     * Register a new user
     */
    public function register(array $data): int {
        try {
            // Check if email already exists
            $existingUser = $this->userModel->findByEmail($data['email']);
            if ($existingUser) {
                throw new Exception('Email address is already registered');
            }

            // Create new user
            $userId = $this->userModel->create($data);
            if (!$userId) {
                throw new Exception('Failed to create user account');
            }

            return $userId;
        } catch (Exception $e) {
            error_log("Registration failed: " . $e->getMessage());
            throw new Exception($e->getMessage());
        }
    }

    /**
     * Get the current authenticated user
     */
    public function user(): ?array {
        return $this->user;
    }

    /**
     * Check if user is logged in
     */
    public function check(): bool {
        return $this->user !== null;
    }

    /**
     * Check if user has a specific role
     */
    public function hasRole(string $role): bool {
        return $this->user && $this->user['role'] === $role;
    }

    /**
     * Get CSRF token
     */
    public function getCsrfToken(): ?string {
        return $_SESSION['csrf_token'] ?? null;
    }

    /**
     * Validate CSRF token
     */
    public function validateCsrfToken(?string $token): bool {
        if (!$token || !$this->getCsrfToken()) {
            return false;
        }
        return hash_equals($this->getCsrfToken(), $token);
    }

    /**
     * Require authentication for a route
     */
    public function requireAuth(): void {
        if (!$this->check()) {
            header('Location: /login.php');
            exit;
        }
    }

    /**
     * Require specific role for a route
     */
    public function requireRole(string $role): void {
        $this->requireAuth();
        
        if (!$this->hasRole($role)) {
            header('Location: /403.php');
            exit;
        }
    }

    private function __clone() {}

    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}