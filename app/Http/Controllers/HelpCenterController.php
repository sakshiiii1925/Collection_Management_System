<?php

namespace App\Http\Controllers;

class HelpCenterController extends Controller
{
    public function index()
    {
        return view('help.index', [
            'categories' => config('help.categories'),
            'faqs'       => config('help.faqs'),
            'support'    => array_filter(config('help.support')),
        ]);
    }
}