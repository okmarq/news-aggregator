<?php

namespace Tests\Feature;

use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_update_preferences(): void
    {
        $this->seed(\Database\Seeders\NewsSeeder::class);

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'pref@example.com',
            'password' => 'password1234',
        ]);

        $token = $user->createToken('api')->plainTextToken;

        $res = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/preferences', [
                'sources' => ['guardian'],
                'categories' => ['technology'],
                'authors' => [],
            ]);

        $res->assertOk();
        $res->assertJsonPath('data.sources.0', 'guardian');
        $res->assertJsonPath('data.categories.0', 'technology');

        $this->assertCount(1, $user->fresh()->preferredSources);
        $this->assertEquals('guardian', $user->fresh()->preferredSources->first()->key);
    }
}
