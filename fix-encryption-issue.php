<?php
/**
 * Fix Encryption Issue for Bank Accounts
 * Run this script ONCE to fix corrupted encrypted account numbers
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';

echo "<h2>CardSwapHub - Bank Account Encryption Fix</h2>";
echo "<p>This script will fix corrupted encrypted bank account numbers.</p>";
echo "<hr>";

try {
    $db = Database::getInstance()->getConnection();
    
    // Check if bank_code column exists
    $stmt = $db->query("SHOW COLUMNS FROM bank_accounts LIKE 'bank_code'");
    $columnExists = $stmt->fetch();
    
    if (!$columnExists) {
        echo "<p><strong>Step 1:</strong> Adding bank_code column...</p>";
        $db->exec("ALTER TABLE bank_accounts ADD COLUMN bank_code VARCHAR(10) DEFAULT NULL AFTER bank_name");
        echo "<p style='color: green;'>✓ bank_code column added successfully</p>";
    } else {
        echo "<p><strong>Step 1:</strong> bank_code column already exists ✓</p>";
    }
    
    // Get all bank accounts
    $stmt = $db->query("SELECT * FROM bank_accounts");
    $accounts = $stmt->fetchAll();
    
    echo "<p><strong>Step 2:</strong> Found " . count($accounts) . " bank account(s) to check</p>";
    echo "<hr>";
    
    $fixed = 0;
    $failed = 0;
    $alreadyOk = 0;
    
    foreach ($accounts as $account) {
        $accountId = $account['id'];
        $userId = $account['user_id'];
        $encryptedNumber = $account['account_number'];
        
        echo "<p><strong>Account ID {$accountId}:</strong> ";
        
        // Try to decrypt
        $decrypted = Security::decrypt($encryptedNumber);
        
        if (empty($decrypted)) {
            echo "<span style='color: red;'>❌ Decryption failed - Corrupted data</span><br>";
            echo "Encrypted value: " . substr($encryptedNumber, 0, 20) . "...<br>";
            echo "<strong>ACTION REQUIRED:</strong> User needs to re-add this bank account.<br>";
            
            // Mark as needs re-verification
            $stmt = $db->prepare("UPDATE bank_accounts SET is_verified = FALSE WHERE id = ?");
            $stmt->execute([$accountId]);
            
            $failed++;
        } else {
            echo "<span style='color: green;'>✓ Decryption successful</span><br>";
            echo "Account Number (last 4): ****" . substr($decrypted, -4) . "<br>";
            
            // Re-encrypt with proper format to ensure consistency
            $newEncrypted = Security::encrypt($decrypted);
            
            $stmt = $db->prepare("UPDATE bank_accounts SET account_number = ? WHERE id = ?");
            $stmt->execute([$newEncrypted, $accountId]);
            
            echo "<span style='color: green;'>✓ Re-encrypted with proper format</span><br>";
            $fixed++;
        }
        
        echo "</p><hr>";
    }
    
    echo "<h3>Summary:</h3>";
    echo "<ul>";
    echo "<li style='color: green;'><strong>Fixed:</strong> {$fixed} account(s)</li>";
    echo "<li style='color: red;'><strong>Failed:</strong> {$failed} account(s) - Users need to re-add these</li>";
    echo "</ul>";
    
    echo "<p><strong>Next Steps:</strong></p>";
    if ($failed > 0) {
        echo "<ol>";
        echo "<li>Users with failed accounts will need to delete and re-add their bank accounts</li>";
        echo "<li>The system will validate accounts properly on new additions</li>";
        echo "<li>Failed accounts have been marked as unverified</li>";
        echo "</ol>";
    } else {
        echo "<p style='color: green; font-size: 18px;'>✓ All bank accounts are now properly encrypted!</p>";
    }
    
    echo "<hr>";
    echo "<p><a href='dashboard.php'>← Back to Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . "</p>";
    echo "<p>Line: " . $e->getLine() . "</p>";
}
?>

