<?php

namespace App\Http\Controllers;

use App\Services\ApplicationSettingsService;
use App\Services\VisitorTracker;
use Illuminate\Http\JsonResponse;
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
    public function index(Request $request, VisitorTracker $visitorTracker, ApplicationSettingsService $settings): View
    {
        $cfg = config('hostel');
        $appSettings = $settings->all();
        $visitorStats = $visitorTracker->recordHomepageVisit($request, (bool) $appSettings['public_visitor_tracking_enabled']);

        $hostelProfile = [
            'name' => $cfg['name'],
            'tagline' => $cfg['tagline'],
            'subtagline' => $cfg['subtagline'],
            'type' => $cfg['type'],
            'address' => $cfg['address']['line_1'],
            'location' => $cfg['address']['city_state'],
            'pin_code' => $cfg['address']['pin_code'],
            'food_facility' => 'Available (4 Hygienic Meals Daily)',
            'dining_options' => 'Vegetarian & Non-Vegetarian Schedules (Illustrative)',
            'gate_hours' => $cfg['contact']['gate_hours'],
            'contact_number' => $cfg['contact']['phone'],
            'phone_note' => $cfg['contact']['phone_note'],
            'email' => $cfg['contact']['email'],
            'office_hours' => $cfg['contact']['office_hours'],
        ];

        $locationConfig = [
            'name' => $cfg['name'],
            'address' => $cfg['address']['line_1'],
            'city_state' => $cfg['address']['city_state'],
            'pin_code' => $cfg['address']['pin_code'],
            'lat' => (float) $cfg['location']['lat'],
            'lng' => (float) $cfg['location']['lng'],
            'zoom' => (int) $cfg['location']['zoom'],
            'is_verified' => (bool) $cfg['location']['is_verified'],
            'status_label' => $cfg['location']['status_label'],
            'disclaimer' => $cfg['location']['disclaimer'],
            'directions_url' => sprintf(
                'https://www.openstreetmap.org/directions?to=%s%%2C%s#map=%d/%s/%s',
                $cfg['location']['lat'],
                $cfg['location']['lng'],
                $cfg['location']['zoom'],
                $cfg['location']['lat'],
                $cfg['location']['lng']
            ),
        ];

        $socialLinks = array_filter([
            'instagram' => ['label' => 'Instagram', 'icon' => 'bi-instagram', 'url' => $cfg['social']['instagram'] ?? null],
            'facebook' => ['label' => 'Facebook', 'icon' => 'bi-facebook', 'url' => $cfg['social']['facebook'] ?? null],
            'youtube' => ['label' => 'YouTube', 'icon' => 'bi-youtube', 'url' => $cfg['social']['youtube'] ?? null],
            'whatsapp' => ['label' => 'WhatsApp', 'icon' => 'bi-whatsapp', 'url' => $cfg['social']['whatsapp'] ?? null],
        ], fn ($item) => !empty($item['url']));

        /*
         * Hostel Overview profile table — strictly administrative & operational
         * particulars so numeric scale counts are NOT repeated from Statistics.
         */
        $overviewRows = [
            ['particular' => 'Hostel Name', 'details' => $hostelProfile['name']],
            ['particular' => 'Hostel Type', 'details' => $hostelProfile['type']],
            ['particular' => 'Address', 'details' => $hostelProfile['address'] . ' (Sample)'],
            ['particular' => 'Location', 'details' => $hostelProfile['location'] . ' – ' . $hostelProfile['pin_code']],
            ['particular' => 'Food Facility', 'details' => $hostelProfile['food_facility']],
            ['particular' => 'Dining Options', 'details' => $hostelProfile['dining_options']],
            ['particular' => 'Gate Hours', 'details' => $hostelProfile['gate_hours']],
            ['particular' => 'Office Hours', 'details' => $hostelProfile['office_hours']],
            ['particular' => 'Contact Number', 'details' => $hostelProfile['contact_number'] . ' (Sample Desk)'],
            ['particular' => 'Official Email', 'details' => $hostelProfile['email']],
        ];

        /*
         * Dedicated Scale & Capacity statistics (illustrative sample figures;
         * each statistic has one distinct purpose without repeating overview rows).
         */
        $statistics = [
            [
                'value' => 2,
                'label' => 'Residential Blocks',
                'note' => 'Blocks A & B across 4 structured floors',
                'icon' => 'bi-buildings',
            ],
            [
                'value' => 40,
                'label' => 'Furnished Rooms',
                'note' => 'Single, Double, Triple & Dormitory units',
                'icon' => 'bi-door-open',
            ],
            [
                'value' => 160,
                'label' => 'Total Bed Capacity',
                'note' => 'Tracked bed-level allocation (illustrative)',
                'icon' => 'bi-grid-3x3-gap',
            ],
            [
                'value' => 120,
                'label' => 'Current Residents',
                'note' => '75% illustrative sample occupancy',
                'icon' => 'bi-people',
            ],
        ];

        /*
         * Nine-point verified hostel facility specification.
         */
        $facilities = [
            [
                'title' => 'Wi-Fi',
                'icon' => 'bi-wifi',
                'description' => 'Reliable high-speed wireless internet across residential floors and reading areas to support daily coursework, online lectures, and academic research.',
            ],
            [
                'title' => 'Food Facility',
                'icon' => 'bi-cup-hot',
                'description' => 'Hygienic in-house dining hall serving freshly prepared breakfast, lunch, evening snacks, and dinner daily following a published weekly schedule.',
            ],
            [
                'title' => 'CCTV',
                'icon' => 'bi-camera-video',
                'description' => 'Continuous surveillance coverage across main gates, residential corridors, dining zones, and campus parking areas for resident safety.',
            ],
            [
                'title' => 'Drinking Water',
                'icon' => 'bi-droplet',
                'description' => 'Purified RO drinking water dispensers installed on every residential floor and inside the dining hall with scheduled filter maintenance.',
            ],
            [
                'title' => 'Power Backup',
                'icon' => 'bi-lightning-charge',
                'description' => 'Uninterrupted generator and inverter backup ensuring study lighting, ceiling fans, and essential campus utilities stay operational.',
            ],
            [
                'title' => 'Laundry',
                'icon' => 'bi-water',
                'description' => 'Dedicated laundry utility and well-ventilated drying area accessible to all hostel residents on a structured daily schedule.',
            ],
            [
                'title' => 'Study Room',
                'icon' => 'bi-book',
                'description' => 'Quiet, naturally lit academic reading room with partitioned desks, task lighting, and strict silent-hour discipline for focused preparation.',
            ],
            [
                'title' => 'Parking',
                'icon' => 'bi-p-square',
                'description' => 'Organised and supervised on-campus parking pavilion reserved for student bicycles and two-wheelers near the main security gate.',
            ],
            [
                'title' => 'Security',
                'icon' => 'bi-shield-check',
                'description' => 'Round-the-clock entry monitoring, mandatory visitor sign-in register, controlled gate hours, and active on-site warden supervision.',
            ],
        ];

        /*
         * Verified Facilities Explorer items for the Interactive Visual Explorer
         * (#facilities). No artificial hotspots or 3D models. Uses illustrative
         * architectural visuals stored in public/assets/images/hostel/.
         */
        $facilityScenes = [
            [
                'key' => 'accommodation',
                'code' => '01',
                'title' => 'Residential Suites & Rooms',
                'short' => 'Accommodation',
                'floor_location' => 'Blocks A & B · Floors G to 03',
                'timing' => 'Quiet study wings · Supervised access',
                'image' => '/assets/images/hostel/rooms/double-occupancy.jpg',
                'image_alt' => 'Illustrative sunlit architectural photograph of furnished residential rooms with oak beds and study desks',
                'description' => 'Naturally ventilated Single, Double, Triple, and Dormitory rooms furnished with solid beds, personal study desks, lockable storage wardrobes, and large daylight windows.',
                'features' => ['Single, Double, Triple & Dormitory options', 'Individual beds & lockable storage', 'Window-facing study desks & chairs', 'Cross-ventilated residential wings'],
            ],
            [
                'key' => 'dining',
                'code' => '02',
                'title' => 'In-House Dining Hall',
                'short' => 'Dining',
                'floor_location' => 'Ground Floor · North Wing',
                'timing' => 'Breakfast 7:30 · Lunch 12:30 · Snacks 5:00 · Dinner 8:00',
                'image' => '/assets/images/hostel/dining/dining-hall.jpg',
                'image_alt' => 'Illustrative sunlit architectural photograph of the hostel dining hall with solid oak refectory tables and hygienic serving counter',
                'description' => 'A spacious, sunlit refectory serving four freshly prepared meals daily across dedicated Vegetarian and Non-Vegetarian schedules with purified RO drinking water.',
                'features' => ['Four freshly prepared daily meals', 'Separate Vegetarian & Non-Vegetarian menus', 'Purified RO drinking water station', 'Hygienic stainless serving counter'],
            ],
            [
                'key' => 'study',
                'code' => '03',
                'title' => 'Academic Study Room & Wi-Fi',
                'short' => 'Study & Wi-Fi',
                'floor_location' => 'Second Floor · Academic Wing',
                'timing' => 'Silent study hours observed daily',
                'image' => '/assets/images/hostel/facilities/study-room.jpg',
                'image_alt' => 'Illustrative sunlit architectural photograph of the quiet academic study room with individual oak carrels and bookshelves',
                'description' => 'A calm, distraction-free reading hall with partitioned individual study carrels, warm task lamps, reference bookshelves, high-speed campus Wi-Fi, and uninterrupted power backup.',
                'features' => ['Partitioned silent-study carrels', 'High-speed campus wireless internet', 'Individual reading lamps & power outlets', 'Uninterrupted generator & inverter backup'],
            ],
            [
                'key' => 'security',
                'code' => '04',
                'title' => 'Reception & 24/7 Campus Security',
                'short' => 'Security',
                'floor_location' => 'Ground Floor · Main Entrance',
                'timing' => 'Gate Hours: 5:30 AM – 9:30 PM · CCTV 24/7',
                'image' => '/assets/images/hostel/facilities/reception.jpg',
                'image_alt' => 'Illustrative sunlit architectural photograph of the hostel reception lobby and monitored entrance',
                'description' => 'Round-the-clock entrance oversight, continuous CCTV coverage across gates and corridors, mandatory visitor sign-in registration, and active on-site warden supervision.',
                'features' => ['24/7 CCTV corridor & gate surveillance', 'Mandatory visitor sign-in register', 'Controlled gate timings (5:30 AM – 9:30 PM)', 'On-site Warden & Assistant Warden'],
            ],
            [
                'key' => 'recreation',
                'code' => '05',
                'title' => 'Common Lounge & Courtyard',
                'short' => 'Recreation',
                'floor_location' => 'Central Courtyard & Terrace Lounge',
                'timing' => 'Open daily during non-study hours',
                'image' => '/assets/images/hostel/facilities/recreation-lounge.jpg',
                'image_alt' => 'Illustrative sunlit architectural photograph of the resident recreation mezzanine with arched windows and indoor seating',
                'description' => 'Sunlit indoor common seating and an open-air landscaped quadrangle uniting Blocks A and B around manicured lawns, sandstone paths, and shaded teak benches.',
                'features' => ['Landscaped central lawn & benches', 'Sunlit indoor resident common lounge', 'Supervised two-wheeler & cycle parking', 'Dedicated laundry utility & drying area'],
            ],
        ];

        /*
         * Editorial Services data (mixed asymmetric layout in #services).
         * Strictly reflects verified hostel operational features.
         */
        $services = [
            [
                'featured' => true,
                'icon' => 'bi-shield-check',
                'tag' => 'Core Supervision',
                'title' => '24/7 Supervised Campus Living & Administration',
                'description' => 'Round-the-clock gate oversight, CCTV surveillance across residential corridors, mandatory visitor registration, and dedicated on-site Chief & Assistant Wardens supporting student safety and discipline.',
                'highlights' => ['Daily attendance & gate monitoring', 'Warden-approved overnight leave workflow', 'Transparent SHMS administration'],
            ],
            [
                'featured' => false,
                'icon' => 'bi-wifi',
                'tag' => 'Academic Connectivity',
                'title' => 'High-Speed Campus Wi-Fi',
                'description' => 'Reliable wireless coverage across residential wings and the quiet study room for coursework and online lectures.',
            ],
            [
                'featured' => false,
                'icon' => 'bi-cup-hot',
                'tag' => 'Daily Nutrition',
                'title' => 'Hygienic Four-Meal Dining',
                'description' => 'Scheduled breakfast, lunch, evening snacks, and dinner with distinct Vegetarian and Non-Vegetarian options.',
            ],
            [
                'featured' => false,
                'icon' => 'bi-droplet',
                'tag' => 'Health & Utility',
                'title' => 'Purified RO Drinking Water',
                'description' => 'Scheduled-maintenance RO water dispensers placed on every residential floor and inside the dining hall.',
            ],
            [
                'featured' => false,
                'icon' => 'bi-lightning-charge',
                'tag' => 'Continuity',
                'title' => 'Uninterrupted Power Backup',
                'description' => 'Automatic generator and inverter support keeping study lights, ceiling fans, and essential utilities active.',
            ],
            [
                'featured' => false,
                'icon' => 'bi-water',
                'tag' => 'Daily Convenience',
                'title' => 'Dedicated Laundry & Parking',
                'description' => 'Organised laundry utility, ventilated drying zone, and supervised on-campus bicycle and two-wheeler parking.',
            ],
        ];

        /*
         * Room categories driving the Interactive Room Explorer, Side-by-Side
         * Comparison tool, and Enhanced Room Type Table (consistent data).
         * All tariffs and floor capacities are clearly labelled illustrative.
         */
        $rooms = [
            [
                'key' => 'single',
                'type' => 'Single Sharing',
                'capacity' => 1,
                'monthly_fee' => '₹8,000',
                'highlights' => 'Private room, individual bed, study desk, wardrobe & chair',
                'tag' => 'Maximum Privacy',
                'area' => 'Approx. 110 sq ft (illustrative)',
                'floors' => 'Third Floor',
                'availability_status' => 'Enquire for Vacancy',
                'study_setup' => 'Dedicated private study desk, chair & task lamp',
                'storage' => 'Full-height lockable personal wardrobe',
                'ventilation' => 'Casement window with daylight curtain & ceiling fan',
                'image' => '/assets/images/hostel/rooms/single-room.jpg',
                'image_alt' => 'Illustrative architectural interior photograph of a Single Sharing student room with bed, study desk, and wardrobe',
                'description' => 'A quiet private residence designed for students who prefer independent academic focus. Each room is appointed with a single solid-oak bedstead, personal window-facing study desk, full-height lockable wardrobe, and comfortable reading chair.',
                'inclusions' => ['Single oak bed & orthopaedic mattress', 'Personal study desk, task lamp & chair', 'Full-height lockable wardrobe', 'Window reading corner & drapery'],
            ],
            [
                'key' => 'double',
                'type' => 'Double Sharing',
                'capacity' => 2,
                'monthly_fee' => '₹6,000',
                'highlights' => 'Two beds, separate lockers, individual study desks & ventilation',
                'tag' => 'Most Requested',
                'area' => 'Approx. 150 sq ft (illustrative)',
                'floors' => 'Second & Third Floors',
                'availability_status' => 'Enquire for Vacancy',
                'study_setup' => '2 individual window-facing study desks & chairs',
                'storage' => '2 separate full-height lockable wardrobes',
                'ventilation' => 'Twin sunlit windows & overhead ceiling fan',
                'image' => '/assets/images/hostel/rooms/double-occupancy.jpg',
                'image_alt' => 'Illustrative architectural photograph of a Double Sharing student room with two twin beds, dual desks, and wardrobes',
                'description' => 'A symmetrically planned twin room giving each student an independent sleeping bay, dedicated study desk beneath natural daylight windows, and separate full-height lockable storage for balanced privacy and companionship.',
                'inclusions' => ['2 single oak beds with mattresses', '2 individual study desks & task lamps', '2 separate full-height wardrobes', 'Wide sunlit casement windows'],
            ],
            [
                'key' => 'triple',
                'type' => 'Triple Sharing',
                'capacity' => 3,
                'monthly_fee' => '₹5,000',
                'highlights' => 'Three individual beds, personal storage lockers & shared study table',
                'tag' => 'Balanced Value',
                'area' => 'Approx. 190 sq ft (illustrative)',
                'floors' => 'First & Second Floors',
                'availability_status' => 'Enquire for Vacancy',
                'study_setup' => '3-station daylight study counter & 3 chairs',
                'storage' => '3 personal lockable wardrobes',
                'ventilation' => 'Wide ventilated windows & dual ceiling fans',
                'image' => '/assets/images/hostel/rooms/triple-sharing.jpg',
                'image_alt' => 'Illustrative architectural interior photograph of a Triple Sharing student room with three beds, desks, and wardrobes',
                'description' => 'A spacious three-resident room offering strong value without sacrificing personal workspace. Features three individual single beds, a three-station daylight study counter, and three lockable personal wardrobes.',
                'inclusions' => ['3 individual single beds & mattresses', '3-station daylight study counter & chairs', '3 personal lockable wardrobes', 'Dual ceiling fans & wide windows'],
            ],
            [
                'key' => 'dormitory',
                'type' => 'Dormitory',
                'capacity' => 4,
                'monthly_fee' => '₹4,000',
                'highlights' => 'Four-bed economical shared room with individual secure lockers',
                'tag' => 'Economical Shared',
                'area' => 'Approx. 220 sq ft (illustrative)',
                'floors' => 'Ground & First Floors',
                'availability_status' => 'Enquire for Vacancy',
                'study_setup' => '4-seat shared study counter with reading lights',
                'storage' => '4 full-height key-locked steel/wood lockers',
                'ventilation' => 'Cross-ventilated windows & dual ceiling fans',
                'image' => '/assets/images/hostel/rooms/dormitory.jpg',
                'image_alt' => 'Illustrative architectural interior photograph of a four-bed Dormitory student room with two-tier oak bunks, lockers, and shared desk',
                'description' => 'An organised four-berth economical room equipped with sturdy two-tier bunk systems, individual reading lights, four full-height key-locked storage lockers, and a four-seat shared study counter.',
                'inclusions' => ['2 two-tier bunk systems (4 berths)', '4 full-height key-locked lockers', '4-seat shared study counter', 'Cross-ventilated windows & dual fans'],
            ],
        ];

        /*
         * Floor-by-floor layout preserved for the approved Review 1 3D Hero Building Explorer.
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
         * Separate Vegetarian & Non-Vegetarian Weekly Food Menus (Illustrative Sample).
         */
        $weeklyMenuVeg = [
            [
                'day' => 'Monday',
                'short' => 'Mon',
                'breakfast' => 'Idli with Sambar & Chutney',
                'lunch' => 'Steamed Rice, Dal Tadka & Veg Fry',
                'snacks' => 'Seasonal Fruits & Tea/Milk',
                'dinner' => 'Chapati & Mixed Veg Curry',
                'full_note' => 'Illustrative veg schedule served with curd, pickle, and purified RO water.',
            ],
            [
                'day' => 'Tuesday',
                'short' => 'Tue',
                'breakfast' => 'Plain Dosa & Coconut Chutney',
                'lunch' => 'Rice, Sambar & Aloo Gobi',
                'snacks' => 'Biscuits & Tea/Coffee',
                'dinner' => 'Steamed Rice & Paneer/Veg Curry',
                'full_note' => 'Illustrative veg schedule with freshly prepared chutney and evening refreshments.',
            ],
            [
                'day' => 'Wednesday',
                'short' => 'Wed',
                'breakfast' => 'Rava Upma & Chutney',
                'lunch' => 'Rice, Dal Fry & Bhindi Poriyal',
                'snacks' => 'Tea & Veg Samosa / Sundal',
                'dinner' => 'Chapati & Chana Masala',
                'full_note' => 'Illustrative balanced mid-week vegetarian menu with protein-rich legumes.',
            ],
            [
                'day' => 'Thursday',
                'short' => 'Thu',
                'breakfast' => 'Poori & Potato Masala',
                'lunch' => 'Rice, Sambar, Rasam & Veg Fry',
                'snacks' => 'Seasonal Fruits & Milk',
                'dinner' => 'Rice, Vegetable Kurma & Curd',
                'full_note' => 'Illustrative veg schedule with warm rasam and seasonal accompaniments.',
            ],
            [
                'day' => 'Friday',
                'short' => 'Fri',
                'breakfast' => 'Ven Pongal & Sambar',
                'lunch' => 'Rice, Spinach Dal & Papad',
                'snacks' => 'Evening Snacks & Tea',
                'dinner' => 'Chapati & Dal Makhani / Veg Gravy',
                'full_note' => 'Illustrative traditional morning pongal and comforting evening meal.',
            ],
            [
                'day' => 'Saturday',
                'short' => 'Sat',
                'breakfast' => 'Masala Dosa & Chutney',
                'lunch' => 'Special Veg Pulao, Raita & Sweet',
                'snacks' => 'Tea & Bakery Rusks',
                'dinner' => 'Special Veg Dinner & Paneer Gravy',
                'full_note' => 'Illustrative weekend special vegetarian lunch and dinner with dessert.',
            ],
            [
                'day' => 'Sunday',
                'short' => 'Sun',
                'breakfast' => 'Poori & Chole / Potato Curry',
                'lunch' => 'Special Veg Biryani, Mirchi Ka Salan & Raita',
                'snacks' => 'Fresh Fruits',
                'dinner' => 'Light Dinner (Curd Rice / Khichdi)',
                'full_note' => 'Illustrative Sunday special afternoon meal followed by a light, digestible dinner.',
            ],
        ];

        $weeklyMenuNonVeg = [
            [
                'day' => 'Monday',
                'short' => 'Mon',
                'breakfast' => 'Idli, Sambar & Boiled Egg',
                'lunch' => 'Steamed Rice, Dal & Egg Curry',
                'snacks' => 'Seasonal Fruits & Tea/Milk',
                'dinner' => 'Chapati & Mixed Veg Curry',
                'full_note' => 'Illustrative non-veg option adds boiled egg / egg curry alongside standard veg staples.',
            ],
            [
                'day' => 'Tuesday',
                'short' => 'Tue',
                'breakfast' => 'Dosa & Chutney (Veg Day)',
                'lunch' => 'Rice, Sambar & Veg Fry (Veg Day)',
                'snacks' => 'Biscuits & Tea/Coffee',
                'dinner' => 'Rice & Seasonal Veg Curry',
                'full_note' => 'Illustrative schedule: Tuesday follows the common hygienic vegetarian dining menu.',
            ],
            [
                'day' => 'Wednesday',
                'short' => 'Wed',
                'breakfast' => 'Upma & Boiled Egg / Omelette',
                'lunch' => 'Rice, Dal & Veg Poriyal',
                'snacks' => 'Tea & Evening Snacks',
                'dinner' => 'Chapati & Home-Style Chicken Curry',
                'full_note' => 'Illustrative mid-week chicken dinner served with separate utensils from veg counter.',
            ],
            [
                'day' => 'Thursday',
                'short' => 'Thu',
                'breakfast' => 'Poori & Potato Curry',
                'lunch' => 'Rice, Sambar & Egg Bhurji',
                'snacks' => 'Seasonal Fruits & Milk',
                'dinner' => 'Rice, Curry & Rasam',
                'full_note' => 'Illustrative schedule featuring egg accompaniment at lunch.',
            ],
            [
                'day' => 'Friday',
                'short' => 'Fri',
                'breakfast' => 'Pongal & Boiled Egg',
                'lunch' => 'Rice, Dal & Fish / Egg Curry (Seasonal)',
                'snacks' => 'Snacks & Tea',
                'dinner' => 'Chapati & Egg Masala',
                'full_note' => 'Illustrative Friday non-veg menu prepared in a dedicated kitchen section.',
            ],
            [
                'day' => 'Saturday',
                'short' => 'Sat',
                'breakfast' => 'Masala Dosa & Chutney',
                'lunch' => 'Special Veg Pulao & Raita (Veg Day)',
                'snacks' => 'Tea & Snacks',
                'dinner' => 'Special Dinner & Sweet',
                'full_note' => 'Illustrative Saturday special dining menu shared across the dining hall.',
            ],
            [
                'day' => 'Sunday',
                'short' => 'Sun',
                'breakfast' => 'Poori, Curry & Boiled Egg',
                'lunch' => 'Special Chicken Biryani, Raita & Gravy',
                'snacks' => 'Fresh Fruits',
                'dinner' => 'Light Dinner (Khichdi / Curd Rice)',
                'full_note' => 'Illustrative Sunday special Chicken Biryani lunch followed by a light evening meal.',
            ],
        ];

        $timings = [
            ['activity' => 'Hostel Opening & Entry Closing', 'from' => '5:30 AM', 'to' => '9:30 PM', 'hour' => 5.5, 'category' => 'Gate & Access', 'icon' => 'bi-door-open'],
            ['activity' => 'Breakfast', 'from' => '7:30 AM', 'to' => null, 'hour' => 7.5, 'category' => 'Dining Hall', 'icon' => 'bi-cup-hot'],
            ['activity' => 'Lunch', 'from' => '12:30 PM', 'to' => null, 'hour' => 12.5, 'category' => 'Dining Hall', 'icon' => 'bi-brightness-high'],
            ['activity' => 'Evening Snacks', 'from' => '5:00 PM', 'to' => null, 'hour' => 17.0, 'category' => 'Dining Hall', 'icon' => 'bi-cup-straw'],
            ['activity' => 'Dinner', 'from' => '8:00 PM', 'to' => null, 'hour' => 20.0, 'category' => 'Dining Hall', 'icon' => 'bi-moon-stars'],
            ['activity' => 'Administration Office (Mon–Sat)', 'from' => '9:00 AM', 'to' => '6:00 PM', 'hour' => 9.0, 'category' => 'Gate & Access', 'icon' => 'bi-clock'],
        ];

        $rules = [
            [
                'number' => '01',
                'category' => 'Discipline & Study',
                'icon' => 'bi-stars',
                'title' => 'Maintain discipline and cleanliness.',
                'detail' => 'Residents must keep rooms, corridors, and shared spaces tidy and uphold respectful conduct towards fellow students and hostel staff at all times.',
            ],
            [
                'number' => '02',
                'category' => 'Gate & Leave',
                'icon' => 'bi-clock-history',
                'title' => 'Follow hostel entry and exit timings.',
                'detail' => 'Main gates open at 5:30 AM and close at 9:30 PM daily; any late arrival due to academic schedules requires prior warden intimation.',
            ],
            [
                'number' => '03',
                'category' => 'Discipline & Study',
                'icon' => 'bi-book-half',
                'title' => 'Maintain silence during study hours.',
                'detail' => 'Quiet hours are observed in residential wings and the academic study hall so every student can prepare for classes and examinations without distraction.',
            ],
            [
                'number' => '04',
                'category' => 'Dining & Visitors',
                'icon' => 'bi-cup-hot',
                'title' => 'Follow dining hall timings.',
                'detail' => 'Meals are served strictly during scheduled dining windows to maintain kitchen hygiene, fresh food quality, and minimal food wastage.',
            ],
            [
                'number' => '05',
                'category' => 'Gate & Leave',
                'icon' => 'bi-calendar-check',
                'title' => 'Obtain permission before going out overnight.',
                'detail' => 'Outstation or overnight leave requests must be submitted in advance with guardian confirmation and approved by the Hostel Warden.',
            ],
            [
                'number' => '06',
                'category' => 'Dining & Visitors',
                'icon' => 'bi-person-check',
                'title' => 'Visitors must follow hostel visitor policies.',
                'detail' => 'All visitors must sign in at the reception desk with valid identification and meet residents strictly during designated visiting hours and in common areas.',
            ],
            [
                'number' => '07',
                'category' => 'Fees & Property',
                'icon' => 'bi-receipt',
                'title' => 'Pay hostel fees before the due date.',
                'detail' => 'Monthly hostel rent and mess charges must be cleared on schedule against official fee invoices issued by hostel administration.',
            ],
            [
                'number' => '08',
                'category' => 'Fees & Property',
                'icon' => 'bi-shield-check',
                'title' => 'Protect hostel property and facilities.',
                'detail' => 'Residents are responsible for hostel furniture, electrical fixtures, and common utilities; wilful damage may incur repair or replacement charges.',
            ],
        ];

        $admissionSteps = [
            ['step' => '01', 'title' => 'Submit student admission enquiry', 'description' => 'Complete the online enquiry form below or visit the hostel office with your preferred room category and expected joining date.'],
            ['step' => '02', 'title' => 'Provide personal and guardian details', 'description' => 'Share complete student profile, college or institution information, parent/guardian contact details, and emergency numbers.'],
            ['step' => '03', 'title' => 'Submit required identification documents', 'description' => 'Provide valid government ID proof, student/institution ID or admission letter, and passport photographs for administrative verification.'],
            ['step' => '04', 'title' => 'Confirm room availability', 'description' => 'Hostel administration verifies vacant beds across residential blocks and confirms your preferred room category allocation.'],
            ['step' => '05', 'title' => 'Pay applicable admission charges', 'description' => 'Pay the admission fee, refundable security deposit, and first monthly fee via Cash, UPI, Bank Transfer, or Card against an official receipt.'],
            ['step' => '06', 'title' => 'Complete hostel admission and room allocation', 'description' => 'Receive official admission confirmation, unique Student ID, assigned room and bed allocation, and the resident rulebook.'],
        ];

        $feeComponents = [
            ['name' => 'Admission Fee', 'frequency' => 'One-time', 'note' => 'Payable at the time of initial hostel registration and student onboarding.'],
            ['name' => 'Monthly Hostel Rent', 'frequency' => 'Monthly', 'note' => 'Determined by room category (Single, Double, Triple, or Dormitory).'],
            ['name' => 'Food / Mess Charges', 'frequency' => 'Monthly', 'note' => 'Covers daily breakfast, lunch, evening snacks, and dinner service.'],
            ['name' => 'Security Deposit', 'frequency' => 'Refundable', 'note' => 'Refunded upon vacating after final dues and room clearance verification.'],
            ['name' => 'Other Applicable Charges', 'frequency' => 'As Applicable', 'note' => 'Any optional services or special utility charges notified by management.'],
        ];

        $staffMembers = [
            [
                'initials' => 'HA',
                'name' => 'Staff Member 1 (Sample)',
                'designation' => 'Hostel Admin',
                'responsibility' => 'Oversees student admissions, transparent fee policies, facility administration, campus maintenance, and official administrative approvals.',
                'contact' => '+91 98765 43210 · admin@abchostel.example',
            ],
            [
                'initials' => 'CW',
                'name' => 'Staff Member 2 (Sample)',
                'designation' => 'Chief Warden',
                'responsibility' => 'Leads daily hostel operations, resident discipline, evening attendance records, silent study hours, and overnight leave approvals.',
                'contact' => '+91 98765 43211 · warden@abchostel.example',
            ],
            [
                'initials' => 'AW',
                'name' => 'Staff Member 3 (Sample)',
                'designation' => 'Assistant Warden',
                'responsibility' => 'Coordinates floor-level supervision, dining hall quality checks, routine maintenance requests, and day-to-day student welfare support.',
                'contact' => '+91 98765 43212 · asst.warden@abchostel.example',
            ],
        ];

        $announcements = [
            [
                'title' => 'Admission Open for New Academic Session',
                'category' => 'Admissions',
                'date' => 'Sample Notice · Active',
                'status' => 'Active',
                'summary' => 'New hostel admissions are now open across room categories. Prospective students can submit an admission enquiry online or visit the hostel office during working hours.',
                'action_label' => 'Apply Now',
                'action_href' => '#admission',
            ],
            [
                'title' => 'Weekly Veg & Non-Veg Food Menu Published',
                'category' => 'Dining',
                'date' => 'Sample Notice · Weekly',
                'status' => 'Updated',
                'summary' => 'Review the updated Monday to Sunday dining schedule featuring separate Vegetarian and Non-Vegetarian options across four daily meal windows.',
                'action_label' => 'View Menu',
                'action_href' => '#dining',
            ],
            [
                'title' => 'Strict Adherence to Hostel Gate Timings',
                'category' => 'Timings & Discipline',
                'date' => 'Sample Notice · General',
                'status' => 'Important',
                'summary' => 'Residents are reminded to observe the 5:30 AM opening and 9:30 PM entry closing timings, and submit overnight leave requests in advance.',
                'action_label' => 'Check Timings',
                'action_href' => '#policies',
            ],
            [
                'title' => 'Silent Study Hall Evening Schedule',
                'category' => 'Academics',
                'date' => 'Sample Notice · Daily',
                'status' => 'Notice',
                'summary' => 'The Second Floor Academic Study Room maintains strict silence during evening and pre-examination study hours for all residents.',
                'action_label' => 'Explore Facilities',
                'action_href' => '#facilities',
            ],
        ];

        $faqs = [
            [
                'question' => 'How can I apply for hostel admission?',
                'answer' => 'Start by submitting the Admission Enquiry form on this page with your preferred room category and expected joining date. Our hostel office will contact you to confirm bed availability, collect personal and guardian details, verify documents, and complete room allocation.',
            ],
            [
                'question' => 'What documents are required?',
                'answer' => 'Applicants must submit a valid government-issued identity proof (such as Aadhaar Card or Passport), college or institutional ID or admission letter, recent passport-size photographs, and parent/guardian contact and emergency details.',
            ],
            [
                'question' => 'Are food facilities available?',
                'answer' => 'Yes. The hostel operates a hygienic in-house dining hall providing four daily meals—Breakfast (7:30 AM), Lunch (12:30 PM), Evening Snacks (5:00 PM), and Dinner (8:00 PM)—with both Vegetarian and Non-Vegetarian weekly schedules.',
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

        /*
         * Editorial Masonry Gallery items (mixed 4:5, 1:1 and 16:9 proportions;
         * illustrative architectural visuals stored in public/assets/images/hostel/).
         */
        $galleryItems = [
            [
                'src' => '/assets/images/hostel/hero/residence-lounge.jpg',
                'title' => 'Residence Atrium Lounge',
                'category' => 'Residence',
                'caption' => 'Double-height sunlit courtyard lounge with oak joinery and burgundy seating (Illustrative).',
                'ratio' => '16x9',
                'layout' => 'featured',
            ],
            [
                'src' => '/assets/images/hostel/campus/courtyard-exterior.jpg',
                'title' => 'Landscaped Courtyard Colonnade',
                'category' => 'Residence',
                'caption' => 'Ivory plaster facade, timber balcony louvers, and sandstone walkway (Illustrative).',
                'ratio' => '4x5',
                'layout' => 'tall',
            ],
            [
                'src' => '/assets/images/hostel/rooms/single-room.jpg',
                'title' => 'Single Sharing Suite',
                'category' => 'Rooms',
                'caption' => 'Private oak suite with window-facing study desk and full wardrobe (Illustrative).',
                'ratio' => '1x1',
                'layout' => 'standard',
            ],
            [
                'src' => '/assets/images/hostel/dining/dining-hall.jpg',
                'title' => 'Sunlit Refectory & Dining Hall',
                'category' => 'Dining',
                'caption' => 'Solid oak dining tables and hygienic serving counter (Illustrative).',
                'ratio' => '16x9',
                'layout' => 'wide',
            ],
            [
                'src' => '/assets/images/hostel/facilities/study-room.jpg',
                'title' => 'Academic Reading Hall',
                'category' => 'Facilities',
                'caption' => 'Partitioned oak study carrels with brass reading lamps (Illustrative).',
                'ratio' => '4x5',
                'layout' => 'tall',
            ],
            [
                'src' => '/assets/images/hostel/rooms/double-occupancy.jpg',
                'title' => 'Double Sharing Room',
                'category' => 'Rooms',
                'caption' => 'Twin beds, dual daylight study desks, and separate wardrobes (Illustrative).',
                'ratio' => '1x1',
                'layout' => 'standard',
            ],
            [
                'src' => '/assets/images/hostel/rooms/triple-sharing.jpg',
                'title' => 'Triple Sharing Wing',
                'category' => 'Rooms',
                'caption' => 'Three individual beds with a three-station daylight study counter (Illustrative).',
                'ratio' => '1x1',
                'layout' => 'standard',
            ],
            [
                'src' => '/assets/images/hostel/facilities/recreation-lounge.jpg',
                'title' => 'Recreation & Reading Mezzanine',
                'category' => 'Facilities',
                'caption' => 'Sunlit arched-window lounge and indoor board-games corner (Illustrative).',
                'ratio' => '4x5',
                'layout' => 'tall',
            ],
            [
                'src' => '/assets/images/hostel/facilities/reception.jpg',
                'title' => 'Reception & Arrival Lobby',
                'category' => 'Facilities',
                'caption' => 'Sunlit administration desk and visitor check-in lobby (Illustrative).',
                'ratio' => '16x9',
                'layout' => 'wide',
            ],
            [
                'src' => '/assets/images/hostel/rooms/dormitory.jpg',
                'title' => 'Four-Bed Dormitory Suite',
                'category' => 'Rooms',
                'caption' => 'Custom solid-oak bunk berths, lockers, and shared study counter (Illustrative).',
                'ratio' => '1x1',
                'layout' => 'standard',
            ],
        ];

        $requiredDocuments = [
            'Valid Government-issued Identity Proof (Aadhaar Card / Passport)',
            'College / Institution ID Card or Official Admission Letter',
            'Recent Passport-Size Photographs (2 copies)',
            'Parent / Guardian Contact & Emergency Details',
        ];

        return view('home.index', compact(
            'hostelProfile',
            'locationConfig',
            'socialLinks',
            'visitorStats',
            'overviewRows',
            'statistics',
            'facilities',
            'facilityScenes',
            'services',
            'rooms',
            'floors',
            'weeklyMenuVeg',
            'weeklyMenuNonVeg',
            'timings',
            'rules',
            'admissionSteps',
            'feeComponents',
            'requiredDocuments',
            'staffMembers',
            'announcements',
            'faqs',
            'galleryItems',
            'appSettings'
        ));
    }

    /**
     * Validate and process public admission enquiry form submissions.
     */
    public function submitEnquiry(Request $request, ApplicationSettingsService $appSettings): RedirectResponse|JsonResponse
    {
        if (!$appSettings->isAdmissionEnquiryEnabled()) {
            $closedMessage = $appSettings->admissionClosedMessage();

            if ($request->expectsJson()) {
                return response()->json(['message' => $closedMessage], 403);
            }

            return redirect()
                ->to(route('home') . '#admission')
                ->withErrors(['intake' => $closedMessage], 'admission');
        }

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
                ->to(route('home') . '#admission')
                ->withErrors($validator, 'admission')
                ->withInput();
        }

        $validated = $validator->validated();
        $referenceId = 'ENQ-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));

        if ($appSettings->isEnquiryAlertEnabled()) {
            Log::info('SHMS Public Admission Enquiry Received', [
                'reference_id' => $referenceId,
                'preferred_room_type' => $validated['preferred_room_type'],
                'expected_joining_date' => $validated['expected_joining_date'],
                'has_message' => trim((string) ($validated['message'] ?? '')) !== '',
                'alert_channel' => 'log_only',
                'custom_recipient_configured' => $appSettings->hasCustomEnquiryRecipient(),
            ]);
        }

        return redirect()
            ->to(route('home') . '#admission')
            ->with('enquiry_success', [
                'reference_id' => $referenceId,
                'student_name' => $validated['student_name'],
                'room_type' => $validated['preferred_room_type'],
                'joining_date' => $validated['expected_joining_date'],
            ]);
    }

    /**
     * Validate and process general contact enquiry submissions (distinct from Admission).
     */
    public function submitContact(Request $request, ApplicationSettingsService $appSettings): RedirectResponse|JsonResponse
    {
        if (!$appSettings->isContactEnquiryEnabled()) {
            $closedMessage = 'Online general contact submissions are currently paused. Please reach the hostel office by phone or email during working hours.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $closedMessage], 403);
            }

            return redirect()
                ->to(route('home') . '#contact')
                ->withErrors(['intake' => $closedMessage], 'contact');
        }

        $validator = Validator::make($request->all(), [
            'contact_name' => ['required', 'string', 'min:2', 'max:100'],
            'contact_email_or_phone' => ['required', 'string', 'min:5', 'max:120'],
            'contact_subject' => ['required', 'in:General enquiry,Parent enquiry,Campus visit,Existing student support,Other'],
            'contact_message' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'contact_name.required' => 'Please enter your full name.',
            'contact_email_or_phone.required' => 'Please enter your email address or mobile number.',
            'contact_subject.required' => 'Please select a topic for your enquiry.',
            'contact_message.required' => 'Please enter your message or question.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->to(route('home') . '#contact')
                ->withErrors($validator, 'contact')
                ->withInput();
        }

        $validated = $validator->validated();
        $referenceId = 'MSG-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));

        if ($appSettings->isEnquiryAlertEnabled()) {
            Log::info('SHMS General Contact Enquiry Received', [
                'reference_id' => $referenceId,
                'contact_subject' => $validated['contact_subject'],
                'alert_channel' => 'log_only',
                'custom_recipient_configured' => $appSettings->hasCustomEnquiryRecipient(),
            ]);
        }

        return redirect()
            ->to(route('home') . '#contact')
            ->with('contact_success', [
                'reference_id' => $referenceId,
                'contact_name' => $validated['contact_name'],
                'contact_subject' => $validated['contact_subject'],
            ]);
    }
}
