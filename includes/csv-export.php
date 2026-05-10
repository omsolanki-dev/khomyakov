<?php
/**
 * CSV Export Utility Functions
 * Provides functions for generating and downloading CSV files
 */

/**
 * Generate CSV content from array data
 * @param array $data 2D array of data
 * @param array $headers Column headers
 * @return string CSV content
 */
function generate_csv($data, $headers = []) {
    $output = fopen('php://temp', 'r+');
    
    // Write headers if provided
    if (!empty($headers)) {
        fputcsv($output, $headers);
    }
    
    // Write data rows
    foreach ($data as $row) {
        // Sanitize each value to prevent CSV injection
        $sanitized_row = array_map('sanitize_csv_value', $row);
        fputcsv($output, $sanitized_row);
    }
    
    rewind($output);
    $csv = stream_get_contents($output);
    fclose($output);
    
    return $csv;
}

/**
 * Send CSV download headers
 * @param string $filename The filename for download
 */
function send_csv_headers($filename) {
    // Sanitize filename
    $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $filename);
    $filename .= '.csv';
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
}

/**
 * Sanitize CSV value to prevent injection attacks
 * @param string $value The value to sanitize
 * @return string Sanitized value
 */
function sanitize_csv_value($value) {
    // Convert to string
    $value = (string) $value;
    
    // Prevent CSV injection by escaping dangerous characters
    $dangerous_chars = ['=', '+', '-', '@', '\t', '\r'];
    
    if (in_array(substr($value, 0, 1), $dangerous_chars)) {
        $value = "'" . $value;
    }
    
    return $value;
}

/**
 * Export data to CSV and force download
 * @param array $data The data to export
 * @param array $headers Column headers
 * @param string $filename Filename without extension
 */
function export_to_csv($data, $headers, $filename) {
    send_csv_headers($filename);
    echo generate_csv($data, $headers);
    exit();
}

/**
 * Convert database result to CSV-ready array
 * @param mysqli_result $result Database result
 * @return array 2D array of data
 */
function result_to_array($result) {
    $data = [];
    
    while ($row = $result->fetch_assoc()) {
        $data[] = array_values($row);
    }
    
    return $data;
}

/**
 * Get column names from database result
 * @param mysqli_result $result Database result
 * @return array Column names
 */
function get_column_names($result) {
    $fields = $result->fetch_fields();
    $headers = [];
    
    foreach ($fields as $field) {
        // Convert snake_case to Title Case
        $headers[] = ucwords(str_replace('_', ' ', $field->name));
    }
    
    return $headers;
}
