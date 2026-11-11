<?php

namespace Tests\Feature;

use App\Models\Insurance;
use App\Models\Notification;
use App\Models\Registration;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleExpiryNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    private User $staff1User;

    private User $staff2User;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->staff1User = User::create([
            'name' => 'Staff 1 User',
            'email' => 'staff1@test.com',
            'password' => bcrypt('password'),
            'role' => 'staff1',
        ]);

        $this->staff2User = User::create([
            'name' => 'Staff 2 User',
            'email' => 'staff2@test.com',
            'password' => bcrypt('password'),
            'role' => 'staff2',
        ]);

        $this->vehicle = Vehicle::create([
            'plate_number' => 'ABC-1234',
            'vehicle_type' => 'four_wheels',
            'classification_model' => 'SUV',
            'assigned_to' => 'GSO Carmen',
        ]);
    }

    public function test_notification_created_for_registration_expiring_within_30_days()
    {
        $expiryDate = Carbon::today()->addDays(15);
        Registration::create([
            'vehicle_id' => $this->vehicle->vehicle_id,
            'or_number' => 'OR-001',
            'cr_number' => 'CR-001',
            'issue_date' => Carbon::today(),
            'expiry_date' => $expiryDate,
            'amount' => 500,
        ]);

        $this->artisan('check:expirations');

        $adminNotification = Notification::where([
            'user_id' => $this->adminUser->user_id,
            'vehicle_id' => $this->vehicle->vehicle_id,
            'expiry_type' => 'registration',
        ])->whereDate('due_date', $expiryDate->toDateString())->first();

        $this->assertNotNull($adminNotification);
        $this->assertEquals('Registration Expiring Soon', $adminNotification->title);
        $this->assertFalse($adminNotification->is_read);
        $this->assertNotNull($adminNotification->sent_at);
    }

    public function test_notification_created_for_insurance_expiring_within_30_days()
    {
        $expiryDate = Carbon::today()->addDays(20);
        Insurance::create([
            'vehicle_id' => $this->vehicle->vehicle_id,
            'provider' => 'Insurance Corp',
            'policy_number' => 'POL-001',
            'issue_date' => Carbon::today(),
            'expiry_date' => $expiryDate,
            'amount' => 1000,
        ]);

        $this->artisan('check:expirations');

        $staff1Notification = Notification::where([
            'user_id' => $this->staff1User->user_id,
            'vehicle_id' => $this->vehicle->vehicle_id,
            'expiry_type' => 'insurance',
        ])->whereDate('due_date', $expiryDate->toDateString())->first();

        $this->assertNotNull($staff1Notification);
        $this->assertEquals('Insurance Expiring Soon', $staff1Notification->title);
    }

    public function test_no_notification_for_registration_expiring_after_30_days()
    {
        $expiryDate = Carbon::today()->addDays(35);
        Registration::create([
            'vehicle_id' => $this->vehicle->vehicle_id,
            'or_number' => 'OR-002',
            'cr_number' => 'CR-002',
            'issue_date' => Carbon::today(),
            'expiry_date' => $expiryDate,
            'amount' => 500,
        ]);

        $this->artisan('check:expirations');

        $notification = Notification::where([
            'vehicle_id' => $this->vehicle->vehicle_id,
            'expiry_type' => 'registration',
        ])->whereDate('due_date', $expiryDate->toDateString())->exists();

        $this->assertFalse($notification);
    }

    public function test_no_duplicate_notifications_for_same_vehicle_and_expiry()
    {
        $expiryDate = Carbon::today()->addDays(15);
        Registration::create([
            'vehicle_id' => $this->vehicle->vehicle_id,
            'or_number' => 'OR-003',
            'cr_number' => 'CR-003',
            'issue_date' => Carbon::today(),
            'expiry_date' => $expiryDate,
            'amount' => 500,
        ]);

        $this->artisan('check:expirations');
        $this->artisan('check:expirations');

        $notificationCount = Notification::where([
            'user_id' => $this->adminUser->user_id,
            'vehicle_id' => $this->vehicle->vehicle_id,
            'expiry_type' => 'registration',
        ])->whereDate('due_date', $expiryDate->toDateString())->count();

        $this->assertEquals(1, $notificationCount);
    }

    public function test_staff2_does_not_receive_expiry_notifications()
    {
        $expiryDate = Carbon::today()->addDays(15);
        Registration::create([
            'vehicle_id' => $this->vehicle->vehicle_id,
            'or_number' => 'OR-004',
            'cr_number' => 'CR-004',
            'issue_date' => Carbon::today(),
            'expiry_date' => $expiryDate,
            'amount' => 500,
        ]);

        $this->artisan('check:expirations');

        $staff2Notifications = Notification::where('user_id', $this->staff2User->user_id)->count();

        $this->assertEquals(0, $staff2Notifications);
    }

    public function test_both_admin_and_staff1_receive_notifications()
    {
        $expiryDate = Carbon::today()->addDays(15);
        Registration::create([
            'vehicle_id' => $this->vehicle->vehicle_id,
            'or_number' => 'OR-005',
            'cr_number' => 'CR-005',
            'issue_date' => Carbon::today(),
            'expiry_date' => $expiryDate,
            'amount' => 500,
        ]);

        $this->artisan('check:expirations');

        $adminNotification = Notification::where([
            'user_id' => $this->adminUser->user_id,
            'vehicle_id' => $this->vehicle->vehicle_id,
        ])->exists();

        $staff1Notification = Notification::where([
            'user_id' => $this->staff1User->user_id,
            'vehicle_id' => $this->vehicle->vehicle_id,
        ])->exists();

        $this->assertTrue($adminNotification);
        $this->assertTrue($staff1Notification);
    }
}
