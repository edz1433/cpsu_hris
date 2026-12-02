<?php

namespace App\Console\Commands;

use App\Services\WebPush\AttendanceReminder;
use Illuminate\Console\Command;

class SendAttendanceReminders extends Command
{
    protected $signature = 'attendance:remind';

    protected $description = 'Push time-in / time-out reminders to employees whose scheduled punch is due now';

    public function handle(AttendanceReminder $reminder): int
    {
        $sent = $reminder->run();

        if ($sent > 0) {
            $this->info("Sent {$sent} attendance reminder(s).");
        }

        return self::SUCCESS;
    }
}
