<?php

/*
|--------------------------------------------------------------------------
| Stagit: brand-level configuration
|--------------------------------------------------------------------------
| Anything an editor should change lives in the `settings` table (Admin >
| Site settings). The values below are the defaults used until it is set.
| Values written as [CONFIRM: ...] are placeholders listed in
| docs/reference/CONTENT_TO_CONFIRM.md. Never invent business facts here.
*/

return [

    // Bump when the consent wording or Terms/Privacy change materially.
    'terms_version' => '2026-11-draft-1',

    // Stored with every enquiry as evidence. {company} is replaced by the
    // legal company name. DO NOT edit the wording without legal sign-off.
    'consent_text' => 'I agree to the Terms and Conditions and Privacy Policy provided by {company}. '
        .'By providing my phone number, I consent to receive SMS messages from {company} regarding my enquiry, '
        .'booking updates, itinerary updates, reminders, and customer support. Message and data rates may apply. '
        .'Reply STOP to unsubscribe or HELP for assistance. Consent is not a condition of purchase.',

    // First-touch tracking cookie lifetime in days.
    'tracking_days' => 30,
    'tracking_keys' => ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'gbraid', 'wbraid', 'utm_device', 'utm_adcreative', 'utm_adposition'],

    // Enquiries allowed per IP per minute / per hour.
    'rate_limit_per_minute' => 3,
    'rate_limit_per_hour' => 10,

    'form_names' => [
        'hero_quiz' => 'Hero quiz',
        'header_modal' => 'Header modal',
        'package_quote' => 'Package quote',
        'package_question' => 'Ask a question',
        'contact' => 'Contact page',
    ],

    'statuses' => ['new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quoted', 'won' => 'Won', 'lost' => 'Lost'],

    // Default site settings (override in admin).
    'defaults' => [
        'brand_name' => 'Stagit',
        'company_name' => 'Stagit',   // [CONFIRM: legal company name; stagit.ie shows Company No. 471827, VAT IE9832472m]
        'tagline' => 'Ireland\'s Leading Stag Company',
        'phone' => '+353449362222',          // from stagit.ie
        'phone_display' => '044 936 2222',
        'email' => 'Bookings@stagit.ie',
        'address' => 'Kilroys House, Patrick Street, Mullingar, Co. Westmeath, N91 N6CW',
        'facebook_url' => '',
        'instagram_url' => '',
        'youtube_url' => '',
        'notification_emails' => '',

        // Admin brute-force protection (Admin > Login security).
        'lockout_max_attempts' => '3',
        'lockout_minutes' => '30',
        'lockout_alert_emails' => '',
        'gtm_id' => '',
        'google_rating_enabled' => '0',   // ON with the rating stagit.ie shows from its Google Business Profile (4.9, 207+ reviews, 2026-11-30): [CONFIRM] keep it current
        'google_rating' => '',
        'google_reviews_count' => '',
        'google_reviews_url' => '',
        'recaptcha_site_key' => '',
        'recaptcha_secret_key' => '',
        'modal_discount_percent' => '',
        'footer_text' => 'Stagit.ie is Ireland\'s first and only dedicated hen and stag company. Compare 100s of stag party packages, accommodation and activities, and get a free quote within 24 hours.',
        'default_meta_title' => 'Stag Party Ireland | Best Value Stag Weekends | Stagit',
        'default_meta_description' => 'Compare 100s of stag party packages and find the best value stag weekend in Ireland, the UK and Europe. Free quote within 24 hours.',
        'default_og_image' => '',
        'logo' => '',
        'favicon' => '',
    ],
];
