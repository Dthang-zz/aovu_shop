<?php

namespace Tests\Feature;

use App\Models\SupportConversation;
use App\Models\SupportMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertJsonPath('messages.1.body', 'Trợ lý AI đang chưa sẵn sàng. Bạn vẫn có thể gửi tin nhắn để đội ngũ AOVU hỗ trợ trực tiếp.');

        Http::assertNothingSent();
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
            ->assertJsonPath('messages.1.body', 'Trợ lý AI đang chưa sẵn sàng. Bạn vẫn có thể gửi tin nhắn để đội ngũ AOVU hỗ trợ trực tiếp.');
    }
}
