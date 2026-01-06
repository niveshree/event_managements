<?php
// auth.php

// Start secure session
function secure_session_start()
{
    if (session_status() === PHP_SESSION_NONE) {
        $session_name = 'secure_session_id';
        $secure = true;
        $httponly = true;
        $samesite = 'Strict';

        // Force session to use only cookies
        if (ini_set('session.use_only_cookies', 1) === false) {
            error_log("Could not initiate a safe session (ini_set)");
            return false;
        }

        // Get current session cookie parameters
        $cookieParams = session_get_cookie_params();
        
        // Set session cookie parameters
        session_set_cookie_params([
            'lifetime' => 86400, // 24 hours
            'path' => '/',
            'domain' => $cookieParams["domain"],
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
            'httponly' => true,
            'samesite' => $samesite
        ]);

        session_name($session_name);
        
        // Start session
        if (!session_start()) {
            error_log("Failed to start session");
            return false;
        }
        
        // Regenerate session ID to prevent session fixation
        if (!isset($_SESSION['initiated'])) {
            session_regenerate_id(true);
            $_SESSION['initiated'] = true;
        }
        
        // Set session security parameters
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
    }
    
    return true;
}

// Initialize secure session
secure_session_start();

// Check if user is logged in
function isLoggedIn()
{
    if (!isset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['login_time'])) {
        return false;
    }
    
    // Check session timeout (24 hours)
    $timeout = 86400; // 24 hours in seconds
    if (time() - $_SESSION['login_time'] > $timeout) {
        logout();
        return false;
    }
    
    // Verify session security
    if (!verifySessionSecurity()) {
        logout();
        return false;
    }
    
    return true;
}

// Verify session security
function verifySessionSecurity()
{
    // Check IP address (allow for dynamic IPs with some flexibility)
    if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
        // For dynamic IPs, you might want to be more flexible
        // For now, we'll log it but not block
        error_log("IP address changed from {$_SESSION['ip_address']} to {$_SERVER['REMOTE_ADDR']}");
    }
    
    // Check user agent
    if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
        error_log("User agent mismatch - possible session hijacking");
        return false;
    }
    
    return true;
}

// Enhanced login function with error handling
function login($username, $password)
{
    error_log("=== LOGIN ATTEMPT STARTED ===");
    error_log("Username: " . $username);
    error_log("Password length: " . strlen($password));
    
    require_once './config/database.php';
    $conn = getDBConnection();
    
    if (!$conn) {
        error_log("Database connection failed");
        return ['success' => false, 'error' => 'Database connection error'];
    }
    
    error_log("Database connection successful");
    
    // Input validation
    $username = trim($username);
    $password = trim($password);
    
    if (empty($username) || empty($password)) {
        error_log("Empty username or password");
        return ['success' => false, 'error' => 'Username and password are required'];
    }
    
    // Check for brute force attempts
    if (isBruteForce($username)) {
        error_log("Brute force detected for user: " . $username);
        return ['success' => false, 'error' => 'Too many login attempts. Please try again later.'];
    }
    
    try {
        error_log("Preparing SQL statement...");
        
        // Prepare statement to prevent SQL injection
        $stmt = $conn->prepare("SELECT id, username, password, role, full_name, email, is_active, login_attempts 
                               FROM users WHERE (username = ? OR email = ?)");
        
        if (!$stmt) {
            $error_msg = "Prepare failed: " . $conn->error;
            error_log($error_msg);
            return ['success' => false, 'error' => 'Database error: ' . $error_msg];
        }
        
        error_log("SQL statement prepared successfully");
        
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        error_log("Query executed. Rows found: " . $result->num_rows);
        
        if ($result->num_rows !== 1) {
            // Record failed attempt
            error_log("No user found or multiple users found");
            recordFailedAttempt($username, $conn);
            $stmt->close();
            $conn->close();
            return ['success' => false, 'error' => 'Invalid username or password'];
        }
        
        $user = $result->fetch_assoc();
        error_log("User found: " . $user['username']);
        error_log("User role: " . $user['role']);
        error_log("Is active: " . $user['is_active']);
        
        // Check if account is active
        if (isset($user['is_active']) && $user['is_active'] != 1) {
            error_log("Account is deactivated for user: " . $user['username']);
            $stmt->close();
            $conn->close();
            return ['success' => false, 'error' => 'Account is deactivated'];
        }
        
        // Verify password
        error_log("Verifying password...");
        $hashed_password = $user['password'];
        
        // Check if password_verify function exists
        if (!function_exists('password_verify')) {
            error_log("CRITICAL: password_verify function not available!");
            $stmt->close();
            $conn->close();
            return ['success' => false, 'error' => 'System error: Password verification unavailable'];
        }
        
        // Debug password verification
        error_log("Input password: [REDACTED]");
        error_log("Stored hash: " . substr($hashed_password, 0, 20) . "...");
        
        $password_match = password_verify($password, $hashed_password);
        error_log("Password match result: " . ($password_match ? 'TRUE' : 'FALSE'));
        
        if (!$password_match) {
            // Record failed attempt
            error_log("Password verification failed for user: " . $user['username']);
            incrementLoginAttempts($user['id'], $conn);
            $stmt->close();
            $conn->close();
            return ['success' => false, 'error' => 'Invalid username or password'];
        }
        
        // Check if password needs rehashing (for PHP updates)
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            error_log("Password needs rehashing");
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $updateHash = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $updateHash->bind_param("si", $newHash, $user['id']);
            $updateHash->execute();
            $updateHash->close();
        }
        
        // Reset login attempts on successful login
        resetLoginAttempts($user['id'], $conn);
        
        // Update last login time
        $update_stmt = $conn->prepare("UPDATE users SET last_login = NOW(), login_attempts = 0 WHERE id = ?");
        $update_stmt->bind_param("i", $user['id']);
        $update_stmt->execute();
        $update_stmt->close();
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['login_time'] = time();
        $_SESSION['session_id'] = session_id();
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        error_log("Session variables set for user: " . $user['username']);
        
        // Regenerate session ID after login for security
        session_regenerate_id(true);
        error_log("Session regenerated");
        
        // AUTO UPDATE EVENT STATUSES HERE - Add this line
        error_log("Attempting to auto-update event statuses...");
        try {
            require_once './functions/event_crud.php';
            $eventCRUD = new EventCRUD();
            $updateResult = $eventCRUD->autoUpdateStatuses();
            error_log("Event status update result: " . ($updateResult['success'] ? 'Success' : 'Failed'));
            if (!$updateResult['success']) {
                error_log("Event status update error: " . ($updateResult['error'] ?? 'Unknown'));
            }
        } catch (Exception $e) {
            error_log("Event status update failed but continuing: " . $e->getMessage());
            // Don't fail login because of event status update
        }
        
        // Close connections
        $stmt->close();
        $conn->close();
        
        // Log successful login
        error_log("User {$user['username']} logged in successfully");
        error_log("=== LOGIN SUCCESSFUL ===");
        
        return ['success' => true, 'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'role' => $user['role']
        ]];
        
    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        error_log("Error trace: " . $e->getTraceAsString());
        if (isset($conn)) $conn->close();
        return ['success' => false, 'error' => 'An error occurred during login: ' . $e->getMessage()];
    }
}

// Check for brute force attacks
function isBruteForce($username)
{
    $max_attempts = 5;
    $lockout_time = 900; // 15 minutes
    
    // You can implement a more sophisticated brute force detection system
    // For now, we'll use a simple session-based approach
    
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    
    $current_time = time();
    
    // Clean old attempts
    foreach ($_SESSION['login_attempts'] as $key => $attempt) {
        if ($current_time - $attempt['time'] > $lockout_time) {
            unset($_SESSION['login_attempts'][$key]);
        }
    }
    
    // Count attempts for this username
    $user_attempts = 0;
    foreach ($_SESSION['login_attempts'] as $attempt) {
        if ($attempt['username'] === $username) {
            $user_attempts++;
        }
    }
    
    return $user_attempts >= $max_attempts;
}

// Record failed login attempt
function recordFailedAttempt($username, $conn)
{
    // Store in session
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    
    $_SESSION['login_attempts'][] = [
        'username' => $username,
        'time' => time(),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? ''
    ];
    
    // Also update in database if user exists
    $checkUser = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $checkUser->bind_param("ss", $username, $username);
    $checkUser->execute();
    $result = $checkUser->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        incrementLoginAttempts($user['id'], $conn);
    }
    
    $checkUser->close();
}

// Increment login attempts in database
function incrementLoginAttempts($userId, $conn)
{
    $stmt = $conn->prepare("UPDATE users SET login_attempts = login_attempts + 1, last_failed_login = NOW() WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->close();
}

// Reset login attempts
function resetLoginAttempts($userId, $conn)
{
    $stmt = $conn->prepare("UPDATE users SET login_attempts = 0 WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->close();
}

// Enhanced logout function
function logout()
{
    // Log logout action
    if (isset($_SESSION['username'])) {
        error_log("User {$_SESSION['username']} logged out");
    }
    
    // Unset all session variables
    $_SESSION = [];
    
    // Destroy session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/', '', true, true);
    }
    
    // Destroy the session
    session_destroy();
    
    // Start a new session to prevent session fixation
    session_start();
    session_regenerate_id(true);
}

// Check user role
function checkRole($required_role)
{
    if (!isset($_SESSION['role'])) {
        return false;
    }

    // Admin has access to everything
    if ($_SESSION['role'] == 'admin') {
        return true;
    }

    return $_SESSION['role'] == $required_role;
}

// Check multiple roles
function checkRoles($required_roles)
{
    if (!isset($_SESSION['role'])) {
        return false;
    }

    if ($_SESSION['role'] == 'admin') {
        return true;
    }

    return in_array($_SESSION['role'], (array)$required_roles);
}

// Redirect if not logged in
function requireLogin()
{
    if (!isLoggedIn()) {
        // Store the requested URL for redirect after login
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: login.php");
        exit();
    }
}

// Redirect if not admin
function requireAdmin()
{
    requireLogin();

    if (!checkRole('admin')) {
        $_SESSION['error'] = 'You do not have permission to access this page';
        header("Location: index.php");
        exit();
    }
}

// Redirect after login
function redirectAfterLogin()
{
    if (isset($_SESSION['redirect_url'])) {
        $redirect_url = $_SESSION['redirect_url'];
        unset($_SESSION['redirect_url']);
        header("Location: " . $redirect_url);
        exit();
    } else {
        header("Location: index.php");
        exit();
    }
}

// Get current user info
function getCurrentUser()
{
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'full_name' => $_SESSION['full_name'] ?? null,
        'role' => $_SESSION['role'] ?? null,
        'email' => $_SESSION['email'] ?? null
    ];
}

// Check if user has permission for a specific action
function hasPermission($permission)
{
    $user = getCurrentUser();
    if (!$user) return false;
    
    // Admin has all permissions
    if ($user['role'] === 'admin') return true;
    
    // Define role-based permissions
    $permissions = [
        'user' => ['view_events', 'add_events', 'edit_own_events'],
        'manager' => ['view_events', 'add_events', 'edit_all_events', 'view_reports'],
        'admin' => ['all']
    ];
    
    $role_permissions = $permissions[$user['role']] ?? [];
    
    return in_array($permission, $role_permissions) || in_array('all', $role_permissions);
}

// CSRF token functions
function generateCSRFToken()
{
    if (!isset($_SESSION['csrf_tokens'])) {
        $_SESSION['csrf_tokens'] = [];
    }
    
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_tokens'][$token] = time();
    
    // Clean old tokens
    $max_age = 3600; // 1 hour
    foreach ($_SESSION['csrf_tokens'] as $stored_token => $timestamp) {
        if (time() - $timestamp > $max_age) {
            unset($_SESSION['csrf_tokens'][$stored_token]);
        }
    }
    
    return $token;
}

function validateCSRFToken($token)
{
    if (!isset($_SESSION['csrf_tokens'][$token])) {
        return false;
    }
    
    $max_age = 3600; // 1 hour
    if (time() - $_SESSION['csrf_tokens'][$token] > $max_age) {
        unset($_SESSION['csrf_tokens'][$token]);
        return false;
    }
    
    // Token is valid, remove it to prevent reuse
    unset($_SESSION['csrf_tokens'][$token]);
    return true;
}

// Secure password hashing
function secure_password_hash($password)
{
    return password_hash($password, PASSWORD_DEFAULT);
}

// Validate password strength
function validatePasswordStrength($password)
{
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }
    
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Password must contain at least one special character";
    }
    
    return $errors;
}