<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssistantContextTest extends TestCase
{
    use RefreshDatabase;

    private function ask(string $message): array
    {
        return $this->withSession(['locale' => 'en'])
            ->postJson('/assistant/message', ['message' => $message])
            ->assertOk()
            ->json();
    }

    private function menu(): void
    {
        $c = Category::create(['name' => 'Salads', 'name_en' => 'Salads', 'slug' => 'salads', 'sort_order' => 1, 'is_active' => true]);
        Product::create(['category_id' => $c->id, 'name' => 'سلطة ريتش', 'name_en' => 'Rich Salad', 'description' => 'x', 'price' => 24, 'is_available' => true, 'is_featured' => true]);
        Product::create(['category_id' => $c->id, 'name' => 'فتوش', 'name_en' => 'Fattoush', 'description' => 'y', 'price' => 19, 'is_available' => true, 'is_featured' => false]);
    }

    public function test_insults_get_a_polite_reply_and_a_complaints_link(): void
    {
        $reply = $this->ask('you are stupid');
        $this->assertStringContainsString('I am sorry', $reply['reply']);
        $this->assertStringContainsString('/complaints', $reply['link']);
    }

    public function test_recommendations_come_from_featured_dishes(): void
    {
        $this->menu();
        $reply = $this->ask('what do you recommend?');
        $this->assertStringContainsString('Rich Salad', $reply['reply']);
    }

    public function test_follow_up_question_uses_the_dish_from_the_previous_answer(): void
    {
        $this->menu();
        $this->ask('tell me about Rich Salad');
        $reply = $this->ask('how much is it?');
        $this->assertStringContainsString('Rich Salad', $reply['reply']);
        $this->assertStringContainsString('24', $reply['reply']);
    }

    public function test_add_to_cart_explains_where_to_press_order(): void
    {
        $this->menu();
        $reply = $this->ask('add Fattoush to cart');
        $this->assertStringContainsString('Order now', $reply['reply']);
        $this->assertStringContainsString('/menu/item/', $reply['link']);
    }

    public function test_questions_outside_the_restaurant_are_refused(): void
    {
        $reply = $this->ask('what is the capital of France?');
        $this->assertStringContainsString('I can only help with Rich', $reply['reply']);
    }
}
