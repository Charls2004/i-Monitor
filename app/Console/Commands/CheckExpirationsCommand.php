<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ExpiryReminderService;
use Illuminate\Console\Command;

class CheckExpirationsCommand extends Command
{
    protected $signature = 'check:expirations';

    protected $description = 'Synchronize current vehicle registration and insurance expiry reminders';

    public function __construct(private readonly ExpiryReminderService $expiryReminders)
    {
        parent::__construct();
    }

    public function handle()
    {
        $targetUsers = User::whereIn('role', ['admin', 'staff1'])->get();

        if ($targetUsers->isEmpty()) {
            $this->info('No admin or staff1 users found. Skipping notifications.');

            return;
        }

        $this->expiryReminders->syncForUsers($targetUsers);

        $this->info('Expiration check completed.');
    }
}
