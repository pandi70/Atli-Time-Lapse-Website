<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\PartnerApplication;
use App\Models\Product;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Default admin login for local/first-run setup only: admin@example.com / password.
        // Change this email and password (or delete this user and create a real one) before
        // going live — never leave these credentials in place on a production site.
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'password' => bcrypt('password'),
            ]
        );

        // Brand and contact details from "ATLI 2026" site brief. Social profile URLs were not
        // supplied — set them in Admin → Company Settings and they appear in the footer.
        CompanySetting::updateOrCreate(['id' => 1], [
            'company_name' => 'ATLI India',
            'tagline' => '4K construction cameras, 4G remote monitoring and off-grid solar systems, with sales, installation and service across India.',
            'support_email' => 'capture@atli.in',
            'sales_email' => 'capture@atli.in',
            'phone' => '1800-123-5376 (2854-ATLI)',
            'whatsapp' => '97898 62273',
            'address' => 'A202 Landmark Mahalakshmi, No. 65, 11th Avenue, Ashok Nagar, Chennai – 600 083, Tamil Nadu, India',
        ]);

        $regions = [
            'North India',
            'South India',
            'East India',
            'West India',
            'Central India',
            'International',
        ];

        foreach ($regions as $index => $name) {
            Region::updateOrCreate(
                ['name' => $name],
                ['sort_order' => $index, 'is_active' => true]
            );
        }

        $categories = [
            'construction' => Category::updateOrCreate(
                ['slug' => 'construction-cameras'],
                ['name' => 'ATL Series: Construction Cameras', 'sort_order' => 1]
            ),
            'offgrid' => Category::updateOrCreate(
                ['slug' => 'off-grid-cameras'],
                ['name' => 'Off-Grid Outdoor Cameras', 'sort_order' => 2]
            ),
            'accessories' => Category::updateOrCreate(
                ['slug' => 'accessories'],
                ['name' => 'Accessories', 'sort_order' => 3]
            ),
        ];

        // Specs from atlitimelapse.com product pages and the ATL Series buying guide.
        $products = [
            [
                'category' => 'construction',
                'name' => 'ATL4500G',
                'tagline' => '4K Construction Time-Lapse Camera · 4G LTE + Wi-Fi',
                'price_prefix' => 'From',
                'price' => 779,
                'image' => 'products/atli/atl4500g.webp',
                'short_description' => 'The off-grid network solution: 4K construction camera with its own 4G LTE connection for remote cloud uploads on sites without Wi-Fi.',
                'description' => 'The ATL4500G pairs an 8 MP 1/2.8" Sony STARVIS low-light sensor with a 110° wide-angle, low-distortion lens to record true 4K progress footage. Its 4G LTE Cat 4 module (Micro-SIM, carrier-unlocked) lets it upload to Google Drive or FTP and be managed remotely from anywhere, with no site Wi-Fi needed. The IP67 aluminium housing handles monsoon rain and dust, and a 10,500 mAh internal battery covers power cuts. Choose this model up front: the cellular module cannot be added to an ATL4500 later.',
                'specs' => [
                    'Resolution' => '4K UHD (3840 × 2160) / 1080P FHD',
                    'Image sensor' => '1/2.8" Sony STARVIS CMOS, 8 MP',
                    'Field of view' => '110° (distortion < 2%)',
                    'Aperture / focal length' => 'F2.4 / 2.8 mm',
                    'Connectivity' => '4G LTE Cat 4 (Micro-SIM) + dual-band Wi-Fi 5',
                    'Live view' => 'Supported',
                    'Cloud sync' => 'Google Drive / FTP',
                    'Capture interval' => '1 second to 24 hours',
                    'Schedule' => 'Up to 6 time slots per day',
                    'Weatherproof' => 'IP67, aluminium alloy housing',
                    'Power input' => 'DC 12V ⎓ 2A (adapter included)',
                    'Backup battery' => '10,500 mAh built-in Li-ion',
                    'Storage' => 'microSD up to 512 GB',
                    'Operating temperature' => '-10°C to 50°C',
                    'Weight' => '1,015 g',
                    'Dimensions' => '75 × 83 × 295 mm (with wall mount)',
                    'Mounting' => 'Wall mount + dual 1/4" threads, 360° rotation',
                    'Apps' => 'ATLI Cam+ (iOS, Android), ATLI Desk (Windows, macOS)',
                    'Warranty' => '1 year',
                ],
                'is_featured' => true,
            ],
            [
                'category' => 'construction',
                'name' => 'ATL4500',
                'tagline' => '4K Construction Time-Lapse Camera · Wi-Fi',
                'price' => 699,
                'image' => 'products/atli/atl4500.webp',
                'short_description' => 'Heavy-duty 4K construction camera for sites with existing Wi-Fi. Ideal for client presentations and marketing footage.',
                'description' => 'The ATL4500 is the Wi-Fi version of the ATL4500G: the same 1/2.8" Sony STARVIS sensor, 4K capture with up to 4× digital zoom, 110° lens and IP67 metal housing. It connects over dual-band Wi-Fi for live view, remote control from ATLI Cam+ or ATLI Desk, and automatic upload to Google Drive or FTP. The 10,500 mAh internal battery keeps it recording through power interruptions.',
                'specs' => [
                    'Resolution' => '4K UHD (3840 × 2160) / 1080P FHD',
                    'Image sensor' => '1/2.8" Sony STARVIS CMOS, 8 MP',
                    'Field of view' => '110° (distortion < 2%)',
                    'Aperture / focal length' => 'F2.4 / 2.8 mm',
                    'Connectivity' => 'Dual-band Wi-Fi 5 (2.4 / 5 GHz)',
                    'Live view' => 'Supported',
                    'Cloud sync' => 'Google Drive / FTP',
                    'Capture interval' => '1 second to 24 hours',
                    'Schedule' => 'Up to 6 time slots per day',
                    'Weatherproof' => 'IP67, aluminium alloy housing',
                    'Power input' => 'DC 12V ⎓ 2A (adapter included)',
                    'Backup battery' => '10,500 mAh built-in Li-ion',
                    'Storage' => 'microSD up to 512 GB',
                    'Operating temperature' => '-10°C to 50°C',
                    'Weight' => '1,015 g',
                    'Dimensions' => '75 × 83 × 295 mm (with wall mount)',
                    'Apps' => 'ATLI Cam+ (iOS, Android), ATLI Desk (Windows, macOS)',
                    'Warranty' => '1 year',
                ],
                'is_featured' => true,
            ],
            [
                'category' => 'construction',
                'name' => 'ATL3500',
                'tagline' => 'Construction Time-Lapse Camera · 1080P · Wi-Fi',
                'price' => 599,
                'image' => 'products/atli/atl3500.webp',
                'gallery' => ['products/atli/atl3500-clamp.webp'],
                'short_description' => 'The foundation of site documentation: reliable 1080P construction camera with Wi-Fi remote management, best value for large deployments.',
                'description' => 'The ATL3500 is the workhorse of the ATL Series. A 6-element aspherical 110° lens records 1080P time-lapse, photo and video, while dual-band Wi-Fi gives remote access from ATLI Cam+ and ATLI Desk and automatic cloud sync. Its IP67 aluminium body suits open sites, dusty and wet conditions, and it accepts solar power. Instant alerts warn you of power cuts, low battery or memory problems, and recording resumes automatically when power returns.',
                'specs' => [
                    'Resolution' => 'Video 1920 × 1080 @ 25 fps / Photo 2688 × 1520',
                    'Image sensor' => '1/3" OmniVision CMOS',
                    'Lens' => '6-element aspherical, fixed focus (3 m – ∞)',
                    'Field of view' => '110°',
                    'Capture modes' => 'Time-lapse, photo, video',
                    'Capture interval' => '0.5 second to 24 hours',
                    'Schedule' => 'Up to 6 time slots per day (daily / weekly / custom)',
                    'Connectivity' => 'Dual-band Wi-Fi (2.4 / 5 GHz)',
                    'Cloud sync' => 'Google Drive / FTP',
                    'Power saving mode' => 'Supported',
                    'Weatherproof' => 'IP67, aluminium alloy housing',
                    'Power input' => 'DC 12V ⎓ 2A, solar supported',
                    'Backup battery' => '4,400 mAh built-in (approx. 5-8 hours)',
                    'Storage' => '128 GB microSD (pre-installed)',
                    'Operating temperature' => '-10°C to 50°C',
                    'Weight' => '890 g',
                    'Dimensions' => '75 × 83 × 295 mm',
                    'Apps' => 'ATLI Cam+ (iOS, Android), ATLI Desk (Windows, macOS)',
                    'Warranty' => '1 year',
                ],
            ],
            [
                'category' => 'offgrid',
                'name' => 'X500',
                'tagline' => '4K Outdoor Time-Lapse Camera · Battery + Solar',
                'price' => 559,
                'image' => 'products/atli/x500.webp',
                'gallery' => ['products/atli/x500-side.webp', 'products/atli/x500-package.webp'],
                'short_description' => 'Built for off-grid outdoor projects where power and network are unavailable: 4K, 118° ultra-wide, built-in battery and included solar panel.',
                'description' => 'The X500 captures 4K time-lapse with a 118° ultra-wide view, running on a built-in 10,000 mAh battery topped up by the included 5V 5W solar panel. In power-saving mode it lasts about 46 days at a 60-second interval, or about 120 days at 5 minutes, before solar. It is set up and controlled over Wi-Fi and Bluetooth with the ATLI Cam+ app on site. It does not support internet remote access; for remote monitoring choose the ATL4500G.',
                'specs' => [
                    'Resolution' => '4K UHD (3840 × 2160)',
                    'Field of view' => '118° ultra-wide, fixed lens',
                    'Battery' => '10,000 mAh built-in rechargeable',
                    'Battery life' => '~46 days @ 60 s interval, ~120 days @ 5 min (power saving)',
                    'Solar' => '5V 5W panel included (supports up to 5V / 30W)',
                    'External power' => 'USB-C, DC 5V / 2A',
                    'Connectivity' => 'Wi-Fi & Bluetooth (local, via app)',
                    'Remote access' => 'Not supported',
                    'Weatherproof' => 'IP65',
                    'Storage' => '128 GB microSD included (up to 512 GB, U3/V30)',
                    'App' => 'ATLI Cam+ (iOS, Android)',
                    'In the box' => 'X500 camera with 128 GB card, 1 m USB-C cable, 5V 5W solar panel kit, user manual',
                    'Warranty' => '1 year',
                ],
                'is_featured' => true,
            ],
            [
                'category' => 'offgrid',
                'name' => 'T330',
                'tagline' => 'Outdoor Time-Lapse Camera · 18650 Battery-Powered',
                'price' => 219,
                'image' => 'products/atli/t330.webp',
                'gallery' => ['products/atli/t330-right.webp'],
                'short_description' => 'Lightweight 1080P outdoor camera for network-free sites, running up to 30 days on three swappable 18650 batteries.',
                'description' => 'The T330 makes long-term outdoor monitoring effortless: no cables, no complex setup. It runs on three replaceable 18650 cells for up to 30 days in power-saving mode, and indefinitely with a 5V solar panel or power bank. The IP65 housing straps to a pole or tree in minutes, making it ideal for temporary sites, landscaping and short events. Control and download with ATLI Cam+ or ATLI Desk.',
                'specs' => [
                    'Resolution' => '1080P Full HD @ 25 fps',
                    'Lens / field of view' => '4-element glass / 72°',
                    'Focus' => 'Fixed (3 m – ∞)',
                    'Power' => '3× 18650 Li-ion (not included) / DC 5V USB-C / 5-6V solar',
                    'Battery life' => 'Up to 30 days (power saving, 30 min+ interval)',
                    'Power consumption' => 'Approx. 2 W',
                    'Connectivity' => 'Wi-Fi (2.4 / 5.8 GHz)',
                    'Weatherproof' => 'IP65',
                    'Storage' => 'microSD up to 128 GB (16 GB included)',
                    'Mount' => '1/4" tripod thread + 2 m strap',
                    'Dimensions' => '138 × 70 × 80 mm',
                    'Weight' => '195 g (camera only)',
                    'Apps' => 'ATLI Cam+ (iOS, Android), ATLI Desk (Windows, macOS)',
                    'In the box' => 'T330 camera, 16 GB microSD (pre-installed), 2 m mounting strap, USB-C cable, quick start guide',
                    'Warranty' => '1 year',
                ],
            ],
            [
                'category' => 'accessories',
                'name' => 'Stainless Steel C-Clamp & Ball Head Set',
                'price' => 49.90,
                'image' => 'products/atli/atl3500-clamp.webp',
                'short_description' => 'Clamp ATL Series cameras to poles, rails and beams with a fully adjustable ball head.',
                'specs' => [
                    'Material' => 'Aluminium alloy & 304 stainless steel',
                    'Mounting thread' => '1/4"-20',
                    'Max clamping range' => '60 mm',
                    'Load capacity' => 'Up to 3 kg',
                    'Rotation' => '360° horizontal, 90° tilt',
                    'Compatible with' => 'ATL4500G, ATL4500, ATL3500, any 1/4"-20 device',
                ],
            ],
            [
                'category' => 'accessories',
                'name' => 'Magic Arm & Clamp Kit (11")',
                'price' => 28.80,
                'image' => 'products/atli/magic-arm.webp',
                'short_description' => 'Flexible articulating arm with clamp for quick positioning of X500 and T330 cameras.',
                'specs' => [
                    'Material' => 'Aluminium alloy & steel',
                    'Arm length' => '28 cm (11 in)',
                    'Clamping range' => '15-55 mm',
                    'Load capacity' => 'Up to 1.5 kg',
                    'Mount threads' => '1/4"-20 and 3/8"-16',
                ],
            ],
            [
                'category' => 'accessories',
                'name' => 'Outdoor 4G LTE Wi-Fi Router (IP65)',
                'price' => 78.90,
                'image' => 'products/atli/router-4g-lte.webp',
                'short_description' => 'Weatherproof 4G router to bring Wi-Fi to ATL4500 and ATL3500 cameras on sites without broadband.',
                'specs' => [
                    'Wireless standard' => '802.11b/g/n, 300 Mbps MIMO',
                    'SIM type' => 'Nano SIM',
                    'Max connected devices' => '32',
                    'Power input' => 'DC 12V / 1A',
                    'Operating range' => '-30°C to 45°C',
                    'Housing' => 'IP65 weatherproof',
                    'Coverage range' => '~25 m',
                ],
            ],
        ];

        $keepSlugs = [];

        foreach ($products as $index => $data) {
            $slug = Str::slug($data['name']);
            $keepSlugs[] = $slug;

            Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $categories[$data['category']]->id,
                    'name' => $data['name'],
                    'sku' => strtoupper(Str::slug($data['name'], '')),
                    'price' => $data['price'],
                    'sale_price' => $data['sale_price'] ?? null,
                    'price_prefix' => $data['price_prefix'] ?? null,
                    'short_description' => isset($data['tagline'])
                        ? $data['tagline'].'. '.$data['short_description']
                        : $data['short_description'],
                    'description' => $data['description'] ?? null,
                    'specs' => $data['specs'] ?? [],
                    'image' => $data['image'] ?? null,
                    'gallery' => $data['gallery'] ?? [],
                    'is_featured' => $data['is_featured'] ?? false,
                    'is_active' => true,
                    'sort_order' => $index,
                ]
            );
        }

        // Remove the previous placeholder catalogue (SiteWatch, Aperture, Outpost, Nomad...).
        // Quote requests keep their text; their product_id is nulled on delete.
        Product::whereNotIn('slug', $keepSlugs)->get()->each->delete();
        Category::whereNotIn('slug', ['construction-cameras', 'off-grid-cameras', 'accessories'])->delete();
        Region::whereIn('name', ['North America', 'Europe', 'Asia Pacific', 'Middle East & Africa', 'Latin America'])->delete();

        $partners = [
            [
                'name' => 'Priya Raman',
                'business_email' => 'priya.raman@northfielddist.example',
                'company_name' => 'Northfield Distribution Co.',
                'website' => 'https://northfielddist.example',
                'region' => 'South India',
                'partner_type' => 'Distributor',
                'message' => 'We distribute construction equipment across South India and would like to add camera monitoring hardware to our catalog.',
                'status' => 'new',
            ],
        ];

        foreach ($partners as $data) {
            PartnerApplication::updateOrCreate(
                ['business_email' => $data['business_email']],
                $data
            );
        }
    }
}
