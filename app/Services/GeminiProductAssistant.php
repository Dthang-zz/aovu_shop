<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SupportConversation;
use App\Models\SupportMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiProductAssistant
{
    public function reply(SupportConversation $conversation, string $customerMessage): ?string
    {
        $apiKey = (string) config('services.gemini.api_key');

        if ($apiKey === '') {
            Log::warning('Gemini AI chưa được cấu hình.');

            return null;
        }

        $model = (string) config('services.gemini.model', 'gemini-2.5-flash');
        $baseUrl = rtrim((string) config('services.gemini.base_url'), '/');

        $contents = $conversation->messages()
            ->latest('id')
            ->limit(20)
            ->get()
            ->reverse()
            ->map(function (SupportMessage $message): array {
                if ($message->sender_type === SupportMessage::SENDER_CUSTOMER) {
                    return [
                        'role' => 'user',
                        'parts' => [['text' => $message->body]],
                    ];
                }

                return [
                    'role' => 'model',
                    'parts' => [['text' => $message->body]],
                ];
            })
            ->values()
            ->all();

        $products = Product::query()
            ->where('trang_thai', true)
            ->with('category')
            ->orderByDesc('noi_bat')
            ->orderByDesc('da_ban')
            ->limit(30)
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->ten_san_pham,
                'code' => $product->ma_san_pham,
                'price' => (int) $product->gia_san_pham,
                'sale_price' => (int) ($product->gia_khuyen_mai ?? 0),
                'stock' => (int) $product->so_luong_ton,
                'category' => $product->category?->ten_danh_muc,
                'material' => $product->chat_lieu,
            ])
            ->all();

        $systemPrompt = implode("\n", [
            'Bạn là trợ lý tư vấn thời trang của AOVU Shop.',
            'Trả lời bằng tiếng Việt, ngắn gọn, thân thiện và chính xác.',
            'Chỉ gợi ý sản phẩm có trong danh mục bên dưới.',
            'Không bịa giá, mã sản phẩm, tình trạng kho hoặc ưu đãi.',
            'Nếu khách hỏi ngoài phạm vi thời trang hoặc sản phẩm, hãy lịch sự hướng họ đến bộ phận hỗ trợ.',
            'Có thể đề xuất tối đa 3 sản phẩm phù hợp và nêu lý do ngắn gọn.',
            'Danh mục sản phẩm đang bán:',
            json_encode($products, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $apiKey,
            ])
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post("{$baseUrl}/v1beta/models/{$model}:generateContent", [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemPrompt]],
                    ],
                    'contents' => $contents ?: [[
                        'role' => 'user',
                        'parts' => [['text' => $customerMessage]],
                    ]],
                    'generationConfig' => [
                        'temperature' => 0.7,
                        'maxOutputTokens' => 500,
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('Gemini AI trả về lỗi.', [
                    'status' => $response->status(),
                    'body' => $response->json('error.message'),
                ]);

                return null;
            }

            $text = trim(collect($response->json('candidates.0.content.parts', []))
                ->pluck('text')
                ->filter(fn ($part) => is_string($part) && trim($part) !== '')
                ->implode("\n")
            );

            return $text !== '' ? $text : null;
        } catch (ConnectionException $exception) {
            Log::warning('Không thể kết nối Gemini AI.', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }
}
