<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * XML sitemap of the public website (NFR-04).
 */
class SitemapController extends Controller
{
    /**
     * Public, indexable routes in priority order.
     *
     * @var list<string>
     */
    private const ROUTES = [
        'home',
        'booking.create',
        'services',
        'who-we-serve',
        'how-it-works',
        'gallery',
        'about',
        'contact',
        'tracking.show',
        'privacy',
        'terms',
    ];

    public function __invoke(): Response
    {
        return response()
            ->view('sitemap', ['urls' => array_map(fn (string $name) => route($name), self::ROUTES)])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
