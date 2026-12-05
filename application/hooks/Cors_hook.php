<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Cors_hook
{
    public function handle()
    {
        // Origins allowed to call the API from a browser.
        // Include your Flutter web dev server and your site.
        $allowed = array(
            'http://localhost:8080',
            'http://127.0.0.1:8080',
            'http://edusys_ng.test',
            'https://edusys_ng.test',
            'https://localhost:8080',
            'https://edusys.ng',
            'https://www.edusys.ng',
        );

        $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';

        if ($origin !== '' && in_array($origin, $allowed, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
        }

        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');
        header('Access-Control-Expose-Headers: Content-Length, Content-Type');
        header('Access-Control-Max-Age: 86400');

        // Preflight: answer immediately, don't let CI routing 404 it.
        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            header('Content-Length: 0');
            http_response_code(200);
            exit;
        }
    }
}