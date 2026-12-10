<?php

namespace App\Http\Controllers;

use App\Support\Guide;
use Illuminate\View\View;

class GuideController extends Controller
{
    public function __invoke(): View
    {
        return view('guide.index', [
            'html' => Guide::html(),
            'sections' => Guide::sections(),
        ]);
    }
}
