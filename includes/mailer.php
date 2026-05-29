<?php
// includes/mailer.php
// Uses PHPMailer via Composer OR a simple fallback using mail()
// If PHPMailer is installed (composer require phpmailer/phpmailer), it will use it.
// Otherwise falls back to PHP mail() — works on servers with sendmail configured.

function sendResetEmail(string $toEmail, string $toName, string $resetLink): bool {
    // Try PHPMailer if available
    $phpmailerPath = __DIR__.'/../vendor/autoload.php';
    if(file_exists($phpmailerPath)){
        require_once $phpmailerPath;
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USER;
            $mail->Password   = SMTP_PASS;
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = SMTP_PORT;
            $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = '🌿 EcoTrack — Reset Your Password';
            $mail->Body    = getEmailTemplate($toName, $resetLink);
            $mail->AltBody = "Hi $toName, reset your password: $resetLink (expires in 1 hour)";
            $mail->send();
            return true;
        } catch(Exception $e){ return false; }
    }
    // Fallback: PHP mail()
    $subject = '=?UTF-8?B?'.base64_encode('🌿 EcoTrack — Reset Your Password').'?=';
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: ".SMTP_FROM_NAME." <".SMTP_FROM.">\r\n";
    return mail($toEmail, $subject, getEmailTemplate($toName, $resetLink), $headers);
}

function getEmailTemplate(string $name, string $link): string {
    return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#0f1a0f;font-family:'Segoe UI',sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0">
    <tr><td align="center" style="padding:40px 20px;">
      <table width="520" cellpadding="0" cellspacing="0" style="background:linear-gradient(135deg,#0d2b1a,#1a3a2a);border-radius:20px;overflow:hidden;border:1px solid #2a5a3a;">
        <tr><td style="padding:40px 48px 32px;text-align:center;">
          <div style="font-size:42px;margin-bottom:8px;">🌿</div>
          <div style="color:#4ade80;font-size:28px;font-weight:700;letter-spacing:-1px;">EcoTrack</div>
          <div style="color:#86efac;font-size:13px;letter-spacing:3px;text-transform:uppercase;margin-top:4px;">Waste Management Platform</div>
        </td></tr>
        <tr><td style="padding:0 48px 40px;">
          <div style="background:rgba(74,222,128,0.08);border:1px solid rgba(74,222,128,0.2);border-radius:14px;padding:32px;">
            <p style="color:#d1fae5;font-size:16px;line-height:1.7;margin:0 0 20px;">Hi <strong style="color:#4ade80;">{$name}</strong>,</p>
            <p style="color:#a7f3d0;font-size:15px;line-height:1.7;margin:0 0 28px;">We received a request to reset your password. Click the button below to create a new password. This link expires in <strong style="color:#fbbf24;">1 hour</strong>.</p>
            <div style="text-align:center;margin:32px 0;">
              <a href="{$link}" style="display:inline-block;background:linear-gradient(135deg,#16a34a,#15803d);color:#fff;font-size:16px;font-weight:600;padding:16px 40px;border-radius:50px;text-decoration:none;letter-spacing:0.5px;box-shadow:0 8px 24px rgba(22,163,74,0.4);">Reset My Password →</a>
            </div>
            <p style="color:#6b7280;font-size:13px;margin:20px 0 0;text-align:center;">If you didn't request this, you can safely ignore this email.</p>
          </div>
          <p style="color:#374151;font-size:12px;text-align:center;margin:24px 0 0;">© 2025 EcoTrack. All rights reserved.</p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;
}
