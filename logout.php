<?php
require __DIR__ . '/includes/bootstrap.php';

// Sign-out is a POST (with CSRF token) so other sites can't log users out via a link.
if (is_post()) {
    verify_csrf();
    logout_user();
    session_start();
    flash('success', "You've been signed out. See you soon!");
}

redirect('index.php');
