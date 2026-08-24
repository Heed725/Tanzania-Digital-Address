<?php

namespace App\Http\Controllers;

use App\Models\SmsMessage;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSmsController extends Controller
{
    public function index(Request $request): View
    {
        $query = SmsMessage::query();
        $status = $request->string('status', 'all')->toString();
        $type = $request->string('type', 'all')->toString();
        if (in_array($status, SmsMessage::STATUSES, true)) $query->where('status', $status);
        if (in_array($type, SmsMessage::TYPES, true)) $query->where('message_type', $type);
        return view('admin.sms.index', ['messages' => $query->latest()->paginate(20)->withQueryString(), 'status' => $status, 'type' => $type, 'types' => SmsMessage::TYPES]);
    }

    public function show(SmsMessage $smsMessage): View
    {
        return view('admin.sms.show', compact('smsMessage'));
    }
}
