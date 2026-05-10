<?php
/**
 * Logger Tests
 * Tests for logging functionality
 */

use PHPUnit\Framework\TestCase;

class LoggerTest extends TestCase
{
    private $log_dir;
    
    protected function setUp(): void
    {
        $this->log_dir = __DIR__ . '/../logs';
    }
    
    protected function tearDown(): void
    {
        // Clean up test logs
        $test_logs = glob($this->log_dir . '/test_*.log');
        foreach ($test_logs as $log) {
            unlink($log);
        }
    }
    
    public function testLoggerCreatesLogDirectory()
    {
        Logger::init();
        $this->assertDirectoryExists($this->log_dir);
    }
    
    public function testInfoLogging()
    {
        Logger::info('Test info message', ['test' => 'data']);
        
        $log_file = $this->log_dir . '/application.log';
        $this->assertFileExists($log_file);
        
        $content = file_get_contents($log_file);
        $this->assertStringContainsString('Test info message', $content);
        $this->assertStringContainsString('INFO', $content);
    }
    
    public function testErrorLogging()
    {
        Logger::error('Test error message');
        
        $log_file = $this->log_dir . '/error.log';
        $this->assertFileExists($log_file);
        
        $content = file_get_contents($log_file);
        $this->assertStringContainsString('Test error message', $content);
        $this->assertStringContainsString('ERROR', $content);
    }
    
    public function testSecurityLogging()
    {
        Logger::security('Test security event', ['ip' => '127.0.0.1']);
        
        $log_file = $this->log_dir . '/security.log';
        $this->assertFileExists($log_file);
        
        $content = file_get_contents($log_file);
        $this->assertStringContainsString('Test security event', $content);
        $this->assertStringContainsString('SECURITY', $content);
    }
}
?>
