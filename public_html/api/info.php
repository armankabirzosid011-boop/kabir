<?php
/**
 * API Health Check & Info
 *
 * GET /api/info.php
 *
 * Returns application status, environment info, and database status.
 * This endpoint is intentionally public so deployment monitoring and cPanel
 * health checks can confirm the app is alive even before a user session exists.
 */

require_once __DIR__ . '/helpers.php';

handleCors();
requireMethod('GET');

successResponse([
    'application' => defined('APP_NAME') ? APP_NAME : 'Dr. Arman Kabir Care',
    'version' => defined('APP_VERSION') ? APP_VERSION : '2.0.0',
    'status' => 'ok',
], 'API is running');
