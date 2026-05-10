<?php
/**
 * Database Backup Functions
 * Provides backup, restore, and management functionality
 */

/**
 * Create a database backup
 * @param mysqli $conn Database connection
 * @param string $backup_dir Directory to store backups
 * @return array ['success' => bool, 'filename' => string, 'message' => string]
 */
function create_backup($conn, $backup_dir = null) {
    if ($backup_dir === null) {
        $backup_dir = __DIR__ . '/../backups';
    }
    
    // Create backup directory if it doesn't exist
    if (!file_exists($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    // Generate filename with timestamp
    $timestamp = date('Y-m-d_H-i-s');
    $filename = "backup_{$timestamp}.sql";
    $filepath = $backup_dir . '/' . $filename;
    
    // Get database credentials from environment
    $db_host = $_ENV['DB_HOST'];
    $db_user = $_ENV['DB_USER'];
    $db_pass = $_ENV['DB_PASS'];
    $db_name = $_ENV['DB_NAME'];
    
    // Build mysqldump command
    $command = sprintf(
        'mysqldump --host=%s --user=%s --password=%s %s > %s 2>&1',
        escapeshellarg($db_host),
        escapeshellarg($db_user),
        escapeshellarg($db_pass),
        escapeshellarg($db_name),
        escapeshellarg($filepath)
    );
    
    // Execute backup
    exec($command, $output, $return_var);
    
    if ($return_var === 0 && file_exists($filepath) && filesize($filepath) > 0) {
        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'size' => filesize($filepath),
            'message' => 'Backup created successfully'
        ];
    } else {
        // Fallback to PHP-based backup if mysqldump fails
        return create_backup_php($conn, $filepath);
    }
}

/**
 * PHP-based backup (fallback if mysqldump not available)
 * @param mysqli $conn Database connection
 * @param string $filepath Path to save backup
 * @return array Result array
 */
function create_backup_php($conn, $filepath) {
    $sql_content = "-- Database Backup\n";
    $sql_content .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    
    // Get all tables
    $tables_result = $conn->query("SHOW TABLES");
    $tables = [];
    while ($row = $tables_result->fetch_array()) {
        $tables[] = $row[0];
    }
    
    foreach ($tables as $table) {
        // Table structure
        $create_table = $conn->query("SHOW CREATE TABLE `$table`")->fetch_row();
        $sql_content .= "\n\n-- Table: $table\n";
        $sql_content .= "DROP TABLE IF EXISTS `$table`;\n";
        $sql_content .= $create_table[1] . ";\n\n";
        
        // Table data
        $rows = $conn->query("SELECT * FROM `$table`");
        if ($rows && $rows->num_rows > 0) {
            while ($row = $rows->fetch_assoc()) {
                $values = array_map(function($val) use ($conn) {
                    return $val === null ? 'NULL' : "'" . $conn->real_escape_string($val) . "'";
                }, array_values($row));
                
                $sql_content .= "INSERT INTO `$table` VALUES (" . implode(', ', $values) . ");\n";
            }
        }
    }
    
    // Write to file
    if (file_put_contents($filepath, $sql_content)) {
        return [
            'success' => true,
            'filename' => basename($filepath),
            'filepath' => $filepath,
            'size' => filesize($filepath),
            'message' => 'Backup created successfully (PHP method)'
        ];
    }
    
    return [
        'success' => false,
        'message' => 'Failed to create backup'
    ];
}

/**
 * List all backup files
 * @param string $backup_dir Directory containing backups
 * @return array List of backup files with metadata
 */
function list_backups($backup_dir = null) {
    if ($backup_dir === null) {
        $backup_dir = __DIR__ . '/../backups';
    }
    
    if (!file_exists($backup_dir)) {
        return [];
    }
    
    $backups = [];
    $files = glob($backup_dir . '/backup_*.sql');
    
    foreach ($files as $file) {
        $backups[] = [
            'filename' => basename($file),
            'filepath' => $file,
            'size' => filesize($file),
            'size_formatted' => format_bytes(filesize($file)),
            'created' => filemtime($file),
            'created_formatted' => date('Y-m-d H:i:s', filemtime($file))
        ];
    }
    
    // Sort by creation time (newest first)
    usort($backups, function($a, $b) {
        return $b['created'] - $a['created'];
    });
    
    return $backups;
}

/**
 * Delete old backups (keep only recent ones)
 * @param int $days_to_keep Number of days to keep backups
 * @param string $backup_dir Directory containing backups
 * @return int Number of backups deleted
 */
function delete_old_backups($days_to_keep = 7, $backup_dir = null) {
    if ($backup_dir === null) {
        $backup_dir = __DIR__ . '/../backups';
    }
    
    $cutoff_time = time() - ($days_to_keep * 24 * 60 * 60);
    $deleted_count = 0;
    
    $backups = list_backups($backup_dir);
    foreach ($backups as $backup) {
        if ($backup['created'] < $cutoff_time) {
            if (unlink($backup['filepath'])) {
                $deleted_count++;
            }
        }
    }
    
    return $deleted_count;
}

/**
 * Delete a specific backup
 * @param string $filename Backup filename
 * @param string $backup_dir Directory containing backups
 * @return bool Success status
 */
function delete_backup($filename, $backup_dir = null) {
    if ($backup_dir === null) {
        $backup_dir = __DIR__ . '/../backups';
    }
    
    $filepath = $backup_dir . '/' . basename($filename);
    
    if (file_exists($filepath) && strpos(basename($filename), 'backup_') === 0) {
        return unlink($filepath);
    }
    
    return false;
}

/**
 * Format bytes to human-readable size
 * @param int $bytes File size in bytes
 * @return string Formatted size
 */
function format_bytes($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, 2) . ' ' . $units[$pow];
}
?>
