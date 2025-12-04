<?php
$apiUrl = 'https://nubapi.com/api/verify';              // Endpoint for account verification
$apiToken = 'Jfb59wItkBZvU41w8GDW8M72bBG87O0Nr2t8H4wG65f102ac';                     // Your API token (from Maylancer/Nubapi)

// Prepare the required parameters
$params = [
    'account_number' => '2001753521',                  // The 10-digit account number to verify
    'bank_code'      => '057'                       // The bank's code (example code)
];

// Initialize cURL and set options for a GET request with query parameters
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => $apiUrl . '?' . http_build_query($params),  // Append query string for GET
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        "Authorization: Bearer $apiToken"
    ],
    CURLOPT_RETURNTRANSFER => true
]);

$responseJson = curl_exec($curl);

// Check for cURL errors
if ($responseJson === false) {
    $error = curl_error($curl);
    curl_close($curl);
    throw new Exception("cURL Request Failed: $error");
}
curl_close($curl);

// Decode the JSON response
$data = json_decode($responseJson, true);

// Check if the response contains account info
if (isset($data['account_name'])) {
    // Success – print some of the returned details
    echo "Account Name: " . $data['account_name'] . "\n";
    echo "First Name: "   . $data['first_name']   . "\n";
    echo "Last Name: "    . $data['last_name']    . "\n";
    echo "Bank Name: "    . $data['Bank_name']    . "\n";
} else {
    // Error – print the error message
    $message = $data['message'] ?? 'Unknown error';
    echo "Verification failed: $message\n";
}
?>
