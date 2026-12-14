<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function update(Request $request, ContactMessage $contact): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,replied,resolved'],
        ]);

        $contact->update(['status' => $validated['status']]);

        return redirect()
            ->route('admin.contacts.index')
            ->with('success', 'Đã cập nhật trạng thái liên hệ #'.$contact->id.'.');
    }
}
