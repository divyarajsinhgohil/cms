<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * For a feature that is not yet open to every role: users with one of the given roles reach
 * the real page; everyone else gets a friendly "Coming soon" page, and nothing is changed
 * (POST requests are not run either). Use it after `auth`:
 *
 *     Route::get('/hostels', ...)->middleware('soon:management,staff');
 */
class ShowComingSoonUnlessRole
{
    /** Title, icon and message per feature, chosen by route name prefix. */
    private const FEATURES = [
        'hostels.' => [
            'Hostel',
            'fa-solid fa-hotel',
            'Soon you will be able to see your hostel room details and request an outpass online from here.',
        ],
        'whatsapp.' => [
            'WhatsApp Messaging',
            'fa-brands fa-whatsapp',
            'Soon you will be able to send WhatsApp messages to students and parents from your own account. Until then, the college office can send messages for you.',
        ],
        'admissions.import' => [
            'Bulk Student Import',
            'fa-solid fa-file-csv',
            'Importing many students at once from a CSV file will be available to faculty soon. Until then, the college office can import students for you.',
        ],
    ];

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if ($request->user() && in_array($request->user()->role, $roles, true)) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => 'This feature is coming soon for your role.'], 403);
        }

        [$title, $icon, $message] = $this->featureFor((string) $request->route()?->getName());

        return response()->view('coming-soon', compact('title', 'icon', 'message'));
    }

    private function featureFor(string $routeName): array
    {
        foreach (self::FEATURES as $prefix => $feature) {
            if (str_starts_with($routeName, $prefix)) {
                return $feature;
            }
        }

        return ['This feature', 'fa-solid fa-rocket', 'This section is being prepared and will be available to you soon.'];
    }
}
