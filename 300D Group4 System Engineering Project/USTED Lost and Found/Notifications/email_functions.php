<?php

require_once __DIR__ . "/../config/email.php";

/**
 * Send an email using the Brevo Email API.
 */
function sendEmail($recipientEmail, $recipientName, $subject, $htmlContent, $textContent = "")
{
    // Validate recipient email
    if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
        return [
            "success" => false,
            "message" => "Invalid recipient email address."
        ];
    }

    // Check whether PHP cURL is enabled
    if (!function_exists("curl_init")) {
        return [
            "success" => false,
            "message" => "PHP cURL extension is not enabled."
        ];
    }

    // Prepare email data
    $data = [
        "sender" => [
            "name" => BREVO_SENDER_NAME,
            "email" => BREVO_SENDER_EMAIL
        ],
        "to" => [
            [
                "email" => $recipientEmail,
                "name" => $recipientName
            ]
        ],
        "subject" => $subject,
        "htmlContent" => $htmlContent,
        "textContent" => $textContent
    ];

    $jsonData = json_encode($data);

    if ($jsonData === false) {
        return [
            "success" => false,
            "message" => "Unable to encode email data."
        ];
    }

    // Initialize cURL
    $curl = curl_init(BREVO_API_URL);

    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "accept: application/json",
            "api-key: " . BREVO_API_KEY,
            "content-type: application/json"
        ],
        CURLOPT_POSTFIELDS => $jsonData,
        CURLOPT_TIMEOUT => 30
    ]);

    // Send email request
    $response = curl_exec($curl);

    $curlError = curl_error($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    curl_close($curl);

    // Check connection errors
    if ($response === false) {
        return [
            "success" => false,
            "message" => "Email connection failed: " . $curlError
        ];
    }

    // Decode Brevo response
    $responseData = json_decode($response, true);

    // Check Brevo response
    if ($httpCode >= 200 && $httpCode < 300) {
        return [
            "success" => true,
            "message" => "Brevo accepted the email request.",
            "response" => $responseData
        ];
    }

    // Return actual Brevo error
    return [
        "success" => false,
        "message" => "Brevo error (HTTP " . $httpCode . "): " . $response,
        "response" => $responseData
    ];
}

?>