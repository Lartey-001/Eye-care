<?php

namespace App\Http\Controllers\Public;

use App\Enums\ContactSubject;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ContactEnquiryRequest;
use App\Mail\ContactEnquiryReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

/**
 * Public enquiry channel (§4.1). Enquiries are emailed to the company and not stored (default for Q-07).
 */
class ContactController extends Controller
{
    public function show(Request $request): View
    {
        return view('public.contact', [
            'subjects' => ContactSubject::options(),
            'selectedSubject' => ContactSubject::tryFrom((string) $request->query('subject'))?->value,
        ]);
    }

    public function store(ContactEnquiryRequest $request): RedirectResponse
    {
        if (! $request->isLikelySpam()) {
            try {
                Mail::to(config('eyecare.company.enquiries_email'))->send(new ContactEnquiryReceived(
                    name: $request->validated('name'),
                    email: $request->validated('email'),
                    phone: $request->validated('phone'),
                    organisation: $request->validated('organisation'),
                    topic: ContactSubject::from($request->validated('subject')),
                    body: $request->validated('message'),
                ));
            } catch (Throwable $exception) {
                report($exception);

                return back()
                    ->withInput()
                    ->with('error', 'Sorry, we could not send your message just now. Please try again shortly, or contact us by phone or email.');
            }
        }

        return redirect()
            ->route('contact')
            ->with('success', 'Thank you for your message. Our team will reply by email as soon as possible.');
    }
}
