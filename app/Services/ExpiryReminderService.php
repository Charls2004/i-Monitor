<?php

namespace App\Services;

use App\Models\Insurance;
use App\Models\Notification;
use App\Models\Registration;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExpiryReminderService
{
    public const TYPES = ['registration', 'insurance'];

    public function syncForUser(User $user): void
    {
        if (! $user->hasAnyRole(['admin', 'staff1'])) {
            return;
        }

        $cutoff = CarbonImmutable::today(config('app.timezone'))
            ->addDays(max(0, (int) config('reminders.expiry_window_days', 30)));

        $reminders = $this->currentReminders($cutoff);

        DB::transaction(function () use ($user, $reminders): void {
            $existing = Notification::query()
                ->where('user_id', $user->user_id)
                ->whereIn('expiry_type', self::TYPES)
                ->orderBy('notification_id')
                ->get();

            $currentKeys = $reminders->mapWithKeys(
                fn (array $reminder) => [$this->key($reminder['expiry_type'], $reminder['vehicle_id'], $reminder['due_date']) => true]
            );

            // Remove reminders for an old document, an old due date, or a date
            // that has moved beyond the configured reminder window.
            foreach ($existing as $notification) {
                $key = $this->key(
                    (string) $notification->expiry_type,
                    (int) $notification->vehicle_id,
                    (string) $notification->due_date
                );

                if (! $currentKeys->has($key)) {
                    $notification->delete();
                }
            }

            foreach ($reminders as $reminder) {
                $matches = Notification::query()
                    ->where('user_id', $user->user_id)
                    ->where('vehicle_id', $reminder['vehicle_id'])
                    ->where('expiry_type', $reminder['expiry_type'])
                    ->whereDate('due_date', $reminder['due_date'])
                    ->orderBy('notification_id')
                    ->get();

                $notification = $matches->shift();

                if (! $notification) {
                    $notification = new Notification([
                        'user_id' => $user->user_id,
                        'vehicle_id' => $reminder['vehicle_id'],
                        'expiry_type' => $reminder['expiry_type'],
                        'due_date' => $reminder['due_date'],
                        'is_read' => false,
                        'sent_at' => now(),
                    ]);
                }

                $notification->fill([
                    'title' => $reminder['title'],
                    'message' => $reminder['message'],
                ])->save();

                // Older code could create duplicates. Keep one canonical row.
                $matches->each->delete();
            }
        });
    }

    public function syncForUsers(iterable $users): void
    {
        foreach ($users as $user) {
            $this->syncForUser($user);
        }
    }

    private function currentReminders(CarbonImmutable $cutoff): Collection
    {
        $registrations = Registration::query()
            ->with('vehicle')
            ->whereHas('vehicle', fn ($query) => $query->whereNotIn('vehicle_type', ['floater', 'machinery']))
            ->whereIn('registration_id', function ($query): void {
                $query->selectRaw('MAX(registration_id)')
                    ->from('registrations')
                    ->groupBy('vehicle_id');
            })
            ->whereDate('expiry_date', '<=', $cutoff->toDateString())
            ->get()
            ->map(function (Registration $registration): array {
                $dueDate = CarbonImmutable::parse($registration->expiry_date)->toDateString();
                $vehicle = e($registration->vehicle?->vehicle_display_identifier ?? ('Vehicle ID '.$registration->vehicle_id));

                return [
                    'vehicle_id' => (int) $registration->vehicle_id,
                    'expiry_type' => 'registration',
                    'due_date' => $dueDate,
                    'title' => 'Registration Expiring Soon',
                    'message' => "The registration (LTO/CR) for vehicle <strong>{$vehicle}</strong> expires on <strong>{$dueDate}</strong>.",
                ];
            });

        $insurances = Insurance::query()
            ->with('vehicle')
            ->whereHas('vehicle')
            ->whereIn('insurance_id', function ($query): void {
                $query->selectRaw('MAX(insurance_id)')
                    ->from('insurances')
                    ->groupBy('vehicle_id');
            })
            ->whereDate('expiry_date', '<=', $cutoff->toDateString())
            ->get()
            ->map(function (Insurance $insurance): array {
                $dueDate = CarbonImmutable::parse($insurance->expiry_date)->toDateString();
                $vehicle = e($insurance->vehicle?->vehicle_display_identifier ?? ('Vehicle ID '.$insurance->vehicle_id));
                $policy = e($insurance->policy_number ?? 'N/A');

                return [
                    'vehicle_id' => (int) $insurance->vehicle_id,
                    'expiry_type' => 'insurance',
                    'due_date' => $dueDate,
                    'title' => 'Insurance Expiring Soon',
                    'message' => "The insurance policy (<strong>{$policy}</strong>) for vehicle <strong>{$vehicle}</strong> expires on <strong>{$dueDate}</strong>.",
                ];
            });

        return $registrations->concat($insurances)->values();
    }

    private function key(string $type, int $vehicleId, string $dueDate): string
    {
        return $type.'|'.$vehicleId.'|'.CarbonImmutable::parse($dueDate)->toDateString();
    }
}
