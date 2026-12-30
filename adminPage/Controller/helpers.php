<?php
// Small helpers that every Controller needs. Each Controller loads this file first.

// Security headers on every PHP response (Week 13)
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("Content-Security-Policy: default-src 'self'");

// The session cookie is HttpOnly: JavaScript cannot read it (Week 13: session hijacking)
session_set_cookie_params(["httponly" => true, "samesite" => "Lax"]);
session_name("CarSphereSession");
session_start();

// Send an array as JSON with a status code, then stop the script.
function sendJson(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header("Content-Type: application/json");
    echo json_encode($data);
    exit;
}
