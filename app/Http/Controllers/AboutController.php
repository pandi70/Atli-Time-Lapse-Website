<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;

class AboutController extends Controller
{
    public function index()
    {
        return view('about', [
            'settings' => CompanySetting::current(),
        ]);
    }
}
