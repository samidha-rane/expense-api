<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExpenseApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeExpense(User $user, int $amount = 1000, string $date = '2026-12-15', ?string $category = 'Food')
    {
        $cat = $user->categories()->firstOrCreate(['name' => $category]);

        return $user->expenses()->create([
            'category_id' => $cat->id,
            'amount'      => $amount,
            'note'        => 'test',
            'spent_on'    => $date,
        ]);
    }

    public function test_user_can_register_and_receives_token(): void
    {
        $this->postJson('/api/v1/register', [
            'name' => 'Sam', 'email' => 'sam@example.com', 'password' => 'password123',
        ])->assertCreated()->assertJsonStructure(['token']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'sam@example.com']);

        $this->postJson('/api/v1/login', [
            'email' => 'sam@example.com', 'password' => 'wrong-password',
        ])->assertStatus(422);
    }

    public function test_expenses_require_authentication(): void
    {
        $this->getJson('/api/v1/expenses')->assertUnauthorized();
    }

    public function test_user_can_create_expense(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $cat = $user->categories()->create(['name' => 'Food']);

        $this->postJson('/api/v1/expenses', [
            'category_id' => $cat->id, 'amount' => 25000, 'note' => 'Lunch', 'spent_on' => '2026-12-15',
        ])->assertCreated()->assertJsonPath('data.amount', 25000);

        $this->assertDatabaseHas('expenses', ['user_id' => $user->id, 'amount' => 25000]);
    }

    public function test_negative_amount_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $cat = $user->categories()->create(['name' => 'Food']);

        $this->postJson('/api/v1/expenses', [
            'category_id' => $cat->id, 'amount' => -5, 'spent_on' => '2026-12-15',
        ])->assertStatus(422)->assertJsonValidationErrors('amount');
    }

    public function test_cannot_use_another_users_category(): void
    {
        $owner = User::factory()->create();
        $ownersCategory = $owner->categories()->create(['name' => 'Private']);

        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/expenses', [
            'category_id' => $ownersCategory->id, 'amount' => 100, 'spent_on' => '2026-12-15',
        ])->assertStatus(422)->assertJsonValidationErrors('category_id');
    }

    public function test_user_only_sees_their_own_expenses(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $this->makeExpense($me);
        $this->makeExpense($other);

        Sanctum::actingAs($me);

        $this->getJson('/api/v1/expenses')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_user_cannot_view_update_or_delete_others_expense(): void
    {
        $expense = $this->makeExpense(User::factory()->create());
        $cat = $expense->category;

        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/v1/expenses/{$expense->id}")->assertForbidden();
        $this->putJson("/api/v1/expenses/{$expense->id}", [
            'category_id' => $cat->id, 'amount' => 1, 'spent_on' => '2026-12-15',
        ])->assertStatus(422); // fails validation first because the category isn't theirs
        $this->deleteJson("/api/v1/expenses/{$expense->id}")->assertForbidden();

        $this->assertDatabaseHas('expenses', ['id' => $expense->id]);
    }

    public function test_user_can_update_and_delete_own_expense(): void
    {
        $user = User::factory()->create();
        $expense = $this->makeExpense($user);
        Sanctum::actingAs($user);

        $this->putJson("/api/v1/expenses/{$expense->id}", [
            'category_id' => $expense->category_id, 'amount' => 30000, 'spent_on' => '2026-12-15',
        ])->assertOk()->assertJsonPath('data.amount', 30000);

        $this->deleteJson("/api/v1/expenses/{$expense->id}")->assertNoContent();
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    public function test_summary_groups_totals_by_category_for_the_month(): void
    {
        $user = User::factory()->create();
        $this->makeExpense($user, 1000, '2026-12-01', 'Food');
        $this->makeExpense($user, 2000, '2026-12-20', 'Food');
        $this->makeExpense($user, 500, '2026-12-10', 'Travel');
        $this->makeExpense($user, 9999, '2026-11-30', 'Food'); // different month, excluded

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/summary?month=2026-12')
            ->assertOk()
            ->assertJsonPath('total', 3500)
            ->assertJsonPath('by_category.0.name', 'Food')
            ->assertJsonPath('by_category.0.total', 3000)
            ->assertJsonPath('by_category.1.name', 'Travel')
            ->assertJsonPath('by_category.1.total', 500);
    }
}