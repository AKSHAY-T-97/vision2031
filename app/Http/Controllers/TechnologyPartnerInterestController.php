<?php

namespace App\Http\Controllers;

use App\Mail\TechnologyPartnerInterestSubmitted;
use App\Models\TechnologyPartnerInterest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class TechnologyPartnerInterestController extends Controller
{
    public function create(): View
    {
        return view('technology-partners.interest');
    }

    public function store(Request $request): RedirectResponse
    {
        $categoryOptions = [
            'ai_technology',
            'cloud_infrastructure',
            'data_analytics',
            'cyber_security',
            'telecom',
            'innovation_ecosystem',
            'other',
        ];

        $validated = $request->validate([
            'organisation_name' => ['required', 'string', 'max:255'],
            'registered_address' => ['required', 'string', 'max:2000'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'organisation_nature' => ['required', 'in:company,startup,psu,academic,other'],
            'year_of_incorporation' => ['nullable', 'regex:/^[0-9]{4}$/'],
            'organisation_profile' => ['nullable', 'string', 'max:1500'],
            'authorised_name' => ['required', 'string', 'max:255'],
            'authorised_designation' => ['required', 'string', 'max:255'],
            'authorised_email' => ['required', 'email', 'max:255'],
            'authorised_mobile' => ['required', 'string', 'max:25', 'regex:/^[0-9+\\-\\s]{4,25}$/'],
            'partnership_categories' => ['required', 'array', 'min:1'],
            'partnership_categories.*' => ['in:' . implode(',', $categoryOptions)],
            'partnership_category_other' => ['nullable', 'string', 'max:255'],
            'paid_partnership_option' => ['required', 'in:platinum,premium,associate'],
            'ai_solutions' => ['required', 'string', 'max:2000'],
            'additional_requirements' => ['nullable', 'string', 'max:2000'],
            'declaration_place' => ['nullable', 'string', 'max:255'],
            'declaration_confirmed' => ['required', 'accepted'],
            'captcha' => ['required', 'captcha'],
        ], [
            'authorised_mobile.regex' => 'Use digits, spaces, + or - (4-25 characters).',
            'partnership_categories.required' => 'Please select at least one partnership category.',
            'declaration_confirmed.accepted' => 'Please confirm the declaration to proceed.',
        ]);

        if (in_array('other', $validated['partnership_categories'], true) && empty($validated['partnership_category_other'])) {
            return back()
                ->withInput()
                ->withErrors(['partnership_category_other' => 'Please specify the "Other" partnership category.']);
        }

        $declarationDate = now('Asia/Kolkata')->toDateString();

        $interest = TechnologyPartnerInterest::create([
            'organisation_name' => $validated['organisation_name'],
            'registered_address' => $validated['registered_address'],
            'website_url' => $validated['website_url'] ?? null,
            'organisation_nature' => $validated['organisation_nature'],
            'year_of_incorporation' => $validated['year_of_incorporation'] ?? null,
            'organisation_profile' => $validated['organisation_profile'] ?? null,
            'authorised_name' => $validated['authorised_name'],
            'authorised_designation' => $validated['authorised_designation'],
            'authorised_email' => $validated['authorised_email'],
            'authorised_mobile' => $validated['authorised_mobile'],
            'partnership_categories' => $validated['partnership_categories'],
            'partnership_category_other' => $validated['partnership_category_other'] ?? null,
            'paid_partnership_option' => $validated['paid_partnership_option'],
            'ai_solutions' => $validated['ai_solutions'],
            'additional_requirements' => $validated['additional_requirements'] ?? null,
            'declaration_place' => $validated['declaration_place'] ?? null,
            'declaration_date' => $declarationDate,
        ]);

        try {
            $recipient = config('mail.technology_partner_interest_recipient', config('mail.from.address'));
            Mail::to($recipient)->send(new TechnologyPartnerInterestSubmitted($interest));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()
            ->route('expression-of-interest.create')
            ->with('status', 'Thank you. Your Expression of Interest has been recorded and shared with the organisers.');
    }
}
