<?php

namespace App\Http\Controllers\Admin;

class WarrantyRegistrationController extends InboxController
{
    protected string $key = 'warranty-registrations';

    protected array $searchColumns = ['name', 'email', 'phone', 'company', 'model', 'serial_number', 'invoice_number', 'purchased_from'];
}
