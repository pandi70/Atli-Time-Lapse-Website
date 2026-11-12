<?php

namespace App\Http\Controllers\Admin;

class ContactMessageController extends InboxController
{
    protected string $key = 'contact-messages';

    protected array $searchColumns = ['name', 'email', 'message'];
}
