<?php

// =====================================================
// csrf.php
// Include this after session_start() in every page that
// renders a form, and after session_start() in every
// handler that processes a POST request.
// =====================================================

/**
 * Get the current CSRF token, generating one if it doesn't exist yet.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden <input> field carrying the CSRF token.
 * Use inside any <form>...</form> that submits via POST.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

/**
 * Verify a submitted CSRF token against the session's token.
 * Call this at the top of every POST handler, right after
 * checking the user is logged in. Ends the request with a
 * JSON error if the token is missing or doesn't match.
 */
function csrf_verify(): void
{
    $submitted = $_POST['csrf_token'] ?? '';

    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submitted)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid or expired security token. Please refresh the page and try again.',
        ]);
        exit;
    }
}
