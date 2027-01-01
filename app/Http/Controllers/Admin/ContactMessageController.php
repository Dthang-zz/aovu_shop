<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ContactReplyMail;
use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class ContactMessageController extends Controller
{
    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));

        $messages = Schema::hasTable('contact_messages')
            ? ContactMessage::query()
                ->when($status !== '', fn ($q) => $q->where('status', $status))
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString()
            : collect();

        return view('admin.contacts.index', [
            'messages' => $messages,
            'status' => $status,
        ]);
    }

    public function show(ContactMessage $contact): View
    {
        $contact->load(['taiKhoan', 'repliedBy']);

        return view('admin.contacts.show', [
            'contact' => $contact,
        ]);
    }

    public function update(Request $request, ContactMessage $contact): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,replied,resolved'],
            'reply_message' => ['nullable', 'string', 'max:5000'],
        ]);

        $replyMessage = trim((string) ($validated['reply_message'] ?? ''));
        $nextStatus = $validated['status'];

        if ($replyMessage !== '' && $nextStatus === 'pending') {
            $nextStatus = 'replied';
        }

        $updateData = ['status' => $nextStatus];
        if ($replyMessage !== '' && Schema::hasColumn('contact_messages', 'reply_message')) {
            $updateData['reply_message'] = $replyMessage;
            $updateData['replied_at'] = now();
            $updateData['replied_by'] = Auth::id();
        }

        $contact->update($updateData);

        if ($replyMessage !== '' && ! empty($contact->email)) {
            try {
                Mail::to((string) $contact->email)->send(new ContactReplyMail($contact, $replyMessage));
            } catch (\Throwable $e) {
                Log::warning('Không thể gửi email phản hồi liên hệ.', [
                    'contact_id' => $contact->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $message = $replyMessage !== ''
            ? 'Đã gửi email phản hồi và cập nhật liên hệ #'.$contact->id.'.'
            : 'Đã cập nhật trạng thái liên hệ #'.$contact->id.'.';

        if ($request->headers->has('referer')) {
            return redirect()->back()->with('success', $message);
        }

        return redirect()
            ->route('admin.contacts.index')
            ->with('success', $message);
    }
}
