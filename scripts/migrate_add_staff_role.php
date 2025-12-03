<?php
// Migration script to add 'staff' role to users table
// Run this once to update the database schema

require_once __DIR__ . '/../config/database.php';

try {
    echo "Starting migration to add staff role...\n";
    
    $sql = "ALTER TABLE `users` 
            MODIFY COLUMN `role` ENUM('admin', 'staff', 'user') 
            CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'user'";
    
    $pdo->exec($sql);
    
    echo "✓ Successfully added 'staff' role to users table!\n";
    echo "Staff users can now access admin pages (except Accounts).\n";
    
} catch (PDOException $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
?>
