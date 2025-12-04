<?php
/**
 * Script to fix admin password
 * Run this once to set the correct password hash for admin user
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    require_once __DIR__ . '/config/config.php';
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/includes/security.php';

    $db = Database::getInstance()->getConnection();

    // Generate proper bcrypt hash for "admin123"
    $adminPassword = 'admin123';
    $passwordHash = Security::hashPassword($adminPassword);

    echo "Generated password hash: " . $passwordHash . "\n\n";

    // Check if admin user exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = 'admin@cardswaphub.com'");
    $stmt->execute();
    $adminExists = $stmt->fetch();

    if ($adminExists) {
        // Update existing admin user
        $stmt = $db->prepare("
            UPDATE users 
            SET password_hash = ?, 
                failed_login_attempts = 0,
                is_active = TRUE,
                email_verified = TRUE
            WHERE email = 'admin@cardswaphub.com'
        ");
        
        if ($stmt->execute([$passwordHash])) {
            echo "✓ Admin password updated successfully!\n";
            echo "Email: admin@cardswaphub.com\n";
            echo "Password: admin123\n";
        } else {
            echo "✗ Error updating admin password: " . implode(', ', $stmt->errorInfo()) . "\n";
        }
    } else {
        // Admin user doesn't exist, create it
        $stmt = $db->prepare("
            INSERT INTO users (email, password_hash, first_name, last_name, is_admin, email_verified, is_active) 
            VALUES ('admin@cardswaphub.com', ?, 'Admin', 'User', TRUE, TRUE, TRUE)
        ");
        
        if ($stmt->execute([$passwordHash])) {
            echo "✓ Admin user created successfully!\n";
            echo "Email: admin@cardswaphub.com\n";
            echo "Password: admin123\n";
        } else {
            echo "✗ Error creating admin user: " . implode(', ', $stmt->errorInfo()) . "\n";
        }
    }

    echo "\nYou can now login with:\n";
    echo "Email: admin@cardswaphub.com\n";
    echo "Password: admin123\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}

