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
    protected $signature = 'check:expirations';
    protected $description = 'Check for vehicle registrations and insurances expiring in 30 days and send notifications to admin and staff1';

    public function handle()
    {
        $today = now()->timezone(config('app.timezone'))->toDateString();
        $thirtyDaysLater = now()->timezone(config('app.timezone'))->addDays(30)->toDateString();
        $targetUsers = User::whereIn('role', ['admin', 'staff1'])->get();

        if ($targetUsers->isEmpty()) {
            $this->info('No admin or staff1 users found. Skipping notifications.');
            return;
        }

        $this->notifyExpiringRegistrations($targetUsers, $today, $thirtyDaysLater);
        $this->notifyExpiringInsurances($targetUsers, $today, $thirtyDaysLater);

        $this->info('Expiration check completed.');
    }

    private function notifyExpiringRegistrations($targetUsers, $today, $thirtyDaysLater)
    {
        $expiringRegistrations = Registration::with('vehicle')
            ->whereHas('vehicle', function ($query) {
                $query->where('vehicle_type', '!=', 'floater');
            })
            ->whereIn('registration_id', function ($query) {
                $query->selectRaw('MAX(registration_id)')->from('registrations')->groupBy('vehicle_id');
            })
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $thirtyDaysLater)
            ->get();

        foreach ($expiringRegistrations as $registration) {
            foreach ($targetUsers as $user) {
                $exists = Notification::where([
                    'user_id' => $user->user_id,
                    'vehicle_id' => $registration->vehicle_id,
                    'expiry_type' => 'registration',
                    'due_date' => $registration->expiry_date,
                ])->exists();

                if (!$exists) {
                    Notification::create([
                        'user_id' => $user->user_id,
                        'vehicle_id' => $registration->vehicle_id,
                        'title' => 'Registration Expiring Soon',
                        'message' => "The registration (LTO) for vehicle <strong>{$registration->vehicle->plate_number}</strong> will expire on <strong>{$registration->expiry_date}</strong>.",
                        'expiry_type' => 'registration',
                        'due_date' => $registration->expiry_date,
                        'sent_at' => now(),
                    ]);
                }
            }
            $this->info("Processed registration expiry for vehicle {$registration->vehicle->plate_number}.");
        }
    }

    private function notifyExpiringInsurances($targetUsers, $today, $thirtyDaysLater)
    {
        $expiringInsurances = Insurance::with('vehicle')
            ->whereIn('insurance_id', function ($query) {
                $query->selectRaw('MAX(insurance_id)')->from('insurances')->groupBy('vehicle_id');
            })
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $thirtyDaysLater)
            ->get();




        foreach ($expiringInsurances as $insurance) {
            foreach ($targetUsers as $user) {
                $exists = Notification::where([
                    'user_id' => $user->user_id,
                    'vehicle_id' => $insurance->vehicle_id,
                    'expiry_type' => 'insurance',
                    'due_date' => $insurance->expiry_date,
                ])->exists();

                if (!$exists) {
                    Notification::create([
                        'user_id' => $user->user_id,
                        'vehicle_id' => $insurance->vehicle_id,
                        'title' => 'Insurance Expiring Soon',
                        'message' => "The insurance policy (<strong>{$insurance->policy_number}</strong>) for vehicle <strong>{$insurance->vehicle->plate_number}</strong> will expire on <strong>{$insurance->expiry_date}</strong>.",
                        'expiry_type' => 'insurance',
                        'due_date' => $insurance->expiry_date,
                        'sent_at' => now(),
                    ]);
                }
            }
            $this->info("Processed insurance expiry for vehicle {$insurance->vehicle->plate_number}.");
        }
    }
}

