<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Support\Search;
use Illuminate\Http\Request;

class SubscriberController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:120']);

        $query = NewsletterSubscriber::with('user')->latest();

        if ($request->filled('search')) {
            $query->where('email', 'like', Search::contains($request->input('search')));
        }

        $subscribers = $query->get();

        return response()->json([
            'data' => $subscribers->map(fn ($s) => [
                'id' => $s->id,
                'email' => $s->email,
                'locale' => $s->locale,
                'customer' => $s->user?->name,
                'date' => $s->created_at->format('Y-m-d H:i'),
            ]),
            'stats' => [
                'total' => NewsletterSubscriber::count(),
                'this_month' => NewsletterSubscriber::where('created_at', '>=', now()->startOfMonth())->count(),
                'arabic' => NewsletterSubscriber::where('locale', 'ar')->count(),
            ],
        ]);
    }

    public function destroy(NewsletterSubscriber $subscriber)
    {
        $subscriber->delete();

        return response()->json(['message' => __('Removed from the list.')]);
    }

    // Download all emails as a CSV file (to import into Mailchimp, Brevo...).
    public function export()
    {
        $rows = NewsletterSubscriber::orderBy('created_at')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['email', 'language', 'subscribed_at']);
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'safeCell'], [$row->email, $row->locale, $row->created_at->toDateTimeString()]));
            }
            fclose($out);
        }, 'salla-subscribers-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }

    // Excel and Sheets run a cell that starts with = + - @ (or a tab / return) as a formula: an apostrophe keeps it plain text.
    private static function safeCell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
