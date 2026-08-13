<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ProjectPageController extends Controller
{
    /**
     * Render the single-page project tracker UI. All data on the page is
     * loaded client-side from the JSON API in routes/api.php.
     */
    public function index(): View
    {
        return view('projects.index');
    }
}
