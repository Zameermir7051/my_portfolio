<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/SmtpMailer.php';

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

// Basic honeypot anti-spam check
if (!empty($data['website_hp'])) {
    echo json_encode(['ok' => true, 'refCode' => 'ZM-OK']);
    exit;
}

$sourceType = (($data['source_type'] ?? 'Contact') === 'Hire') ? 'Hire' : 'Contact';
$engagement = trim(strip_tags((string)($data['engagement_type'] ?? '')));
$name       = trim(strip_tags((string)($data['name'] ?? '')));
$email      = trim(strip_tags((string)($data['email'] ?? '')));
$phone      = trim(strip_tags((string)($data['phone'] ?? '')));
$company    = trim(strip_tags((string)($data['company'] ?? '')));
$budget     = trim(strip_tags((string)($data['budget'] ?? '')));
$timeline   = trim(strip_tags((string)($data['timeline'] ?? '')));
$message    = trim(strip_tags((string)($data['message'] ?? '')));

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Please enter a valid name, email address, and message.']);
    exit;
}

$refCode = ($sourceType === 'Hire' ? 'HIRE-' : 'MSG-') . random_int(100000, 999999);

try {
    $pdo = getDB();
    $profile = $pdo->query("SELECT * FROM site_profile WHERE id = 1")->fetch() ?: [];

    $statuses = [];

    // 0. Send Instant ntfy Push Notification (recommended for InfinityFree)
    $ntfyServer = trim((string)($profile['ntfy_server'] ?? 'https://ntfy.sh'));
    $ntfyTopic  = trim((string)($profile['ntfy_topic'] ?? ''));
    $ntfyToken  = trim((string)($profile['ntfy_token'] ?? ''));
    if ($ntfyTopic !== '') {
        $ntfyTitle = ($sourceType === 'Hire' ? "New Hire Request: {$name}" : "New Contact Message: {$name}") . " ({$refCode})";
        $ntfyLines = [
            "Name: {$name}",
            "Email: {$email}"
        ];
        if ($phone !== '')      $ntfyLines[] = "Phone: {$phone}";
        if ($company !== '')    $ntfyLines[] = "Company: {$company}";
        if ($engagement !== '') $ntfyLines[] = "Type: {$engagement}";
        if ($budget !== '')     $ntfyLines[] = "Budget: {$budget}";
        if ($timeline !== '')   $ntfyLines[] = "Timeline: {$timeline}";
        $ntfyLines[] = "";
        $ntfyLines[] = $message;
        $ntfyPriority = ($sourceType === 'Hire') ? 'high' : 'default';
        $ntfyTags     = ($sourceType === 'Hire') ? 'briefcase,sparkles' : 'envelope';
        $ntfyRes = Notifier::sendNtfy($ntfyServer, $ntfyTopic, $ntfyTitle, implode("\n", $ntfyLines), $ntfyPriority, $ntfyTags, $ntfyToken);
        $statuses[] = $ntfyRes['ok'] ? 'ntfy Sent' : 'ntfy Failed (' . $ntfyRes['message'] . ')';
    }

    // 1. Send Instant Email Notification via Gmail SMTP (Port 587 STARTTLS — works on InfinityFree)
    $smtpHost = trim((string)($profile['smtp_host'] ?? 'smtp.gmail.com'));
    $smtpPort = (int)($profile['smtp_port'] ?? 587);
    $smtpUser = trim((string)($profile['smtp_user'] ?? ''));
    $smtpPass = trim((string)($profile['smtp_pass'] ?? ''));
    $notifyEmail = trim((string)($profile['notify_email'] ?? $profile['email'] ?? ''));

    if ($smtpUser !== '' && $smtpPass !== '' && $notifyEmail !== '') {
        $subject = "[Portfolio {$sourceType}] {$name} ({$refCode})";
        $safe = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $htmlBody = "
            <div style='font-family:Arial,sans-serif;max-width:600px;background:#0c0c12;color:#f4f4f5;padding:24px;border-radius:12px;border:1px solid #ff172e;'>
                <h2 style='color:#ff172e;margin-top:0;'>New {$sourceType} Request ({$refCode})</h2>
                <p><strong>Name:</strong> {$safe($name)}</p>
                <p><strong>Email:</strong> {$safe($email)}</p>"
                . ($phone ? "<p><strong>Phone:</strong> {$safe($phone)}</p>" : "")
                . ($company ? "<p><strong>Company:</strong> {$safe($company)}</p>" : "")
                . ($engagement ? "<p><strong>Type:</strong> {$safe($engagement)}</p>" : "")
                . ($budget ? "<p><strong>Budget:</strong> {$safe($budget)}</p>" : "")
                . ($timeline ? "<p><strong>Timeline:</strong> {$safe($timeline)}</p>" : "") . "
                <hr style='border:0;border-top:1px solid #27272f;margin:16px 0;'>
                <p style='white-space:pre-wrap;line-height:1.6;'>{$safe($message)}</p>
            </div>";
        $mailRes = Notifier::sendSmtpEmail($smtpHost, $smtpPort, $smtpUser, $smtpPass, $notifyEmail, $email, $subject, $htmlBody);
        $statuses[] = $mailRes['ok'] ? 'Email Sent' : 'Email Failed (' . $mailRes['message'] . ')';
    }

    // 2. Send Instant Telegram Push Notification (if configured in admin.php)
    $tgToken = trim((string)($profile['telegram_bot_token'] ?? ''));
    $tgChat  = trim((string)($profile['telegram_chat_id'] ?? ''));
    if ($tgToken !== '' && $tgChat !== '') {
        $tgText = "<b>New Portfolio {$sourceType} ({$refCode})</b>\n"
            . "Name: " . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "\n"
            . "Email: " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "\n"
            . ($engagement ? "Type: " . htmlspecialchars($engagement, ENT_QUOTES, 'UTF-8') . "\n" : "")
            . ($budget ? "Budget: " . htmlspecialchars($budget, ENT_QUOTES, 'UTF-8') . "\n" : "")
            . "\n" . htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $tgRes = Notifier::sendTelegram($tgToken, $tgChat, $tgText);
        $statuses[] = $tgRes['ok'] ? 'Telegram Sent' : 'Telegram Failed';
    }

    $notifyStatus = empty($statuses) ? 'Saved to DB (configure ntfy/SMTP in admin.php)' : implode(' | ', $statuses);

    // 3. Save to MySQL Database
    $stmt = $pdo->prepare("
        INSERT INTO inquiries (ref_code, source_type, engagement_type, name, email, phone, company, budget, timeline, message, notify_status)
        VALUES (:ref_code, :source_type, :engagement_type, :name, :email, :phone, :company, :budget, :timeline, :message, :notify_status)
    ");
    $stmt->execute([
        ':ref_code'        => $refCode,
        ':source_type'     => $sourceType,
        ':engagement_type' => $engagement,
        ':name'            => $name,
        ':email'           => $email,
        ':phone'           => $phone,
        ':company'         => $company,
        ':budget'          => $budget,
        ':timeline'        => $timeline,
        ':message'         => $message,
        ':notify_status'   => $notifyStatus
    ]);

    echo json_encode([
        'ok' => true,
        'refCode' => $refCode,
        'message' => "Thank you! Your {$sourceType} request ({$refCode}) has been received."
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not process inquiry right now. Please email directly.']);
}
