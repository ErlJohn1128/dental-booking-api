<?php

use App\Models\Appointment;
use App\Models\BlockedDate;
use App\Models\User;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

class AppointmentApiTest extends TestCase
{
    use RefreshDatabase;

    /*     'name' => fake()->name(),
       'phone' => fake()->phoneNumber(),
            'email' => fake()->safeEmail(),
            'purpose' => fake()->word(),
            'concern' => fake()->sentence(),
            'start_time' => fake()->dateTimeBetween('now', '+1 month'),
            'end_time' => fake()->dateTimeBetween('+1 month', '+2 months'),
            'contact_consent' => fake()->boolean(),
            'reference_code' => fake()->unique()->bothify('APT-########'),
     */

    private function createUser(): User
    {
        return User::factory()->create();
    }

    private function createAdmin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function validPayload(): array
    {
        return [
            'name' => 'Pedro Jose',
            'phone' => '09171234567',
            'email' => 'example@gmail.com',
            'purpose' => 'consultation',
            'concern' => 'I wanna know how much it would cost to fix my tooth. Hoping for the doctor to see what inside.',
            'start_time' => now()->addDay()->format('Y-m-d 08:00:00'),
            'contact_consent' => true,
        ];
    }


    public function test_public_can_store_appointment()
    {
        // Guest
        $first = $this->actingAsGuest()
            ->postJson('/api/appointments', [
                'name' => 'Pedro Jose',
                'phone' => '09XXXXXXXX',
                'email' => 'example1@gmail.com',
                'purpose' => 'consultation',
                'concern' => 'I wanna know how much it would cost to fix my tooth. 
                            Hoping for the doctor to see what inside.',
                'start_time' => now()->addDay()->format('Y-m-d 08:00'),
                'contact_consent' => true
            ]);
        
           

        // User
        $user = $this->createUser();

        $second = $this->actingAs($user)
            ->postJson('/api/appointments', [
                'name' => 'Pedro Jose',
                'phone' => '09XXXXXXXX',
                'email' => 'example2@gmail.com',
                'purpose' => 'consultation',
                'concern' => 'I wanna know how much it would cost to fix my tooth. 
                            Hoping for the doctor to see what inside.',
                'start_time' => now()->addDays(2)->format('Y-m-d 08:00'),
                'contact_consent' => true
            ]);

        // Admin
        $admin = $this->createAdmin();

        $third = $this->actingAs($admin)
            ->postJson('/api/appointments', [
                'name' => 'Pedro Jose',
                'phone' => '09XXXXXXXX',
                'email' => 'example3@gmail.com',
                'purpose' => 'consultation',
                'concern' => 'I wanna know how much it would cost to fix my tooth. 
                            Hoping for the doctor to see what inside.',
                'start_time' => now()->addDays(3)->format('Y-m-d 08:00'),
                'contact_consent' => true
            ]);
        
        $first->assertCreated();
        $second->assertCreated();
        $third->assertCreated();

        $this->assertDatabaseHas('appointments', [
                'name' => 'Pedro Jose',
                'email' => 'example1@gmail.com'
            ]);

        $this->assertDatabaseHas('appointments', [
                'name' => 'Pedro Jose',
                'email' => 'example2@gmail.com'
            ]);

        $this->assertDatabaseHas('appointments', [
                'name' => 'Pedro Jose',
                'email' => 'example3@gmail.com'
            ]);
    }

    public function test_public_cannot_store_invalid_appointment()
    {
        // Beyond Max
        $firstResponse = $this->actingAsGuest()
            ->postJson('/api/appointments', [
            'name' => 'Pedro Jose One',
            'phone' => '09XXXXXXXX',
            'email' => 'example1@gmail.com',
            'purpose' => 'consultation',
            'start_time' => now()->addDay()->format('Y-m-d 08:00'),
            'contact_consent' => true,    
            'concern' => 
            'I wanna know how much it would cost to fix my tooth. Hoping for the doctor to see what inside. 
            I wanna know how much it would cost to fix my tooth. Hoping for the doctor to see what is inside.
            I wanna know how much it would cost to fix my tooth. Hoping for the doctor to see what is inside.
            I wanna know how much it would cost to fix my tooth. Hoping for the doctor to see what is inside.
            I wanna know how much it would cost to fix my tooth. Hoping for the doctor to see what is inside.
            I wanna know how much it would cost to fix my tooth. Hoping for the doctor to see what is inside.
            I wanna know how much it would cost to fix my tooth. Hoping for the doctor to see what is inside.
            I wanna know how much it would cost to fix my tooth. Hoping for the doctor to see what is inside.
            I wanna know how much it would cost to fix my tooth. Hoping for the doctor to see what is inside.
            I wanna know how much it would cost to fix my tooth. Hoping for the doctor to see what is inside.
            I wanna know how much it would cost to fix my tooth. Hoping for the doctor to see what is inside.'
        ]);

        $firstResponse->assertUnprocessable();
        $this->assertDatabaseMissing('appointments', [
            'name' => 'Pedro Jose One',
            'email' => 'example1@gmail.com'
        ]);

        // Missing Details
        $secondResponse = $this->actingAsGuest()
            ->postJson('/api/appointments', [
                'phone' => '09XXXXXXXX',
                'email' => 'example2@gmail.com',
                'purpose' => 'consultation',
                'concern' => 'I wanna know how much it would cost to fix my tooth. 
                            Hoping for the doctor to see what inside.',
                'start_time' => now()->addDays(2)->format('Y-m-d 08:00'),
                'contact_consent' => true,   
            ]);

        $secondResponse->assertUnprocessable();
        $this->assertDatabaseMissing('appointments', [
            'name' => 'Pedro Jose Two',
            'email' => 'example2@gmail.com'
        ]);

        // Unaccounted Purpose
        $thirdResponse = $this->actingAsGuest()
            ->postJson('/api/appointments', [
                'name' => 'Pedro Jose Three',
                'phone' => '09XXXXXXXX',
                'email' => 'example3@gmail.com',
                'purpose' => 'use bathroom',
                'concern' => 'I wanna know how much it would cost to fix my tooth. 
                            Hoping for the doctor to see what inside.',
                'start_time' => now()->addDays(2)->format('Y-m-d 08:00'),
                'contact_consent' => true,   
            ]);

        $secondResponse->assertUnprocessable();
        $this->assertDatabaseMissing('appointments', [
            'name' => 'Pedro Jose Three',
            'email' => 'example3@gmail.com'
        ]);

    }
    
    public function test_public_cannot_store_appointment_with_false_contact_consent()
    {
        $validPayload = $this->validPayload();
        $validPayload['contact_consent'] = false;

        $response = $this->actingAsGuest()
            ->postJson('/api/appointments', $validPayload);

        $response->assertUnprocessable()
            ->assertJson(['message' => 'Please agree to be contacted to continue']);
        
        $this->assertDatabaseMissing('appointments', [
            'name' => $validPayload['name'],
            'email' => $validPayload['email']
        ]);
    }

    public function test_public_can_store_appoint_with_just_phone_or_email()
    {
        $phoneDate = now()->addDays(2)->format('Y-m-d 13:00:00');
        $withPhoneOnly = $this->validPayload();
        $withPhoneOnly['start_time'] = $phoneDate;
        
        // Remove Email
        unset($withPhoneOnly['email']);

        $emailDate = now()->addDays(3)->format('Y-m-d 13:00:00');
        $withEmailOnly = $this->validPayload();
        $withEmailOnly['start_time'] = $emailDate;

        // Remove Phone
        unset($withEmailOnly['phone']);

        $phoneOnly = $this->actingAsGuest()
            ->postJson('/api/appointments', $withPhoneOnly);
        
        $emailOnly = $this->actingAsGuest()
            ->postJson('/api/appointments', $withEmailOnly);

        $phoneOnly->assertCreated();
        $emailOnly->assertCreated();

        $this->assertDatabaseHas('appointments', [
            'start_time' => $phoneDate
        ]);

        $this->assertDatabaseHas('appointments', [
            'start_time' => $emailDate
        ]);

        $this->assertDatabaseCount('appointments', 2);
    }

    public function test_public_cannot_store_appointment_without_phone_and_email()
    {
        $validPayload = $this->validPayload();

        unset($validPayload['phone']);
        unset($validPayload['email']);

        $response = $this->actingAsGuest()
            ->postJson('/api/appointments', $validPayload);
        
        $response->assertUnprocessable();
        $this->assertDatabaseMissing('appointments', [
            'name' => $validPayload['name'],
            'start_time' => $validPayload['start_time']
        ]);
    }

    public function test_public_cannot_store_appointment_on_dayoffs()
    {
        BlockedDate::factory()->create(
            ['date' => now()->addDay()->format('Y-m-d')]
        );

        $validPayload = $this->validPayload();
        $validPayload['start_time'] = now()->addDay()->format('Y-m-d 08:00:00');

        $response = $this->actingAsGuest()
            ->postJson('/api/appointments', $validPayload);
        
        $response->assertUnprocessable()
            ->assertJson(['message' => 'The selected date is a day off']);

        $this->assertDatabaseMissing('appointments', [
            'name' => $validPayload['name'],
            'start_time' => $validPayload['start_time']
        ]);
    }

    public function test_public_cannot_store_appointment_beyond_operating_hours()
    {
        $appointmentOne = $this->validPayload();
        $appointmentTwo = $this->validPayload();

        $appointmentOne['start_time'] = now()->addDay()->format('Y-m-d 07:00:00');
        $appointmentTwo['start_time'] = now()->addDays(2)->format('Y-m-d 16:31:00');
        
        $responseOne = $this->actingAsGuest()
            ->postJson('/api/appointments', $appointmentOne);
        
        $responseOne->assertUnprocessable()
            ->assertJson(['message' => 'The selected time is beyond operating hours']);

        $responseTwo = $this->actingAsGuest()
            ->postJson('/api/appointments', $appointmentTwo);

        $responseTwo->assertUnprocessable()
            ->assertJson(['message' => 'The selected time is beyond operating hours']);
    }

    public function test_public_cannot_store_appointment_during_lunch_break()
    {
        $appointmentOne = $this->validPayload();
        $appointmentTwo = $this->validPayload();

        $appointmentOne['start_time'] = now()->addDay()->format('Y-m-d 12:00');
        $appointmentTwo['start_time'] = now()->addDay()->format('Y-m-d 12:30');

        $responseOne = $this->actingAsGuest()
            ->postJson('/api/appointments', $appointmentOne);
        $responseTwo = $this->actingAsGuest()
            ->postJson('/api/appointments', $appointmentTwo);

        $responseOne->assertUnprocessable()
            ->assertJson(['message' => 'The selected time is lunch break']);
        $responseTwo->assertUnprocessable()
            ->assertJson(['message' => 'The selected time is lunch break']);
    }

    public function test_public_can_store_appointment_at_one_pm()
    {
        $appointment = $this->validPayload();

        $appointment['start_time'] = now()->addDay()->format('Y-m-d 13:00');

        $response = $this->actingAsGuest()
            ->postJson('/api/appointments', $appointment);

        $response->assertCreated();
    }

    public function test_public_cannot_store_appointment_that_conflicts_with_operating_hours()
    {
        $validPayload = $this->validPayload();

        $validPayload['start_time'] = now()->addDay()->format('Y-m-d 11:30');
        $validPayload['purpose'] = 'tooth extraction';

        $response = $this->actingAsGuest()
            ->postJson('/api/appointments', $validPayload);
        
        $response->assertUnprocessable()
            ->assertJson(['message' => 'The purpose and selected time conflicts with the operating hours']);
    }
    public function test_public_cannot_store_appointment_in_the_past()
    {
        $validPayload = $this->validPayload();
        $validPayload['start_time'] = now()->subDay()->format('Y-m-d 09:00:00');

        $response = $this->actingAsGuest()
            ->postJson('/api/appointments', $validPayload);

        $response->assertUnprocessable();
        $this->assertDatabaseMissing('appointments', [
            'name' => $validPayload['name'],
            'start_time' => $validPayload['start_time'],
        ]);
    }

    public function test_appointment_store_calculation_is_correct()
    {
        $startTime = now()->addDay()->format('Y-m-d 09:00:00');
        $expectedEndTime = now()->addDay()->format('Y-m-d 09:45:00'); // cleaning = 45 mins

        $payload = $this->validPayload();
        $payload['start_time'] = $startTime;
        $payload['purpose'] = 'cleaning';

        $response = $this->actingAsGuest()
            ->postJson('/api/appointments', $payload);

        $response->assertCreated();
        $this->assertDatabaseHas('appointments', [
            'start_time' => $startTime,
            'end_time' => $expectedEndTime,
            'purpose' => 'cleaning',
        ]);
    }

    public function test_public_gets_reference_code_on_store()
    {
        $response = $this->actingAsGuest()
            ->postJson('/api/appointments', $this->validPayload());

        $response->assertCreated()
            ->assertJsonStructure([
                'message',
                'data' => ['id', 'reference_code', 'start_time', 'end_time'],
            ]);

        $referenceCode = $response->json('data.reference_code');
        $this->assertNotEmpty($referenceCode);
        $this->assertStringStartsWith(now()->format('Y-m-d') . '-', $referenceCode);
    }

    // For index
    public function test_admin_can_view_all_appointments()
    {
        $admin = $this->createAdmin();
        Appointment::factory()->count(3)->create();

        $response = $this->actingAs($admin)
            ->getJson('/api/appointments');

        $response->assertOk()
            ->assertJson(['message' => 'All appointments retrieved successfully'])
            ->assertJsonCount(3, 'data');
    }

    public function test_non_admin_and_guest_cannot_view_all_appointments()
    {
        $user = $this->createUser();
        Appointment::factory()->count(2)->create();

        $this->actingAsGuest()
            ->getJson('/api/appointments')
            ->assertNotFound();

        $this->actingAs($user)
            ->getJson('/api/appointments')
            ->assertNotFound();
    }

    // for show
    public function test_admin_can_show_single_appointment()
    {
        $admin = $this->createAdmin();
        $appointment = Appointment::factory()->create();

        $response = $this->actingAs($admin)
            ->getJson("/api/appointments/{$appointment->id}");

        $response->assertOk()
            ->assertJson([
                'message' => 'Appointment retrieved successfully',
                'data' => [
                    'id' => $appointment->id,
                    'name' => $appointment->name,
                ],
            ]);
    }

    public function test_non_admin_and_guest_cannot_show_appointment()
    {
        $user = $this->createUser();
        $appointment = Appointment::factory()->create();

        $this->actingAsGuest()
            ->getJson("/api/appointments/{$appointment->id}")
            ->assertNotFound();

        $this->actingAs($user)
            ->getJson("/api/appointments/{$appointment->id}")
            ->assertNotFound();
    }

    // for update
    public function test_admin_can_update_appointment_and_recalculate_end_time()
    {
        $admin = $this->createAdmin();
        $startTime = now()->addDay()->format('Y-m-d 10:00:00');
        $appointment = Appointment::factory()->create([
            'start_time' => $startTime,
            'purpose' => 'consultation', // 30 mins
        ]);

        $response = $this->actingAs($admin)
            ->patchJson("/api/appointments/{$appointment->id}", [
                'purpose' => 'tooth extraction', // 60 mins
                'status' => 'approved',
            ]);

        $response->assertOk()
            ->assertJson(['message' => 'Appointment updated successfully!']);

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'purpose' => 'tooth extraction',
            'status' => 'approved',
            'end_time' => now()->addDay()->format('Y-m-d 11:00:00'),
        ]);
    }

    public function test_admin_cannot_update_appointment_with_invalid_status()
    {
        $admin = $this->createAdmin();
        $appointment = Appointment::factory()->create();

        $response = $this->actingAs($admin)
            ->patchJson("/api/appointments/{$appointment->id}", [
                'status' => 'made_up_status',
            ]);

        $response->assertUnprocessable();
    }

    public function test_non_admin_and_guest_cannot_update_appointment()
    {
        $user = $this->createUser();
        $appointment = Appointment::factory()->create();

        $this->actingAsGuest()
            ->patchJson("/api/appointments/{$appointment->id}", ['status' => 'approved'])
            ->assertNotFound();

        $this->actingAs($user)
            ->patchJson("/api/appointments/{$appointment->id}", ['status' => 'approved'])
            ->assertNotFound();
    }

    // for delete
    public function test_admin_can_delete_appointment()
    {
        $admin = $this->createAdmin();
        $appointment = Appointment::factory()->create();

        $response = $this->actingAs($admin)
            ->deleteJson("/api/appointments/{$appointment->id}");

        $response->assertOk()
            ->assertJson(['message' => 'Appointment deleted successfully']);

        $this->assertDatabaseMissing('appointments', [
            'id' => $appointment->id,
        ]);
    }

    public function test_non_admin_and_guest_cannot_delete_appointment()
    {
        $user = $this->createUser();
        $appointment = Appointment::factory()->create();

        $this->actingAsGuest()
            ->deleteJson("/api/appointments/{$appointment->id}")
            ->assertNotFound();

        $this->actingAs($user)
            ->deleteJson("/api/appointments/{$appointment->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
        ]);
    }
}