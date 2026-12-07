<?php

$brevoConfig = require "C:/xampp/private/brevo.php";

define("BREVO_API_KEY", $brevoConfig["api_key"]);

define("BREVO_SENDER_EMAIL", "evansfrimpong38@gmail.com");

define("BREVO_SENDER_NAME", "USTED Lost and Found");

define("BREVO_API_URL", "https://api.brevo.com/v3/smtp/email");

?>