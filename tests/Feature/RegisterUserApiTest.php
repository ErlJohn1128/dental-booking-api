<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterUserApiTest extends TestCase
{
    use RefreshDatabase;
    // =============================================================
    // ******************* REGISTER USER ROUTES ********************
    // POST '/api/register' -> PUBLIC store()
    // GET '/api/users' -> ADMIN index()
    // GET '/api/users/{$user}' -> USER  show()
    // PATCH '/api/users/{$user}' -> USER update()
    // DELETE '/api/users/{$user}' -> USER destroy()
    // =============================================================

    public function createUser(): User
    {
        return User::factory()->create(['is_admin' => false]);
    }

    public function createAdmin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    /**
     * Testcases for POST [ '/api/register' -> PUBLIC store() ]
     */
    public function test_guest_can_register_with_valid_data()
    {
        $response = $this->actingAsGuest()
            ->postJson('/api/register', [
                'name' => 'Jose Pedro',
                'email' => 'example@gmail.com',
                'confirm_email' => 'example@gmail.com',
                'password' => Hash::make('password123')
            ]);

        $response->assertCreated()
            ->assertJson([
                'message' => 'User created successfully'
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'example@gmail.com'
        ]);
    }

    public function test_guest_cannot_register_with_invalid_data()
    {
        // Not Email
        $firstResponse = $this->actingAsGuest()
            ->postJson('/api/register', [
                'name' => 'Jose Pedro',
                'email' => 'example@gmail',
                'confirm_email' => 'example@gmail.com',
                'password' => Hash::make('password123')
            ]);

        $firstResponse->assertUnprocessable();

        $this->assertDatabaseMissing('users', [
            'email' => 'example@gmail.com'
        ]);

        // Beyond max:255
        $secondResponse = $this->actingAsGuest()
            ->postJson('/api/register', [
                'name' => 'Jose Pedro Jose Pedro Jose Pedro Jose Pedro 
                        Jose Pedro Jose Pedro Jose Pedro Jose Pedro Jose 
                        Pedro Jose Pedro Jose Pedro Jose Pedro Jose Pedro 
                        Jose Pedro Jose Pedro Jose Pedro Jose Pedro Jose',
                'email' => 'secondexample@gmail.com',
                'confirm_email' => 'secondexample@gmail.com',
                'password' => Hash::make('password123')
            ]);

        $secondResponse->assertUnprocessable();

        $this->assertDatabaseMissing('users', [
            'email' => 'secondExample@gmail.com'
        ]);

        // Gibberish Email
        $thirdResponse = $this->actingAsGuest()
            ->postJson('/api/register', [
                'name' => 'Jose Pedro',
                'email' => 'thirdexample@gmail.commmmmm.yahoooo',
                'confirm_email' => 'thirdexample@gmail.com',
                'password' => Hash::make('password123')
            ]);

        $thirdResponse->assertUnprocessable();

        $this->assertDatabaseMissing('users', [
            'email' => 'thirdexample@gmail.com'
        ]);
    }

    public function test_guest_cannot_register_not_matching_email()
    {
        $response = $this->actingAsGuest()
            ->postJson('/api/register', [
                'name' => 'Jose Pedro',
                'email' => 'emailone@gmail.com',
                'confirm_email' => 'emailtwo@gmail.com',
                'password' => Hash::make('password123')
            ]);

        $response->assertUnprocessable();

        $this->assertDatabaseMissing('users', [
            'email' => 'emailtwo@gmail.com'
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'emailone@gmail.com'
        ]);
    }

    public function test_guest_cannot_register_with_already_existing_email()
    {
        $firstResponse = $this->actingAsGuest()
            ->postJson('/api/register', [
                'name' => 'Jose Pedro',
                'email' => 'existing@gmail.com',
                'confirm_email' => 'existing@gmail.com',
                'password' => Hash::make('password123')
            ]);

        $firstResponse->assertCreated();
        $this->assertDatabaseHas('users', [
            'name' => 'Jose Pedro',
            'email' => 'existing@gmail.com'
        ]);

        $secondResponse = $this->actingAsGuest()
            ->postJson('/api/register', [
                'name' => 'Pedro Jose',
                'email' => 'existing@gmail.com',
                'confirm_email' => 'existing@gmail.com',
                'password' => Hash::make('password123')
            ]);

        $secondResponse->assertUnprocessable();
        $this->assertDatabaseMissing('users', [
            'name' => 'Pedro Jose',
            'email' => 'existing@gmail.com'
        ]);
    }
    
    /**
     * Testcases for GET [ '/api/users' -> ADMIN index() ]
     */
    public function test_admin_can_retrieved_all_user()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->getJson('/api/users');
        
        $response->assertOk();
    }

    public function test_user_cannot_retrieved_all_user()
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->getJson('/api/users');
        
        $response->assertNotFound();
    }

    public function test_guest_cannot_retrieved_all_user()
    {
        $response = $this->actingAsGuest()
            ->getJson('/api/users');
        
        $response->assertNotFound();
    }

    /**
     * Testcases for GET [ '/api/users/{$user}' -> USER show() ]
     */
    public function test_admin_can_get_user_data()
    {
        $user = $this->createUser();
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->getJson("/api/users/{$user->id}");

        $response->assertOk();
    }

    public function test_user_can_get_own_data()
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->getJson("/api/users/{$user->id}");

        $response->assertOk();
    }

    public function test_user_cannot_get_other_user_data()
    {
        $user1 = $this->createUser();
        $user2 = $this->createUser();

        $response = $this->actingAs($user1)
            ->getJson("/api/users/{$user2->id}");
        
        $response->assertForbidden();
    }

    public function test_guest_cannot_get_users_data()
    {
        $user = $this->createUser();

        $response = $this->actingAsGuest()
            ->getJson("/api/users/{$user->id}");

        $response->assertUnauthorized();
    }

    /**
     * Testcases for PATCH [ '/api/users/{$user}' -> USER update() ]
     */
    public function test_admin_can_destroy_user_data()
    {
        $user = $this->createUser();

        $admin = $this->createAdmin();
        
        $this->assertDatabaseHas('users', [
            'email' => $user->email
        ]);

        $response = $this->actingAs($admin)
            ->deleteJson("/api/users/{$user->id}");
        
        $response->assertOk()
            ->assertJson([
                'message' => 'User deleted successfully' 
            ]);

        $this->assertDatabaseMissing('users', [
            'email' => $user->email
        ]);
    }

    /**
     * Testcases for DELETE [ 'api/users/{$user}' -> USER destroy() ]
     */
    public function test_user_can_destroy_own_data()
    {
        $user = $this->createUser();

        $this->assertDatabaseHas('users', [
            'email' => $user->email
        ]);

        $response = $this->actingAs($user)
            ->deleteJson("/api/users/{$user->id}");
        
        $response->assertOk();
        $this->assertDatabaseMissing('users', [
            'email' => $user->email
        ]);
    }

    public function test_user_cannot_destroy_other_user_data()
    {
        $user1 = $this->createUser();
        $user2 = $this->createUser();

        $this->assertDatabaseHas('users', [
            'email' => $user1->email
        ]);

        $this->assertDatabaseHas('users', [
            'email' => $user2->email
        ]);

        $response = $this->actingAs($user2)
            ->deleteJson("/api/users/{$user1->id}");
        
        $response->assertForbidden();

        $this->assertDatabaseHas('users', [
            'email' => $user1->email
        ]);
    }

    public function test_guest_cannot_destroy_user_data()
    {
        $user = $this->createUser();

        $this->assertDatabaseHas('users', [
            'email' => $user->email
        ]);

        $response = $this->actingAsGuest()
            ->deleteJson("/api/users/{$user->id}");
        
        $response->assertUnauthorized();

        $this->assertDatabaseHas('users', [
            'email' => $user->email
        ]);
    }
}