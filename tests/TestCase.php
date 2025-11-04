<?php

namespace Tests;

use App\Enums\RoleEnum;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function actingAsUser(?User $user = null): self
    {
        $user = $user ?? $this->createUser();
        $user->createAccessToken('test');

        return $this->withHeaders([
            'Authorization' => 'Bearer '.$user->getAccessToken(),
        ]);
    }

    protected function actingAsAdmin(?User $admin = null): self
    {
        $admin = $admin ?? $this->createAdmin();
        $admin->createAccessToken('test');

        return $this->withHeaders([
            'Authorization' => 'Bearer '.$admin->getAccessToken(),
        ]);
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * @return User
     */
    protected function createUser(array $attributes = []): User
    {
        return $this->makeUser(RoleEnum::user(), $attributes);
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * @return User
     */
    protected function createAdmin(array $attributes = []): User
    {
        return $this->makeUser(RoleEnum::admin(), $attributes);
    }

    /**
     * @param RoleEnum $role
     * @param array<string, mixed> $attributes
     *
     * @return User
     */
    private function makeUser(RoleEnum $role, array $attributes = []): User
    {
        $user = User::factory()->create(\array_merge([
            'role' => $role->value,
        ], $attributes));

        Company::factory()->create([
            'created_by' => $user->id,
            'user_id' => $user->id,
        ]);

        return $user;
    }
}
