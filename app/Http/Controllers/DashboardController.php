<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Show dashboard
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Statistics
        $totalProjects = $user->projects()->count();
        $completedProjects = $user->projects()->where('status', 'completed')->count();
        $totalViolations = $user->projects()
            ->join('violations', 'projects.id', '=', 'violations.project_id')
            ->count();
        
        $highSeverityViolations = $user->projects()
            ->join('violations', 'projects.id', '=', 'violations.project_id')
            ->where('violations.severity', 'High')
            ->count();

        // Recent projects with search
        $search = $request->get('search', '');
        $recentProjectsQuery = $user->projects()
            ->orderBy('created_at', 'desc');
        
        if ($search) {
            $recentProjectsQuery->where(function($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                      ->orWhere('language', 'like', '%' . $search . '%')
                      ->orWhere('status', 'like', '%' . $search . '%');
            });
        }
        
        $recentProjects = $recentProjectsQuery->limit(3)->get();
        
        // Prepare projects data for JavaScript (for client-side filtering)
        $projectsForJs = $recentProjects->map(function($project) {
            return [
                'id' => $project->id,
                'name' => $project->name,
                'language' => $project->language,
                'status' => $project->status,
                'created_at' => $project->created_at->diffForHumans(),
                'url' => route('projects.show', $project)
            ];
        })->toArray();

        // Projects by status
        $projectsByStatus = $user->projects()
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // Top projects by violation count
        $topViolationProjects = $user->projects()
            ->select('projects.*', DB::raw('count(violations.id) as violation_count'))
            ->leftJoin('violations', 'projects.id', '=', 'violations.project_id')
            ->groupBy('projects.id')
            ->orderBy('violation_count', 'desc')
            ->limit(5)
            ->get();

        return view('dashboard', compact(
            'totalProjects',
            'completedProjects',
            'totalViolations',
            'highSeverityViolations',
            'recentProjects',
            'projectsByStatus',
            'topViolationProjects',
            'search',
            'projectsForJs'
        ));
    }
}