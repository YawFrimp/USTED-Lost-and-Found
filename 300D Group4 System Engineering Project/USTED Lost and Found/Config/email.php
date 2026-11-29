<?php

// Load the private API key
require_once __DIR__ . "/secrets.php";

// Verified sender details
define("BREVO_SENDER_EMAIL", "evansfrimpong38@gmail.com");

define("BREVO_SENDER_NAME", "USTED Lost and Found");

// Brevo API endpoint
define("BREVO_API_URL", "https://api.brevo.com/v3/smtp/email");

?>