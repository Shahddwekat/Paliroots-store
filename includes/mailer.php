<?php
/**
 * One place that sends email. SMTP settings come from .env.
 *
 * If MAIL_LOG_ONLY=1 (handy on XAMPP without SMTP), emails are written to
 * logs/mail.log instead of being sent, so you can still finish sign-up locally.
 */
require_once __DIR__ . '/bootstrap.php';

function mail_log_only(): bool
{
    return env('MAIL_LOG_ONLY', '0') === '1';
}

function send_mail(string $to, string $subject, string $html, array $embedded = []): bool
{
    if (mail_log_only()) {
        $dir = APP_ROOT . '/logs';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($html)));
        @file_put_contents(
            $dir . '/mail.log',
            '[' . date('c') . "] TO: $to | SUBJECT: $subject\n$text\n\n",
            FILE_APPEND
        );
        return true;
    }

    $autoload = APP_ROOT . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        error_log('Mail not sent: run "composer install" first.');
        return false;
    }
    require_once $autoload;

    $user = env('SMTP_USER', '');
    $pass = env('SMTP_PASS', '');
    if ($user === '' || $pass === '') {
        error_log('Mail not sent: SMTP_USER / SMTP_PASS missing in .env');
        return false;
    }

    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = env('SMTP_HOST', 'smtp.gmail.com');
        $mail->SMTPAuth   = true;
        $mail->Username   = $user;
        $mail->Password   = $pass;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int)env('SMTP_PORT', 587);
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(env('MAIL_FROM', $user), env('MAIL_FROM_NAME', 'PaliRoots'));
        $mail->addAddress($to);
        foreach ($embedded as $cid => $file) {
            if (is_file($file)) $mail->addEmbeddedImage($file, $cid);
        }
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = trim(strip_tags(str_replace(['<br>', '</p>', '</tr>'], "\n", $html)));
        $mail->send();
        return true;
    } catch (Throwable $e) {
        error_log('Mail error: ' . $e->getMessage());
        return false;
    }
}

function email_layout(string $title, string $inner): string
{
    return "
    <div style='font-family:Arial,sans-serif;background:#f7f7f5;padding:30px 16px;'>
      <div style='max-width:620px;margin:auto;background:#fff;border:1px solid #eee;border-radius:14px;padding:28px;'>
        <div style='font-weight:700;letter-spacing:.28em;font-size:13px;margin-bottom:18px;'>PALIROOTS</div>
        <h2 style='margin:0 0 14px;color:#111;'>" . e($title) . "</h2>
        $inner
        <p style='margin-top:26px;font-size:12px;color:#999;text-align:center;'>PaliRoots © " . date('Y') . "</p>
      </div>
    </div>";
}

function send_verification_code(string $email, string $code): bool
{
    $inner = "
      <p style='color:#444;line-height:1.6;margin:0 0 16px;'>Use this code to verify your account:</p>
      <div style='text-align:center;margin:18px 0;'>
        <span style='display:inline-block;padding:14px 22px;border-radius:10px;background:#111;color:#fff;font-size:24px;letter-spacing:.3em;font-weight:700;'>" . e($code) . "</span>
      </div>
      <p style='color:#666;font-size:13px;margin:0;'>The code expires in <strong>10 minutes</strong>. If you didn't sign up, you can ignore this email.</p>";
    return send_mail($email, 'Your PaliRoots verification code', email_layout('Verify your email', $inner));
}

function send_welcome_email(string $email): bool
{
    $inner = "
      <p style='color:#555;font-size:15px;line-height:1.6;'>Your email is verified — welcome to the PaliRoots family.</p>
      <div style='text-align:center;margin:30px 0;'>
        <a href='" . e(APP_URL . '/main.php') . "' style='background:#111;color:#fff;padding:14px 30px;text-decoration:none;border-radius:6px;font-weight:700;'>Start exploring</a>
      </div>";
    return send_mail($email, 'Welcome to PaliRoots 🌿', email_layout('Welcome!', $inner));
}
