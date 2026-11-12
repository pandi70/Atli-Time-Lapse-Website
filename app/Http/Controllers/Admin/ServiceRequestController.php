<?php

namespace App\Http\Controllers\Admin;

class ServiceRequestController extends InboxController
{
    protected string $key = 'service-requests';

    protected array $searchColumns = ['name', 'email', 'phone', 'request_type', 'model', 'serial_number', 'location'];
}
