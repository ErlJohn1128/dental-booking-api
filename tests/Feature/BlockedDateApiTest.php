<?php

use App\Models\User;
use App\Models\BlockedDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlockedDateApiTest extends TestCase
{
    use RefreshDatabase;

    // =============================================================
    // ******************** BLOCKED DATE ROUTES ********************
    // GET '/api/blocked-dates' -> PUBLIC index()
    // POST '/api/blocked-dates' -> ADMIN store()
    // GET '/api/blocked-dates/{blockedDate}' -> ADMIN show()
    // PATCH '/api/blocked-dates/{blockedDate}' -> ADMIN update()
    // DELETE '/api/blocked-dates/{blockedDate}' -> ADMIN destroy()
    // =============================================================

    private function createAdmin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function createUser(): User
    {
        return User::factory()->create(['is_admin' => false]);
    }

    private function createBlockedDate(): BlockedDate
    {
        return BlockedDate::create([
            'date' => '2026-12-20',
            'open_morning' => true,
            'open_afternoon' => false,
        ]);
    }

    /**
     * TestCases for [ GET '/api/blocked-dates' -> PUBLIC index() ]
     */
    public function test_guest_can_retrieve_blocked_dates()
    {
        $blockedDate = $this->createBlockedDate();

        $response = $this->getJson('/api/blocked-dates');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $blockedDate->id);
    }

    public function test_user_can_retrieve_blocked_dates()
    {
        $blockedDate = $this->createBlockedDate();
        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->getJson('/api/blocked-dates');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $blockedDate->id);
    }

    public function test_admin_can_retrieve_blocked_dates()
    {
        $blockedDate = $this->createBlockedDate();
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->getJson('/api/blocked-dates');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $blockedDate->id);
    }

    /**
     * TestCases for [ POST '/api/blocked-dates' -> ADMIN store() ]
     */
    public function test_admin_can_create_valid_blocked_date()
    {
        $admin = $this->createAdmin();

        $firstResponse = $this->actingAs($admin)
            ->postJson('/api/blocked-dates', [
                'date' => '2026-12-20',
                'open_morning' => true,
                'open_afternoon' => false,
            ]);

        $firstResponse->assertStatus(201);
        $this->assertDatabaseHas('blocked_dates', [
            'date' => '2026-12-20',
        ]);

        $secondResponse = $this->actingAs($admin)
            ->postJson('/api/blocked-dates', [
                'date' => '2026-12-21',
                'open_morning' => true
            ]);

        $secondResponse->assertStatus(201);
        $this->assertDatabaseHas('blocked_dates', [
            'date' => '2026-12-21',
        ]);
    }

    public function test_admin_cannot_create_invalid_blocked_date()
    {
        $admin = $this->createAdmin();

        // Sending 'open_morning' & 'open_afternoon' as true
        $firstResponse = $this->actingAs($admin)
            ->postJson('/api/blocked-dates', [
                'date' => '2026-12-20',
                'open_morning' => true,
                'open_afternoon' => true,
            ]);

        $firstResponse->assertUnprocessable()
            ->assertJson([
                'error' => 'Invalid date: both morning and afternoon cannot be open for a blocked date.',
            ]);

        $this->assertDatabaseMissing('blocked_dates', [
            'date' => '2026-12-20  ',
        ]);

        // Sending Invalid date format
        $secondResponse = $this->actingAs($admin)
            ->postJson('/api/blocked-dates', [
                'date' => '12-2026-20',
                'open_morning' => false,
                'open_afternoon' => true,
            ]);

        $secondResponse->assertUnprocessable();

        $this->assertDatabaseMissing('blocked_dates', [
            'date' => '12-2026-20',
        ]);
    }
    
    public function test_admin_cannot_create_existing_blocked_date()
    {
        $admin = $this->createAdmin();

        $firstResponse = $this->actingAs($admin)
            ->postJson('/api/blocked-dates', [
                'date' => '2026-12-20',
                'open_morning' => true,
                'open_afternoon' => false,
            ]);

        $firstResponse->assertStatus(201);
        $this->assertDatabaseHas('blocked_dates', [
            'date' => '2026-12-20',
        ]);

        $secondResponse = $this->actingAs($admin)
            ->postJson('/api/blocked-dates', [
                'date' => '2026-12-20',
                'open_morning' => false
            ]);

        $secondResponse->assertUnprocessable();
        $this->assertDatabaseMissing('blocked_dates', [
            'date' => '2026-12-20',
            'open_morning' => false
        ]);
    }

    public function test_non_admin_cannot_create_blocked_date()
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->postJson('/api/blocked-dates', [
                'date' => '2026-12-20',
                'open_morning' => true,
                'open_afternoon' => false,
            ]);

        $response->assertNotFound();

        $this->assertDatabaseMissing('blocked_dates', [
            'date' => '2026-12-20',
        ]);
    }

    public function test_non_admin_cannot_create_invalid_blocked_date()
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->postJson('/api/blocked-dates', [
                'date' => '2026-12-20',
                'open_morning' => true,
                'open_afternoon' => true,
            ]);

        $response->assertNotFound();

        $this->assertDatabaseMissing('blocked_dates', [
            'date' => '2026-12-20',
        ]);
    }

    /**
     * TestCases for [ GET '/api/blocked-dates/{blockedDate}' -> ADMIN show() ]
     */
    public function test_admin_can_retrieve_blocked_date()
    {
        $admin = $this->createAdmin();
        $blockedDate = $this->createBlockedDate();

        $response = $this->actingAs($admin)
            ->getJson("/api/blocked-dates/{$blockedDate->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $blockedDate->id);
    }

    public function test_user_cannot_retrieve_blocked_date()
    {
        $user = $this->createUser();
        $blockedDate = $this->createBlockedDate();

        $response = $this->actingAs($user)
            ->getJson("/api/blocked-dates/{$blockedDate->id}");

        $response->assertNotFound();
    }

    public function test_guest_cannot_retrieve_blocked_date()
    {
        $blockedDate = $this->createBlockedDate();

        $response = $this->actingAsGuest()
            ->getJson("/api/blocked-dates/{$blockedDate->id}");

        $response->assertNotFound();
    }

    /**
     * Testcases for [ PATCH '/api/blocked-dates/{blockedDate}' -> ADMIN update() ]
     */

    public function test_admin_can_update_blocked_date()
    {
        $admin = $this->createAdmin();

        $blockedDate = BlockedDate::create([
            'date' => '2026-12-20',
            'open_morning' => true
        ]);

        $this->assertDatabaseHas('blocked_dates', [
            'date' => '2026-12-20',
            'open_morning' => true
        ]);

        $response = $this->actingAs($admin)
            ->patchJson("/api/blocked-dates/{$blockedDate->id}", [
                'date' => '2026-12-20',
                'open_morning' => false
            ]);

        $this->assertDatabaseMissing('blocked_dates', [
            'date' => '2026-12-20',
            'open_morning' => true
        ]);

        $this->assertDatabaseHas('blocked_dates', [
            'date' => '2026-12-20',
            'open_morning' => false
        ]);        
    }

    public function test_admin_cannot_update_date_with_invalid_data()
    {
        $admin = $this->createAdmin();

        $blockedDateOne = BlockedDate::create([
            'date' => '2026-12-20',
            'open_morning' => true
        ]);

        $blockedDateTwo = BlockedDate::create([
            'date' => '2026-12-21',
            'open_morning' => true
        ]);

        $this->assertDatabaseHas('blocked_dates', [
            'date' => '2026-12-20',
            'open_morning' => true
        ]);

        $this->assertDatabaseHas('blocked_dates', [
            'date' => '2026-12-21',
            'open_morning' => true
        ]);

        // Update as an Existing blocked date
        $firstResponse = $this->actingAs($admin)
            ->patchJson("/api/blocked-dates/{$blockedDateOne->id}", [
                'date' => '2026-12-21',
                'open_morning' => false
            ]);

        $firstResponse->assertUnprocessable();  
        $this->assertDatabaseMissing('blocked_dates', [
            'date' => '2026-12-21',
            'open_morning' => false
        ]);

        // Update a blocked date with invalid data
        $secondResponse = $this->actingAs($admin)
            ->patchJson("/api/blocked-dates/{$blockedDateOne->id}", [
                'date' => '2026-12-22',
                'open_morning' => true,
                'open_afternoon' => true
            ]);

        $secondResponse->assertUnprocessable();
        $this->assertDatabaseMissing('blocked_dates', [
            'date' => '2026-12-22',
            'open_morning' => true,
            'open_afternoon' => true
        ]);
    }
 
    public function test_user_cannot_access_update_blocked_date_route()
    {
        $user = $this->createUser();
        $blockedDate = $this->createBlockedDate();

        $response = $this->actingAs($user)
            ->patchJson("/api/blocked-dates/{$blockedDate->id}", [
                'date' => '2026-12-20',
                'open_morning' => false,
            ]);

        $response->assertNotFound();
    }

    public function test_user_cannot_update_blocked_date()
    {
        $user = $this->createUser();
        $blockedDate = $this->createBlockedDate();

        $response = $this->actingAs($user)
            ->patchJson("/api/blocked-dates/{$blockedDate->id}", [
                'date' => '2026-12-25',
                'open_morning' => false,
            ]);

        $response->assertNotFound();

        $this->assertDatabaseHas('blocked_dates', [
            'id' => $blockedDate->id,
            'date' => '2026-12-20',
            'open_morning' => true,
        ]);
    }

    public function test_guest_cannot_update_blocked_date()
    {
        $blockedDate = $this->createBlockedDate();

        $response = $this->actingAsGuest()
            ->patchJson("/api/blocked-dates/{$blockedDate->id}", [
                'date' => '2026-12-25',
                'open_morning' => false,
            ]);

        $response->assertNotFound();

        $this->assertDatabaseHas('blocked_dates', [
            'id' => $blockedDate->id,
            'date' => '2026-12-20',
            'open_morning' => true,
        ]);
    }

    public function test_guest_cannot_access_update_blocked_date_route()
    {
        $blockedDate = $this->createBlockedDate();

        $response = $this->actingAsGuest()
            ->patchJson("/api/blocked-dates/{$blockedDate->id}");

        $response->assertNotFound();
    }

    /**
     * TestCases for [ DELETE '/api/blocked-dates/{blockedDate}' -> ADMIN destroy() ]
     */
    public function test_admin_can_delete_blocked_date()
    {
        $admin = $this->createAdmin();
        $blockedDate = $this->createBlockedDate();

        $response = $this->actingAs($admin)
            ->deleteJson("/api/blocked-dates/{$blockedDate->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('blocked_dates', [
            'id' => $blockedDate->id,
        ]);
    }

    public function test_admin_cannot_delete_not_existing_date()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->deleteJson('/api/blocked-dates/999');

        $response->assertNotFound();
    }

    public function test_user_cannot_delete_blocked_date()
    {
        $user = $this->createUser();
        $blockedDate = $this->createBlockedDate();

        $response = $this->actingAs($user)
            ->deleteJson("/api/blocked-dates/{$blockedDate->id}");

        $response->assertNotFound();

        $this->assertDatabaseHas('blocked_dates', [
            'id' => $blockedDate->id,
        ]);
    }

    public function test_user_cannot_delete_not_existing_date()
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->deleteJson('/api/blocked-dates/999');

        $response->assertNotFound();
    }

    public function test_guest_cannot_delete_blocked_date()
    {
        $blockedDate = $this->createBlockedDate();

        $response = $this->actingAsGuest()
            ->deleteJson("/api/blocked-dates/{$blockedDate->id}");

        $response->assertNotFound();

        $this->assertDatabaseHas('blocked_dates', [
            'id' => $blockedDate->id,
        ]);
    }

    public function test_guest_cannot_delete_not_existing_date()
    {
        $response = $this->actingAsGuest()
            ->deleteJson('/api/blocked-dates/999');

        $response->assertNotFound();
    }
}
