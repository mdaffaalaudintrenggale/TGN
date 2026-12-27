<?php

namespace App\Http\Controllers;

use App\Support\PublicStats;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        $stats = PublicStats::current();

        return view('pages.about', compact('stats'));
    }
}
