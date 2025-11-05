<?php

namespace Codizium\CocoCore\Controllers;

use Codizium\CocoCore\Mails\DemoRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class RequestDemoController extends BaseController
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|min:10',
            'Organization_name' => 'required|string|max:255',
            'student_count' => 'nullable|string|max:255',
            'message' => 'nullable|string|max:1000',
        ]);

        // Store in database or send email
        Mail::to('hello@illimi.africa')->send(new DemoRequest($validated));

        return redirect()->back()->with('success', 'Demo request submitted successfully! We will contact you soon.');
    }
}
