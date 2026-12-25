<?php

namespace Tests\Feature;

use App\Mail\BookingConfirmation;
use App\Mail\RefundStatusUpdated;
use App\Mail\RentalReturned;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BackendApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_endpoints_require_sanctum_authentication(): void
    {
        $this->get('/api/admin/dashboard')->assertStatus(401);
        $this->post('/api/admin/categories', ['name' => 'Test'])->assertStatus(401);
    }

    public function test_admin_can_login_and_non_admin_is_rejected(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@carrental.com',
            'password' => 'password',
        ]);

        $staff = User::factory()->create([
            'email' => 'staff@carrental.com',
            'password' => 'password',
            'role' => 'staff',
        ]);

        $this->postJson('/api/login', [
            'email' => $staff->email,
            'password' => 'password',
        ])->assertStatus(403);

        $response = $this->postJson('/api/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['token', 'user' => ['id', 'email', 'role']]);
    }

    public function test_public_booking_overlap_maintenance_tracking_and_admin_workflow(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $category = VehicleCategory::factory()->create(['name' => 'Sedan']);
        $vehicle = Vehicle::factory()->create([
            'category_id' => $category->id,
            'daily_rate' => 2000,
            'status' => 'available',
        ]);

        // Public vehicles listing
        $this->getJson('/api/vehicles?category_id=' . $category->id)
            ->assertStatus(200)
            ->assertJsonCount(1);

        $pickup = now()->addDay()->setTime(9, 0);
        $return = now()->addDays(3)->setTime(9, 0); // 2 days => 4000

        // Booking with downpayment below PHP 500 must be rejected
        $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Juan Dela Cruz',
            'address' => 'Cebu City',
            'contact_number' => '09171234567',
            'email' => 'juan@gmail.com',
            'pickup_date' => $pickup->toDateTimeString(),
            'return_date' => $return->toDateTimeString(),
            'terms_accepted' => true,
            'downpayment_amount' => 400,
            'downpayment_method' => 'gcash',
        ])->assertStatus(422);

        // Create booking with valid PHP 500 downpayment
        $bookingRes = $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Juan Dela Cruz',
            'address' => 'Cebu City',
            'contact_number' => '09171234567',
            'email' => 'juan@gmail.com',
            'pickup_date' => $pickup->toDateTimeString(),
            'return_date' => $return->toDateTimeString(),
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'gcash',
        ]);

        $bookingRes->assertStatus(201)
            ->assertJsonPath('total_days', 2)
            ->assertJsonPath('total_amount', '4000.00')
            ->assertJsonPath('status', 'pending');

        $this->assertDatabaseHas('payments', [
            'booking_id' => $bookingRes->json('id'),
            'amount' => '500.00',
            'type' => 'deposit',
            'method' => 'gcash',
        ]);

        $receiptToken = $bookingRes->json('receipt_token');
        $this->assertNotEmpty($receiptToken);

        $referenceCode = $bookingRes->json('reference_code');
        $this->assertMatchesRegularExpression('/^BK-\d{8}-[A-Z0-9]{4}$/', $referenceCode);

        // Pending booking does not send receipt yet until admin confirms
        Mail::assertNothingSent();

        // Overlapping booking must be rejected
        $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Maria Santos',
            'address' => 'Davao City',
            'contact_number' => '09189999999',
            'email' => 'maria@gmail.com',
            'pickup_date' => $pickup->copy()->addHours(2)->toDateTimeString(),
            'return_date' => $return->copy()->subHours(2)->toDateTimeString(),
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'gcash',
        ])->assertStatus(422);

        // Track booking requires matching reference code and email
        $this->postJson('/api/bookings/track', [
            'reference_code' => $referenceCode,
            'email' => 'wrong@gmail.com',
        ])->assertStatus(404);

        $this->postJson('/api/bookings/track', [
            'reference_code' => $referenceCode,
            'email' => 'juan@gmail.com',
        ])->assertStatus(200)
            ->assertJsonPath('reference_code', $referenceCode);

        // Receipt endpoint masks PII without signed token, and reveals full PII with receipt_token
        $this->getJson('/api/bookings/' . $referenceCode . '/receipt')
            ->assertStatus(200)
            ->assertJsonPath('privacy_masked', true)
            ->assertJsonPath('customer.address', 'Hidden for privacy (verify via Track Booking)');

        $this->getJson('/api/bookings/' . $referenceCode . '/receipt?token=' . urlencode($receiptToken))
            ->assertStatus(200)
            ->assertJsonPath('privacy_masked', false)
            ->assertJsonPath('customer.email', 'juan@gmail.com');

        // Admin workflow: confirm (sends receipt email) -> release -> return late -> payment -> maintenance -> dashboard & reports
        Sanctum::actingAs($admin);

        $booking = Booking::where('reference_code', $referenceCode)->firstOrFail();

        $this->postJson("/api/admin/bookings/{$booking->id}/confirm")
            ->assertStatus(200)
            ->assertJsonPath('status', 'confirmed');

        Mail::assertSent(BookingConfirmation::class, function (BookingConfirmation $mail) use ($referenceCode) {
            $html = $mail->render();
            return str_contains($html, $referenceCode) && str_contains($html, 'Juan Dela Cruz');
        });
        $this->assertDatabaseHas('email_logs', [
            'sent_to' => 'juan@gmail.com',
            'status' => 'sent',
        ]);

        // Vehicle remains available for non-conflicting future dates even after booking is confirmed
        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'status' => 'available',
        ]);

        // Public availability endpoint exposes reserved slot dates without leaking customer PII
        $this->getJson("/api/vehicles/{$vehicle->id}/availability")
            ->assertStatus(200)
            ->assertJsonPath('maintenance_blocked', false)
            ->assertJsonCount(1, 'reserved_slots');

        // Booking 1 ends on Day +3; Day +4 (next day) must be blocked by the 1-day post-return buffer
        $bufferBlockedPickup = $return->copy()->addDay()->setTime(9, 0);
        $bufferBlockedReturn = $bufferBlockedPickup->copy()->addDay();
        $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Buffer Blocked',
            'address' => 'Cebu',
            'contact_number' => '09175550000',
            'email' => 'buffer@gmail.com',
            'pickup_date' => $bufferBlockedPickup->toDateTimeString(),
            'return_date' => $bufferBlockedReturn->toDateTimeString(),
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'gcash',
        ])->assertStatus(422);

        // Day +5 onwards (2 days after return, i.e., 9th return -> 11th onwards) is allowed
        $futurePickup = $return->copy()->addDays(2)->setTime(9, 0);
        $futureReturn = $futurePickup->copy()->addDay();
        $futureBookingRes = $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Future Customer',
            'address' => 'Manila',
            'contact_number' => '09175551234',
            'email' => 'future@gmail.com',
            'pickup_date' => $futurePickup->toDateTimeString(),
            'return_date' => $futureReturn->toDateTimeString(),
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'gcash',
        ])->assertStatus(201);

        // Clean up future booking with refund so later income/summary assertions remain isolated
        $this->postJson('/api/admin/bookings/' . $futureBookingRes->json('id') . '/cancel', [
            'cancellation_reason' => 'Test cleanup',
            'issue_refund' => true,
            'refund_method' => 'gcash',
        ])->assertStatus(200);

        // Full rental balance must be settled before vehicle release (4000 total - 500 deposit = 3500 remaining)
        $this->postJson('/api/admin/rentals/release', [
            'booking_id' => $booking->id,
            'date_out' => $pickup->toDateTimeString(),
            'odometer_out' => 15000,
            'remarks' => 'Should fail before full payment',
        ])->assertStatus(422);

        $this->postJson('/api/admin/payments', [
            'booking_id' => $booking->id,
            'amount' => 3500,
            'type' => 'rental',
            'method' => 'gcash',
        ])->assertStatus(201);

        $releaseRes = $this->postJson('/api/admin/rentals/release', [
            'booking_id' => $booking->id,
            'date_out' => $pickup->toDateTimeString(),
            'odometer_out' => 15000,
            'remarks' => 'Full tank',
        ]);
        $releaseRes->assertStatus(201)->assertJsonPath('status', 'active');

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'status' => 'rented',
        ]);

        $rentalId = $releaseRes->json('id');

        // Return 1 day late -> penalty = 2000.00 and vehicle moves to maintenance for inspection
        $this->postJson("/api/admin/rentals/{$rentalId}/return", [
            'date_in' => $return->copy()->addDay()->toDateTimeString(),
            'odometer_in' => 15350,
            'remarks' => 'Returned 1 day late',
        ])->assertStatus(200)
            ->assertJsonPath('status', 'returned')
            ->assertJsonPath('penalty_amount', '2000.00');

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'status' => 'maintenance',
        ]);
        $this->assertDatabaseHas('maintenance', [
            'vehicle_id' => $vehicle->id,
            'status' => 'ongoing',
        ]);

        // Record late penalty payment (500 deposit + 3500 rental + 2500 = 6500 total income for summary checks)
        $this->postJson('/api/admin/payments', [
            'booking_id' => $booking->id,
            'amount' => 2500,
            'type' => 'penalty',
            'method' => 'gcash',
        ])->assertStatus(201)
            ->assertJsonPath('method', 'gcash');

        // Completing the post-rental maintenance restores vehicle to available
        $postRentalMaint = \App\Models\Maintenance::where('vehicle_id', $vehicle->id)
            ->where('status', 'ongoing')
            ->firstOrFail();

        $this->putJson("/api/admin/maintenance/{$postRentalMaint->id}", [
            'description' => $postRentalMaint->description,
            'cost' => 500,
            'date_started' => $postRentalMaint->date_started->toDateString(),
            'date_finished' => $postRentalMaint->date_started->toDateString(),
            'status' => 'done',
        ])->assertStatus(200)
            ->assertJsonPath('status', 'done');

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'status' => 'available',
        ]);

        // New ongoing maintenance sets vehicle back to maintenance and blocks booking
        $maintRes = $this->postJson('/api/admin/maintenance', [
            'vehicle_id' => $vehicle->id,
            'description' => 'Change oil',
            'cost' => 1500,
            'date_started' => now()->toDateString(),
            'status' => 'ongoing',
        ]);
        $maintRes->assertStatus(201);
        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'status' => 'maintenance',
        ]);

        // Dashboard & reports
        $this->getJson('/api/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('total_vehicles', 1);

        $this->getJson('/api/admin/reports/income')
            ->assertStatus(200)
            ->assertJsonPath('total_income', 6500);

        $this->getJson('/api/admin/reports/most-rented')->assertStatus(200);
        $this->getJson('/api/admin/reports/overdue')->assertStatus(200);

        // Dynamic summary report respects basis without needing any extra DB table
        $this->getJson('/api/admin/reports/summary?period=this_month&basis=completed')
            ->assertStatus(200)
            ->assertJsonPath('meta.basis', 'completed')
            ->assertJsonPath('bookings_summary.completed', 1)
            ->assertJsonPath('financial_summary.net_cash_collected', 6500)
            ->assertJsonPath('financial_summary.maintenance_cost', 2000)
            ->assertJsonPath('financial_summary.net_operating_income', 4500);

        // Cancelling a pending booking with a comment saves cancellation_reason and includes it in the email
        $vehicle2 = Vehicle::factory()->create([
            'category_id' => $category->id,
            'daily_rate' => 1500,
            'status' => 'available',
        ]);

        $cancelBookingRes = $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle2->id,
            'name' => 'Pedro Penduko',
            'address' => 'Incomplete',
            'contact_number' => '09170000000',
            'email' => 'pedro@gmail.com',
            'pickup_date' => now()->addDays(2)->toDateTimeString(),
            'return_date' => now()->addDays(3)->toDateTimeString(),
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'cash',
        ])->assertStatus(201);

        $cancelId = $cancelBookingRes->json('id');

        $this->postJson("/api/admin/bookings/{$cancelId}/cancel", [
            'cancellation_reason' => 'The submitted address information is invalid.',
            'issue_refund' => true,
            'refund_method' => 'cash',
        ])->assertStatus(200)
            ->assertJsonPath('status', 'cancelled')
            ->assertJsonPath('cancellation_reason', 'The submitted address information is invalid.');

        $this->assertDatabaseHas('payments', [
            'booking_id' => $cancelId,
            'type' => 'refund',
            'amount' => '-500.00',
            'method' => 'cash',
        ]);

        Mail::assertSent(BookingConfirmation::class, function (BookingConfirmation $mail) use ($cancelId) {
            $html = $mail->render();
            return $mail->booking->id === $cancelId
                && str_contains($html, 'The submitted address information is invalid.')
                && str_contains($html, 'Refund Issued');
        });
    }

    public function test_security_middleware_honeypot_rate_limiting_password_change_and_audit_logs(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'secadmin@carrental.com',
            'password' => 'password123',
        ]);

        $staff = User::factory()->create([
            'email' => 'secstaff@carrental.com',
            'password' => 'password123',
            'role' => 'staff',
        ]);

        // Security headers on responses
        $this->getJson('/api/vehicles')
            ->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // EnsureAdmin middleware rejects authenticated non-admin users on /api/admin/*
        $staffToken = $staff->createToken('staff-token')->plainTextToken;
        $this->withToken($staffToken)->getJson('/api/admin/dashboard')->assertStatus(403);
        $staff->tokens()->delete();
        $this->app['auth']->forgetGuards();

        // Booking honeypot blocks spam bots and records warning log
        $category = VehicleCategory::factory()->create(['name' => 'Van']);
        $vehicle = Vehicle::factory()->create(['category_id' => $category->id, 'status' => 'available']);

        $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Bot User',
            'address' => 'Spam Ave',
            'contact_number' => '09170000001',
            'email' => 'bot@example.com',
            'pickup_date' => now()->addDay()->toDateTimeString(),
            'return_date' => now()->addDays(2)->toDateTimeString(),
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'gcash',
            'website' => 'https://spam-link.example',
        ])->assertStatus(422);

        $this->assertDatabaseHas('security_logs', [
            'event' => 'booking_spam_blocked',
            'severity' => 'warning',
        ]);

        // Login rate limiting triggers 429 after 5 failed attempts
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => 'throttle@carrental.com',
                'password' => 'wrong-pass',
            ])->assertStatus(401);
        }

        $this->postJson('/api/login', [
            'email' => 'throttle@carrental.com',
            'password' => 'wrong-pass',
        ])->assertStatus(429);

        // Admin login -> change password -> verify audit log endpoint
        $loginRes = $this->postJson('/api/login', [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertStatus(200);

        $oldToken = $loginRes->json('token');

        $changeRes = $this->withToken($oldToken)->postJson('/api/admin/change-password', [
            'current_password' => 'password123',
            'password' => 'StrongPass2026',
            'password_confirmation' => 'StrongPass2026',
        ])->assertStatus(200);

        $newToken = $changeRes->json('token');
        $this->assertNotEmpty($newToken);
        $this->assertNotSame($oldToken, $newToken);

        // Previous personal access token must be deleted from DB and rejected
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken)->getJson('/api/admin/dashboard')->assertStatus(401);

        $this->app['auth']->forgetGuards();
        $this->withToken($newToken)->getJson('/api/admin/security-logs')
            ->assertStatus(200)
            ->assertJsonStructure([
                'summary' => ['total_events', 'failed_logins_24h', 'warnings_count', 'token_ttl_minutes'],
                'logs',
            ]);

        $this->assertDatabaseHas('security_logs', [
            'event' => 'password_changed',
            'user_id' => $admin->id,
        ]);
    }

    public function test_employee_role_permissions_and_restrictions(): void
    {
        Mail::fake();
        Storage::fake('public');

        $admin = User::factory()->admin()->create([
            'email' => 'admin-rbac@carrental.com',
            'password' => 'password',
        ]);

        $employee = User::factory()->employee()->create([
            'email' => 'emp-rbac@carrental.com',
            'password' => 'password',
        ]);

        $category = VehicleCategory::factory()->create(['name' => 'SUV']);
        $vehicle = Vehicle::factory()->create([
            'category_id' => $category->id,
            'daily_rate' => 2500,
            'status' => 'available',
        ]);

        // Employee can sign in to Staff Portal
        $loginRes = $this->postJson('/api/login', [
            'email' => $employee->email,
            'password' => 'password',
        ])->assertStatus(200)
            ->assertJsonPath('user.role', 'employee');

        $empToken = $loginRes->json('token');

        // Dashboard omits sensitive financial data for employees
        $dashRes = $this->withToken($empToken)->getJson('/api/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonMissingPath('total_revenue')
            ->assertJsonMissingPath('income_this_month')
            ->assertJsonMissingPath('monthly_revenue');
        $this->assertNotNull($dashRes->json('available_vehicles'));

        // Employee can view vehicles
        $this->withToken($empToken)->getJson('/api/admin/vehicles')->assertStatus(200);

        // Customer creates a booking
        $bookingRes = $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Maria Santos',
            'address' => 'Davao City',
            'contact_number' => '09181234567',
            'email' => 'maria@example.com',
            'pickup_date' => now()->addDay()->setTime(10, 0)->toDateTimeString(),
            'return_date' => now()->addDays(3)->setTime(10, 0)->toDateTimeString(),
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'cash',
        ])->assertStatus(201);

        $bookingId = $bookingRes->json('id');

        // Employee confirms and settles full remaining balance before releasing vehicle
        $this->withToken($empToken)->postJson("/api/admin/bookings/{$bookingId}/confirm")->assertStatus(200);
        $this->withToken($empToken)->postJson('/api/admin/payments', [
            'booking_id' => $bookingId,
            'amount' => 4500,
            'type' => 'rental',
            'method' => 'cash',
        ])->assertStatus(201);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $releaseRes = $this->withToken($empToken)->post("/api/admin/rentals/release", [
            'booking_id' => $bookingId,
            'date_out' => now()->addDay()->setTime(10, 0)->toDateTimeString(),
            'odometer_out' => 12000,
            'remarks' => 'Full tank, no scratches',
            'pickup_inspection_photo' => UploadedFile::fake()->createWithContent('pickup.png', $pngBytes),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $rentalId = $releaseRes->json('id');
        $this->assertNotNull($releaseRes->json('pickup_inspection_photo_url'));

        // Update rental status
        $this->withToken($empToken)->patchJson("/api/admin/rentals/{$rentalId}/status", [
            'status' => 'overdue',
        ])->assertStatus(200)->assertJsonPath('status', 'overdue');

        // Upload additional inspection photo
        $this->withToken($empToken)->post("/api/admin/rentals/{$rentalId}/inspection-photos", [
            'return_inspection_photo' => UploadedFile::fake()->createWithContent('return.png', $pngBytes),
        ], ['Accept' => 'application/json'])->assertStatus(200);

        // Employee submits vehicle return -> enters pending_return awaiting Admin approval (no thank-you email yet)
        $this->withToken($empToken)->post("/api/admin/rentals/{$rentalId}/return", [
            'date_in' => now()->addDays(3)->setTime(10, 0)->toDateTimeString(),
            'odometer_in' => 12300,
            'remarks' => 'Minor scratch on bumper',
        ], ['Accept' => 'application/json'])->assertStatus(200)->assertJsonPath('status', 'pending_return');

        Mail::assertNotSent(RentalReturned::class);

        // Employee CANNOT approve return (Admin only)
        $this->withToken($empToken)->postJson("/api/admin/rentals/{$rentalId}/approve-return")->assertStatus(403);

        // Admin approves return -> becomes returned, booking completed, vehicle enters maintenance, and thank-you email is sent
        $this->app['auth']->forgetGuards();
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/rentals/{$rentalId}/approve-return")
            ->assertStatus(200)
            ->assertJsonPath('status', 'returned');

        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'status' => 'maintenance',
        ]);
        Mail::assertSent(RentalReturned::class, function (RentalReturned $mail) use ($rentalId) {
            return $mail->rental->id === $rentalId
                && str_contains($mail->render(), 'Thank You for Renting');
        });

        $this->app['auth']->forgetGuards();

        // Record payment transaction
        $this->withToken($empToken)->postJson('/api/admin/payments', [
            'booking_id' => $bookingId,
            'amount' => 4500,
            'type' => 'rental',
            'method' => 'cash',
        ])->assertStatus(201);

        // Report vehicle damage / maintenance issue
        $maintRes = $this->withToken($empToken)->postJson('/api/admin/maintenance', [
            'vehicle_id' => $vehicle->id,
            'description' => 'Bumper scratch repair reported by employee',
            'cost' => 1500,
            'date_started' => now()->toDateString(),
            'status' => 'ongoing',
        ])->assertStatus(201);

        $maintId = $maintRes->json('id');

        // RESTRICTIONS: Employee must receive 403 on all restricted endpoints
        $this->withToken($empToken)->deleteJson("/api/admin/vehicles/{$vehicle->id}")->assertStatus(403);
        $this->withToken($empToken)->postJson('/api/admin/categories', ['name' => 'Luxury'])->assertStatus(403);
        $this->withToken($empToken)->getJson('/api/admin/employees')->assertStatus(403);
        $this->withToken($empToken)->postJson('/api/admin/employees', [
            'name' => 'Unauthorized',
            'email' => 'unauth@carrental.com',
            'password' => 'StrongPass1',
        ])->assertStatus(403);
        $this->withToken($empToken)->getJson('/api/admin/reports/income')->assertStatus(403);
        $this->withToken($empToken)->getJson('/api/admin/reports/most-rented')->assertStatus(403);
        $this->withToken($empToken)->getJson('/api/admin/reports/overdue')->assertStatus(403);
        $this->withToken($empToken)->getJson('/api/admin/security-logs')->assertStatus(403);
        $this->withToken($empToken)->deleteJson("/api/admin/maintenance/{$maintId}")->assertStatus(403);

        // Admin CAN manage employee accounts
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($admin);

        $createdEmp = $this->postJson('/api/admin/employees', [
            'name' => 'New Desk Staff',
            'email' => 'desk@carrental.com',
            'password' => 'StrongPass1',
        ])->assertStatus(201);

        $this->getJson('/api/admin/employees')->assertStatus(200);
        $this->deleteJson('/api/admin/employees/' . $createdEmp->json('id'))->assertStatus(200);
    }

    public function test_customer_can_extend_and_cancel_booking_from_track_booking(): void
    {
        Mail::fake();

        $category = VehicleCategory::factory()->create(['name' => 'SUV']);
        $vehicle = Vehicle::factory()->create([
            'category_id' => $category->id,
            'daily_rate' => 3800,
            'status' => 'available',
        ]);

        $pickup = now()->addDay()->setTime(17, 0);
        $return = now()->addDays(2)->setTime(17, 0);

        $createRes = $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Mad',
            'address' => 'Cebu City',
            'contact_number' => '09100316685',
            'email' => 'kenny.toy17@gmail.com',
            'pickup_date' => $pickup->toDateTimeString(),
            'return_date' => $return->toDateTimeString(),
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'gcash',
        ])->assertStatus(201);

        $referenceCode = $createRes->json('reference_code');
        $bookingId = $createRes->json('id');

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);
        $this->postJson("/api/admin/bookings/{$bookingId}/confirm")->assertStatus(200);

        // Wrong email cannot extend or cancel
        $this->postJson('/api/bookings/extend', [
            'reference_code' => $referenceCode,
            'email' => 'intruder@gmail.com',
            'new_return_date' => $return->copy()->addDay()->toDateTimeString(),
        ])->assertStatus(404);

        // Extend by 2 extra days -> total_days becomes 3 and total_amount becomes 11400.00
        $this->postJson('/api/bookings/extend', [
            'reference_code' => $referenceCode,
            'email' => 'kenny.toy17@gmail.com',
            'new_return_date' => $return->copy()->addDays(2)->toDateTimeString(),
        ])->assertStatus(200)
            ->assertJsonPath('total_days', 3)
            ->assertJsonPath('total_amount', '11400.00');

        // Customer cancels confirmed booking -> status cancelled, vehicle restored to available, policy refund request created
        $this->postJson('/api/bookings/cancel', [
            'reference_code' => $referenceCode,
            'email' => 'kenny.toy17@gmail.com',
            'cancellation_reason' => 'Flight rescheduled',
        ])->assertStatus(200)
            ->assertJsonPath('status', 'cancelled')
            ->assertJsonPath('cancellation_reason', 'Cancelled by customer: Flight rescheduled');

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'status' => 'available',
        ]);

        $this->assertDatabaseHas('refund_requests', [
            'booking_id' => $bookingId,
            'amount_paid' => '500.00',
        ]);
    }

    public function test_google_apps_script_webhook_dispatches_and_logs_emails(): void
    {
        Mail::fake();

        config([
            'services.google_apps_script_mail.webhook_url' => 'https://script.google.com/macros/s/test-deploy/exec',
            'services.google_apps_script_mail.token' => 'relay-secret',
        ]);

        Http::fake([
            'https://script.google.com/*' => Http::sequence()
                ->push(['ok' => true], 200)
                ->push(['ok' => false, 'error' => 'Unauthorized token'], 200),
        ]);

        $admin = User::factory()->admin()->create([
            'email' => 'admin-gas@carrental.com',
        ]);
        $category = VehicleCategory::factory()->create(['name' => 'Hatchback']);
        $vehicle = Vehicle::factory()->create([
            'category_id' => $category->id,
            'plate_number' => 'GAS-101',
            'daily_rate' => 1400,
            'status' => 'available',
        ]);

        $pickup = now()->addDays(2)->setTime(9, 0);
        $return = now()->addDays(3)->setTime(9, 0);

        $createRes = $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Maria Santos',
            'address' => 'Digos City',
            'contact_number' => '09171234567',
            'email' => 'maria@gmail.com',
            'pickup_date' => $pickup->toDateTimeString(),
            'return_date' => $return->toDateTimeString(),
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'gcash',
        ])->assertStatus(201);

        $bookingId = $createRes->json('id');
        $referenceCode = $createRes->json('reference_code');

        Sanctum::actingAs($admin);

        // 1st relay call succeeds -> logs sent and skips SMTP Mail::send
        $this->postJson("/api/admin/bookings/{$bookingId}/confirm")
            ->assertStatus(200)
            ->assertJsonPath('status', 'confirmed');

        Mail::assertNothingSent();

        Http::assertSent(function ($request) use ($referenceCode) {
            return $request->url() === 'https://script.google.com/macros/s/test-deploy/exec'
                && $request['token'] === 'relay-secret'
                && $request['to'] === 'maria@gmail.com'
                && str_contains($request['subject'], $referenceCode)
                && str_contains($request['htmlBody'], 'Maria Santos');
        });

        $this->assertDatabaseHas('email_logs', [
            'booking_id' => $bookingId,
            'sent_to' => 'maria@gmail.com',
            'subject' => "Car Rental Booking Confirmed - {$referenceCode}",
            'status' => 'sent',
        ]);

        // 2nd relay call returns ok=false -> still updates status and logs failed
        $this->postJson("/api/admin/bookings/{$bookingId}/cancel", [
            'cancellation_reason' => 'Relay failure test',
        ])->assertStatus(200)
            ->assertJsonPath('status', 'cancelled');

        $this->assertDatabaseHas('email_logs', [
            'booking_id' => $bookingId,
            'sent_to' => 'maria@gmail.com',
            'subject' => "Car Rental Booking Cancelled - {$referenceCode}",
            'status' => 'failed',
        ]);
    }

    public function test_post_rental_maintenance_and_admin_scheduled_availability_lifecycle(): void
    {
        Mail::fake();

        $this->travelTo(\Carbon\Carbon::create(2026, 12, 25, 11, 0, 0));

        $admin = User::factory()->admin()->create(['email' => 'sched-admin@carrental.com']);
        $employee = User::factory()->employee()->create(['email' => 'sched-emp@carrental.com']);
        $category = VehicleCategory::factory()->create(['name' => 'Van']);
        $vehicle = Vehicle::factory()->create([
            'category_id' => $category->id,
            'plate_number' => 'VAN-2930',
            'daily_rate' => 4500,
            'status' => 'available',
        ]);

        // 1. Customer books Dec 27 3:00 PM -> Dec 29 3:00 PM
        $bookingRes = $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Test Driver',
            'address' => 'Davao City',
            'contact_number' => '09171234567',
            'email' => 'driver@gmail.com',
            'pickup_date' => '2026-12-27 15:00:00',
            'return_date' => '2026-12-29 15:00:00',
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'gcash',
        ])->assertStatus(201);

        $bookingId = $bookingRes->json('id');

        Sanctum::actingAs($admin);
        $this->postJson("/api/admin/bookings/{$bookingId}/confirm")->assertStatus(200);
        $this->postJson('/api/admin/payments', [
            'booking_id' => $bookingId,
            'amount' => 8500,
            'type' => 'rental',
            'method' => 'cash',
        ])->assertStatus(201);

        $releaseRes = $this->postJson('/api/admin/rentals/release', [
            'booking_id' => $bookingId,
            'date_out' => '2026-12-27 15:00:00',
            'odometer_out' => 10000,
        ])->assertStatus(201);

        $rentalId = $releaseRes->json('id');

        // 2. Customer returns vehicle on Dec 29 at 3:00 PM; admin sets next available to Dec 30 at 3:00 PM
        $this->travelTo(\Carbon\Carbon::create(2026, 12, 29, 15, 0, 0));

        $this->postJson("/api/admin/rentals/{$rentalId}/return", [
            'date_in' => '2026-12-29 15:00:00',
            'odometer_in' => 10250,
            'remarks' => 'Post-rental cleaning & brake inspection',
            'scheduled_available_at' => '2026-12-30 15:00:00',
        ])->assertStatus(200)
            ->assertJsonPath('status', 'returned');

        // Vehicle must be in Maintenance (NOT immediately available)
        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'status' => 'maintenance',
        ]);

        $maint = \App\Models\Maintenance::where('vehicle_id', $vehicle->id)
            ->where('status', 'ongoing')
            ->firstOrFail();

        $this->assertSame('2026-12-29 15:00:00', $maint->date_started->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-30 15:00:00', $maint->scheduled_available_at->format('Y-m-d H:i:s'));

        // Employee cannot override availability schedule or mark vehicle available
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($employee);
        $this->putJson("/api/admin/maintenance/{$maint->id}", [
            'description' => $maint->description,
            'cost' => 0,
            'date_started' => '2026-12-29 15:00:00',
            'status' => 'done',
        ])->assertStatus(403);

        // 3. Before Dec 30 3:00 PM, customers CANNOT book the vehicle
        $this->travelTo(\Carbon\Carbon::create(2026, 12, 30, 14, 59, 0));

        $this->getJson("/api/vehicles/{$vehicle->id}/availability")
            ->assertStatus(200)
            ->assertJsonPath('maintenance_blocked', true)
            ->assertJsonPath('vehicle.status', 'maintenance');

        $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Early Customer',
            'address' => 'Cebu City',
            'contact_number' => '09170001111',
            'email' => 'early@gmail.com',
            'pickup_date' => '2026-12-31 09:00:00',
            'return_date' => '2027-01-01 09:00:00',
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'gcash',
        ])->assertStatus(422);

        // 4. Once Dec 30 3:00 PM arrives, status automatically changes to Available and bookings succeed
        $this->travelTo(\Carbon\Carbon::create(2026, 12, 30, 15, 0, 0));

        $this->getJson("/api/vehicles/{$vehicle->id}/availability")
            ->assertStatus(200)
            ->assertJsonPath('maintenance_blocked', false)
            ->assertJsonPath('vehicle.status', 'available');

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'status' => 'available',
        ]);
        $this->assertDatabaseHas('maintenance', [
            'id' => $maint->id,
            'status' => 'done',
        ]);

        $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Next Customer',
            'address' => 'Cebu City',
            'contact_number' => '09170002222',
            'email' => 'next@gmail.com',
            'pickup_date' => '2026-12-31 09:00:00',
            'return_date' => '2027-01-01 09:00:00',
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'gcash',
        ])->assertStatus(201);

        // 5. Manual maintenance (no scheduled_available_at) NEVER auto-releases even days later
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($admin);

        $manualMaintRes = $this->postJson('/api/admin/maintenance', [
            'vehicle_id' => $vehicle->id,
            'description' => 'Indefinite engine overhaul',
            'cost' => 5000,
            'date_started' => '2026-12-30 16:00:00',
            'status' => 'ongoing',
        ])->assertStatus(201);

        $this->travelTo(\Carbon\Carbon::create(2027, 1, 5, 12, 0, 0));

        $this->getJson("/api/vehicles/{$vehicle->id}/availability")
            ->assertStatus(200)
            ->assertJsonPath('maintenance_blocked', true)
            ->assertJsonPath('vehicle.status', 'maintenance');

        // Admin manually sets it Available
        $this->putJson('/api/admin/maintenance/' . $manualMaintRes->json('id'), [
            'description' => 'Indefinite engine overhaul',
            'cost' => 5000,
            'date_started' => '2026-12-30 16:00:00',
            'status' => 'done',
        ])->assertStatus(200)
            ->assertJsonPath('status', 'done');

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'status' => 'available',
        ]);
    }

    public function test_admin_can_create_admin_and_employee_accounts_with_mandatory_first_login_password_change(): void
    {
        $rootAdmin = User::factory()->admin()->create([
            'email' => 'root-admin@carrental.com',
            'password' => 'RootPass123',
            'must_change_password' => false,
        ]);

        $rootLogin = $this->postJson('/api/login', [
            'email' => 'root-admin@carrental.com',
            'password' => 'RootPass123',
        ])->assertStatus(200)
            ->assertJsonPath('user.must_change_password', false);

        $rootToken = $rootLogin->json('token');

        // Root admin cannot delete own account
        $this->withToken($rootToken)
            ->deleteJson("/api/admin/employees/{$rootAdmin->id}")
            ->assertStatus(422);

        // 1. Create a new Admin account -> must_change_password = true
        $newAdminRes = $this->withToken($rootToken)->postJson('/api/admin/employees', [
            'name' => 'Second Admin',
            'email' => 'second-admin@carrental.com',
            'role' => 'admin',
            'password' => 'DefaultAdm1',
        ])->assertStatus(201)
            ->assertJsonPath('role', 'admin')
            ->assertJsonPath('must_change_password', true);

        // 2. Create a new Employee account -> must_change_password = true
        $this->withToken($rootToken)->postJson('/api/admin/employees', [
            'name' => 'Desk Employee',
            'email' => 'desk-emp@carrental.com',
            'role' => 'employee',
            'password' => 'DefaultEmp1',
        ])->assertStatus(201)
            ->assertJsonPath('role', 'employee')
            ->assertJsonPath('must_change_password', true);

        // Index returns both Admin and Employee accounts
        $this->withToken($rootToken)
            ->getJson('/api/admin/employees')
            ->assertStatus(200)
            ->assertJsonCount(3);

        // 3. New Admin logs in for the first time -> blocked from ALL dashboard/system endpoints until password changed
        $this->app['auth']->forgetGuards();
        $adminFirstLogin = $this->postJson('/api/login', [
            'email' => 'second-admin@carrental.com',
            'password' => 'DefaultAdm1',
        ])->assertStatus(200)
            ->assertJsonPath('user.must_change_password', true);

        $newAdminToken = $adminFirstLogin->json('token');

        $this->withToken($newAdminToken)
            ->getJson('/api/admin/dashboard')
            ->assertStatus(403)
            ->assertJsonPath('must_change_password', true);

        $this->withToken($newAdminToken)
            ->getJson('/api/admin/employees')
            ->assertStatus(403)
            ->assertJsonPath('must_change_password', true);

        // /me is allowed so frontend can inspect must_change_password
        $this->withToken($newAdminToken)
            ->getJson('/api/admin/me')
            ->assertStatus(200)
            ->assertJsonPath('user.must_change_password', true);

        // Reusing default password is rejected
        $this->withToken($newAdminToken)->postJson('/api/admin/change-password', [
            'current_password' => 'DefaultAdm1',
            'password' => 'DefaultAdm1',
            'password_confirmation' => 'DefaultAdm1',
        ])->assertStatus(422);

        // Changing to a unique password unlocks full Admin access
        $adminPwRes = $this->withToken($newAdminToken)->postJson('/api/admin/change-password', [
            'current_password' => 'DefaultAdm1',
            'password' => 'UniqueAdmin2026',
            'password_confirmation' => 'UniqueAdmin2026',
        ])->assertStatus(200)
            ->assertJsonPath('user.must_change_password', false);

        $unlockedAdminToken = $adminPwRes->json('token');

        $this->app['auth']->forgetGuards();
        $this->withToken($unlockedAdminToken)->getJson('/api/admin/dashboard')->assertStatus(200);
        $this->withToken($unlockedAdminToken)->getJson('/api/admin/employees')->assertStatus(200);
        $this->withToken($unlockedAdminToken)->getJson('/api/admin/reports/income')->assertStatus(200);

        // 4. New Employee logs in for the first time -> blocked until password changed, then gets Employee-only permissions
        $this->app['auth']->forgetGuards();
        $empFirstLogin = $this->postJson('/api/login', [
            'email' => 'desk-emp@carrental.com',
            'password' => 'DefaultEmp1',
        ])->assertStatus(200)
            ->assertJsonPath('user.must_change_password', true);

        $empToken = $empFirstLogin->json('token');

        $this->withToken($empToken)
            ->getJson('/api/admin/dashboard')
            ->assertStatus(403)
            ->assertJsonPath('must_change_password', true);

        $this->withToken($empToken)
            ->getJson('/api/admin/bookings')
            ->assertStatus(403)
            ->assertJsonPath('must_change_password', true);

        $empPwRes = $this->withToken($empToken)->postJson('/api/admin/change-password', [
            'current_password' => 'DefaultEmp1',
            'password' => 'UniqueEmp2026',
            'password_confirmation' => 'UniqueEmp2026',
        ])->assertStatus(200)
            ->assertJsonPath('user.must_change_password', false);

        $unlockedEmpToken = $empPwRes->json('token');

        $this->app['auth']->forgetGuards();
        $this->withToken($unlockedEmpToken)->getJson('/api/admin/dashboard')->assertStatus(200);
        $this->withToken($unlockedEmpToken)->getJson('/api/admin/bookings')->assertStatus(200);
        // Admin-only routes remain 403 for employees
        $this->withToken($unlockedEmpToken)->getJson('/api/admin/employees')->assertStatus(403);
        $this->withToken($unlockedEmpToken)->getJson('/api/admin/reports/income')->assertStatus(403);
    }

    public function test_completed_booking_returned_early_does_not_block_future_bookings_once_vehicle_is_available(): void
    {
        Mail::fake();

        $this->travelTo(\Carbon\Carbon::create(2026, 12, 25, 12, 0, 0));

        $admin = User::factory()->admin()->create(['email' => 'early-return-admin@carrental.com']);
        $category = VehicleCategory::factory()->create(['name' => 'Hatchback']);
        $vehicle = Vehicle::factory()->create([
            'category_id' => $category->id,
            'plate_number' => 'HAT-4001',
            'daily_rate' => 1400,
            'status' => 'available',
        ]);

        // Booking 1: Dec 25 2:00 PM -> Dec 27 7:00 AM
        $firstBooking = $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle->id,
            'name' => 'First Customer',
            'address' => 'Malalag',
            'contact_number' => '09999999999',
            'email' => 'first@gmail.com',
            'pickup_date' => '2026-12-25 14:00:00',
            'return_date' => '2026-12-27 07:00:00',
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'gcash',
        ])->assertStatus(201);

        Sanctum::actingAs($admin);
        $this->postJson('/api/admin/bookings/' . $firstBooking->json('id') . '/confirm')->assertStatus(200);
        $this->postJson('/api/admin/payments', [
            'booking_id' => $firstBooking->json('id'),
            'amount' => 2300,
            'type' => 'rental',
            'method' => 'cash',
        ])->assertStatus(201);

        $release = $this->postJson('/api/admin/rentals/release', [
            'booking_id' => $firstBooking->json('id'),
            'date_out' => '2026-12-25 12:06:00',
            'odometer_out' => 0,
        ])->assertStatus(201);

        // Returned early on Dec 25 12:07 PM -> booking becomes completed & vehicle enters maintenance
        $this->postJson('/api/admin/rentals/' . $release->json('id') . '/return', [
            'date_in' => '2026-12-25 12:07:00',
            'odometer_in' => 0,
        ])->assertStatus(200);

        // Admin clears maintenance -> vehicle is Available again
        $maint = \App\Models\Maintenance::where('vehicle_id', $vehicle->id)->where('status', 'ongoing')->firstOrFail();
        $this->putJson("/api/admin/maintenance/{$maint->id}", [
            'description' => $maint->description,
            'cost' => 0,
            'date_started' => '2026-12-25 12:07:00',
            'status' => 'done',
        ])->assertStatus(200);

        // Next customer books Dec 26 9:00 AM -> Dec 27 9:00 AM: must succeed!
        $this->postJson('/api/bookings', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Second Customer',
            'address' => 'Malalag',
            'contact_number' => '09999999999',
            'email' => 'second@gmail.com',
            'pickup_date' => '2026-12-26 09:00:00',
            'return_date' => '2026-12-27 09:00:00',
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'gcash',
        ])->assertStatus(201);
    }

    public function test_cancellation_refund_policy_tiers_and_admin_refund_management(): void
    {
        Mail::fake();

        $this->travelTo(\Carbon\Carbon::create(2026, 12, 25, 10, 0, 0));

        $admin = User::factory()->admin()->create(['email' => 'refund-admin@carrental.com']);
        $employee = User::factory()->employee()->create(['email' => 'refund-emp@carrental.com']);
        $category = VehicleCategory::factory()->create(['name' => 'Sedan']);

        // Tier 1: Confirmed booking cancelled >= 48 hours before pickup -> 100% refundable (pending admin approval)
        $car1 = Vehicle::factory()->create(['category_id' => $category->id, 'daily_rate' => 2000, 'status' => 'available']);
        $b1 = $this->postJson('/api/bookings', [
            'vehicle_id' => $car1->id,
            'name' => 'Early Canceller',
            'address' => 'Davao',
            'contact_number' => '09171111111',
            'email' => 'early@gmail.com',
            'pickup_date' => '2026-12-28 10:00:00', // 72 hrs ahead
            'return_date' => '2026-12-29 10:00:00',
            'terms_accepted' => true,
            'downpayment_amount' => 1000,
            'downpayment_method' => 'gcash',
        ])->assertStatus(201);

        Sanctum::actingAs($admin);
        $this->postJson('/api/admin/bookings/' . $b1->json('id') . '/confirm')->assertStatus(200);

        $cancel1 = $this->postJson('/api/bookings/cancel', [
            'reference_code' => $b1->json('reference_code'),
            'email' => 'early@gmail.com',
            'cancellation_reason' => 'Trip moved',
        ])->assertStatus(200)
            ->assertJsonPath('latest_refund_request.status', 'pending')
            ->assertJsonPath('latest_refund_request.refund_percentage', 100)
            ->assertJsonPath('latest_refund_request.refundable_amount', '1000.00');

        $refund1Id = $cancel1->json('latest_refund_request.id');

        // Employee cannot access Refund Management (403)
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($employee);
        $this->getJson('/api/admin/refunds')->assertStatus(403);
        $this->postJson("/api/admin/refunds/{$refund1Id}/approve")->assertStatus(403);

        // Admin approves refund #1 -> creates negative refund payment and notifies customer via email
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/refunds/{$refund1Id}/approve", [
            'payment_method' => 'gcash',
            'admin_notes' => 'Refund sent to customer GCash.',
        ])->assertStatus(200)
            ->assertJsonPath('status', 'approved')
            ->assertJsonPath('refundable_amount', '1000.00');

        $this->assertDatabaseHas('payments', [
            'booking_id' => $b1->json('id'),
            'type' => 'refund',
            'amount' => '-1000.00',
            'method' => 'gcash',
        ]);

        Mail::assertSent(RefundStatusUpdated::class, fn (RefundStatusUpdated $m) => $m->refundRequest->id === $refund1Id);

        // Tier 2: Confirmed booking cancelled 24–48 hrs before pickup -> 50% partial refund; admin rejects it
        $car2 = Vehicle::factory()->create(['category_id' => $category->id, 'daily_rate' => 2000, 'status' => 'available']);
        $b2 = $this->postJson('/api/bookings', [
            'vehicle_id' => $car2->id,
            'name' => 'Mid Canceller',
            'address' => 'Davao',
            'contact_number' => '09172222222',
            'email' => 'mid@gmail.com',
            'pickup_date' => '2026-12-26 22:00:00', // 36 hrs ahead
            'return_date' => '2026-12-27 22:00:00',
            'terms_accepted' => true,
            'downpayment_amount' => 1000,
            'downpayment_method' => 'cash',
        ])->assertStatus(201);

        $this->postJson('/api/admin/bookings/' . $b2->json('id') . '/confirm')->assertStatus(200);

        $cancel2 = $this->postJson('/api/bookings/cancel', [
            'reference_code' => $b2->json('reference_code'),
            'email' => 'mid@gmail.com',
            'cancellation_reason' => 'Changed mind',
        ])->assertStatus(200)
            ->assertJsonPath('latest_refund_request.status', 'pending')
            ->assertJsonPath('latest_refund_request.refund_percentage', 50)
            ->assertJsonPath('latest_refund_request.refundable_amount', '500.00');

        $refund2Id = $cancel2->json('latest_refund_request.id');

        $this->postJson("/api/admin/refunds/{$refund2Id}/reject", [
            'admin_notes' => 'Disputed special promo booking.',
        ])->assertStatus(200)
            ->assertJsonPath('status', 'rejected');

        $this->assertDatabaseMissing('payments', [
            'booking_id' => $b2->json('id'),
            'type' => 'refund',
        ]);

        // Tier 3: Confirmed booking cancelled < 24 hrs before pickup -> 0% non-refundable
        $car3 = Vehicle::factory()->create(['category_id' => $category->id, 'daily_rate' => 2000, 'status' => 'available']);
        $b3 = $this->postJson('/api/bookings', [
            'vehicle_id' => $car3->id,
            'name' => 'Late Canceller',
            'address' => 'Davao',
            'contact_number' => '09173333333',
            'email' => 'late@gmail.com',
            'pickup_date' => '2026-12-25 20:00:00', // 10 hrs ahead
            'return_date' => '2026-12-26 20:00:00',
            'terms_accepted' => true,
            'downpayment_amount' => 500,
            'downpayment_method' => 'gcash',
        ])->assertStatus(201);

        $this->postJson('/api/admin/bookings/' . $b3->json('id') . '/confirm')->assertStatus(200);

        $this->postJson('/api/bookings/cancel', [
            'reference_code' => $b3->json('reference_code'),
            'email' => 'late@gmail.com',
        ])->assertStatus(200)
            ->assertJsonPath('latest_refund_request.status', 'non_refundable')
            ->assertJsonPath('latest_refund_request.refund_percentage', 0)
            ->assertJsonPath('latest_refund_request.refundable_amount', '0.00');

        // Summary endpoint lists all 3 refund requests cleanly
        $this->getJson('/api/admin/refunds')
            ->assertStatus(200)
            ->assertJsonPath('summary.approved', 1)
            ->assertJsonPath('summary.rejected', 1)
            ->assertJsonPath('summary.non_refundable', 1)
            ->assertJsonPath('summary.total_refunded', 1000);
    }
}
