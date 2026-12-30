<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\SentMail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class MailController extends Controller
{
    public function index(Request $request): View
    {
        $type = (string) $request->query('type', '');
        if (! array_key_exists($type, SentMail::TYPE_LABELS)) {
            $type = '';
        }

        $query = SentMail::query()->with('order');

        if ($type !== '') {
            $query->where('type', $type);
        }

        $mails = $query
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('staff.mails.index', [
            'mails' => $mails,
            'type' => $type,
            'typeLabels' => SentMail::TYPE_LABELS,
        ]);
    }
}
