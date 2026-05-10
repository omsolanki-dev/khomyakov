<?php
/**
 * Auth Helper Functions for OTP Management
 */

/**
 * Generate a 6-digit OTP and store it in the database
 * @param mysqli $conn Database connection
 * @param string $email User email
 * @return string|bool The generated OTP on success, false on failure
 */
function generate_and_store_otp($conn, $email) {
    $email = strtolower(trim($email));
    // Generate 6 digit code
    $otp = sprintf("%06d", random_int(100000, 999999));
    $hashed_otp = password_hash($otp, PASSWORD_BCRYPT);
    $expires_at = date('Y-m-d H:i:s', time() + 600); // 10 minutes

    // Delete any existing OTPs for this email to prevent multiple valid codes
    $delete_query = "DELETE FROM email_otps WHERE email = ?";
    $delete_stmt = $conn->prepare($delete_query);
    $delete_stmt->bind_param("s", $email);
    $delete_stmt->execute();

    // Insert new OTP
    $insert_query = "INSERT INTO email_otps (email, otp_code, expires_at) VALUES (?, ?, ?)";
    $insert_stmt = $conn->prepare($insert_query);
    $insert_stmt->bind_param("sss", $email, $hashed_otp, $expires_at);
    
    if ($insert_stmt->execute()) {
        return $otp;
    }
    
    return false;
}

/**
 * Verify an OTP code for a given email
 * @param mysqli $conn Database connection
 * @param string $email User email
 * @param string $otp_code The code entered by the user
 * @return bool True if valid, false otherwise
 */
function verify_otp_code($conn, $email, $otp_code) {
    $email = strtolower(trim($email));
    // Get the latest OTP for this email
    $query = "SELECT otp_code, expires_at FROM email_otps WHERE email = ? ORDER BY id DESC LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $current_time = date('Y-m-d H:i:s');
        
        // Check if expired
        if ($row['expires_at'] < $current_time) {
            return false;
        }

        // Verify hash
        if (password_verify($otp_code, $row['otp_code'])) {
            // Success - delete used OTP
            $delete_query = "DELETE FROM email_otps WHERE email = ?";
            $delete_stmt = $conn->prepare($delete_query);
            $delete_stmt->bind_param("s", $email);
            $delete_stmt->execute();
            return true;
        }
    }
    
    return false;
}

/**
 * Get user by email
 */
function get_user_by_email($conn, $email) {
    $query = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
?>
