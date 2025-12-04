<?php
/**
 * API endpoint to fetch list of Nigerian banks
 * Uses Paystack API with fallback to hardcoded list
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

$forceRefresh = isset($_GET['refresh']) && $_GET['refresh'] === 'true';
$banks = getNigerianBanks($forceRefresh);

jsonResponse(true, 'Banks retrieved successfully', $banks);

