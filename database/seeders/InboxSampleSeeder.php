<?php

namespace Database\Seeders;

use App\Models\ContactMessage;
use App\Models\PartnerApplication;
use App\Models\Product;
use App\Models\QuoteRequest;
use App\Models\ServiceRequest;
use App\Models\WarrantyRegistration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Demo submissions for every admin inbox, spread over the last two weeks with mixed statuses.
 * For local/demo use only — not called from DatabaseSeeder. Safe to re-run (matches on email).
 *
 *   php artisan db:seed --class=InboxSampleSeeder
 */
class InboxSampleSeeder extends Seeder
{
    public function run(): void
    {
        $productId = fn (string $name) => Product::where('name', $name)->value('id');

        // [days ago, hour] => attributes
        $quotes = [
            [0, 10, ['first_name' => 'Arjun', 'last_name' => 'Mehta', 'business_email' => 'arjun.mehta@prestigebuild.in', 'company_name' => 'Prestige Builders', 'product_id' => $productId('ATL4500G'), 'quantity' => 6, 'country' => 'India', 'city' => 'Bengaluru', 'postal_code' => '560001', 'requirements' => "We are starting a 32-floor residential tower in Whitefield and need 4K progress footage for 24 months. The site has no Wi-Fi, so 4G is a must. Please include mounting and solar power options.", 'status' => 'new']],
            [1, 15, ['first_name' => 'Priya', 'last_name' => 'Nair', 'business_email' => 'priya@lntmetro.example.com', 'company_name' => 'Metro Rail Projects Ltd', 'product_id' => $productId('ATL4500'), 'quantity' => 12, 'country' => 'India', 'city' => 'Chennai', 'postal_code' => '600032', 'requirements' => 'Time-lapse coverage of 4 elevated metro stations. Need a long-term rental quote and an annual maintenance contract.', 'status' => 'new']],
            [3, 11, ['first_name' => 'Rahul', 'last_name' => 'Sharma', 'business_email' => 'rahul.sharma@dlfinfra.example.com', 'company_name' => 'Skyline Infra', 'product_id' => $productId('ATL3500'), 'quantity' => 3, 'country' => 'India', 'city' => 'Gurugram', 'postal_code' => '122002', 'requirements' => 'Commercial office block, 18 months. Interested in the cloud dashboard for client sharing.', 'status' => 'contacted']],
            [5, 9, ['first_name' => 'Sneha', 'last_name' => 'Kulkarni', 'business_email' => 'sneha@punesmartcity.example.com', 'company_name' => 'Pune Smart City Corp', 'product_id' => $productId('X500'), 'quantity' => 8, 'country' => 'India', 'city' => 'Pune', 'postal_code' => '411001', 'requirements' => 'Road widening and flyover project. Need tender-ready quotation with GST and warranty terms.', 'status' => 'contacted']],
            [8, 14, ['first_name' => 'Mohammed', 'last_name' => 'Al Farsi', 'business_email' => 'm.alfarsi@gulfconstruct.example.com', 'company_name' => 'Gulf Construct LLC', 'product_id' => $productId('ATL4500G'), 'quantity' => 20, 'country' => 'UAE', 'city' => 'Dubai', 'postal_code' => null, 'requirements' => 'Multiple sites across Dubai and Abu Dhabi. Need export pricing, shipping timelines and CE certification documents.', 'status' => 'new']],
            [12, 16, ['first_name' => 'Kavya', 'last_name' => 'Reddy', 'business_email' => 'kavya@sobhaevents.example.com', 'company_name' => 'Sobha Events', 'product_id' => null, 'quantity' => 1, 'country' => 'India', 'city' => 'Hyderabad', 'postal_code' => '500081', 'requirements' => 'One-off 10-day exhibition stall build. Looking for a short rental.', 'status' => 'closed']],
        ];

        $partners = [
            [0, 12, ['name' => 'Vikram Singh', 'business_email' => 'vikram@securevisionsys.example.com', 'company_name' => 'SecureVision Systems', 'website' => 'https://securevision.example.com', 'region' => 'North India', 'partner_type' => 'System Integrator', 'message' => 'We install CCTV for builders across Delhi NCR and would like to add time-lapse cameras to our offering. Looking for dealer pricing and demo units.', 'status' => 'new']],
            [2, 17, ['name' => 'Anitha Krishnan', 'business_email' => 'anitha@kochitech.example.com', 'company_name' => 'Kochi Tech Distributors', 'website' => 'https://kochitech.example.com', 'region' => 'South India', 'partner_type' => 'Distributor', 'message' => 'Distributor for Kerala and Tamil Nadu with 40+ resellers. Interested in exclusive distribution terms.', 'status' => 'new']],
            [6, 10, ['name' => 'Rohan Desai', 'business_email' => 'rohan@buildcam.example.com', 'company_name' => 'BuildCam Solutions', 'website' => null, 'region' => 'West India', 'partner_type' => 'Reseller', 'message' => 'Small reseller in Ahmedabad. We already sell to 15 construction firms.', 'status' => 'contacted']],
            [10, 13, ['name' => 'Subhajit Das', 'business_email' => 'subhajit@eastlink.example.com', 'company_name' => 'EastLink Networks', 'website' => 'https://eastlink.example.com', 'region' => 'East India', 'partner_type' => 'System Integrator', 'message' => 'Telecom and surveillance integrator in Kolkata. Keen on the 4G models for remote sites.', 'status' => 'closed']],
        ];

        $contacts = [
            [0, 9, ['name' => 'Neha Gupta', 'email' => 'neha.gupta@example.com', 'message' => "Hi, can the ATL4500G record at night? Our site works two shifts and we'd like the night work in the time-lapse too.", 'source' => 'contact', 'status' => 'new']],
            [0, 16, ['name' => 'Karthik Raman', 'email' => 'karthik.r@example.com', 'message' => 'Do you have a showroom in Chennai where we can see the cameras?', 'source' => 'footer', 'status' => 'new']],
            [2, 11, ['name' => 'Fatima Sheikh', 'email' => 'fatima.sheikh@example.com', 'message' => 'What is the delivery time to Mumbai and do you offer installation?', 'source' => 'contact', 'status' => 'new']],
            [4, 14, ['name' => 'Amit Patel', 'email' => 'amit.patel@example.com', 'message' => 'Please send me the product catalogue and price list.', 'source' => 'footer', 'status' => 'replied']],
            [7, 10, ['name' => 'Deepa Iyer', 'email' => 'deepa.iyer@example.com', 'message' => 'Is there a student or NGO discount? We are documenting a school construction project.', 'source' => 'contact', 'status' => 'replied']],
            [11, 15, ['name' => 'Sanjay Verma', 'email' => 'sanjay.verma@example.com', 'message' => 'Thanks for the quick help last week, the camera is working great.', 'source' => 'contact', 'status' => 'closed']],
        ];

        $services = [
            [0, 8, ['name' => 'Ravi Kumar', 'email' => 'ravi.kumar@shapoorji.example.com', 'phone' => '+91 98450 11223', 'request_type' => 'Repair / technical issue', 'model' => 'ATL4500G', 'serial_number' => 'ATL45G-240311', 'location' => 'Tower B site, Hebbal, Bengaluru', 'message' => 'Camera stopped uploading since yesterday. Power LED is on but the 4G light keeps blinking.', 'status' => 'new']],
            [1, 13, ['name' => 'Meera Joshi', 'email' => 'meera.joshi@example.com', 'phone' => '+91 99200 44556', 'request_type' => 'Installation & site survey', 'model' => 'ATL3500', 'serial_number' => null, 'location' => 'Powai, Mumbai', 'message' => 'Need a site survey for 3 cameras on a new commercial project. Best mounting points and power planning.', 'status' => 'new']],
            [3, 10, ['name' => 'Harish Babu', 'email' => 'harish@example.com', 'phone' => '+91 94440 77889', 'request_type' => 'Maintenance visit', 'model' => 'ATL4500', 'serial_number' => 'ATL45-230987', 'location' => 'OMR, Chennai', 'message' => 'Lens needs cleaning after the monsoon and the housing seal should be checked.', 'status' => 'in_progress']],
            [6, 15, ['name' => 'Gurpreet Kaur', 'email' => 'gurpreet@example.com', 'phone' => '+91 98140 22334', 'request_type' => 'Project time-lapse service', 'model' => null, 'serial_number' => null, 'location' => 'Mohali, Punjab', 'message' => 'We want the final project film edited with music and drone shots for the inauguration.', 'status' => 'in_progress']],
            [9, 11, ['name' => 'Joseph Mathew', 'email' => 'joseph.mathew@example.com', 'phone' => '+91 97450 55667', 'request_type' => 'Repair / technical issue', 'model' => 'T330', 'serial_number' => 'T330-221045', 'location' => 'Kakkanad, Kochi', 'message' => 'Timestamps on photos are wrong after a power cut.', 'status' => 'resolved']],
            [13, 9, ['name' => 'Ankit Agarwal', 'email' => 'ankit.agarwal@example.com', 'phone' => '+91 98300 99001', 'request_type' => 'Maintenance visit', 'model' => 'X500', 'serial_number' => 'X500-210776', 'location' => 'Salt Lake, Kolkata', 'message' => 'Annual maintenance visit as per AMC.', 'status' => 'closed']],
        ];

        $warranties = [
            [0, 11, ['name' => 'Suresh Reddy', 'email' => 'suresh.reddy@example.com', 'phone' => '+91 90000 12345', 'company' => 'Aparna Constructions', 'model' => 'ATL4500G', 'serial_number' => 'ATL45G-250112', 'purchase_date' => now()->subDays(10)->toDateString(), 'purchased_from' => 'ATLI India', 'invoice_number' => 'ATLI/25-26/0412', 'status' => 'new']],
            [1, 17, ['name' => 'Pooja Shah', 'email' => 'pooja.shah@example.com', 'phone' => '+91 98250 67890', 'company' => null, 'model' => 'ATL3500', 'serial_number' => 'ATL35-250098', 'purchase_date' => now()->subDays(20)->toDateString(), 'purchased_from' => 'BuildCam Solutions', 'invoice_number' => 'BCS-1183', 'status' => 'new']],
            [4, 12, ['name' => 'Rajesh Pillai', 'email' => 'rajesh.pillai@example.com', 'phone' => '+91 94470 34567', 'company' => 'Pillai & Sons Builders', 'model' => 'ATL4500', 'serial_number' => 'ATL45-250045', 'purchase_date' => now()->subMonths(2)->toDateString(), 'purchased_from' => 'ATLI India', 'invoice_number' => 'ATLI/25-26/0288', 'status' => 'verified']],
            [7, 9, ['name' => 'Nikhil Jain', 'email' => 'nikhil.jain@example.com', 'phone' => '+91 99820 45678', 'company' => 'Jain Infra', 'model' => 'X500', 'serial_number' => 'X500-240931', 'purchase_date' => now()->subMonths(3)->toDateString(), 'purchased_from' => 'SecureVision Systems', 'invoice_number' => null, 'status' => 'verified']],
            [12, 14, ['name' => 'Tarun Bose', 'email' => 'tarun.bose@example.com', 'phone' => '+91 98310 56789', 'company' => null, 'model' => 'T330', 'serial_number' => 'UNKNOWN-001', 'purchase_date' => now()->subYears(2)->toDateString(), 'purchased_from' => 'Online marketplace', 'invoice_number' => null, 'status' => 'rejected', 'admin_notes' => 'Serial number not in our records and purchased from an unauthorised seller.']],
        ];

        $this->seed(QuoteRequest::class, 'business_email', $quotes);
        $this->seed(PartnerApplication::class, 'business_email', $partners);
        $this->seed(ContactMessage::class, 'email', $contacts);
        $this->seed(ServiceRequest::class, 'email', $services);
        $this->seed(WarrantyRegistration::class, 'email', $warranties);
    }

    /**
     * @param  class-string<Model>  $model
     * @param  array<int, array{0: int, 1: int, 2: array<string, mixed>}>  $rows
     */
    private function seed(string $model, string $key, array $rows): void
    {
        foreach ($rows as [$daysAgo, $hour, $attributes]) {
            if ($model::where($key, $attributes[$key])->exists()) {
                continue;
            }

            $item = new $model($attributes);
            $item->created_at = $item->updated_at = now()->subDays($daysAgo)->setTime($hour, rand(0, 59));
            $item->save();
        }
    }
}
