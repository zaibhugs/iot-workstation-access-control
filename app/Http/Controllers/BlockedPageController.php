<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BlockedPageController extends Controller
{
    public function show(Request $request)
    {
        $settings = DB::table('system_settings')
            ->whereIn('key', ['blocked_page_title', 'blocked_page_message'])
            ->pluck('value', 'key');

        $title = trim((string) ($settings['blocked_page_title'] ?? ''));
        $message = trim((string) ($settings['blocked_page_message'] ?? ''));
        $domain = trim((string) $request->query('domain', ''));

        // Only show a clean domain label.
        if ($domain !== '' && ! preg_match('/^[a-z0-9.-]+$/i', $domain)) {
            $domain = '';
        }

        return response()
            ->view('blocked', [
                'title' => $title !== '' ? $title : 'Access Blocked',
                'message' => $message !== '' ? $message : 'The website you’re trying to access may be restricted or may violate acceptable use guidelines.',
                'domain' => $domain,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
