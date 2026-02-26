<?php
$env = parse_ini_file(__DIR__ . '/.env');

if (!$env || !isset($env['GEMINI_API_KEY'])) {
    die("GEMINI_API_KEY not configured properly.");
}

define('GEMINI_API_KEY', $env['GEMINI_API_KEY']);