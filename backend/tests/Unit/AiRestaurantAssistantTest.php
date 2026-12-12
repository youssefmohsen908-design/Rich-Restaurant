<?php

namespace Tests\Unit;

use App\Services\AiRestaurantAssistant;
use Tests\TestCase;

class AiRestaurantAssistantTest extends TestCase
{
    private AiRestaurantAssistant $assistant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assistant = new AiRestaurantAssistant();
    }

    public function test_arabic_and_english_greetings_are_answered_in_the_same_language(): void
    {
        $ar = $this->assistant->reply('السلام عليكم');
        $en = $this->assistant->reply('hello');
        $this->assertStringContainsString('أهلاً بك', $ar['reply']);
        $this->assertStringContainsString('Welcome to Rich', $en['reply']);
        $this->assertTrue($ar['local']);
        $this->assertFalse(AiRestaurantAssistant::isArabic($en['reply']));
    }

    public function test_restaurant_sections_return_their_menu_links(): void
    {
        $this->assertSame('/menu/grills', $this->assistant->reply('عايز مشاوي')['link']);
        $this->assertSame('/menu/salads', $this->assistant->reply('show me salads')['link']);
        $this->assertSame('/menu/hot-drinks', $this->assistant->reply('عايز قهوة')['link']);
        $this->assertSame('/menu/cold-drinks', $this->assistant->reply('cold drinks')['link']);
        $this->assertSame('/menu/sandwiches', $this->assistant->reply('سندوتشات')['link']);
    }

    public function test_menu_and_order_navigation_links_are_available(): void
    {
        $this->assertSame('/menu', $this->assistant->reply('show me the menu')['link']);
        $this->assertSame('/cart', $this->assistant->reply('open my cart')['link']);
        $this->assertSame('/checkout', $this->assistant->reply('checkout')['link']);
        $this->assertSame('/profile/orders', $this->assistant->reply('my orders')['link']);
        $this->assertSame('/contact', $this->assistant->reply('contact details')['link']);
    }

    public function test_about_and_complaints_are_supported(): void
    {
        $this->assertSame('/about', $this->assistant->reply('من نحن')['link']);
        $this->assertSame('/complaints', $this->assistant->reply('I have a complaint')['link']);
    }

    public function test_price_response_does_not_invent_a_price(): void
    {
        $result = $this->assistant->reply('بكام؟');
        $this->assertSame('/menu', $result['link']);
        $this->assertStringContainsString('الأسعار المعتمدة', $result['reply']);
    }

    public function test_unknown_question_gets_a_safe_restaurant_scope_reply(): void
    {
        $result = $this->assistant->reply('What is the capital of France?');
        $this->assertNull($result['link']);
        $this->assertStringContainsString('Rich menu', $result['reply']);
    }

    public function test_language_detection_works_for_arabic_and_english(): void
    {
        $this->assertTrue(AiRestaurantAssistant::isArabic('أهلاً'));
        $this->assertFalse(AiRestaurantAssistant::isArabic('hello'));
    }
}
