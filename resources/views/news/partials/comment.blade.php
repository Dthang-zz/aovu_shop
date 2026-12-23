<div class="comment-item">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:6px">
        <div class="comment-author">
            <strong>{{ $comment->author_name ?: ($comment->account?->ho_ten ?: 'Thành viên AOVU') }}</strong>
            @if ($comment->is_admin)
                <span class="comment-admin-badge">Quản trị viên</span>
            @endif
        </div>
        <small style="color:#8a94a6;font-size:11px;white-space:nowrap">{{ $comment->created_at?->format('d/m/Y H:i') }}</small>
    </div>
    <p class="comment-content">{{ $comment->content }}</p>

    @auth
        <div class="comment-actions">
            <details class="comment-action">
                <summary>Trả lời</summary>
                <form method="POST" action="{{ route('news.comments.reply', [$article->slug, $comment->id]) }}">
                    @csrf
                    <textarea name="content" rows="2" maxlength="2000" class="comment-input" placeholder="Nội dung trả lời..." required></textarea>
                    <button type="submit" class="comment-btn">Gửi trả lời</button>
                </form>
            </details>

            @if (auth()->id() === $comment->tai_khoan_id)
                <details class="comment-action">
                    <summary>Chỉnh sửa</summary>
                    <form method="POST" action="{{ route('news.comments.update', [$article->slug, $comment->id]) }}">
                        @csrf
                        @method('PATCH')
                        <textarea name="content" rows="2" maxlength="2000" class="comment-input" required>{{ $comment->content }}</textarea>
                        <button type="submit" class="comment-btn">Lưu chỉnh sửa</button>
                    </form>
                </details>

                <form method="POST" action="{{ route('news.comments.destroy', [$article->slug, $comment->id]) }}" onsubmit="return confirm('Bạn có chắc muốn xóa bình luận này và các trả lời bên dưới?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-link btn-sm p-0 text-danger">Xóa</button>
                </form>
            @endif
        </div>
    @endauth

    @if ($comment->replies->where('status', true)->isNotEmpty())
        <div class="comment-replies">
            @foreach ($comment->replies->where('status', true) as $reply)
                @include('news.partials.comment', ['comment' => $reply, 'article' => $article])
            @endforeach
        </div>
    @endif
</div>
