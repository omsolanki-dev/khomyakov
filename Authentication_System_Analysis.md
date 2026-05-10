# Authentication System Analysis

## Overview

The Khomyakov clothing brand website utilizes a robust, dual-method authentication system. It supports both traditional email/password login and third-party OAuth 2.0 login via Google. The system relies on PHP native sessions enhanced with custom security measures including session fingerprinting, rate limiting, and CSRF protection.

## Database Schema

User data is stored in the `users` table:

- **Primary Identity**: `id` (INT), `email` (VARCHAR 100, UNIQUE)
- **Standard Auth**: `password` (VARCHAR 255) - Stores `BCRYPT` hashed passwords.
- **Google OAuth**: `google_id` (VARCHAR), `oauth_provider` (VARCHAR), `oauth_id` (VARCHAR), `avatar_url` (VARCHAR).
- **Access Control**: `is_admin` (BOOLEAN) - Determines if the user has access to the admin dashboard.

## 1. Traditional Authentication Flow

### Registration (`register.php`)
- **Validation**: Requires name, email, and password (minimum 6 characters).
- **Hashing**: Passwords are hashed using PHP's native `password_hash()` with the `PASSWORD_BCRYPT` algorithm.
- **Duplicate Check**: Prevents registration if the email already exists in the database.
- **Post-Registration**: Dispatches a welcome email via the `send_lifecycle_email()` function and redirects to the login page.

### Login (`login.php`)
- **Rate Limiting**: Protects against brute-force attacks via `check_rate_limit()` and `record_failed_login()`. Blocks users temporarily after multiple failed attempts.
- **Verification**: Uses `password_verify()` to match the entered password with the stored BCRYPT hash.
- **Session Setup**: On success, it calls `session_regenerate_id(true)` to prevent session fixation, then stores user data (`user_id`, `user_name`, `user_email`, `is_admin`) in the `$_SESSION` superglobal.
- **Cart State Preservation**: Moves any guest cart items (`$_SESSION['pending_cart_item']`) into the database `cart` table associated with the newly logged-in user.

## 2. Google OAuth Integration

### Authorization (`google-login.php` & `google-callback.php`)
- **Library**: Utilizes the Google API PHP Client.
- **Flow**:
  1. User clicks the Google login button, and is redirected to Google's consent screen.
  2. The application passes the `return` URL in the `state` parameter to ensure users are redirected back to their previous page after login.
  3. Google redirects back to `google-callback.php` with an authorization code.
  4. The code is exchanged for an access token, which is used to fetch user details (Email, Name, Google ID, Avatar).
- **Account Linking / Creation**:
  - **Existing User**: If the email matches an existing account, the `google_id` and `oauth_provider` are updated to link the accounts.
  - **New User**: If no account exists, a new user is created with a strong, randomized placeholder password (`password_hash(bin2hex(random_bytes(10)))`), and a welcome email is sent.
- **Session Initialization**: Same session setup and cart state preservation as traditional login.

## 3. Security Architecture

The authentication system employs several layers of security, primarily defined in `includes/session-security.php`:

- **Session Fingerprinting (`generate_session_fingerprint`)**: Combines the user's IP address (`REMOTE_ADDR`) and User-Agent header with a salt. This hash is checked on every request (`init_secure_session()`). If the fingerprint changes (e.g., a session cookie is stolen and used on another device), the session is instantly destroyed.
- **Session Timeout (`is_session_expired`)**: Implements an idle timeout (default 30 minutes). If a user is inactive beyond this window, they are logged out.
- **CSRF Protection**: Tokens are generated and required on all POST requests (like login and registration) to prevent Cross-Site Request Forgery. The token is regenerated upon successful login.
- **Session Cookie Security**: Configured in `login.php` and `register.php`:
  - `session_set_cookie_params(3600, '/', '', $secure, true)` ensures cookies are `HttpOnly` (preventing XSS access) and `Secure` (only sent over HTTPS if applicable).
- **Role-Based Access Control (RBAC)**: Functions like `require_login()` and `require_admin()` enforce route protection by checking session validity and the `is_admin` flag.

## Summary
The current authentication implementation is mature and secure. It successfully handles common vulnerabilities (Session Hijacking, Session Fixation, Brute Force, CSRF) while providing a seamless user experience through Google OAuth and cart state preservation across login boundaries.
