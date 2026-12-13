<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Render the SHMS public homepage with structured sample/demo data.
     * Note: Actual live records will be retrieved from MySQL once the
     * administration and inventory modules are implemented in later phases.
     */
    public function index(): View
    {
        $hostelProfile = [
            'name' => 'ABC Student Hostel',
            'tagline' => 'Safe • Comfortable • Affordable',
            'subtagline' => 'Student Accommodation',
            'type' => 'Boys / Girls (Configurable per Hostel)',
            'address' => 'Door No. 42, Academic Avenue, Vidya Nagar',
            'location' => 'Hyderabad, Telangana',
            'pin_code' => '500001',
            'total_buildings' => 2,
            'total_floors' => 4,
            'total_rooms' => 40,
            'total_beds' => 160,
            'current_residents' => 120,
            'food_facility' => 'Available (4 Hygienic Meals Daily)',
            'contact_number' => '+91 98765 43210',
            'email' => 'admissions@abchostel.example',
            'office_hours' => 'Monday – Saturday, 9:00 AM – 6:00 PM',
        ];

        $overviewRows = [
            ['particular' => 'Hostel Name', 'details' => $hostelProfile['name']],
            ['particular' => 'Hostel Type', 'details' => $hostelProfile['type']],
            ['particular' => 'Address', 'details' => $hostelProfile['address'] . ' (Sample)'],
            ['particular' => 'Location', 'details' => $hostelProfile['location'] . ' – ' . $hostelProfile['pin_code']],
            ['particular' => 'Total Buildings', 'details' => (string) $hostelProfile['total_buildings']],
            ['particular' => 'Total Floors', 'details' => (string) $hostelProfile['total_floors']],
            ['particular' => 'Total Rooms', 'details' => (string) $hostelProfile['total_rooms']],
            ['particular' => 'Total Beds', 'details' => (string) $hostelProfile['total_beds']],
            ['particular' => 'Food Facility', 'details' => $hostelProfile['food_facility']],
            ['particular' => 'Contact Number', 'details' => $hostelProfile['contact_number'] . ' (Sample Desk)'],
        ];

        $statistics = [
            [
                'value' => 2,
                'label' => 'Buildings',
                'note' => 'Residential Blocks A & B',
                'icon' => 'bi-buildings',
            ],
            [
                'value' => 40,
                'label' => 'Rooms',
                'note' => 'Across 4 structured floors',
                'icon' => 'bi-door-open',
            ],
            [
                'value' => 160,
                'label' => 'Total Beds',
                'note' => 'Tracked bed-level capacity',
                'icon' => 'bi-grid-3x3-gap',
            ],
            [
                'value' => 120,
                'label' => 'Current Residents',
                'note' => '75% illustrative occupancy',
                'icon' => 'bi-people',
            ],
        ];

        $facilities = [
            [
                'title' => 'Wi-Fi',
                'icon' => 'bi-wifi',
                'description' => 'Reliable high-speed wireless internet across residential floors and reading areas for coursework and research.',
            ],
            [
                'title' => 'Food Facility',
                'icon' => 'bi-cup-hot',
                'description' => 'Hygienic in-house dining hall serving freshly prepared breakfast, lunch, evening snacks, and dinner daily.',
            ],
            [
                'title' => 'CCTV',
                'icon' => 'bi-camera-video',
                'description' => 'Continuous surveillance across main gates, corridors, dining zones, and parking areas for resident safety.',
            ],
            [
                'title' => 'Drinking Water',
                'icon' => 'bi-droplet',
                'description' => 'Purified RO drinking water dispensers installed on every floor with scheduled filter maintenance.',
            ],
            [
                'title' => 'Power Backup',
                'icon' => 'bi-lightning-charge',
                'description' => 'Uninterrupted generator and inverter backup ensuring study lighting, fans, and essential utilities stay on.',
            ],
            [
                'title' => 'Laundry',
                'icon' => 'bi-water',
                'description' => 'Dedicated laundry utility and well-ventilated drying area accessible to all hostel residents.',
            ],
            [
                'title' => 'Study Room',
                'icon' => 'bi-book',
                'description' => 'Quiet, well-lit academic study room with dedicated desks and strict silent-hour discipline.',
            ],
            [
                'title' => 'Parking',
                'icon' => 'bi-p-square',
                'description' => 'Organised and supervised on-campus parking space for student bicycles and two-wheelers.',
            ],
            [
                'title' => 'Security',
                'icon' => 'bi-shield-check',
                'description' => 'Round-the-clock entry monitoring, visitor sign-in register, and on-site warden supervision.',
            ],
        ];

        /*
         * Room categories. The extra keys (key, accent, area, floors, inclusions)
         * drive the interactive 3D room explorer. All prices are illustrative.
         */
        $rooms = [
            [
                'key' => 'single',
                'type' => 'Single Sharing',
                'capacity' => 1,
                'monthly_fee' => '₹8,000',
                'highlights' => 'Private room, individual bed, study desk, wardrobe & chair',
                'tag' => 'Maximum Privacy',
                'accent' => '#B99A68',
                'area' => 'Approx. 110 sq ft (illustrative)',
                'floors' => 'Third Floor',
                'description' => 'A quiet private suite designed for focused academic work, appointed with a solid-oak bedstead, personal study desk beneath a curtained casement window, full-height wardrobe, and reading armchair.',
                'inclusions' => ['Single oak bed & orthopaedic mattress', 'Personal study desk, task lamp & chair', 'Full-height lockable wardrobe', 'Window reading armchair & drapery'],
            ],
            [
                'key' => 'double',
                'type' => 'Double Sharing',
                'capacity' => 2,
                'monthly_fee' => '₹6,000',
                'highlights' => 'Two beds, separate lockers, individual study desks & ventilation',
                'tag' => 'Most Requested',
                'accent' => '#B99A68',
                'area' => 'Approx. 150 sq ft (illustrative)',
                'floors' => 'Second & Third Floors',
                'description' => 'A symmetrically planned twin residence giving each student a dedicated sleeping bay, bedside lamp, individual window-facing study desk, and separate full-height lockable wardrobe.',
                'inclusions' => ['2 single oak beds with mattresses', '2 individual study desks & task lamps', '2 separate full-height wardrobes', 'Twin curtained casement windows'],
            ],
            [
                'key' => 'triple',
                'type' => 'Triple Sharing',
                'capacity' => 3,
                'monthly_fee' => '₹5,000',
                'highlights' => 'Three individual beds, personal storage lockers & shared study table',
                'tag' => 'Balanced Value',
                'accent' => '#B99A68',
                'area' => 'Approx. 190 sq ft (illustrative)',
                'floors' => 'First & Second Floors',
                'description' => 'A spacious three-resident room zoned with a slatted timber alcove screen, three individual oak beds, a three-station daylight study counter, and a three-bay lockable wardrobe bank.',
                'inclusions' => ['3 individual single beds & mattresses', '3-station daylight study counter & chairs', '3 personal lockable wardrobes', 'Dual ceiling fans & wide windows'],
            ],
            [
                'key' => 'dormitory',
                'type' => 'Dormitory',
                'capacity' => 4,
                'monthly_fee' => '₹4,000',
                'highlights' => 'Four-bed economical shared room with individual secure lockers',
                'tag' => 'Economical Shared',
                'accent' => '#B99A68',
                'area' => 'Approx. 220 sq ft (illustrative)',
                'floors' => 'Ground & First Floors',
                'description' => 'An architectural four-berth room featuring two steel-and-oak bunk systems with privacy headboards, individual reading sconces, under-bed drawers, four full-height lockers, and a four-seat study counter.',
                'inclusions' => ['2 two-tier bunk systems (4 berths)', '4 full-height key-locked lockers', '4-seat shared study counter', 'Cross-ventilated windows & dual fans'],
            ],
        ];

        /*
         * Floor-by-floor layout used by the interactive 3D building explorer.
         * Illustrative layout only: 6 + 12 + 11 + 11 = 40 rooms across Blocks A & B.
         */
        $floors = [
            [
                'level' => 0,
                'code' => 'G',
                'name' => 'Ground Floor',
                'title' => 'Arrival & Shared Living',
                'summary' => 'Main entrance lobby, reception and warden office, the dining hall and laundry, with dormitory rooms in Block B.',
                'rooms' => 6,
                'categories' => ['Dormitory'],
                'amenities' => ['Reception & Lobby', 'Warden Office', 'Dining Hall', 'Laundry', 'Common Room'],
                'featured_room' => 'Dormitory',
            ],
            [
                'level' => 1,
                'code' => '01',
                'name' => 'First Floor',
                'title' => 'Shared Residential Wing',
                'summary' => 'Triple sharing rooms in Block A and dormitory rooms in Block B, arranged along naturally lit central corridors.',
                'rooms' => 12,
                'categories' => ['Triple Sharing', 'Dormitory'],
                'amenities' => ['RO Drinking Water Point', 'Common Washrooms', 'CCTV-Monitored Corridors'],
                'featured_room' => 'Triple Sharing',
            ],
            [
                'level' => 2,
                'code' => '02',
                'name' => 'Second Floor',
                'title' => 'The Academic Floor',
                'summary' => 'Double and triple sharing rooms around the silent study room, where quiet hours are strictly observed.',
                'rooms' => 11,
                'categories' => ['Double Sharing', 'Triple Sharing'],
                'amenities' => ['Study Room', 'RO Drinking Water Point', 'Common Washrooms'],
                'featured_room' => 'Double Sharing',
            ],
            [
                'level' => 3,
                'code' => '03',
                'name' => 'Third Floor',
                'title' => 'Private Residences',
                'summary' => 'Single and double sharing rooms with courtyard-facing balconies and the terrace common lounge.',
                'rooms' => 11,
                'categories' => ['Single Sharing', 'Double Sharing'],
                'amenities' => ['Common Lounge', 'Courtyard Balconies', 'RO Drinking Water Point'],
                'featured_room' => 'Single Sharing',
            ],
        ];

        /*
         * Four dedicated full-scale 3D facility environments (loaded individually via GLTFLoader).
         */
        $facilityZones = [
            [
                'key' => 'dining',
                'code' => '01',
                'title' => 'Dining Hall',
                'icon' => 'bi-cup-hot',
                'floor_location' => 'Ground Floor · North Wing',
                'timing' => 'Breakfast 7:30 · Lunch 12:30 · Snacks 5:00 · Dinner 8:00',
                'dimensions' => 'Refectory Hall · 4 Daily Meals',
                'description' => 'A naturally lit refectory hall with honed limestone flooring, a stainless bain-marie serving line under a glass hygiene canopy, purified RO water station, and solid-teak dining tables.',
                'features' => ['Four hygienic meals daily', 'Purified RO drinking water', 'Published weekly schedule', 'Acoustic timber ceiling'],
            ],
            [
                'key' => 'study',
                'code' => '02',
                'title' => 'Study Room',
                'icon' => 'bi-book',
                'floor_location' => 'Second Floor · Academic Wing',
                'timing' => 'Silent study hours observed daily',
                'dimensions' => 'Quiet Reading Hall · Individual Carrels',
                'description' => 'A hushed academic reading hall featuring built-in walnut reference shelves, partitioned individual silent-study carrels with brass task lamps, power points, and a six-seat oak reference table.',
                'features' => ['Partitioned silent carrels', 'Reference bookcases', 'Individual power & task lamps', 'Study-grade Wi-Fi'],
            ],
            [
                'key' => 'lounge',
                'code' => '03',
                'title' => 'Common Lounge',
                'icon' => 'bi-people',
                'floor_location' => 'Third Floor · Residence Terrace Wing',
                'timing' => 'Open during non-study hours',
                'dimensions' => 'Resident Salon · Periodicals & Recreation',
                'description' => 'A calm residential salon for conversation, newspapers, and quiet indoor recreation, appointed with a modular bouclé sectional, travertine coffee table, notice board, and teak reading tables.',
                'features' => ['Modular lounge seating', 'Official notice board', 'Periodicals & board games', 'Courtyard-facing windows'],
            ],
            [
                'key' => 'courtyard',
                'code' => '04',
                'title' => 'Landscaped Courtyard',
                'icon' => 'bi-tree',
                'floor_location' => 'Ground Level · Central Cloister',
                'timing' => 'Open daily 5:30 AM – 9:30 PM',
                'dimensions' => 'Open-Air Quadrangle · Blocks A & B',
                'description' => 'An open-air architectural cloister uniting both residential wings around manicured lawn quadrants, sandstone promenades, shaded teak benches, evening bollards, and a central specimen shade tree.',
                'features' => ['Covered travertine cloister', 'Central specimen tree bench', 'Sandstone walking paths', 'Warm evening bollards'],
            ],
        ];

        $weeklyMenu = [
            [
                'day' => 'Monday',
                'short' => 'Mon',
                'breakfast' => 'Idli',
                'lunch' => 'Rice & Dal',
                'snacks' => 'Fruits',
                'dinner' => 'Chapati',
                'full_note' => 'Served with coconut chutney, sambar, seasonal curry, and curd.',
            ],
            [
                'day' => 'Tuesday',
                'short' => 'Tue',
                'breakfast' => 'Dosa',
                'lunch' => 'Rice & Sambar',
                'snacks' => 'Biscuits',
                'dinner' => 'Rice & Curry',
                'full_note' => 'Includes freshly prepared chutney, vegetable fry, and evening tea/milk.',
            ],
            [
                'day' => 'Wednesday',
                'short' => 'Wed',
                'breakfast' => 'Upma',
                'lunch' => 'Rice & Dal',
                'snacks' => 'Tea & Snacks',
                'dinner' => 'Chapati',
                'full_note' => 'Balanced mid-week menu with dal tadka and seasonal vegetable curry.',
            ],
            [
                'day' => 'Thursday',
                'short' => 'Thu',
                'breakfast' => 'Poori',
                'lunch' => 'Rice & Sambar',
                'snacks' => 'Fruits',
                'dinner' => 'Rice & Curry',
                'full_note' => 'Served with potato curry for breakfast and rasam with lunch.',
            ],
            [
                'day' => 'Friday',
                'short' => 'Fri',
                'breakfast' => 'Pongal',
                'lunch' => 'Rice & Dal',
                'snacks' => 'Snacks',
                'dinner' => 'Chapati',
                'full_note' => 'Traditional morning pongal with chutney and warm evening refreshments.',
            ],
            [
                'day' => 'Saturday',
                'short' => 'Sat',
                'breakfast' => 'Dosa',
                'lunch' => 'Special Lunch',
                'snacks' => 'Tea',
                'dinner' => 'Special Dinner',
                'full_note' => 'Weekend special lunch & dinner featuring flavoured rice, gravy, and sweet.',
            ],
            [
                'day' => 'Sunday',
                'short' => 'Sun',
                'breakfast' => 'Puri',
                'lunch' => 'Special Lunch',
                'snacks' => 'Fruits',
                'dinner' => 'Light Dinner',
                'full_note' => 'Sunday special afternoon meal followed by a light, easy-to-digest dinner.',
            ],
        ];

        $timings = [
            ['activity' => 'Hostel Opening', 'time' => '5:30 AM', 'hour' => 5.5, 'category' => 'Gate & Access', 'icon' => 'bi-sunrise'],
            ['activity' => 'Breakfast', 'time' => '7:30 AM', 'hour' => 7.5, 'category' => 'Dining Hall', 'icon' => 'bi-cup-hot'],
            ['activity' => 'Lunch', 'time' => '12:30 PM', 'hour' => 12.5, 'category' => 'Dining Hall', 'icon' => 'bi-brightness-high'],
            ['activity' => 'Evening Snacks', 'time' => '5:00 PM', 'hour' => 17.0, 'category' => 'Dining Hall', 'icon' => 'bi-cup-straw'],
            ['activity' => 'Dinner', 'time' => '8:00 PM', 'hour' => 20.0, 'category' => 'Dining Hall', 'icon' => 'bi-moon-stars'],
            ['activity' => 'Hostel Entry Closing', 'time' => '9:30 PM', 'hour' => 21.5, 'category' => 'Gate & Access', 'icon' => 'bi-door-closed'],
        ];

        $rules = [
            [
                'number' => '01',
                'title' => 'Maintain discipline and cleanliness.',
                'detail' => 'Residents must keep rooms, corridors, and shared spaces tidy and uphold respectful conduct at all times.',
            ],
            [
                'number' => '02',
                'title' => 'Follow hostel entry and exit timings.',
                'detail' => 'Main gates open at 5:30 AM and close at 9:30 PM; late arrival requires prior warden intimation.',
            ],
            [
                'number' => '03',
                'title' => 'Maintain silence during study hours.',
                'detail' => 'Quiet hours are observed in rooms and the study hall so all students can prepare without distraction.',
            ],
            [
                'number' => '04',
                'title' => 'Follow dining hall timings.',
                'detail' => 'Meals are served strictly during scheduled dining windows to maintain hygiene and avoid food wastage.',
            ],
            [
                'number' => '05',
                'title' => 'Obtain permission before going out overnight.',
                'detail' => 'Outstation or overnight leave must be submitted in advance and approved by the Hostel Warden.',
            ],
            [
                'number' => '06',
                'title' => 'Visitors must follow hostel visitor policies.',
                'detail' => 'All visitors must register at the reception desk and meet residents only in designated visiting hours and areas.',
            ],
            [
                'number' => '07',
                'title' => 'Pay hostel fees before the due date.',
                'detail' => 'Monthly hostel rent and mess charges must be cleared on schedule against official fee invoices.',
            ],
            [
                'number' => '08',
                'title' => 'Protect hostel property and facilities.',
                'detail' => 'Residents are responsible for furniture, electrical fixtures, and common utilities; damage may incur repair charges.',
            ],
        ];

        $admissionSteps = [
            ['step' => '01', 'title' => 'Submit student admission enquiry', 'description' => 'Complete the online enquiry form below or visit the hostel office with your preferred room category.'],
            ['step' => '02', 'title' => 'Provide personal and guardian details', 'description' => 'Share student profile, college/institution information, parent/guardian contact, and emergency numbers.'],
            ['step' => '03', 'title' => 'Submit required identification documents', 'description' => 'Provide valid government ID proof, student/institution ID, and passport photographs for verification.'],
            ['step' => '04', 'title' => 'Confirm room availability', 'description' => 'Hostel administration verifies vacant beds across blocks and confirms your room category allocation.'],
            ['step' => '05', 'title' => 'Pay applicable admission charges', 'description' => 'Pay the admission fee, security deposit, and first monthly fee via Cash, UPI, Bank Transfer, or Card.'],
            ['step' => '06', 'title' => 'Complete hostel admission and room allocation', 'description' => 'Receive official admission confirmation, unique Student ID, bed allocation, and hostel rulebook.'],
        ];

        $feeComponents = [
            ['name' => 'Admission Fee', 'frequency' => 'One-time', 'note' => 'Payable at the time of initial hostel registration and onboarding.'],
            ['name' => 'Monthly Hostel Rent', 'frequency' => 'Monthly', 'note' => 'Determined by room type (Single, Double, Triple, or Dormitory).'],
            ['name' => 'Food / Mess Charges', 'frequency' => 'Monthly', 'note' => 'Covers daily breakfast, lunch, evening snacks, and dinner.'],
            ['name' => 'Security Deposit', 'frequency' => 'Refundable', 'note' => 'Refunded upon vacating after final dues and room clearance verification.'],
            ['name' => 'Other Applicable Charges', 'frequency' => 'As Applicable', 'note' => 'Any optional services or special utility charges notified by management.'],
        ];

        $staffMembers = [
            [
                'initials' => 'HA',
                'name' => 'Staff Member 1 (Sample)',
                'designation' => 'Hostel Admin',
                'responsibility' => 'Admissions, Fee Policies, Facility Administration & Official Approvals',
                'contact' => '+91 98765 43210 · admin@abchostel.example',
            ],
            [
                'initials' => 'CW',
                'name' => 'Staff Member 2 (Sample)',
                'designation' => 'Chief Warden',
                'responsibility' => 'Daily Hostel Operations, Student Discipline, Attendance & Leave Approvals',
                'contact' => '+91 98765 43211 · warden@abchostel.example',
            ],
            [
                'initials' => 'AW',
                'name' => 'Staff Member 3 (Sample)',
                'designation' => 'Assistant Warden',
                'responsibility' => 'Floor Supervision, Dining Coordination, Maintenance & Student Support',
                'contact' => '+91 98765 43212 · asst.warden@abchostel.example',
            ],
        ];

        $announcements = [
            [
                'title' => 'Admission Open',
                'category' => 'Admissions',
                'date' => 'Sample Notice · Active',
                'status' => 'Active',
                'published_on' => now()->subDays(2),
                'summary' => 'New hostel admissions are now being accepted. Prospective students can submit an admission enquiry online or visit the hostel office during working hours.',
                'action_label' => 'Enquire Now',
                'action_href' => '#contact',
            ],
            [
                'title' => 'Weekly Food Menu Updated',
                'category' => 'Dining',
                'date' => 'Sample Notice · Weekly',
                'status' => 'Updated',
                'published_on' => now()->subDays(4),
                'summary' => 'Check the latest food schedule for Monday through Sunday covering breakfast, lunch, evening snacks, and dinner.',
                'action_label' => 'View Food Menu',
                'action_href' => '#food-menu',
            ],
            [
                'title' => 'Important Hostel Notice',
                'category' => 'Timings & Discipline',
                'date' => 'Sample Notice · General',
                'status' => 'Important',
                'published_on' => now()->subDays(7),
                'summary' => 'Please follow the updated hostel timings strictly, including dining hall hours and the 9:30 PM hostel entry closing time.',
                'action_label' => 'Review Timings',
                'action_href' => '#timings',
            ],
        ];

        $faqs = [
            [
                'question' => 'How can I apply for hostel admission?',
                'answer' => 'Start by submitting the Admission Enquiry form on this page with your preferred room type and expected joining date. Our hostel office will contact you to confirm bed availability, collect personal and guardian details, verify documents, and complete room allocation.',
            ],
            [
                'question' => 'What documents are required?',
                'answer' => 'Applicants must submit a valid government-issued identity proof (such as Aadhaar Card or Passport), college or institutional ID / admission letter, recent passport-size photographs, and parent/guardian contact and emergency details.',
            ],
            [
                'question' => 'Are food facilities available?',
                'answer' => 'Yes. The hostel operates a hygienic in-house dining hall providing four daily meals—Breakfast (7:30 AM), Lunch (12:30 PM), Evening Snacks (5:00 PM), and Dinner (8:00 PM)—following a published weekly food schedule.',
            ],
            [
                'question' => 'How can I pay hostel fees?',
                'answer' => 'Hostel fees can be paid at the hostel administration desk via Cash, UPI, Bank Transfer, or Card against official monthly fee invoices and receipts. Online payment gateway integration is planned for a future phase.',
            ],
            [
                'question' => 'Can students request leave?',
                'answer' => 'Yes. Residents may submit overnight or outstation leave requests stating dates and reason for approval by the Hostel Warden. Once the Student Dashboard module is active, leave requests and approvals will also be managed digitally.',
            ],
        ];

        return view('home.index', compact(
            'hostelProfile',
            'overviewRows',
            'statistics',
            'facilities',
            'rooms',
            'floors',
            'facilityZones',
            'weeklyMenu',
            'timings',
            'rules',
            'admissionSteps',
            'feeComponents',
            'staffMembers',
            'announcements',
            'faqs'
        ));
    }

    /**
     * Validate and process public admission enquiry form submissions.
     */
    public function submitEnquiry(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'student_name' => ['required', 'string', 'min:2', 'max:100'],
            'mobile_number' => ['required', 'string', 'regex:/^[0-9+\-\s()]{10,15}$/'],
            'email' => ['required', 'email', 'max:120'],
            'course_occupation' => ['required', 'string', 'min:2', 'max:120'],
            'preferred_room_type' => ['required', 'in:Single Sharing,Double Sharing,Triple Sharing,Dormitory'],
            'expected_joining_date' => ['required', 'date', 'after_or_equal:today'],
            'message' => ['nullable', 'string', 'max:1000'],
        ], [
            'student_name.required' => 'Please enter the student\'s full name.',
            'mobile_number.required' => 'Please enter a valid mobile number.',
            'mobile_number.regex' => 'Enter a valid 10 to 15 digit contact number.',
            'email.required' => 'Please provide an email address.',
            'email.email' => 'Please enter a valid email address.',
            'course_occupation.required' => 'Please mention your course, college, or occupation.',
            'preferred_room_type.required' => 'Please select a preferred room type.',
            'expected_joining_date.required' => 'Please select your expected joining date.',
            'expected_joining_date.after_or_equal' => 'Expected joining date must be today or a future date.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->to(route('home') . '#contact')
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();
        $referenceId = 'ENQ-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));

        Log::info('SHMS Public Admission Enquiry Received', [
            'reference_id' => $referenceId,
            'student_name' => $validated['student_name'],
            'mobile_number' => $validated['mobile_number'],
            'email' => $validated['email'],
            'course_occupation' => $validated['course_occupation'],
            'preferred_room_type' => $validated['preferred_room_type'],
            'expected_joining_date' => $validated['expected_joining_date'],
        ]);

        return redirect()
            ->to(route('home') . '#contact')
            ->with('enquiry_success', [
                'reference_id' => $referenceId,
                'student_name' => $validated['student_name'],
                'room_type' => $validated['preferred_room_type'],
                'joining_date' => $validated['expected_joining_date'],
            ]);
    }
}
