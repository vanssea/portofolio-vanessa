<?php
  /**
  * Requires the "PHP Email Form" library
  * The "PHP Email Form" library is available only in the pro version of the template
  * The library should be uploaded to: vendor/php-email-form/php-email-form.php
  * For more info and help: https://bootstrapmade.com/php-email-form/
  */

// Simple contact form handler
// Enable development error reporting when accessed from localhost so we can
// see why a 500 Internal Server Error occurs during local testing.
if (isset($_SERVER['REMOTE_ADDR'])) {
  $remote = $_SERVER['REMOTE_ADDR'];
} else {
  $remote = '';
}
if ($remote === '127.0.0.1' || $remote === '::1' || (isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'localhost') !== false)) {
  ini_set('display_errors', 1);
  ini_set('display_startup_errors', 1);
  error_reporting(E_ALL);
}
// This script uses PHP's mail() function as a fallback so the form can work without
// additional libraries. The frontend (assets/vendor/php-email-form/validate.js)
// expects the server to return the literal string "OK" on success, otherwise
// an error message.

// Replace this with the address where you want to receive messages
$receiving_email_address = 'cristinvanessa6@gmail.com';

// Helper: sanitize input
function safe_post($key) {
  return isset($_POST[$key]) ? trim(strip_tags($_POST[$key])) : '';
}

$name = safe_post('name');
$email = safe_post('email');
$subject = safe_post('subject');
$message = safe_post('message');
$phone = safe_post('phone');

// Basic validation
if (empty($name) || empty($email) || empty($subject) || empty($message)) {
  http_response_code(400);
  echo 'Please fill in all required fields.';
  exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  http_response_code(400);
  echo 'Please provide a valid email address.';
  exit;
}

// Build email
$email_subject = sprintf("[Website] %s", $subject);
$email_body = "You have received a new message from your website contact form.\n\n";
$email_body .= "Name: " . $name . "\n";
$email_body .= "Email: " . $email . "\n";
if ($phone) $email_body .= "Phone: " . $phone . "\n";
$email_body .= "\nMessage:\n" . $message . "\n";

$headers = "From: " . $receiving_email_address . "\r\n";
$headers .= "Reply-To: " . $email . "\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

// Try to send email using mail(). If your hosting disables mail(), you'll need
// to configure SMTP (PHPMailer) or use a transactional email service (SendGrid, Mailgun).
// Optionally send via Gmail SMTP for reliability. Set $use_smtp = true and
// provide your Gmail address and an app password (recommended when using 2FA).
$use_smtp = true; // set to false to use mail()
$smtp_host = 'smtp.gmail.com';
$smtp_port = 465; // SSL
$smtp_user = 'youremail@gmail.com';
$smtp_pass = 'your-app-password';

function smtp_send_gmail($host, $port, $user, $pass, $from, $to, $subject, $body) {
  $errno = 0; $errstr = '';
  $remote = "ssl://{$host}:{$port}";
  $timeout = 30;

  $fp = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
  if (!$fp) return "Connection failed: $errstr ($errno)";

  $get = function() use ($fp) {
    $data = '';
    while ($str = fgets($fp, 515)) {
      $data .= $str;
      if (substr($str,3,1) == ' ') break;
    }
    return $data;
  };

  $resp = $get();

  fputs($fp, "EHLO localhost\r\n");
  $resp = $get();

  fputs($fp, "AUTH LOGIN\r\n");
  $resp = $get();
  fputs($fp, base64_encode($user) . "\r\n");
  $resp = $get();
  fputs($fp, base64_encode($pass) . "\r\n");
  $resp = $get();
  if (substr($resp,0,3) !== '235') {
    fclose($fp);
    return 'SMTP auth failed: ' . trim($resp);
  }

  fputs($fp, "MAIL FROM:<".$from.">\r\n");
  $resp = $get();
  fputs($fp, "RCPT TO:<".$to.">\r\n");
  $resp = $get();
  fputs($fp, "DATA\r\n");
  $resp = $get();

  $headers = "From: {$from}\r\n";
  $headers .= "Reply-To: {$from}\r\n";
  $headers .= "To: {$to}\r\n";
  $headers .= "Subject: {$subject}\r\n";
  $headers .= "MIME-Version: 1.0\r\n";
  $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
  $headers .= "\r\n";

  $data = $headers . $body . "\r\n.\r\n";
  fputs($fp, $data);
  $resp = $get();
  fputs($fp, "QUIT\r\n");
  $resp = $get();
  fclose($fp);

  if (strpos($resp, '250') === false && strpos($resp, '221') === false) {
    return 'SMTP send failed: ' . trim($resp);
  }
  return true;
}

if ($use_smtp) {
  if ($smtp_user === 'youremail@gmail.com' || $smtp_pass === 'your-app-password') {
    http_response_code(500);
    echo 'SMTP not configured. Please update forms/contact.php with your Gmail and app password.';
    exit;
  }

  $result = smtp_send_gmail($smtp_host, $smtp_port, $smtp_user, $smtp_pass, $receiving_email_address, $receiving_email_address, $email_subject, $email_body);
  if ($result === true) {
    echo 'OK';
    exit;
  } else {
    http_response_code(500);
    echo $result;
    exit;
  }

} else {
  $sent = @mail($receiving_email_address, $email_subject, $email_body, $headers);
  if ($sent) {
    echo 'OK';
    exit;
  } else {
    http_response_code(500);
    echo 'Failed to send email. Please try again later or configure SMTP on the server.';
    exit;
  }
}
?>
