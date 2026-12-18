<?php

namespace Tests\Feature;

use App\Models\ChucVu;
use App\Models\NewsArticle;
use App\Models\NewsComment;
use App\Models\TaiKhoan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsCommentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_submit_comment_and_customer_comments_wait_for_approval(): void
    {
        $article = $this->createArticle();

        $this->post(route('news.comments.store', $article->slug), [
            'content' => 'Bình luận của khách.',
        ])->assertRedirect(route('login'));

        $customer = $this->createAccount('commenter@example.test', 'Khách hàng');
        $this->actingAs($customer)
            ->post(route('news.comments.store', $article->slug), [
                'content' => 'Bình luận chờ duyệt.',
            ])
            ->assertRedirect(route('news.show', $article->slug).'#comments');

        $this->assertDatabaseHas('news_comments', [
            'news_article_id' => $article->id,
            'tai_khoan_id' => $customer->id,
            'parent_id' => null,
            'content' => 'Bình luận chờ duyệt.',
            'status' => NewsComment::STATUS_HIDDEN,
        ]);

        $this->get(route('news.show', $article->slug))
            ->assertOk()
            ->assertDontSee('Bình luận chờ duyệt.');
    }

    public function test_public_article_shows_only_approved_nested_comments(): void
    {
        $article = $this->createArticle();
        $customer = $this->createAccount('thread@example.test', 'Người đọc');
        $parent = $this->createComment($article, $customer, [
            'content' => 'Bình luận cha được duyệt.',
        ]);
        $reply = $this->createComment($article, $customer, [
            'parent_id' => $parent->id,
            'content' => 'Câu trả lời được duyệt.',
        ]);
        $this->createComment($article, $customer, [
            'parent_id' => $reply->id,
            'content' => 'Câu trả lời ở cấp sâu hơn.',
        ]);
        $this->createComment($article, $customer, [
            'parent_id' => $parent->id,
            'content' => 'Câu trả lời đang chờ.',
            'status' => NewsComment::STATUS_HIDDEN,
        ]);
        $this->createComment($article, $customer, [
            'content' => 'Bình luận cha đang chờ.',
            'status' => NewsComment::STATUS_HIDDEN,
        ]);
        $this->createComment($article, $customer, [
            'content' => '<script>alert("xss")</script>',
        ]);

        $this->get(route('news.show', $article->slug))
            ->assertOk()
            ->assertSee('Bình luận cha được duyệt.')
            ->assertSee('Câu trả lời được duyệt.')
            ->assertSee('Câu trả lời ở cấp sâu hơn.')
            ->assertSee('comment-replies', false)
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertDontSee('Câu trả lời đang chờ.')
            ->assertDontSee('Bình luận cha đang chờ.');
    }

    public function test_customer_cannot_submit_an_empty_comment(): void
    {
        $article = $this->createArticle();
        $customer = $this->createAccount('validation@example.test', 'Người gửi');

        $this->actingAs($customer)
            ->from(route('news.show', $article->slug))
            ->post(route('news.comments.store', $article->slug), [
                'content' => '   ',
            ])
            ->assertRedirect(route('news.show', $article->slug))
            ->assertSessionHasErrors([
                'content' => 'Vui lòng nhập nội dung bình luận.',
            ]);

        $this->assertDatabaseCount('news_comments', 0);
    }

    public function test_customer_cannot_submit_a_comment_over_2000_characters(): void
    {
        $article = $this->createArticle();
        $customer = $this->createAccount('length@example.test', 'Người gửi');

        $this->actingAs($customer)
            ->from(route('news.show', $article->slug))
            ->post(route('news.comments.store', $article->slug), [
                'content' => str_repeat('a', 2001),
            ])
            ->assertRedirect(route('news.show', $article->slug))
            ->assertSessionHasErrors([
                'content' => 'Bình luận không vượt quá 2000 ký tự.',
            ]);

        $this->assertDatabaseCount('news_comments', 0);
    }

    public function test_customer_can_reply_edit_and_delete_only_their_own_comments(): void
    {
        $article = $this->createArticle();
        $owner = $this->createAccount('owner@example.test', 'Chủ bình luận');
        $otherCustomer = $this->createAccount('other@example.test', 'Người khác');
        $comment = $this->createComment($article, $owner);

        $this->actingAs($otherCustomer)
            ->patch(route('news.comments.update', [$article->slug, $comment->id]), [
                'content' => 'Sửa trái phép.',
            ])
            ->assertForbidden();

        $this->actingAs($otherCustomer)
            ->delete(route('news.comments.destroy', [$article->slug, $comment->id]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('news.comments.reply', [$article->slug, $comment->id]), [
                'content' => 'Trả lời của chủ bình luận.',
            ])
            ->assertRedirect(route('news.show', $article->slug).'#comments');

        $reply = NewsComment::query()->where('parent_id', $comment->id)->firstOrFail();
        $this->assertDatabaseHas('news_comments', [
            'id' => $reply->id,
            'status' => NewsComment::STATUS_HIDDEN,
            'is_admin' => 0,
        ]);

        $this->actingAs($owner)
            ->patch(route('news.comments.update', [$article->slug, $comment->id]), [
                'content' => 'Nội dung đã chỉnh sửa.',
            ])
            ->assertRedirect(route('news.show', $article->slug).'#comments');

        $this->assertDatabaseHas('news_comments', [
            'id' => $comment->id,
            'content' => 'Nội dung đã chỉnh sửa.',
            'status' => NewsComment::STATUS_HIDDEN,
        ]);

        $this->actingAs($owner)
            ->delete(route('news.comments.destroy', [$article->slug, $comment->id]))
            ->assertRedirect(route('news.show', $article->slug).'#comments');

        $this->assertDatabaseMissing('news_comments', ['id' => $comment->id]);
        $this->assertDatabaseMissing('news_comments', ['id' => $reply->id]);
    }

    public function test_admin_can_filter_moderate_reply_and_delete_comment_threads(): void
    {
        $article = $this->createArticle();
        $otherArticle = $this->createArticle('Bài viết khác', 'bai-viet-khac');
        $customer = $this->createAccount('moderation@example.test', 'Người gửi');
        $pendingComment = $this->createComment($article, $customer, [
            'content' => 'Nội dung cần tìm trong bình luận.',
            'status' => NewsComment::STATUS_HIDDEN,
        ]);
        $this->createComment($otherArticle, $customer, [
            'content' => 'Nội dung cần tìm ở bài khác.',
            'status' => NewsComment::STATUS_HIDDEN,
        ]);

        $admin = $this->createAccount('admin-comments@example.test', 'Quản trị viên', 'Admin');
        $this->actingAs($admin)
            ->get(route('admin.news-comments.index', [
                'q' => 'cần tìm',
                'status' => '0',
                'article_id' => $article->id,
            ]))
            ->assertOk()
            ->assertSee('Nội dung cần tìm trong bình luận.')
            ->assertDontSee('Nội dung cần tìm ở bài khác.');

        $this->patch(route('admin.news-comments.status', $pendingComment), [
            'status' => NewsComment::STATUS_VISIBLE,
        ])->assertRedirect();

        $this->assertDatabaseHas('news_comments', [
            'id' => $pendingComment->id,
            'status' => NewsComment::STATUS_VISIBLE,
        ]);

        $this->post(route('admin.news-comments.reply', $pendingComment), [
            'content' => 'Phản hồi chính thức từ cửa hàng.',
        ])->assertRedirect();

        $adminReply = NewsComment::query()->where('parent_id', $pendingComment->id)->firstOrFail();
        $this->assertDatabaseHas('news_comments', [
            'id' => $adminReply->id,
            'status' => NewsComment::STATUS_VISIBLE,
            'is_admin' => 1,
        ]);

        $this->get(route('news.show', $article->slug))
            ->assertOk()
            ->assertSee('Phản hồi chính thức từ cửa hàng.')
            ->assertSee('Quản trị viên');

        $this->delete(route('admin.news-comments.destroy', $pendingComment))
            ->assertRedirect();

        $this->assertDatabaseMissing('news_comments', ['id' => $pendingComment->id]);
        $this->assertDatabaseMissing('news_comments', ['id' => $adminReply->id]);
    }

    public function test_customer_cannot_access_admin_comment_management(): void
    {
        $customer = $this->createAccount('no-admin@example.test', 'Khách hàng');

        $this->actingAs($customer)
            ->get(route('admin.news-comments.index'))
            ->assertForbidden();
    }

    private function createArticle(
        string $title = 'Bài viết về bình luận',
        string $slug = 'bai-viet-ve-binh-luan'
    ): NewsArticle {
        return NewsArticle::query()->create([
            'title' => $title,
            'slug' => $slug,
            'content' => 'Nội dung bài viết.',
            'status' => NewsArticle::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);
    }

    private function createAccount(string $email, string $name, string $roleName = 'Khách hàng'): TaiKhoan
    {
        $role = ChucVu::query()->firstOrCreate(['ten_chuc_vu' => $roleName]);

        return TaiKhoan::query()->create([
            'ho_ten' => $name,
            'email' => $email,
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $role->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);
    }

    private function createComment(NewsArticle $article, TaiKhoan $account, array $attributes = []): NewsComment
    {
        return NewsComment::query()->create(array_merge([
            'news_article_id' => $article->id,
            'tai_khoan_id' => $account->id,
            'author_name' => $account->ho_ten,
            'content' => 'Bình luận mặc định.',
            'status' => NewsComment::STATUS_VISIBLE,
            'is_admin' => false,
        ], $attributes));
    }
}
