<?php

namespace App\Http\Controllers;

use App\Support\PlacementProgress;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Progress of running placements, with placements that need attention first. */
class ProgressController extends Controller
{
    public function index(Request $request): View
    {
        $rows = PlacementProgress::for($request->user(), trim((string) $request->query('q', '')));
        $attention = $rows->where('attention', true)->count();
        if ($request->boolean('attention')) {
            $rows = $rows->where('attention', true)->values();
        }

        return view('progress.index', ['rows' => $rows, 'attention' => $attention]);
    }
}
