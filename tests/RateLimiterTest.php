<?php
/**
 * Rate Limiter Tests
 * Tests for login rate limiting functionality
 */

use PHPUnit\Framework\TestCase;

class RateLimiterTest extends TestCase
{
    private $conn;
    
    protected function setUp(): void
    {
        // Create test database connection
        $this->conn = new mysqli(
            $_ENV['DB_HOST'],
            $_ENV['DB_USER'],
            $_ENV['DB_PASS'],
            $_ENV['DB_NAME']
        );
        
        // Clean up test data
        $this->conn->query("DELETE FROM login_attempts WHERE username LIKE 'test_%'");
    }
    
    protected function tearDown(): void
    {
        // Clean up after tests
        $this->conn->query("DELETE FROM login_attempts WHERE username LIKE 'test_%'");
        $this->conn->close();
    }
    
    public function testRateLimitNotBlockedInitially()
    {
        $result = check_rate_limit($this->conn, 'test_user@example.com', '127.0.0.1');
        
        $this->assertFalse($result['blocked']);
        $this->assertEquals(0, $result['remaining_time']);
    }
    
    public function testRateLimitBlocksAfterMaxAttempts()
    {
        $username = 'test_user_' . time() . '@example.com';
        $ip = '127.0.0.1';
        
        // Record 5 failed attempts
        for ($i = 0; $i < 5; $i++) {
            record_failed_login($this->conn, $username, $ip);
        }
        
        // Check if blocked
        $result = check_rate_limit($this->conn, $username, $ip);
        
        $this->assertTrue($result['blocked']);
        $this->assertGreaterThan(0, $result['remaining_time']);
        $this->assertLessThanOrEqual(900, $result['remaining_time']); // 15 minutes max
    }
    
    public function testClearLoginAttempts()
    {
        $username = 'test_clear_' . time() . '@example.com';
        $ip = '127.0.0.1';
        
        // Record attempts
        for ($i = 0; $i < 3; $i++) {
            record_failed_login($this->conn, $username, $ip);
        }
        
        // Clear attempts
        clear_login_attempts($this->conn, $username, $ip);
        
        // Verify cleared
        $result = check_rate_limit($this->conn, $username, $ip);
        $this->assertEquals(0, $result['attempts']);
    }
}
?>
