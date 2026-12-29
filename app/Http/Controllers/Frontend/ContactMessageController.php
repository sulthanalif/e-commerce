<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContactMessageRequest;
use App\Services\ContactMessageService;

class ContactMessageController extends Controller
{
    public function store(ContactMessageRequest $request, ContactMessageService $service)
    {
        if (! $service->send($request->validated())) {
            return back()->withErrors(['form' => 'Pesan belum bisa dikirim. Hubungi kami lewat WhatsApp dulu, ya.']);
        }

        return back()->with('success', 'Pesan terkirim.');
    }
}
