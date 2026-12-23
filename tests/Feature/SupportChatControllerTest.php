<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\SupportConversation;
use App\Models\SupportMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SupportChatControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_start_a_conversation_and_poll_new_messages(): void
    {
        $this->withSession(['support_chat_token' => 'customer-session-token']);

        $response = $this->postJson(route('support-chat.store'), [
            'name' => 'Nguyễn Minh Anh',
            'email' => 'minhanh@example.test',
            'message' => 'Tôi muốn hỏi về đơn hàng.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('conversation.status', SupportConversation::STATUS_OPEN)
            ->assertJsonPath('messages.0.body', 'Tôi muốn hỏi về đơn hàng.');

        $conversation = SupportConversation::query()->firstOrFail();
        $this->assertDatabaseHas('support_conversations', [
            'id' => $conversation->id,
            'visitor_token_hash' => hash('sha256', 'customer-session-token'),
            'customer_name' => 'Nguyễn Minh Anh',
            'customer_email' => 'minhanh@example.test',
            'status' => SupportConversation::STATUS_OPEN,
        ]);

        $this->getJson(route('support-chat.index', ['after_id' => 0]))
            ->assertOk()
            ->assertJsonPath('conversation.id', $conversation->id)
            ->assertJsonPath('messages.0.body', 'Tôi muốn hỏi về đơn hàng.');
    }

    public function test_customer_cannot_read_another_session_conversation(): void
    {
        $conversation = SupportConversation::factory()->create([
            'visitor_token_hash' => hash('sha256', 'first-customer-token'),
        ]);
        $conversation->messages()->create([
            'sender_type' => 'customer',
            'body' => 'Thông tin riêng của khách thứ nhất.',
        ]);
        $this->withSession(['support_chat_token' => 'different-customer-token']);

        $this->getJson(route('support-chat.index'))
            ->assertOk()
            ->assertJsonPath('conversation', null)
            ->assertJsonCount(0, 'messages');
    }

    public function test_customer_must_provide_a_name_to_start_chat(): void
    {
        $this->postJson(route('support-chat.store'), [
            'message' => 'Tôi cần hỗ trợ.',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('name')
            ->assertJsonPath('errors.name.0', 'Vui lòng nhập tên của bạn để bắt đầu trò chuyện.');

        $this->assertDatabaseCount('support_conversations', 0);
        $this->assertDatabaseCount('support_messages', 0);
    }

    public function test_customer_must_provide_a_nonempty_message(): void
    {
        $this->postJson(route('support-chat.store'), [
            'name' => 'Nguyễn Minh Anh',
            'message' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('message')
            ->assertJsonPath('errors.message.0', 'Vui lòng nhập nội dung tin nhắn.');

        $this->assertDatabaseCount('support_conversations', 0);
        $this->assertDatabaseCount('support_messages', 0);
    }

    public function test_customer_receives_gemini_ai_reply(): void
    {
        config([
            'services.gemini.api_key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-test',
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-test:generateContent' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => 'Bạn có thể thử Áo sơ mi Linen AOVU, chất liệu thoáng mát.',
                        ]],
                    ],
                ]],
            ]),
        ]);

        $this->withSession(['support_chat_token' => 'gemini-customer-token'])
            ->postJson(route('support-chat.store'), [
                'name' => 'Nguyễn An',
                'message' => 'Gợi ý áo mặc mùa hè.',
            ])
            ->assertCreated()
            ->assertJsonPath('messages.1.sender_type', SupportMessage::SENDER_AI)
            ->assertJsonPath('messages.1.sender_name', 'Trợ lý AOVU AI')
            ->assertJsonPath('messages.1.body', 'Bạn có thể thử Áo sơ mi Linen AOVU, chất liệu thoáng mát.');

        $this->assertDatabaseHas('support_messages', [
            'sender_type' => SupportMessage::SENDER_AI,
            'sender_name' => 'Trợ lý AOVU AI',
            'body' => 'Bạn có thể thử Áo sơ mi Linen AOVU, chất liệu thoáng mát.',
        ]);

        Http::assertSent(fn ($request): bool => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-test:generateContent'
            && $request->hasHeader('x-goog-api-key', 'test-gemini-key')
        );
    }

    public function test_gemini_receives_catalog_policies_and_previous_messages(): void
    {
        config([
            'services.gemini.api_key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-test',
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com',
        ]);
        $category = Category::query()->create([
            'ten_danh_muc' => 'Áo thun',
            'trang_thai' => true,
        ]);
        $product = Product::query()->create([
            'ma_san_pham' => 'AO-TEST-01',
            'ten_san_pham' => 'Áo thun Cotton AOVU',
            'gia_san_pham' => 320000,
            'gia_khuyen_mai' => 290000,
            'so_luong_ton' => 0,
            'mo_ta' => 'Áo cotton thoáng mát.',
            'chat_lieu' => 'Cotton 100%',
            'danh_muc_id' => $category->id,
            'noi_bat' => true,
            'trang_thai' => true,
        ]);
        $product->variants()->create([
            'sku' => 'AO-TEST-01-BLK-L',
            'color' => 'Đen',
            'size' => 'L',
            'price' => 310000,
            'stock' => 4,
            'status' => 'active',
            'attribute_values' => ['Màu sắc' => 'Đen', 'Kích thước' => 'L'],
        ]);
        $product->variants()->create([
            'sku' => 'AO-TEST-01-BLK-XL',
            'color' => 'Đen',
            'size' => 'XL',
            'price' => 310000,
            'stock' => 0,
            'status' => 'active',
            'attribute_values' => ['Màu sắc' => 'Đen', 'Kích thước' => 'XL'],
        ]);
        DB::table('settings')->updateOrInsert(
            ['key' => 'ai_size_guide'],
            ['value' => 'Size L: 170–180 cm, 65–75 kg.', 'group' => 'ai_support', 'created_at' => now(), 'updated_at' => now()]
        );
        DB::table('settings')->updateOrInsert(
            ['key' => 'ai_return_policy'],
            ['value' => 'Đổi size trong 7 ngày.', 'group' => 'ai_support', 'created_at' => now(), 'updated_at' => now()]
        );
        DB::table('settings')->updateOrInsert(
            ['key' => 'ai_delivery_time'],
            ['value' => 'Giao nội thành trong 1–2 ngày.', 'group' => 'ai_support', 'created_at' => now(), 'updated_at' => now()]
        );
        DB::table('settings')->updateOrInsert(
            ['key' => 'shipping_fee'],
            ['value' => '28000', 'group' => 'shipping', 'created_at' => now(), 'updated_at' => now()]
        );
        DB::table('settings')->updateOrInsert(
            ['key' => 'free_shipping_threshold'],
            ['value' => '500000', 'group' => 'shipping', 'created_at' => now(), 'updated_at' => now()]
        );
        DB::table('settings')->updateOrInsert(
            ['key' => 'store_hotline'],
            ['value' => '1900 1234', 'group' => 'general', 'created_at' => now(), 'updated_at' => now()]
        );

        $conversation = SupportConversation::factory()->create([
            'visitor_token_hash' => hash('sha256', 'follow-up-token'),
        ]);
        $conversation->messages()->create([
            'sender_type' => SupportMessage::SENDER_CUSTOMER,
            'body' => 'Em tư vấn giúp anh mẫu áo này.',
        ]);
        $conversation->messages()->create([
            'sender_type' => SupportMessage::SENDER_AI,
            'sender_name' => 'Trợ lý AOVU AI',
            'body' => 'Mẫu Áo thun Cotton AOVU đang có sẵn.',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-test:generateContent' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Mẫu này có size L ạ.']]],
                ]],
            ]),
        ]);

        $this->withSession(['support_chat_token' => 'follow-up-token'])
            ->postJson(route('support-chat.store'), [
                'message' => 'Mẫu đó có size L không?',
            ])
            ->assertCreated()
            ->assertJsonPath('messages.1.body', 'Mẫu này có size L ạ.');

        Http::assertSent(function ($request) use ($product): bool {
            $payload = $request->data();
            $instruction = data_get($payload, 'systemInstruction.parts.0.text', '');
            $history = collect(data_get($payload, 'contents', []))
                ->pluck('parts.0.text')
                ->all();

            return str_contains($instruction, 'Áo thun Cotton AOVU')
                && str_contains($instruction, 'Áo thun')
                && str_contains($instruction, 'Cotton 100%')
                && str_contains($instruction, '310000')
                && str_contains($instruction, 'Size L: 170–180 cm, 65–75 kg.')
                && str_contains($instruction, 'Đổi size trong 7 ngày.')
                && str_contains($instruction, 'Giao nội thành trong 1–2 ngày.')
                && str_contains($instruction, '28.000 VNĐ')
                && str_contains($instruction, '500.000 VNĐ')
                && str_contains($instruction, '1900 1234')
                && str_contains($instruction, 'XL')
                && str_contains($instruction, 'hết hàng')
                && str_contains($instruction, route('shop.products.show', $product))
                && in_array('Em tư vấn giúp anh mẫu áo này.', $history, true)
                && in_array('Mẫu Áo thun Cotton AOVU đang có sẵn.', $history, true)
                && in_array('Mẫu đó có size L không?', $history, true);
        });
    }

    public function test_chat_falls_back_when_gemini_api_key_is_missing(): void
    {
        config(['services.gemini.api_key' => null]);
        Http::preventStrayRequests();

        $this->withSession(['support_chat_token' => 'no-ai-key-token'])
            ->postJson(route('support-chat.store'), [
                'name' => 'Nguyễn Bình',
                'message' => 'Tôi cần tư vấn.',
            ])
            ->assertCreated()
            ->assertJsonPath('messages.1.sender_type', SupportMessage::SENDER_AI)
            ->assertJsonPath('messages.1.body', 'Em chưa thể trả lời ngay lúc này. Anh/chị vui lòng thử lại sau hoặc gửi tin nhắn để đội ngũ AOVU hỗ trợ ạ.');

        Http::assertNothingSent();
    }

    public function test_chat_falls_back_when_gemini_returns_an_api_error(): void
    {
        config([
            'services.gemini.api_key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-test',
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-test:generateContent' => Http::response([
                'error' => ['message' => 'Rate limit exceeded.'],
            ], 429),
        ]);

        $this->withSession(['support_chat_token' => 'gemini-api-error-token'])
            ->postJson(route('support-chat.store'), [
                'name' => 'Nguyễn Bình',
                'message' => 'Tôi cần tư vấn.',
            ])
            ->assertCreated()
            ->assertJsonPath('messages.1.sender_type', SupportMessage::SENDER_AI)
            ->assertJsonPath('messages.1.body', 'Em chưa thể trả lời ngay lúc này. Anh/chị vui lòng thử lại sau hoặc gửi tin nhắn để đội ngũ AOVU hỗ trợ ạ.');

        Http::assertSent(fn ($request): bool => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-test:generateContent');
    }

    public function test_chat_falls_back_when_gemini_connection_fails(): void
    {
        config([
            'services.gemini.api_key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-test',
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-test:generateContent' => Http::failedConnection(),
        ]);

        $this->withSession(['support_chat_token' => 'failed-gemini-token'])
            ->postJson(route('support-chat.store'), [
                'name' => 'Nguyễn Bình',
                'message' => 'Tôi cần tư vấn.',
            ])
            ->assertCreated()
            ->assertJsonPath('messages.1.sender_type', SupportMessage::SENDER_AI)
            ->assertJsonPath('messages.1.body', 'Em chưa thể trả lời ngay lúc này. Anh/chị vui lòng thử lại sau hoặc gửi tin nhắn để đội ngũ AOVU hỗ trợ ạ.');
    }
}
