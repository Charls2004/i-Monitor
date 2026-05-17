<?php

namespace App\Console\Commands;

use App\Models\Insurance;
use App\Models\Notification;
use App\Models\Registration;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CheckExpirationsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:expirations';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for vehicle registrations and insurances expiring in 1 month and send notifications to staff1';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $targetDate = Carbon::now()->addMonth()->format('Y-m-d');
        $staffUsers = User::where('role', 'staff1')->get();

        if ($staffUsers->isEmpty()) {
            $this->info('No staff1 users found. Skipping notifications.');
            return;
        }

        // Check Registrations
        $expiringRegistrations = Registration::where('expiry_date', $targetDate)->with('vehicle')->get();
        foreach ($expiringRegistrations as $registration) {
            foreach ($staffUsers as $user) {
                Notification::create([
                    'user_id' => $user->id,
                    'vehicle_id' => $registration->vehicle_id,
                    'title' => 'Registration Expiring Soon',
                    'message' => "The registration (LTO) for vehicle {$registration->vehicle->plate_number} will expire on {$registration->expiry_date}.",
                ]);
            }
            $this->info("Notified staff about registration expiry for vehicle {$registration->vehicle->plate_number}.");
        }

        // Check Insurances
        $expiringInsurances = Insurance::where('expiry_date', $targetDate)->with('vehicle')->get();
        foreach ($expiringInsurances as $insurance) {
            foreach ($staffUsers as $user) {
                Notification::create([
                    'user_id' => $user->id,
                    'vehicle_id' => $insurance->vehicle_id,
                    'title' => 'Insurance Expiring Soon',
                    'message' => "The insurance policy ({$insurance->policy_number}) for vehicle {$insurance->vehicle->plate_number} will expire on {$insurance->expiry_date}.",
                ]);
            }
            $this->info("Notified staff about insurance expiry for vehicle {$insurance->vehicle->plate_number}.");
        }

        $this->info('Expiration check completed.');
    }
}
