<?php

return [
    /*
    |--------------------------------------------------------------------------
    | ABC Student Hostel (SHMS) — Centralized Residence Configuration
    |--------------------------------------------------------------------------
    | Update verified address, GPS coordinates, and official social URLs in
    | this single file when final client records are confirmed.
    */

    'name' => 'ABC Student Hostel',
    'tagline' => 'Safe · Comfortable · Affordable',
    'subtagline' => 'Student Accommodation',
    'type' => 'Boys / Girls (Configurable per Hostel)',

    'address' => [
        'line_1' => 'Door No. 42, Academic Avenue, Vidya Nagar',
        'city_state' => 'Hyderabad, Telangana',
        'pin_code' => '500001',
        'is_sample' => true,
    ],

    'contact' => [
        'phone' => '+91 98765 43210',
        'phone_note' => 'Sample Desk · Admissions & Warden Office',
        'email' => 'admissions@abchostel.example',
        'office_hours' => 'Monday – Saturday, 9:00 AM – 6:00 PM',
        'gate_hours' => '5:30 AM – 9:30 PM (Illustrative)',
    ],

    'location' => [
        'lat' => 17.4065,
        'lng' => 78.5100,
        'zoom' => 15,
        'is_verified' => false,
        'status_label' => 'Illustrative Sample Location',
        'disclaimer' => 'Illustrative sample area map — verified hostel GPS coordinates will replace this pin upon final client confirmation.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Official Social Media URLs (Only configured URLs are rendered)
    |--------------------------------------------------------------------------
    */
    'social' => [
        'instagram' => env('HOSTEL_SOCIAL_INSTAGRAM'),
        'facebook' => env('HOSTEL_SOCIAL_FACEBOOK'),
        'youtube' => env('HOSTEL_SOCIAL_YOUTUBE'),
        'whatsapp' => env('HOSTEL_SOCIAL_WHATSAPP'),
    ],
];
