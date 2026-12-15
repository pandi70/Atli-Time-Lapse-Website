@php
    // [label, url, active route pattern, heroicon, badge count]
    // Inbox items show no count badge in the sidebar; new items are shown by the bell and the dashboard.
    $inboxItems = collect($inboxSources)->map(fn ($source, $key) => [
        $source['label'], route($source['route'].'.index'), $source['route'].'.*', $source['icon'], 0,
    ])->values()->all();

    $u = auth()->user();
    $crmItems = array_values(array_filter([
        $u->can('leads.view') ? ['CRM Dashboard', route('admin.crm.dashboard'), 'admin.crm.dashboard', 'funnel', 0] : null,
        $u->can('leads.view') ? ['Leads', route('admin.crm.leads.index'), 'admin.crm.leads.*', 'clipboard', 0] : null,
        $u->can('customers.view') ? ['Customers', route('admin.crm.accounts.index'), 'admin.crm.accounts.*', 'user-group', 0] : null,
        $u->can('quotes.approve') ? ['Quote Approvals', route('admin.crm.approvals.index'), 'admin.crm.approvals.*', 'lock-closed', $crmApprovals ?? 0] : null,
        $u->can('leads.view') ? ['Purchase Orders', route('admin.crm.purchase-orders.index'), 'admin.crm.purchase-orders.*', 'document-check', 0] : null,
        $u->can('leads.view') ? ['WhatsApp', route('admin.crm.whatsapp.index'), 'admin.crm.whatsapp.*', 'whatsapp', $crmWhatsappUnmatched ?? 0] : null,
        $u->can('emails.unmatched') ? ['Unmatched Email', route('admin.crm.emails.unmatched'), 'admin.crm.emails.unmatched', 'envelope-open', $crmUnmatched ?? 0] : null,
    ]));
    $crmAdmin = array_values(array_filter([
        $u->can('crm.settings') ? ['CRM Settings', route('admin.crm.settings.edit'), 'admin.crm.settings.*', 'cog', 0] : null,
        $u->can('crm.settings') ? ['Distributors', route('admin.crm.distributors.index'), 'admin.crm.distributors.*', 'map', 0] : null,
        $u->can('audit.view') ? ['Audit Log', route('admin.crm.audit.index'), 'admin.crm.audit.*', 'shield', 0] : null,
    ]));
    // Phase 2 ERP (SRS §5.3–5.6)
    $erpItems = array_values(array_filter([
        $u->can('erp.view') ? ['Sales Orders', route('admin.erp.sales-orders.index'), 'admin.erp.sales-orders.*', 'fa-file-signature', 0] : null,
        $u->can('erp.view') ? ['Invoices', route('admin.erp.invoices.index'), 'admin.erp.invoices.*', 'fa-file-invoice-dollar', 0] : null,
        $u->can('erp.view') ? ['Credit / Debit Notes', route('admin.erp.notes.index'), 'admin.erp.notes.*', 'fa-file-circle-minus', 0] : null,
        $u->can('erp.view') ? ['Payments', route('admin.erp.payments.index'), 'admin.erp.payments.*', 'fa-indian-rupee-sign', 0] : null,
        $u->can('erp.view') ? ['Receivables Aging', route('admin.erp.receivables.index'), 'admin.erp.receivables.*', 'fa-hourglass-half', 0] : null,
        $u->can('erp.view') ? ['Dispatches', route('admin.erp.dispatches.index'), 'admin.erp.dispatches.*', 'fa-truck', 0] : null,
        $u->can('inventory.view') ? ['Inventory', route('admin.erp.inventory.index'), 'admin.erp.inventory.*', 'fa-warehouse', 0] : null,
        $u->can('inventory.view') ? ['Serials & Warranty', route('admin.erp.serials.index'), 'admin.erp.serials.*', 'fa-barcode', 0] : null,
        $u->can('exports.run') ? ['Accounting Export', route('admin.erp.exports.index'), 'admin.erp.exports.*', 'fa-file-export', 0] : null,
    ]));
    $site = $u->can('admin.site');

    $navGroups = array_filter([
        'Main' => [
            ['Dashboard', route('admin.dashboard'), 'admin.dashboard', 'chart-pie', 0],
        ],
        'CRM' => $crmItems,
        'ERP' => $erpItems,
        'Catalogue' => $site ? [
            ['Products', route('admin.products.index'), 'admin.products.*', 'camera', 0],
            ['Categories', route('admin.categories.index'), 'admin.categories.*', 'squares-2x2', 0],
        ] : [],
        'Inbox' => $site ? $inboxItems : [],
        'Settings' => $site ? array_merge($crmAdmin, [
            ['Company Settings', route('admin.company-settings.edit'), 'admin.company-settings.*', 'building-office', 0],
            ['Email Configuration', route('admin.email-settings.edit'), 'admin.email-settings.*', 'envelope', 0],
            ['Regions', route('admin.regions.index'), 'admin.regions.*', 'globe-alt', 0],
        ]) : $crmAdmin,
        'Access' => array_values(array_filter([
            $site ? ['Admin Users', route('admin.users.index'), 'admin.users.*', 'users', 0] : null,
            ['My Profile', route('admin.profile.edit'), 'admin.profile.*', 'user-circle', 0],
        ])),
    ]);
@endphp

<aside class="sidebar" id="sidebar">
    <a href="{{ route('admin.dashboard') }}" class="sidebar-brand">
        <div class="brand-icon">
            @if ($settings->logo_path)
                <img src="{{ asset('storage/'.$settings->logo_path) }}" alt="">
            @else
                <x-admin.icon name="camera" />
            @endif
        </div>
        <div class="brand-text">
            <strong>{{ $settings->company_name }}</strong>
            <small>Admin Panel</small>
        </div>
    </a>

    <nav class="sidebar-nav">
        @foreach ($navGroups as $group => $items)
            <div class="nav-label">{{ $group }}</div>
            @foreach ($items as [$label, $url, $pattern, $icon, $badge])
                <a href="{{ $url }}" class="nav-item {{ request()->routeIs($pattern) ? 'active' : '' }}">
                    <span class="nav-icon"><x-admin.icon :name="$icon" /></span>
                    <span class="nav-text">{{ $label }}</span>
                    @if ($badge > 0)
                        <span class="badge-count">{{ $badge > 99 ? '99+' : $badge }}</span>
                    @endif
                </a>
            @endforeach
        @endforeach
    </nav>

    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="sidebar-footer">
        <x-admin.icon name="globe-alt" /> <span>Open website</span> <x-admin.icon name="arrow-top-right-on-square" class="ext" />
    </a>
</aside>
