<?php
/**
 * Helper script to create or update a user to staff role
 * Usage: Run this script and follow the prompts
 */

require_once __DIR__ . '/../config/database.php';

echo "========================================\n";
echo "  Staff User Creation/Update Tool\n";
echo "========================================\n\n";

// Get user email
echo "Enter user email: ";
$email = trim(fgets(STDIN));

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Invalid email address.\n");
}

try {
    // Check if user exists
    $stmt = $pdo->prepare("SELECT id, username, email, role FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();
    
    if ($user) {
        // User exists, update to staff
        echo "\nUser found:\n";
        echo "  ID: {$user['id']}\n";
        echo "  Username: {$user['username']}\n";
        echo "  Email: {$user['email']}\n";
        echo "  Current Role: {$user['role']}\n\n";
        
        if ($user['role'] === 'staff') {
            echo "User is already a staff member!\n";
            exit(0);
        }
        
        echo "Update this user to staff role? (yes/no): ";
        $confirm = trim(fgets(STDIN));
        
        if (strtolower($confirm) !== 'yes' && strtolower($confirm) !== 'y') {
            echo "Operation cancelled.\n";
            exit(0);
        }
        
        $updateStmt = $pdo->prepare("UPDATE users SET role = 'staff' WHERE id = :id");
        $updateStmt->execute(['id' => $user['id']]);
        
        echo "\n✓ Successfully updated {$user['username']} to staff role!\n";
        echo "They can now log in and access admin pages (except Accounts).\n";
        
    } else {
        // User doesn't exist, create new staff user
        echo "\nUser not found. Creating new staff user...\n\n";
        
        echo "Enter username: ";
        $username = trim(fgets(STDIN));
        
        echo "Enter first name: ";
        $firstName = trim(fgets(STDIN));
        
        echo "Enter last name: ";
        $lastName = trim(fgets(STDIN));
        
        echo "Enter password: ";
        $password = trim(fgets(STDIN));
        
        if (empty($username) || empty($password)) {
            die("Username and password are required.\n");
        }
        
        // Check if username already exists
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
        $checkStmt->execute(['username' => $username]);
        if ($checkStmt->fetch()) {
            die("Username already exists. Please choose a different username.\n");
        }
        
        // Create new staff user
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $insertStmt = $pdo->prepare("
            INSERT INTO users (username, email, password, role, first_name, last_name, created_at)
            VALUES (:username, :email, :password, 'staff', :first_name, :last_name, NOW())
        ");
        
        $insertStmt->execute([
            'username' => $username,
            'email' => $email,
            'password' => $hashedPassword,
            'first_name' => $firstName,
            'last_name' => $lastName
        ]);
        
        echo "\n✓ Successfully created new staff user!\n";
        echo "  Username: $username\n";
        echo "  Email: $email\n";
        echo "  Role: staff\n";
        echo "\nThey can now log in with their credentials.\n";
    }
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage() . "\n");
}

echo "\n========================================\n";
?>
