<?php

namespace App\Support;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/**
 * Sends an e-mail AFTER the answer has gone back to the browser.
 * Talking to the mail server can take seconds; the customer (or the admin) should not wait for it,
 * and a mail problem never breaks the page: it is only written to the log.
 * (No queue worker is needed for this. The password code is not sent this way: the page must know at once if it failed.)
 */
class SendMail
{
    public static function later(?string $email, Mailable $mail): void
    {
        if (! $email) {
            return;
        }

        $mail->locale(app()->getLocale());   // written in the language the visitor is using now

        // runs when the request ends (after the answer was sent); $sent makes sure it runs only once,
        // even where one app serves several requests (tests, long-running servers)
        $sent = false;
        app()->terminating(function () use ($email, $mail, &$sent) {
            if ($sent) {
                return;
            }
            $sent = true;
            try {
                Mail::to($email)->send($mail);
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }
}
