<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../Config/env.php';

/** Pembantu pengiriman email reset password via SMTP. */
class Mailer
{
    public static function kirimLinkReset(string $emailTujuan, string $nama, string $linkReset): bool
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USER;
            $mail->Password   = MAIL_PASS;
            $mail->SMTPSecure = MAIL_ENCRYPTION === 'ssl'
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = (int) MAIL_PORT;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(MAIL_USER, MAIL_FROM_NAME);
            $mail->addAddress($emailTujuan, $nama);
            $mail->isHTML(true);
            $mail->Subject = 'Reset Password Akun KontrakanKu';

            $namaAman  = htmlspecialchars($nama, ENT_QUOTES, 'UTF-8');
            $linkAman  = htmlspecialchars($linkReset, ENT_QUOTES, 'UTF-8');
            $mail->Body = "
                <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                    <h3>Halo, {$namaAman}</h3>
                    <p>Kami menerima permintaan untuk mereset password akun Anda di <strong>KontrakanKu</strong>.</p>
                    <p>Klik tombol di bawah ini untuk membuat password baru (link berlaku selama <strong>15 menit</strong>):</p>
                    <p style='margin: 24px 0;'>
                        <a href='{$linkAman}' style='padding: 12px 20px; background: #2563eb; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: bold;'>
                            Reset Password Sekarang
                        </a>
                    </p>
                    <p style='font-size: 13px; color: #666;'>Atau salin link ini ke browser Anda:<br>{$linkAman}</p>
                    <p style='font-size: 12px; color: #999;'>Abaikan email ini jika Anda tidak merasa melakukan permintaan reset password.</p>
                </div>
            ";

            return $mail->send();
        } catch (Exception $e) {
            error_log('Mailer Error: ' . $mail->ErrorInfo);
            return false;
        }
    }
}
