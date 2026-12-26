<?php

namespace App\Console\Commands;

use App\Mail\OccasionReminderMail;
use App\Models\Occasion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Runs every morning (routes/console.php). For each saved occasion that is
 * exactly `remind_days` away, email the customer once, with gift ideas.
 *   php artisan salla:remind-occasions          (real run)
 *   php artisan salla:remind-occasions --dry    (only list who would get an email)
 */
class RemindOccasions extends Command
{
    protected $signature = 'salla:remind-occasions {--dry : List the reminders without sending}';

    protected $description = 'Email customers a few days before the occasions they saved';

    public function handle(): int
    {
        $sent = 0;

        Occasion::with('user')->chunkById(200, function ($occasions) use (&$sent) {
            foreach ($occasions as $occasion) {
                $next = $occasion->nextDate();
                $daysLeft = $occasion->daysLeft();

                $due = $daysLeft <= $occasion->remind_days && $daysLeft >= 0;
                // Already told about this one: a reminder went out since the last time the date came. (Comparing the years
                // alone emailed again every day for a January date reminded in December.)
                $already = $occasion->last_reminded_on?->gt($next->copy()->subYear()) ?? false;
                if (! $due || $already || ! $occasion->user?->isActive()) {
                    continue;
                }

                $this->line("{$occasion->user->email} · {$occasion->person_name} · {$next->toDateString()} ({$daysLeft} days)");
                if ($this->option('dry')) {
                    continue;
                }

                try {
                    Mail::to($occasion->user->email)->send(new OccasionReminderMail($occasion));
                    $occasion->update(['last_reminded_on' => today()]);
                    $sent++;
                } catch (\Throwable $e) {
                    report($e);
                    $this->error('Could not email ' . $occasion->user->email);
                }
            }
        });

        $this->info("Reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
