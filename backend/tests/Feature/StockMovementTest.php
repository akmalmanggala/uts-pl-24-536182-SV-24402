<?php

namespace Tests\Feature;

use App\Models\Coffee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected string $token;
    protected Coffee $coffee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name'     => 'Akmal Roaster',
            'email'    => 'admin@kopinusantara.id',
            'password' => Hash::make('password123'),
        ]);

        $this->token = $this->user->createToken('test_token')->plainTextToken;

        $this->coffee = Coffee::create([
            'name'         => 'Gayo Wine Natural',
            'sku'          => 'KOP-GYO-101',
            'origin'       => 'Takengon, Aceh Tengah',
            'process'      => 'Natural',
            'roast_level'  => 'Light-Medium',
            'price'        => 135000,
            'stock'        => 100,
            'flavor_notes' => 'Winey, Berry, Brown Sugar',
        ]);
    }

    /**
     * AC-5: Unauthenticated requests to movement endpoints are rejected with 401.
     */
    public function test_unauthenticated_request_to_movements_is_rejected_with_401(): void
    {
        $this->getJson("/api/coffees/{$this->coffee->id}/movements")
            ->assertStatus(401);

        $this->postJson("/api/coffees/{$this->coffee->id}/movements", [
            'reference_code' => 'MOV-UNAUTH-001',
            'type'           => 'in',
            'quantity'       => 5,
        ])->assertStatus(401);
    }

    /**
     * AC-5: Authenticated user can record stock in/out and list history.
     */
    public function test_authenticated_user_can_record_stock_in_and_out_movements(): void
    {
        $inResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/coffees/{$this->coffee->id}/movements", [
                'reference_code' => 'MOV-IN-001',
                'type'           => 'in',
                'quantity'       => 20,
                'notes'          => 'Hasil sangrai batch pagi',
            ]);

        $inResponse->assertStatus(201)
            ->assertJsonPath('current_stock', 120)
            ->assertJsonPath('data.reference_code', 'MOV-IN-001')
            ->assertJsonPath('data.type', 'in');

        $outResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/coffees/{$this->coffee->id}/movements", [
                'reference_code' => 'MOV-OUT-001',
                'type'           => 'out',
                'quantity'       => 15,
                'notes'          => 'Pengiriman ke kafe mitra',
            ]);

        $outResponse->assertStatus(201)
            ->assertJsonPath('current_stock', 105);

        $this->assertDatabaseHas('coffees', [
            'id'    => $this->coffee->id,
            'stock' => 105,
        ]);

        $listResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson("/api/coffees/{$this->coffee->id}/movements");

        $listResponse->assertStatus(200)
            ->assertJsonPath('coffee.stock', 105)
            ->assertJsonCount(2, 'data');
    }

    /**
     * AC-1: Stock out exceeding available stock is rejected with 422.
     */
    public function test_stock_out_exceeding_available_stock_is_rejected_with_422(): void
    {
        $this->coffee->update(['stock' => 15]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/coffees/{$this->coffee->id}/movements", [
                'reference_code' => 'MOV-OVER-001',
                'type'           => 'out',
                'quantity'       => 20,
                'notes'          => 'Pesanan melebihi stok',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseHas('coffees', [
            'id'    => $this->coffee->id,
            'stock' => 15,
        ]);
    }

    /**
     * AC-2: Duplicate reference_code is rejected with 422.
     */
    public function test_duplicate_reference_code_is_rejected_with_422(): void
    {
        $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/coffees/{$this->coffee->id}/movements", [
                'reference_code' => 'MOV-DUP-001',
                'type'           => 'in',
                'quantity'       => 10,
            ])->assertStatus(201);

        $duplicateResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/coffees/{$this->coffee->id}/movements", [
                'reference_code' => 'MOV-DUP-001',
                'type'           => 'in',
                'quantity'       => 5,
            ]);

        $duplicateResponse->assertStatus(422)
            ->assertJsonValidationErrors(['reference_code']);
    }

    /**
     * AC-3 (Business Rule): 4th stock out movement for the same coffee on the same day is rejected with 422.
     */
    public function test_fourth_stock_out_movement_on_same_day_is_rejected_with_422(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->withHeader('Authorization', 'Bearer ' . $this->token)
                ->postJson("/api/coffees/{$this->coffee->id}/movements", [
                    'reference_code' => "MOV-DAILY-00{$i}",
                    'type'           => 'out',
                    'quantity'       => 5,
                    'notes'          => "Pengeluaran ke-{$i}",
                ])->assertStatus(201);
        }

        $fourthResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/coffees/{$this->coffee->id}/movements", [
                'reference_code' => 'MOV-DAILY-004',
                'type'           => 'out',
                'quantity'       => 5,
                'notes'          => 'Pengeluaran ke-4 pada hari yang sama',
            ]);

        $fourthResponse->assertStatus(422)
            ->assertJsonValidationErrors(['type']);

        $this->assertDatabaseHas('coffees', [
            'id'    => $this->coffee->id,
            'stock' => 85,
        ]);
    }

    /**
     * AC-4 (Business Rule): Stock out >= 50 units without notes is rejected with 422.
     */
    public function test_large_stock_out_without_notes_is_rejected_with_422(): void
    {
        $rejectedResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/coffees/{$this->coffee->id}/movements", [
                'reference_code' => 'MOV-LARGE-001',
                'type'           => 'out',
                'quantity'       => 50,
                'notes'          => '',
            ]);

        $rejectedResponse->assertStatus(422)
            ->assertJsonValidationErrors(['notes']);

        $this->assertDatabaseHas('coffees', [
            'id'    => $this->coffee->id,
            'stock' => 100,
        ]);

        $acceptedResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/coffees/{$this->coffee->id}/movements", [
                'reference_code' => 'MOV-LARGE-002',
                'type'           => 'out',
                'quantity'       => 50,
                'notes'          => 'Pengiriman grosir kafe mitra Jakarta',
            ]);

        $acceptedResponse->assertStatus(201)
            ->assertJsonPath('current_stock', 50);
    }
}
