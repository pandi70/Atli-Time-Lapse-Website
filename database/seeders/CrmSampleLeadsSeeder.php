<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Product;
use App\Models\State;
use App\Models\User;
use App\Services\Crm\LeadIntake;
use App\Services\Crm\LeadStageService;
use App\Support\Crm\Pipeline;
use Illuminate\Database\Seeder;

/**
 * 15 sample CRM leads for demos and training: every lead source, 12 states, and leads spread
 * across the pipeline (new, SLA warning/breached, under review, on hold, lost, junk,
 * unread customer reply, follow-up due).
 *
 * Run: php artisan db:seed --class=CrmSampleLeadsSeeder
 *
 * Leads go through the normal intake (customer account, routing, SLA clock, timeline) with
 * emails switched off, so nothing is sent. Customer emails use example.com. Safe to run again:
 * a lead whose email already exists is skipped.
 */
class CrmSampleLeadsSeeder extends Seeder
{
    public function run(LeadIntake $intake, LeadStageService $stages): void
    {
        $admin = User::role('central_admin')->orderBy('id')->first();
        $sales = User::role('internal_sales')->orderBy('id')->first() ?? $admin;
        if (! $admin) {
            $this->command?->error('No Central Admin user found: create one first.');

            return;
        }

        $product = fn (string $sku) => Product::where('sku', $sku)->value('id');
        $state = fn (string $name) => State::where('name', $name)->value('id');

        $created = 0;
        foreach ($this->samples() as $s) {
            if (Lead::where('email', $s['email'])->exists()) {
                continue;
            }

            $items = collect($s['items'] ?? [])->map(fn ($qty, $sku) => [
                'product_id' => $product($sku), 'quantity' => $qty, 'needs_solar' => $s['solar'] ?? false,
            ])->filter(fn ($i) => $i['product_id'])->values()->all();

            $lead = $intake->ingest([
                'lead_source' => $s['source'],
                'contact' => ['full_name' => $s['name'], 'mobile' => $s['mobile'], 'email' => $s['email'], 'designation' => $s['designation'] ?? null],
                'company' => ['name' => $s['company'] ?? null],
                'location' => ['state_id' => isset($s['state']) ? $state($s['state']) : null, 'city' => $s['city'] ?? null, 'pincode' => $s['pincode'] ?? null],
                'items' => $items,
                'project_notes' => $s['notes'],
                'assigned_user_id' => $sales->id,
            ], sendEmails: false)['lead'];

            // Age the lead so SLA clocks and "days old" look realistic.
            $born = now()->subHours($s['age_hours'] ?? 1);
            $lead->forceFill(['created_at' => $born, 'sla_started_at' => $born, 'stage_changed_at' => $born, 'last_activity_at' => $born])->saveQuietly();
            LeadActivity::where('lead_id', $lead->id)->update(['created_at' => $born, 'occurred_at' => $born]);

            foreach ($s['steps'] ?? [] as [$type, $value]) {
                $lead->refresh();
                match ($type) {
                    'call' => LeadActivity::create([
                        'lead_id' => $lead->id, 'user_id' => $sales->id, 'type' => 'call', 'outcome' => $value[0], 'body' => $value[1],
                        'occurred_at' => now()->subHours(max(1, ($s['age_hours'] ?? 2) - 1)),
                    ]),
                    'stage' => $stages->transition($lead, $value[0], $value[1] ?? [], $value[0] === Pipeline::JUNK ? $admin : $sales),
                    'follow_up' => $lead->forceFill(['next_follow_up_at' => $value])->saveQuietly(),
                    'unread' => $lead->forceFill(['unread_reply_at' => $value])->saveQuietly(),
                };
            }
            $created++;
        }

        $this->command?->info("Sample leads created: {$created} (skipped ".(count($this->samples()) - $created).' that already existed).');
    }

    /** @return list<array<string, mixed>> */
    private function samples(): array
    {
        $review = fn (string $remarks) => ['stage', [Pipeline::UNDER_REVIEW, ['remarks' => $remarks]]];

        return [
            ['source' => 'website_rfq', 'name' => 'Karthik Subramanian', 'designation' => 'Site Engineer', 'company' => 'Coimbatore Infra Projects', 'mobile' => '9843011201', 'email' => 'karthik.s@example.com',
                'state' => 'Tamil Nadu', 'city' => 'Coimbatore', 'pincode' => '641018', 'items' => ['ATL4500' => 2], 'age_hours' => 1,
                'notes' => 'Two cameras for a 12-storey residential tower. Mains power available on site.'],
            ['source' => 'website_rfq', 'name' => 'Ananya Rao', 'designation' => 'Project Director', 'company' => 'Skyline Constructions Pvt Ltd', 'mobile' => '9886023402', 'email' => 'ananya.rao@example.com',
                'state' => 'Karnataka', 'city' => 'Bengaluru', 'pincode' => '560066', 'items' => ['ATL4500G' => 4], 'solar' => true, 'age_hours' => 120,
                'notes' => 'Metro depot build, 24 months. No mains power at two of the four camera points.'],
            ['source' => 'website_rfq', 'name' => 'Rohit Deshmukh', 'designation' => 'Marketing Manager', 'company' => 'Pune Realty Group', 'mobile' => '9822045603', 'email' => 'rohit.d@example.com',
                'state' => 'Maharashtra', 'city' => 'Pune', 'pincode' => '411045', 'items' => ['ATL3500' => 1, 'MAGICARMCLAMPKIT11' => 1], 'age_hours' => 44,
                'notes' => 'Timelapse for a launch video of our new township. Need it installed by next month.'],
            ['source' => 'phone', 'name' => 'Suresh Nair', 'designation' => 'Owner', 'company' => 'Nair Builders', 'mobile' => '9447056704', 'email' => 'suresh.nair@example.com',
                'state' => 'Kerala', 'city' => 'Kochi', 'pincode' => '682024', 'items' => ['ATL4500G' => 1], 'solar' => true, 'age_hours' => 30,
                'notes' => 'Called the toll-free number. Riverside villa project, remote site.',
                'steps' => [['call', ['Requirement noted', 'Wants a single 4G camera with solar. Will share site photos on WhatsApp.']], $review('Waiting for site photos')]],
            ['source' => 'whatsapp', 'name' => 'Farhan Siddiqui', 'designation' => 'Purchase Head', 'company' => 'Deccan Infratech', 'mobile' => '9849067805', 'email' => 'farhan.s@example.com',
                'state' => 'Telangana', 'city' => 'Hyderabad', 'pincode' => '500081', 'items' => ['X500' => 3], 'age_hours' => 6,
                'notes' => 'Asked on WhatsApp for pricing of 3 cameras for an IT park build.',
                'steps' => [$review('Comparing X500 and ATL4500 for them'), ['follow_up', now()->setTime(16, 0)]]],
            ['source' => 'referral', 'name' => 'Meera Iyer', 'designation' => 'Architect', 'company' => 'Studio Iyer Architects', 'mobile' => '9840078906', 'email' => 'meera.iyer@example.com',
                'state' => 'Tamil Nadu', 'city' => 'Chennai', 'pincode' => '600020', 'items' => ['T330' => 2], 'age_hours' => 72,
                'notes' => 'Referred by Chennai Metro Builders. Small commercial interiors project.',
                'steps' => [['stage', [Pipeline::ON_HOLD, ['remarks' => 'Client project starts in March', 're_engagement_date' => now()->addMonths(2)->toDateString()]]]]],
            ['source' => 'email', 'name' => 'Vikram Malhotra', 'designation' => 'Project Manager', 'company' => 'Capital Highways Ltd', 'mobile' => '9810089007', 'email' => 'vikram.m@example.com',
                'state' => 'Delhi', 'city' => 'New Delhi', 'pincode' => '110037', 'items' => ['ATL4500G' => 6, 'OUTDOOR4GLTEWIFIROUTERIP65' => 2], 'solar' => true, 'age_hours' => 50,
                'notes' => 'Emailed the sales inbox: flyover construction, 6 points along 3 km.',
                'steps' => [$review('Large order; site survey being planned'), ['unread', now()->subMinutes(40)]]],
            ['source' => 'walk_in', 'name' => 'Jignesh Patel', 'designation' => 'Director', 'company' => 'Patel Industrial Sheds', 'mobile' => '9825090108', 'email' => 'jignesh.p@example.com',
                'state' => 'Gujarat', 'city' => 'Ahmedabad', 'pincode' => '380015', 'items' => ['ATL3500' => 2], 'age_hours' => 3,
                'notes' => 'Visited the office with a drawing of the warehouse site.'],
            ['source' => 'website_quick_inquiry', 'name' => 'Arjun Mehta', 'mobile' => '9833001209', 'email' => 'arjun.mehta@example.com', 'age_hours' => 2,
                'notes' => 'Quick enquiry: do you rent cameras for 6 months?'],
            ['source' => 'website_rfq', 'name' => 'Sourav Ghosh', 'designation' => 'Civil Engineer', 'company' => 'Bengal Bridge Works', 'mobile' => '9830012310', 'email' => 'sourav.ghosh@example.com',
                'state' => 'West Bengal', 'city' => 'Kolkata', 'pincode' => '700091', 'items' => ['ATL4500' => 2], 'age_hours' => 200,
                'notes' => 'Bridge repair project. Budget approval pending.',
                'steps' => [$review('Quote discussed on call'), ['stage', [Pipeline::LOST, ['loss_reason' => 'budget', 'loss_remarks' => 'Budget for monitoring was cut from the project']]]]],
            ['source' => 'website_rfq', 'name' => 'Test User', 'mobile' => '9000012311', 'email' => 'test.user@example.com',
                'state' => 'Uttar Pradesh', 'city' => 'Lucknow', 'pincode' => '226010', 'items' => ['T330' => 1], 'age_hours' => 20,
                'notes' => 'asdf test test',
                'steps' => [['stage', [Pipeline::JUNK, ['remarks' => 'Test submission, not a real enquiry']]]]],
            ['source' => 'phone', 'name' => 'Lakshmi Prasad', 'designation' => 'Managing Partner', 'company' => 'Godavari Developers', 'mobile' => '9848023412', 'email' => 'lakshmi.p@example.com',
                'state' => 'Andhra Pradesh', 'city' => 'Visakhapatnam', 'pincode' => '530017', 'items' => ['ATL4500G' => 2], 'solar' => true, 'age_hours' => 28,
                'notes' => 'Port-side warehouse build; needs remote viewing for the head office.',
                'steps' => [['call', ['Called back', 'Explained 4G live view and cloud storage. Sending quote tomorrow.']]]],
            ['source' => 'website_rfq', 'name' => 'Harpreet Singh', 'designation' => 'Site In-charge', 'company' => 'Gurgaon Towers LLP', 'mobile' => '9811034513', 'email' => 'harpreet.s@example.com',
                'state' => 'Haryana', 'city' => 'Gurugram', 'pincode' => '122002', 'items' => ['ATL4500' => 3], 'age_hours' => 8,
                'notes' => 'Three towers, one camera each. Prefer delivery before the slab casting next month.'],
            ['source' => 'referral', 'name' => 'Pooja Sharma', 'designation' => 'Project Coordinator', 'company' => 'Pink City Hospitality', 'mobile' => '9829045614', 'email' => 'pooja.sharma@example.com',
                'state' => 'Rajasthan', 'city' => 'Jaipur', 'pincode' => '302017', 'items' => ['X500' => 1, 'STAINLESSSTEELCCLAMPBALLHEADSET' => 1], 'age_hours' => 96,
                'notes' => 'Hotel renovation, 9 months. Referred by an existing customer.',
                'steps' => [$review('Waiting for their final layout'), ['follow_up', now()->subDay()->setTime(11, 0)]]],
            ['source' => 'whatsapp', 'name' => 'Ramesh Kumar', 'designation' => 'Contractor', 'company' => 'RK Constructions', 'mobile' => '9940056715', 'email' => 'ramesh.k@example.com',
                'state' => 'Tamil Nadu', 'city' => 'Madurai', 'pincode' => '625020', 'items' => ['ATL3500' => 1], 'age_hours' => 0,
                'notes' => 'Sent a voice note asking for the price of one camera for a temple renovation.'],
        ];
    }
}
