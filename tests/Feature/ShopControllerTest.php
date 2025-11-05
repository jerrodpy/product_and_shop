<?php

namespace Tests\Feature;

use App\DTO\OpeningHours;
use App\Enums\DayOfWeekEnum;
use App\Models\Company;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ShopControllerTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    protected User $user;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createUser();
        $this->company = $this->user->companies()->firstOrFail();
    }

    public function testUserCanCreateShopSuccess(): void
    {
        $data = [
            'name' => $this->faker->company,
            'email' => \fake()->unique()->safeEmail(),
            'opening_hours' => $this->generateOpeningHours(),
        ];
        $user = $this->createUser();
        $response = $this->actingAsUser($user)->postJson('/shops', $data);

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseHas('shops', [
            'name' => $data['name'],
            'email' => $data['email'],
            'opening_hours' => \json_encode($data['opening_hours'], JSON_UNESCAPED_UNICODE),
            'company_id' => $user->companies()->firstOrFail()->id,
        ]);
    }

    public function testAdminCanCreateShopSuccess(): void
    {
        $data = [
            'name' => $this->faker->company,
            'email' => \fake()->unique()->safeEmail(),
            'opening_hours' => $this->generateOpeningHours(),
            'company_id' => $this->company->id,
        ];

        $admin = $this->createUser();
        $response = $this->actingAsUser($admin)->postJson('/shops', $data);

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseHas('shops', [
            'name' => $data['name'],
            'email' => $data['email'],
            'opening_hours' => \json_encode($data['opening_hours'], JSON_UNESCAPED_UNICODE),
            'company_id' => $admin->companies()->firstOrFail()->id,
        ]);
    }

    public function testValidationForInvalidShopDataFailure(): void
    {
        $admin = $this->createAdmin();
        $response = $this->actingAsUser($admin)->postJson('/shops', []);

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['name', 'company_id']);
    }

    public function testGuestCannotCreateShopFailure(): void
    {
        $data = [
            'name' => $this->faker->company,
            'company_id' => $this->company->id,
        ];

        $response = $this->postJson('/shops', $data);

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function testUserCanUpdateOwnShopSuccess(): void
    {
        $shop = $this->makeShop();
        $user = $this->createUser();
        $updatedData = [
            'name' => 'Updated Shop Name',
            'email' => \fake()->unique()->safeEmail(),
            'active_flag' => true,
            'company_id' => $user->companies()->firstOrFail()->id,
            'opening_hours' => $this->generateOpeningHours(),
        ];

        $admin = $this->createAdmin();
        $response = $this->actingAsUser($admin)->putJson("/shops/{$shop->id}", $updatedData);

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseHas('shops', [
            'id' => $shop->id,
            'name' => $updatedData['name'],
            'email' => $updatedData['email'],
            'company_id' => $updatedData['company_id'],
            'opening_hours' => \json_encode($updatedData['opening_hours']),
        ]);
    }

    public function testUserCannotUpdateShopWithoutPermissionFailure(): void
    {
        $otherUser = $this->createUser();
        $otherCompany = $otherUser->companies()->firstOrFail();
        $shop = $this->makeShop([
            'company_id' => $otherCompany->id,
            'created_by' => $otherUser->id,
        ]);

        $updatedData = [
            'name' => 'Updated Shop Name',
        ];

        $user = $this->createUser();
        $response = $this->actingAsUser($user)->putJson("/shops/{$shop->id}", $updatedData);

        $response->assertStatus(Response::HTTP_FORBIDDEN);
    }

    public function testUserCanViewOwnShopSuccess(): void
    {
        $shop = $this->makeShop();
        $response = $this->actingAsUser($this->user)->getJson("/shops/{$shop->id}");

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'data' => [
                    'name',
                    'company',
                    'opening_hours',
                    'products_count',
                ],
            ]);
    }

    public function testUserCannotViewShopWithoutPermissionFailure(): void
    {
        $otherUser = $this->createUser();
        $otherCompany = $otherUser->companies()->firstOrFail();
        $shop = $this->makeShop([
            'company_id' => $otherCompany->id,
            'created_by' => $otherUser->id,
        ]);

        $user = $this->createUser();
        $response = $this->actingAsUser($user)->getJson("/shops/{$shop->id}");

        $response->assertStatus(Response::HTTP_FORBIDDEN);
    }

    public function testUserCanListOwnShopsSuccess(): void
    {
        Shop::factory()->count(3)->create([
            'company_id' => $this->company->id,
            'created_by' => $this->user->id,
        ]);

        $otherUser = $this->createUser();
        $otherCompany = $otherUser->companies()->firstOrFail();
        Shop::factory()->count(2)->create([
            'company_id' => $otherCompany->id,
            'created_by' => $otherUser->id,
        ]);

        $response = $this->actingAsUser($this->user)->getJson('/shops');

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'name',
                        'opening_hours',
                        'products_count',
                    ],
                ],
                'meta' => [
                    'pagination',
                ],
            ])
            ->assertJsonCount(3, 'data');
    }

    public function testGuestCannotListShopsFailure(): void
    {
        $response = $this->getJson('/shops');

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function testUserCanDeleteOwnShopSuccess(): void
    {
        $shop = $this->makeShop();
        $response = $this->actingAsUser($this->user)->deleteJson("/shops/{$shop->id}");

        $response->assertStatus(Response::HTTP_NO_CONTENT);
        $this->assertDatabaseMissing('shops', [
            'id' => $shop->id,
        ]);
    }

    public function testUserCannotDeleteShopWithoutPermissionFailure(): void
    {
        $otherUser = $this->createUser();
        $otherCompany = $otherUser->companies()->firstOrFail();

        $shop = $this->makeShop([
            'company_id' => $otherCompany->id,
            'created_by' => $otherUser->id,
        ]);

        $user = $this->createUser();
        $response = $this->actingAsUser($user)->deleteJson("/shops/{$shop->id}");

        $response->assertStatus(Response::HTTP_FORBIDDEN);
        $this->assertDatabaseHas('shops', [
            'id' => $shop->id,
        ]);
    }

    public function testIndexReturnsPaginatedResultsSuccess(): void
    {
        Shop::factory()->count(25)->create([
            'company_id' => $this->company->id,
            'created_by' => $this->user->id,
        ]);

        $response = $this->actingAsUser($this->user)->getJson('/shops');

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'data',
                'meta' => [
                    'pagination' => [
                        'total',
                        'per_page',
                        'current_page',
                    ],
                ],
            ]);

        $this->assertGreaterThan(0, $response->json('meta.pagination.total'));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function generateOpeningHours(): array
    {
        return [
            [
                OpeningHours::day => $this->faker->randomElement(DayOfWeekEnum::cases()),
                OpeningHours::from => $this->faker->randomElement(['08:00', '09:00', '10:00']),
                OpeningHours::to => $this->faker->randomElement(['17:00', '18:00', '19:00', '20:00']),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * @return Shop
     */
    private function makeShop(array $attributes = []): Shop
    {
        return Shop::factory()->create(
            \array_merge([
                'company_id' => $this->company->id,
                'created_by' => $this->user->id,
            ], $attributes)
        );
    }
}
