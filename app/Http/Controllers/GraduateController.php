<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GraduateController extends Controller
{
    /**
     * Browsable talent pool — certified academy graduates.
     */
    public function index(Request $request): View
    {
        $this->authorize('candidates.view');

        $graduates = Candidate::query()
            ->whereHas('enrollments', fn ($e) => $e->where('status', 'certified'))
            ->with([
                'tags:id,name',
                'enrollments' => fn ($e) => $e->where('status', 'certified')->with('course:id,title_ar,title_en,track'),
            ])
            ->when(
                $search = trim((string) $request->input('search', '')),
                function ($query) use ($search) {
                    $query->where(function ($inner) use ($search) {
                        $inner->where('first_name', 'like', '%'.$search.'%')
                            ->orWhere('last_name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%')
                            ->orWhere('skills', 'like', '%'.$search.'%');
                    });
                }
            )
            ->when(
                $request->filled('track'),
                fn ($query) => $query->whereHas('enrollments', fn ($e) => $e->where('status', 'certified')
                    ->whereHas('course', fn ($c) => $c->where('track', $request->input('track'))))
            )
            ->orderByDesc('updated_at')
            ->paginate(12)
            ->withQueryString();

        $tracks = \App\Models\Course::whereIn('id', function ($q) {
            $q->select('course_id')->from('enrollments')->where('status', 'certified');
        })->distinct()->pluck('track')->filter()->values();

        return view('graduates.index', compact('graduates', 'tracks'));
    }
}
