<?php

namespace App\Http\Controllers\Public;

use App\Enums\RequestType;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Content pages of the public website. Wording is placeholder copy pending the client's content (D-01).
 */
class PageController extends Controller
{
    public function about(): View
    {
        return view('public.about');
    }

    public function whoWeServe(): View
    {
        return view('public.who-we-serve', [
            'requestTypes' => RequestType::cases(),
        ]);
    }

    public function howItWorks(): View
    {
        return view('public.how-it-works');
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }

    public function terms(): View
    {
        return view('public.terms');
    }
}
