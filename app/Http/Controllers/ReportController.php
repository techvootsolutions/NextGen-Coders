<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    /**
     * Show project report
     */
    public function show(Project $project)
    {
        // Ensure user owns the project
        if ($project->user_id !== Auth::id()) {
            abort(403);
        }

        $project->load(['files.violations', 'violations']);

        // Statistics
        $violationsBySeverity = $project->violations()
            ->selectRaw('severity, count(*) as count')
            ->groupBy('severity')
            ->pluck('count', 'severity')
            ->toArray();

        $violationsByCategory = $project->violations()
            ->selectRaw('category, count(*) as count')
            ->groupBy('category')
            ->pluck('count', 'category')
            ->toArray();

        $topViolationFiles = $project->files()
            ->select('files.*')
            ->leftJoin('violations', 'files.id', '=', 'violations.file_id')
            ->selectRaw('files.*, count(violations.id) as violation_count')
            ->groupBy('files.id')
            ->orderBy('violation_count', 'desc')
            ->limit(10)
            ->get();

        return view('reports.show', compact(
            'project',
            'violationsBySeverity',
            'violationsByCategory',
            'topViolationFiles'
        ));
    }

    /**
     * Export report as PDF
     */
    public function exportPdf(Project $project)
    {
        set_time_limit(3000);
        // Ensure user owns the project
        if ($project->user_id !== Auth::id()) {
            abort(403);
        }

        $project->load(['files.violations', 'violations']);

        // Statistics
        $violationsBySeverity = $project->violations()
            ->selectRaw('severity, count(*) as count')
            ->groupBy('severity')
            ->pluck('count', 'severity')
            ->toArray();

        $violationsByCategory = $project->violations()
            ->selectRaw('category, count(*) as count')
            ->groupBy('category')
            ->pluck('count', 'category')
            ->toArray();

        $topViolationFiles = $project->files()
            ->select('files.*')
            ->leftJoin('violations', 'files.id', '=', 'violations.file_id')
            ->selectRaw('files.*, count(violations.id) as violation_count')
            ->groupBy('files.id')
            ->orderBy('violation_count', 'desc')
            ->limit(10)
            ->get();

        $data = [
            'project' => $project,
            'violationsBySeverity' => $violationsBySeverity,
            'violationsByCategory' => $violationsByCategory,
            'topViolationFiles' => $topViolationFiles,
        ];
        
        $pdf = PDF::loadView('reports.pdf', $data);
        
        return $pdf->download("code-review-report-{$project->id}.pdf");
    }
}