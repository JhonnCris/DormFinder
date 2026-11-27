<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendTestMail extends Command
{
    protected $signature = 'mail:test {to : Address to send the test message to}';

    protected $description = 'Send a test email to check your MAIL_* settings';

    public function handle(): int
    {
        $mailer = config('mail.default');

        try {
            Mail::raw('If you can read this, Dorm Finder can send email.', fn ($m) => $m->to($this->argument('to'))->subject('Dorm Finder test email'));
        } catch (\Throwable $e) {
            $this->error("Sending failed with the \"$mailer\" mailer: ".$e->getMessage());

            return self::FAILURE;
        }

        $this->info($mailer === 'log'
            ? 'MAIL_MAILER is "log", so the message was only written to storage/logs. Set up SMTP in .env to really send it.'
            : "Sent through \"$mailer\".");

        return self::SUCCESS;
    }
}
