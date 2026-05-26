<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\Courier;
use Tests\TestCase;

class CourierApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test index endpoint returns paginated couriers list.
     */
    public function test_can_get_paginated_couriers(): void
    {
        Courier::factory()->count(20)->create();

        $response = $this->getJson('/api/couriers');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'name', 'email', 'phone_number', 'level', 'is_active', 'created_at', 'updated_at'
                    ]
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'links', 'path', 'per_page', 'to', 'total']
            ]);
    }

    /**
     * Test couriers are sorted alphabetically by name by default.
     */
    public function test_couriers_are_sorted_by_name_by_default(): void
    {
        Courier::factory()->create(['name' => 'Budiono']);
        Courier::factory()->create(['name' => 'Andi']);
        Courier::factory()->create(['name' => 'Cakra']);

        $response = $this->getJson('/api/couriers');

        $response->assertStatus(200);
        $names = collect($response->json('data'))->pluck('name')->toArray();

        $this->assertEquals(['Andi', 'Budiono', 'Cakra'], $names);
    }

    /**
     * Test sorting can be overridden to sort by created_at descending.
     */
    public function test_couriers_can_be_sorted_by_created_at_override(): void
    {
        $courierA = Courier::factory()->create(['created_at' => now()->subHours(2)]);
        $courierB = Courier::factory()->create(['created_at' => now()]);

        $response = $this->getJson('/api/couriers?sort=created_at');

        $response->assertStatus(200);
        $ids = collect($response->json('data'))->pluck('id')->toArray();

        // Should return B first, then A (descending)
        $this->assertEquals([$courierB->id, $courierA->id], $ids);
    }

    /**
     * Test searching couriers by name using multi-word query.
     */
    public function test_couriers_can_be_searched_by_name_multi_word(): void
    {
        $match = Courier::factory()->create(['name' => 'Budiono Hadi Agung']);
        $partialName = Courier::factory()->create(['name' => 'Budiono']);
        $partialHadi = Courier::factory()->create(['name' => 'Hadi Agung']);
        $other = Courier::factory()->create(['name' => 'Andi Budiman']);

        // Search "budi agung" should match "Budiono Hadi Agung"
        $response = $this->getJson('/api/couriers?search=budi+agung');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
        
        $this->assertEquals($match->id, $response->json('data.0.id'));
    }

    /**
     * Test filtering couriers by level (comma-separated list).
     */
    public function test_couriers_can_be_filtered_by_level(): void
    {
        $level1 = Courier::factory()->create(['level' => 1]);
        $level2 = Courier::factory()->create(['level' => 2]);
        $level3 = Courier::factory()->create(['level' => 3]);
        $level4 = Courier::factory()->create(['level' => 4]);

        $response = $this->getJson('/api/couriers?level=2,3');

        $response->assertStatus(200);
        
        $levels = collect($response->json('data'))->pluck('level')->toArray();
        
        $this->assertContains(2, $levels);
        $this->assertContains(3, $levels);
        $this->assertNotContains(1, $levels);
        $this->assertNotContains(4, $levels);
    }

    /**
     * Test showing a specific courier.
     */
    public function test_can_show_courier(): void
    {
        $courier = Courier::factory()->create();

        $response = $this->getJson('/api/couriers/' . $courier->id);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $courier->id,
                    'name' => $courier->name,
                    'email' => $courier->email,
                    'phone_number' => $courier->phone_number,
                    'level' => $courier->level,
                    'is_active' => $courier->is_active,
                ]
            ]);
    }

    /**
     * Test storing a courier validation errors.
     */
    public function test_cannot_store_courier_with_invalid_data(): void
    {
        // 1. Missing required fields
        $response = $this->postJson('/api/couriers', []);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'phone_number', 'level']);

        // 2. Invalid fields (short name, invalid email format, level out of bounds)
        $response = $this->postJson('/api/couriers', [
            'name' => 'Ab',
            'email' => 'not-an-email',
            'phone_number' => 'abc',
            'level' => 6,
        ]);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'level']);
    }

    /**
     * Test storing a courier successfully saves to the database.
     */
    public function test_can_store_courier_successfully(): void
    {
        $payload = [
            'name' => 'Budi Agung',
            'email' => 'budi.agung@example.com',
            'phone_number' => '+628123456789',
            'level' => 3,
            'is_active' => true,
        ];

        $response = $this->postJson('/api/couriers', $payload);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => ['id', 'name', 'email', 'phone_number', 'level', 'is_active', 'created_at', 'updated_at']
            ]);

        $this->assertDatabaseHas('couriers', [
            'email' => 'budi.agung@example.com',
            'name' => 'Budi Agung',
        ]);
    }

    /**
     * Test updating a courier successfully saves modifications.
     */
    public function test_can_update_courier_successfully(): void
    {
        $courier = Courier::factory()->create([
            'name' => 'Original Name',
            'email' => 'original@example.com',
            'level' => 2,
        ]);

        $payload = [
            'name' => 'Updated Name',
            'level' => 4,
        ];

        $response = $this->putJson('/api/couriers/' . $courier->id, $payload);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'name' => 'Updated Name',
                    'email' => 'original@example.com',
                    'level' => 4,
                ]
            ]);

        $this->assertDatabaseHas('couriers', [
            'id' => $courier->id,
            'name' => 'Updated Name',
            'level' => 4,
        ]);
    }

    /**
     * Test updating a courier with an email that is already used by another courier fails,
     * but updating it keeping its own email succeeds.
     */
    public function test_update_email_uniqueness_validation(): void
    {
        $courierA = Courier::factory()->create(['email' => 'courier.a@example.com']);
        $courierB = Courier::factory()->create(['email' => 'courier.b@example.com']);

        // Try to update Courier B's email to Courier A's email (fails)
        $response = $this->putJson('/api/couriers/' . $courierB->id, [
            'email' => 'courier.a@example.com'
        ]);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        // Try to update Courier B's name keeping its own email (succeeds)
        $response = $this->putJson('/api/couriers/' . $courierB->id, [
            'name' => 'New Courier B Name',
            'email' => 'courier.b@example.com'
        ]);
        $response->assertStatus(200);
    }

    /**
     * Test deleting a courier removes it from the database.
     */
    public function test_can_destroy_courier(): void
    {
        $courier = Courier::factory()->create();

        $response = $this->deleteJson('/api/couriers/' . $courier->id);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Courier deleted successfully.'
            ]);

        $this->assertDatabaseMissing('couriers', [
            'id' => $courier->id
        ]);
    }
}
