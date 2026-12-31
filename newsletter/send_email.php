
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendWelcomeEmail($email)
{
    require_once __DIR__ . '/../config/mail.php';

    try {
        $mail->setFrom('hello@saki.com', 'SAKI Skincare');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Welcome to SAKI! 💚';

        $mail->Body = '
        <div style="font-family: Arial, sans-serif; background: #eaf3ed; padding: 30px;">
            <div style="max-width: 550px; margin: auto; background: white;
                        padding: 35px; border-radius: 12px; text-align: center;">

                <h1 style="color: #315f49;">SAKI</h1>

                <h2 style="color: #315f49;">
                    Welcome to SAKI! 💚
                </h2>

                <p style="color: #555; line-height: 1.6;">
                    Thank you for subscribing to our newsletter!
                    We are happy to have you with us.
                </p>

                <p style="color: #555; line-height: 1.6;">
                    Stay tuned for skincare tips, product updates,
                    exclusive offers and more.
                </p>

                <p style="color: #315f49; font-weight: bold;">
                    Safe & Kind. Always.
                </p>

            </div>
        </div>';

        $mail->AltBody = 'Welcome to SAKI! Thank you for subscribing to our newsletter.';

        $mail->send();

        return true;

    } catch (Exception $e) {
        error_log('Newsletter email error: ' . $mail->ErrorInfo);
        return false;
    }
}
