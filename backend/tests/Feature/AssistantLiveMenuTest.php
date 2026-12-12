<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssistantLiveMenuTest extends TestCase
{
    use RefreshDatabase;

    private function ask(string $message): array
    {
        return $this->postJson('/assistant/message', ['message' => $message])->assertOk()->json();
    }

    private function section(string $slug, string $name, bool $active = true, int $order = 1): Category
    {
        return Category::create(['slug' => $slug, 'name' => $name, 'sort_order' => $order, 'is_active' => $active]);
    }

    public function test_sections_are_listed_live_and_hidden_sections_are_skipped(): void
    {
        $this->section('grills', 'المشاوي', true, 1);
        $this->section('sandwiches', 'السندوتشات', false, 2);

        $reply = $this->ask('ايه الأقسام عندكم؟');
        $this->assertStringContainsString('المشاوي', $reply['reply']);
        $this->assertStringNotContainsString('السندوتشات', $reply['reply']);
        $this->assertSame('/menu', $reply['link']);

        // A new section appears at once, without a code change.
        $this->section('salads', 'السلطات والمقبلات', true, 3);
        $this->assertStringContainsString('السلطات والمقبلات', $this->ask('الاقسام')['reply']);
    }

    public function test_section_question_lists_its_dishes_with_live_prices(): void
    {
        $grills = $this->section('grills', 'المشاوي');
        $product = Product::create([
            'category_id' => $grills->id, 'name' => 'كفتة مشوية', 'description' => 'كفتة على الفحم',
            'price' => 80, 'is_available' => true, 'is_featured' => false,
        ]);

        $reply = $this->ask('بكام المشاوي؟');
        $this->assertStringContainsString('كفتة مشوية', $reply['reply']);
        $this->assertStringContainsString('80.00', $reply['reply']);
        $this->assertSame('/menu/grills', $reply['link']);

        // The price changes in the admin panel, the assistant answers with the new price.
        $product->update(['price' => 95]);
        $this->assertStringContainsString('95.00', $this->ask('المشاوي')['reply']);
    }

    public function test_unavailable_dishes_are_not_listed(): void
    {
        $grills = $this->section('grills', 'المشاوي');
        Product::create(['category_id' => $grills->id, 'name' => 'Lamb Chops', 'price' => 150, 'is_available' => false, 'is_featured' => false]);

        $reply = $this->ask('grills');
        $this->assertStringNotContainsString('Lamb Chops', $reply['reply']);
    }

    public function test_reply_language_follows_the_question(): void
    {
        $this->section('grills', 'المشاوي');
        $this->assertTrue(\App\Services\AiRestaurantAssistant::isArabic($this->ask('المشاوي')['reply']));
        $this->assertFalse(\App\Services\AiRestaurantAssistant::isArabic($this->ask('what sections do you have?')['reply']));
    }
}
