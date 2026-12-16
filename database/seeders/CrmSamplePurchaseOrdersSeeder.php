<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\PurchaseOrder;
use App\Models\Quote;
use App\Models\User;
use App\Services\Crm\LeadIntake;
use App\Services\Crm\PurchaseOrderService;
use App\Services\Crm\QuoteService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * 20 sample won orders for demos and training. Each one runs the real flow: lead -> quote
 * (sent, with its PDF) -> customer PO uploaded -> Order Won. Three POs differ from the quote by
 * more than the ±₹5 tolerance and carry a justification note; one differs by 50 paise (within it).
 *
 * Run: php artisan db:seed --class=CrmSamplePurchaseOrdersSeeder
 *
 * No email leaves the server: for this run the mailer is set to "log" and mail is sent at once
 * instead of queued, so quote and order-won emails are only written to storage/logs. Customer
 * emails use example.com. Safe to run again: a lead whose email already exists is skipped.
 */
class CrmSamplePurchaseOrdersSeeder extends Seeder
{
    public function run(LeadIntake $intake, QuoteService $quotes, PurchaseOrderService $orders): void
    {
        config(['mail.default' => 'log', 'queue.default' => 'sync']);

        $admin = User::role('central_admin')->orderBy('id')->first();
        $sales = User::role('internal_sales')->orderBy('id')->first() ?? $admin;
        if (! $admin) {
            $this->command?->error('No Central Admin user found: create one first.');

            return;
        }

        $created = 0;
        foreach ($this->samples() as $i => $s) {
            if (Lead::where('email', $s['email'])->exists()) {
                continue;
            }

            $items = collect($s['items'])->map(fn ($qty, $sku) => ['sku_code' => $sku, 'quantity' => $qty, 'needs_solar' => false])->values()->all();
            $lead = $intake->ingest([
                'lead_source' => $s['source'],
                'contact' => ['full_name' => $s['name'], 'mobile' => $s['mobile'], 'email' => $s['email'], 'designation' => $s['designation']],
                'company' => ['name' => $s['company']],
                'location' => ['state_id' => \App\Models\State::where('name', $s['state'])->value('id'), 'city' => $s['city'], 'pincode' => $s['pincode']],
                'items' => $items,
                'project_notes' => $s['notes'],
                'assigned_user_id' => $sales->id,
            ], sendEmails: false)['lead'];

            // Quote: drafted from the lead, then sent (Central Admin, so any deviation is confirmed).
            $quote = $quotes->draftFor($lead);
            $quotes->send($quote, [
                'to' => $lead->email,
                'subject' => 'Quotation '.$quote->label().' — ATLI India',
                'message' => "Dear {$lead->contact_name},\n\nPlease find attached our quotation {$quote->label()}.\n\nWarm regards,\nATLI India",
                'confirm_deviation' => true,
                'deviation_note' => 'Sample data',
            ], $admin);
            $quote = $quote->fresh();

            // Customer PO against that quote.
            $total = (float) $quote->grand_total;
            $poValue = isset($s['po_diff']) ? round($total + $s['po_diff'], 2) : $total;
            $orders->record($lead->fresh(), [
                'quote_id' => $quote->id,
                'po_number' => $s['po'],
                'po_date' => now()->subDays($s['days_ago'])->toDateString(),
                'po_value' => $poValue,
                'variance_note' => $s['note'] ?? null,
                'shipping_address' => $s['city'].' - '.$s['pincode'],
            ], $this->poFile($s['po']), $sales);

            $this->backdate($lead->fresh(), $quote, $s['days_ago']);
            $created++;
        }

        $this->command?->info("Sample purchase orders created: {$created} (skipped ".(count($this->samples()) - $created).' that already existed).');
    }

    /** A small, valid one-page PDF standing in for the customer's PO document. */
    private function poFile(string $poNumber): UploadedFile
    {
        $text = 'Sample purchase order '.$poNumber;
        $stream = "BT /F1 18 Tf 72 720 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $n => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($n + 1)." 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }
        $pdf .= 'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        $path = tempnam(sys_get_temp_dir(), 'po');
        file_put_contents($path, $pdf);

        return new UploadedFile($path, preg_replace('/[^A-Za-z0-9-]+/', '-', $poNumber).'.pdf', 'application/pdf', null, true);
    }

    /** Spread the orders over the last two months so lists and reports look realistic. */
    private function backdate(Lead $lead, Quote $quote, int $daysAgo): void
    {
        $won = now()->subDays($daysAgo)->setTime(15, 30);
        $sent = $won->copy()->subDays(6)->setTime(11, 0);
        $born = $sent->copy()->subDays(2)->setTime(10, 15);

        $lead->forceFill(['created_at' => $born, 'sla_started_at' => $born, 'first_response_at' => $sent, 'won_at' => $won, 'closed_at' => $won, 'stage_changed_at' => $won, 'last_activity_at' => $won])->saveQuietly();
        $quote->forceFill(['created_at' => $born, 'issue_date' => $sent->toDateString(), 'valid_until' => $sent->copy()->addDays(15)->toDateString(), 'sent_at' => $sent])->saveQuietly();
        PurchaseOrder::where('lead_id', $lead->id)->update(['created_at' => $won, 'updated_at' => $won]);
        foreach (LeadActivity::where('lead_id', $lead->id)->get() as $activity) {
            $at = match (true) {
                in_array($activity->type, ['po'], true) || str_contains((string) $activity->outcome, 'Order Won') => $won,
                $activity->type === 'quote' && str_contains((string) $activity->outcome, 'sent') => $sent,
                default => $born,
            };
            $activity->forceFill(['created_at' => $at, 'occurred_at' => $at])->saveQuietly();
        }
    }

    /** @return list<array<string, mixed>> */
    private function samples(): array
    {
        return [
            ['company' => 'Velachery Heights Builders', 'name' => 'Balaji Krishnan', 'designation' => 'Project Manager', 'mobile' => '9841000101', 'email' => 'balaji.k@example.com', 'state' => 'Tamil Nadu', 'city' => 'Chennai', 'pincode' => '600042', 'source' => 'website_rfq', 'items' => ['ATL4500G' => 3], 'po' => 'VHB/PO/2026/041', 'days_ago' => 2, 'notes' => 'Residential towers, 3 camera points.'],
            ['company' => 'Mysore Road Infra Pvt Ltd', 'name' => 'Naveen Gowda', 'designation' => 'Purchase Manager', 'mobile' => '9845000102', 'email' => 'naveen.g@example.com', 'state' => 'Karnataka', 'city' => 'Bengaluru', 'pincode' => '560059', 'source' => 'phone', 'items' => ['ATL4500' => 4], 'po' => 'MRI-PO-7781', 'days_ago' => 4, 'notes' => 'Elevated road project.'],
            ['company' => 'Konkan Coastal Resorts', 'name' => 'Sneha Kulkarni', 'designation' => 'Owner', 'mobile' => '9822000103', 'email' => 'sneha.k@example.com', 'state' => 'Maharashtra', 'city' => 'Ratnagiri', 'pincode' => '415612', 'source' => 'referral', 'items' => ['ATL4500G' => 1, 'OUTDOOR4GLTEWIFIROUTERIP65' => 1], 'po' => 'KCR/2026/PO-12', 'days_ago' => 5, 'notes' => 'Beach resort build, remote site.'],
            ['company' => 'Hitech City Developers', 'name' => 'Srinivas Reddy', 'designation' => 'GM Projects', 'mobile' => '9849000104', 'email' => 'srinivas.r@example.com', 'state' => 'Telangana', 'city' => 'Hyderabad', 'pincode' => '500032', 'source' => 'website_rfq', 'items' => ['X500' => 5], 'po' => 'HCD/PO/26-27/118', 'days_ago' => 7, 'notes' => 'Commercial office campus.'],
            ['company' => 'Malabar Infra Works', 'name' => 'Anil Menon', 'designation' => 'Director', 'mobile' => '9447000105', 'email' => 'anil.menon@example.com', 'state' => 'Kerala', 'city' => 'Kozhikode', 'pincode' => '673004', 'source' => 'whatsapp', 'items' => ['ATL3500' => 2], 'po' => 'MIW-0456', 'days_ago' => 9, 'notes' => 'Hospital extension block.',
                'po_diff' => -150.00, 'note' => 'Customer negotiated a small discount on the phone; approved by Arun Kumar.'],
            ['company' => 'Yamuna Expressway Projects', 'name' => 'Amit Verma', 'designation' => 'Site Head', 'mobile' => '9810000106', 'email' => 'amit.verma@example.com', 'state' => 'Uttar Pradesh', 'city' => 'Noida', 'pincode' => '201301', 'source' => 'email', 'items' => ['ATL4500G' => 4], 'po' => 'YEP/PO/2026/233', 'days_ago' => 11, 'notes' => 'Interchange construction.'],
            ['company' => 'Sabarmati Riverfront Co', 'name' => 'Kunal Shah', 'designation' => 'Project Engineer', 'mobile' => '9825000107', 'email' => 'kunal.shah@example.com', 'state' => 'Gujarat', 'city' => 'Ahmedabad', 'pincode' => '380009', 'source' => 'website_rfq', 'items' => ['ATL4500' => 2, 'MAGICARMCLAMPKIT11' => 2], 'po' => 'SRC-PO-9912', 'days_ago' => 13, 'notes' => 'Promenade works.'],
            ['company' => 'Salt Lake Metro Constructions', 'name' => 'Debashis Roy', 'designation' => 'Purchase Officer', 'mobile' => '9830000108', 'email' => 'debashis.roy@example.com', 'state' => 'West Bengal', 'city' => 'Kolkata', 'pincode' => '700091', 'source' => 'phone', 'items' => ['ATL4500G' => 2], 'po' => 'SLMC/26/PO/077', 'days_ago' => 15, 'notes' => 'Metro station build.'],
            ['company' => 'Aravalli Housing Ltd', 'name' => 'Rajat Bansal', 'designation' => 'Marketing Head', 'mobile' => '9811000109', 'email' => 'rajat.bansal@example.com', 'state' => 'Haryana', 'city' => 'Gurugram', 'pincode' => '122018', 'source' => 'website_rfq', 'items' => ['ATL3500' => 3], 'po' => 'AHL/PO/1203', 'days_ago' => 18, 'notes' => 'Launch timelapse for a housing project.'],
            ['company' => 'Pink City Malls', 'name' => 'Nidhi Agarwal', 'designation' => 'Project Coordinator', 'mobile' => '9829000110', 'email' => 'nidhi.a@example.com', 'state' => 'Rajasthan', 'city' => 'Jaipur', 'pincode' => '302021', 'source' => 'referral', 'items' => ['X500' => 2], 'po' => 'PCM-2026-PO-31', 'days_ago' => 20, 'notes' => 'Shopping mall renovation.'],
            ['company' => 'Krishna Delta Ports', 'name' => 'Venkat Rao', 'designation' => 'Chief Engineer', 'mobile' => '9848000111', 'email' => 'venkat.rao@example.com', 'state' => 'Andhra Pradesh', 'city' => 'Vijayawada', 'pincode' => '520010', 'source' => 'email', 'items' => ['ATL4500G' => 5], 'po' => 'KDP/PO/26/0019', 'days_ago' => 23, 'notes' => 'Port warehouse expansion.',
                'po_diff' => 779.00, 'note' => 'Customer added one spare camera on the PO; a revised quote will follow.'],
            ['company' => 'Capital Smart City Ltd', 'name' => 'Ritu Kapoor', 'designation' => 'Deputy Manager', 'mobile' => '9810000112', 'email' => 'ritu.kapoor@example.com', 'state' => 'Delhi', 'city' => 'New Delhi', 'pincode' => '110001', 'source' => 'website_rfq', 'items' => ['ATL4500' => 6], 'po' => 'CSCL/PO/2026/556', 'days_ago' => 26, 'notes' => 'Smart city road works, six points.'],
            ['company' => 'Tirupur Textile Parks', 'name' => 'Senthil Kumar', 'designation' => 'Managing Director', 'mobile' => '9843000113', 'email' => 'senthil.k@example.com', 'state' => 'Tamil Nadu', 'city' => 'Tiruppur', 'pincode' => '641604', 'source' => 'walk_in', 'items' => ['T330' => 4], 'po' => 'TTP-PO-0088', 'days_ago' => 29, 'notes' => 'Factory shed construction.'],
            ['company' => 'Mangaluru Port Logistics', 'name' => 'Prakash Shetty', 'designation' => 'Operations Head', 'mobile' => '9845000114', 'email' => 'prakash.s@example.com', 'state' => 'Karnataka', 'city' => 'Mangaluru', 'pincode' => '575001', 'source' => 'phone', 'items' => ['ATL4500G' => 2, 'STAINLESSSTEELCCLAMPBALLHEADSET' => 2], 'po' => 'MPL/2026/PO-64', 'days_ago' => 32, 'notes' => 'Logistics yard build.'],
            ['company' => 'Nagpur Orange Infra', 'name' => 'Pallavi Joshi', 'designation' => 'Purchase Manager', 'mobile' => '9822000115', 'email' => 'pallavi.j@example.com', 'state' => 'Maharashtra', 'city' => 'Nagpur', 'pincode' => '440010', 'source' => 'website_rfq', 'items' => ['ATL4500' => 3], 'po' => 'NOI/PO/26/301', 'days_ago' => 36, 'notes' => 'Flyover construction.'],
            ['company' => 'Warangal Heritage Trust', 'name' => 'Madhavi Latha', 'designation' => 'Trustee', 'mobile' => '9849000116', 'email' => 'madhavi.l@example.com', 'state' => 'Telangana', 'city' => 'Warangal', 'pincode' => '506002', 'source' => 'referral', 'items' => ['ATL3500' => 1], 'po' => 'WHT-PO-2026-07', 'days_ago' => 40, 'notes' => 'Temple restoration, 18 months.'],
            ['company' => 'Thrissur Builders Association', 'name' => 'Joseph Thomas', 'designation' => 'Secretary', 'mobile' => '9447000117', 'email' => 'joseph.t@example.com', 'state' => 'Kerala', 'city' => 'Thrissur', 'pincode' => '680001', 'source' => 'whatsapp', 'items' => ['X500' => 3], 'po' => 'TBA/PO/0042', 'days_ago' => 44, 'notes' => 'Community hall build.'],
            ['company' => 'Surat Diamond Bourse Contractors', 'name' => 'Hardik Desai', 'designation' => 'Site Manager', 'mobile' => '9825000118', 'email' => 'hardik.d@example.com', 'state' => 'Gujarat', 'city' => 'Surat', 'pincode' => '395007', 'source' => 'email', 'items' => ['ATL4500G' => 3], 'po' => 'SDBC-PO-1180', 'days_ago' => 48, 'notes' => 'Office tower fit-out.',
                'po_diff' => -0.50, 'note' => null],
            ['company' => 'Lucknow Metro Rail Works', 'name' => 'Saurabh Tiwari', 'designation' => 'Project Engineer', 'mobile' => '9839000119', 'email' => 'saurabh.t@example.com', 'state' => 'Uttar Pradesh', 'city' => 'Lucknow', 'pincode' => '226010', 'source' => 'website_rfq', 'items' => ['ATL4500' => 4], 'po' => 'LMRW/26/PO/412', 'days_ago' => 53, 'notes' => 'Metro depot.',
                'po_diff' => 1200.00, 'note' => 'PO includes installation charges agreed separately with the customer.'],
            ['company' => 'Coromandel Solar Parks', 'name' => 'Divya Raghavan', 'designation' => 'Procurement Lead', 'mobile' => '9940000120', 'email' => 'divya.r@example.com', 'state' => 'Tamil Nadu', 'city' => 'Tuticorin', 'pincode' => '628001', 'source' => 'phone', 'items' => ['ATL4500G' => 4, 'OUTDOOR4GLTEWIFIROUTERIP65' => 2], 'po' => 'CSP/PO/2026/0901', 'days_ago' => 58, 'notes' => 'Solar park construction, off-grid site.'],
        ];
    }
}
