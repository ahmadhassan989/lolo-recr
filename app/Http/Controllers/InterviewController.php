<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Interview;
use App\Models\Project;
use App\Notifications\InterviewScheduled;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InterviewController extends Controller
{
    /**
     * Display a monthly calendar of scheduled interviews.
     */
    public function calendar(Request $request): View
    {
        $this->authorize('candidates.view');

        $user = $request->user();
        $projectIds = $user->accessibleProjectIds();

        try {
            $month = $request->filled('month')
                ? Carbon::createFromFormat('Y-m', $request->string('month'))->startOfMonth()
                : now()->startOfMonth();
        } catch (\Throwable) {
            $month = now()->startOfMonth();
        }

        $start = $month->copy()->startOfWeek(Carbon::MONDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::MONDAY);

        $scoped = Interview::query()
            ->with(['candidate', 'project'])
            ->when($projectIds, fn ($query) => $query->whereIn('project_id', $projectIds->all()))
            ->when($request->filled('project_id'), fn ($query) => $query->where('project_id', $request->integer('project_id')));

        $interviews = (clone $scoped)
            ->whereBetween('interview_date', [$start, $end->copy()->endOfDay()])
            ->orderBy('interview_date')
            ->get()
            ->groupBy(fn ($interview) => $interview->interview_date->toDateString());

        $upcoming = (clone $scoped)
            ->where('interview_date', '>=', now())
            ->orderBy('interview_date')
            ->limit(6)
            ->get();

        $projectOptions = Project::query()
            ->orderBy('title_ar')
            ->when($projectIds, fn ($query) => $query->whereIn('id', $projectIds->all()))
            ->get(['id', 'title_ar', 'title_en']);

        // Academy live sessions share the same calendar for users who can see them
        $sessions = collect();
        $upcomingSessions = collect();
        if ($user->can('academy.view')) {
            $sessions = \App\Models\CourseSession::query()
                ->with('course')
                ->whereBetween('session_at', [$start, $end->copy()->endOfDay()])
                ->orderBy('session_at')
                ->get()
                ->groupBy(fn ($s) => $s->session_at->toDateString());

            $upcomingSessions = \App\Models\CourseSession::query()
                ->with('course')
                ->where('session_at', '>=', now())
                ->orderBy('session_at')
                ->limit(4)
                ->get();
        }

        return view('interviews.calendar', [
            'interviews' => $interviews,
            'upcoming' => $upcoming,
            'sessions' => $sessions,
            'upcomingSessions' => $upcomingSessions,
            'month' => $month,
            'start' => $start,
            'end' => $end,
            'projectOptions' => $projectOptions,
            'filters' => $request->only(['project_id', 'month']),
        ]);
    }

    /**
     * Store a newly created interview for the candidate.
     */
    public function store(Request $request, Candidate $candidate): RedirectResponse
    {
        $this->authorize('candidates.manage');

        $validated = $request->validate([
            'project_id' => ['nullable', 'exists:projects,id'],
            'interview_date' => ['required', 'date'],
            'interviewer' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(['hr', 'technical', 'final'])],
            'result' => ['required', Rule::in(['pending', 'passed', 'failed'])],
            'notes' => ['nullable', 'string'],
        ]);

        $interview = $candidate->interviews()->create($validated);

        try {
            $candidate->notify(new InterviewScheduled($interview));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('status', 'Interview logged successfully.');
    }

    /**
     * Update the specified interview.
     */
    public function update(Request $request, Interview $interview): RedirectResponse
    {
        $this->authorize('candidates.manage');

        $validated = $request->validate([
            'project_id' => ['nullable', 'exists:projects,id'],
            'interview_date' => ['required', 'date'],
            'interviewer' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(['hr', 'technical', 'final'])],
            'result' => ['required', Rule::in(['pending', 'passed', 'failed'])],
            'notes' => ['nullable', 'string'],
        ]);

        $interview->update($validated);

        return back()->with('status', 'Interview updated successfully.');
    }

    /**
     * Remove the specified interview.
     */
    public function destroy(Interview $interview): RedirectResponse
    {
        $this->authorize('candidates.manage');

        $interview->delete();

        return back()->with('status', 'Interview removed.');
    }
}
