<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use function Pest\Laravel\actingAs;

class StatusApiTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function createUser(): User
    {
        return User::factory()->create(['is_admin' => false]);
    }

    public function test_public_can_view_appointment_status_using_reference_code_query(): void
    {
        $appointment = Appointment::factory()->create([
            'reference_code' => '2026-12-28-ABCDEFGHIJ',
            'status' => 'pending',
        ]);


        $response = $this->getJson("/api/appointments/codes?reference_code={$appointment->reference_code}");

        $response->assertOk()
            ->assertJson([
                'message' => 'Appointment retrieved successfully!',
                'reference_code' => '2026-12-28-ABCDEFGHIJ',
                'status' => 'pending',
            ]);
    }

    public function test_public_gets_404_when_reference_code_does_not_exist(): void
    {
        $response = $this->getJson('/api/appointments/codes?reference_code=DOES-NOT-EXIST');

        $response->assertNotFound();
    }

    public function test_public_gets_404_when_reference_code_query_is_missing(): void
    {
        $response = $this->getJson('/api/appointments/codes');

        $response->assertNotFound();
    }

    public function test_admin_can_update_appointment_status(): void
    {
        $admin = $this->createAdmin();

        $appointment = Appointment::factory()->create([
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)
            ->patchJson("/api/appointments/codes/{$appointment->id}", [
                'status' => 'approved',
            ]);

        $response->assertOk()
            ->assertJson([
                'message' => 'Appointment status updated successfully!',
            ]);

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'approved',
        ]);
    }

    public function test_admin_cannot_update_appointment_with_invalid_status(): void
    {
        $admin = $this->createAdmin();

        $appointment = Appointment::factory()->create([
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)
            ->patchJson("/api/appointments/codes/{$appointment->id}", [
                'status' => 'invalid_status',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'pending',
        ]);
    }

    public function test_guest_cannot_update_appointment_status(): void
    {
        $appointment = Appointment::factory()->create([
            'status' => 'pending',
        ]);

        $response = $this->actingAsGuest()
            ->patchJson("/api/appointments/codes/{$appointment->id}", [
                'status' => 'approved',
            ]);

        $response->assertNotFound();
    }

    public function test_non_admin_user_cannot_update_appointment_status(): void
    {
        $user = $this->createUser();

        $appointment = Appointment::factory()->create([
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)
            ->patchJson("/api/appointments/codes/{$appointment->id}", [
                'status' => 'approved',
            ]);

        $response->assertNotFound();
    }
}