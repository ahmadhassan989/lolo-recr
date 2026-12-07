<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Interview;
use App\Models\JobOffer;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display high-level system statistics.
     */
    public function index(Request $request): View
    {
        $this->authorize('projects.view');

        $user = $request->user();
        $projectIds = $user->accessibleProjectIds();
        $dateFrom = $request->filled('from') ? $request->date('from') : null;
        $dateTo = $request->filled('to') ? $request->date('to') : null;

        $stats = [
            'candidates' => $this->candidateCount($projectIds, $dateFrom, $dateTo),
            'open_projects' => $this->openProjectCount($projectIds),
            'applications' => $this->applicationCount($projectIds, $dateFrom, $dateTo),
            'hired' => $this->hiredCount($projectIds, $dateFrom, $dateTo),
        ];

        $funnel = Application::query()
            ->selectRaw('status, COUNT(*) as total')
            ->when($projectIds, fn ($query) => $query->whereIn('project_id', $projectIds->all()))
            ->groupBy('status')
            ->pluck('total', 'status');

        $stale = Application::query()
            ->with(['candidate', 'job', 'project'])
            ->whereNotIn('status', ['hired', 'rejected'])
            ->where('updated_at', '<', now()->subDays(7))
            ->when($projectIds, fn ($query) => $query->whereIn('project_id', $projectIds->all()))
            ->orderBy('updated_at')
            ->limit(6)
            ->get();

        $upcoming = Interview::query()
            ->with(['candidate', 'project'])
            ->whereBetween('interview_date', [now()->startOfDay(), now()->addDays(7)->endOfDay()])
            ->when($projectIds, fn ($query) => $query->whereIn('project_id', $projectIds->all()))
            ->orderBy('interview_date')
            ->limit(6)
            ->get();

        $pendingOffers = JobOffer::query()
            ->with(['candidate', 'project'])
            ->where('status', 'pending')
            ->when($projectIds, fn ($query) => $query->whereIn('project_id', $projectIds->all()))
            ->latest()
            ->limit(6)
            ->get();

        $monthExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : 'DATE_FORMAT(created_at, "%Y-%m")';

        $monthly = Application::query()
            ->selectRaw($monthExpr.' as ym, COUNT(*) as total')
            ->where('created_at', '>=', now()->subMonths(11)->startOfMonth())
            ->when($projectIds, fn ($query) => $query->whereIn('project_id', $projectIds->all()))
            ->groupBy('ym')
            ->orderBy('ym')
            ->pluck('total', 'ym');

        $chart = collect(range(0, 11))->map(function ($i) use ($monthly) {
            $key = now()->subMonths(11 - $i)->format('Y-m');

            return ['label' => now()->subMonths(11 - $i)->format('M'), 'total' => (int) ($monthly[$key] ?? 0)];
        });

        return view('admin.dashboard', [
            'stats' => $stats,
            'funnel' => $funnel,
            'stale' => $stale,
            'upcoming' => $upcoming,
            'pendingOffers' => $pendingOffers,
            'chart' => $chart,
            'chartMax' => max(1, $chart->max('total')),
            'filters' => [
                'from' => $request->input('from'),
                'to' => $request->input('to'),
            ],
        ]);
    }

    protected function candidateCount(?Collection $projectIds, $dateFrom = null, $dateTo = null): int
    {
        if (! $projectIds) {
            return Candidate::query()
                ->when($dateFrom, fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
                ->when($dateTo, fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
                ->count();
        }

        if ($projectIds->isEmpty()) {
            return 0;
        }

        return Candidate::whereHas('applications', function ($query) use ($projectIds) {
            $query->whereIn('project_id', $projectIds->all());
        })
            ->when($dateFrom, fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->count();
    }

    protected function openProjectCount(?Collection $projectIds): int
    {
        if (! $projectIds) {
            return Project::where('status', 'open')->count();
        }

        if ($projectIds->isEmpty()) {
            return 0;
        }

        return Project::where('status', 'open')
            ->whereIn('id', $projectIds->all())
            ->count();
    }

    protected function applicationCount(?Collection $projectIds, $dateFrom = null, $dateTo = null): int
    {
        if (! $projectIds) {
            return Application::query()
                ->when($dateFrom, fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
                ->when($dateTo, fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
                ->count();
        }

        if ($projectIds->isEmpty()) {
            return 0;
        }

        return Application::whereIn('project_id', $projectIds->all())
            ->when($dateFrom, fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->count();
    }

    protected function hiredCount(?Collection $projectIds, $dateFrom = null, $dateTo = null): int
    {
        if (! $projectIds) {
            return Application::query()
                ->where('status', 'hired')
                ->when($dateFrom, fn ($query) => $query->whereDate('updated_at', '>=', $dateFrom))
                ->when($dateTo, fn ($query) => $query->whereDate('updated_at', '<=', $dateTo))
                ->count();
        }

        if ($projectIds->isEmpty()) {
            return 0;
        }

        return Application::where('status', 'hired')
            ->whereIn('project_id', $projectIds->all())
            ->when($dateFrom, fn ($query) => $query->whereDate('updated_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('updated_at', '<=', $dateTo))
            ->count();
    }
}
