<?php
/**
 * Form submission handler — Gujarat Plyboard Industries
 * Saves to SQLite, sends SMTP notification to admin
 */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

// CSRF: basic origin/referer check
$host = $_SERVER['HTTP_HOST'] ?? '';
$origin = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
if ($host && $origin && strpos($origin, $host) === false) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Forbidden.']);
    exit;
}

require_once __DIR__ . '/admin/includes/db.php';
require_once __DIR__ . '/admin/includes/mailer.php';

// Sanitise helpers
function clean(string $v): string {
    return trim(strip_tags($v));
}
function clamp(string $v, int $max = 500): string {
    return mb_substr(clean($v), 0, $max);
}

// Collect fields
$type    = clamp($_POST['_type'] ?? 'enquiry', 20);
$subject = clamp($_POST['_subject'] ?? 'Website enquiry', 100);
$name    = clamp($_POST['name'] ?? '', 100);
$firm    = clamp($_POST['firm'] ?? '', 100);
$phone   = clamp($_POST['phone'] ?? '', 30);
$email   = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$city    = clamp($_POST['city'] ?? '', 100);
$product = clamp($_POST['product'] ?? '', 100);
$qty     = clamp($_POST['qty'] ?? '', 100);
$message = clamp($_POST['message'] ?? '', 2000);
$ip      = $_SERVER['REMOTE_ADDR'] ?? '';

// Basic server-side validation
$errors = [];
if (!$name)  $errors[] = 'Name is required.';
if (!$phone || strlen(preg_replace('/\D/', '', $phone)) < 10) $errors[] = 'Phone must be at least 10 digits.';
if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
if (!$message) $errors[] = 'Message is required.';

if ($errors) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// Save to database
try {
    $db = getDb();
    $stmt = $db->prepare(
        'INSERT INTO submissions (type, name, firm, phone, email, city, product, quantity, message, subject, submitted_at, ip)
         VALUES (:type, :name, :firm, :phone, :email, :city, :product, :quantity, :message, :subject, :at, :ip)'
    );
    $stmt->execute([
        ':type'     => $type,
        ':name'     => $name,
        ':firm'     => $firm,
        ':phone'    => $phone,
        ':email'    => $email,
        ':city'     => $city,
        ':product'  => $product,
        ':quantity' => $qty,
        ':message'  => $message,
        ':subject'  => $subject,
        ':at'       => time(),
        ':ip'       => $ip,
    ]);
    $submissionId = $db->lastInsertId();
} catch (Throwable $e) {
    error_log('GPI submit DB error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Could not save your enquiry. Please call +91 98795 33612.']);
    exit;
}

// Send notification email
try {
    $settings   = getSettings($db);
    $notifyTo   = $settings['notify_email'] ?? 'info@gujaratplyboard.com';
    $rows = [
        'Type'       => ucfirst($type),
        'Name'       => $name,
        'Firm'       => $firm ?: '—',
        'Phone'      => $phone,
        'Email'      => $email,
        'City'       => $city ?: '—',
        'Product'    => $product ?: '—',
        'Quantity'   => $qty ?: '—',
        'Message'    => $message,
        'Submitted'  => date('d M Y, h:i A'),
        'IP'         => $ip,
    ];
    $bodyText = '';
    $bodyHtml = '<table style="font-family:sans-serif;font-size:14px;border-collapse:collapse;width:100%;max-width:580px">';
    foreach ($rows as $k => $v) {
        $bodyText .= "$k: $v\n";
        $vs = nl2br(htmlspecialchars($v));
        $bodyHtml .= "<tr><th style='text-align:left;padding:7px 12px;background:#f5f5f5;border:1px solid #ddd;white-space:nowrap;width:120px'>"
                   . htmlspecialchars($k) . "</th><td style='padding:7px 12px;border:1px solid #ddd'>$vs</td></tr>";
    }
    $bodyHtml .= '</table>';
    $adminUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $host . '/admin/submissions.php?id=' . $submissionId;
    $bodyHtml .= "<p style='font-family:sans-serif;font-size:13px;color:#666;margin-top:16px'>"
              . "<a href='" . htmlspecialchars($adminUrl) . "'>View in admin panel</a></p>";

    sendMail($db, $notifyTo, "New $type — $name | GPI Website", $bodyText, $bodyHtml);
} catch (Throwable $e) {
    error_log('GPI submit mail error: ' . $e->getMessage());
    // Don't fail the response if mail errors — submission was saved
}

echo json_encode(['ok' => true, 'message' => 'Thank you ' . htmlspecialchars($name) . ' — we will be in touch within 24 hours.', 'id' => $submissionId]);
