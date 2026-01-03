<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\CodeAnalysisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProjectController extends Controller
{
    protected CodeAnalysisService $analysisService;

    public function __construct(CodeAnalysisService $analysisService)
    {
        $this->analysisService = $analysisService;
    }

    /**
     * Show project upload form
     */
    public function create()
    {
        return view('projects.create');
    }

    /**
     * Store uploaded project
     */
    public function store(Request $request)
    {
        // Validate upload type first
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'language' => ['required', 'string', 'in:Python,JavaScript,Java,PHP,C++,C,Ruby,Go,Rust,Swift,Kotlin'],
            'upload_type' => ['required', 'string', 'in:zip,git'],
            'zip_file' => ['required_if:upload_type,zip', 'nullable', 'file', 'mimes:zip', 'max:5242880'], // 5GB max
            'git_repository_url' => ['required_if:upload_type,git', 'nullable', 'string', 'url', 'max:500'],
            'ignored_folders' => ['nullable', 'string', 'max:1000'], // Comma-separated folder names
        ]);

        try {
            // Process ignored folders - convert comma-separated string to JSON array
            $ignoredFoldersJson = null;
            if (!empty($validated['ignored_folders'])) {
                $folders = array_map('trim', explode(',', $validated['ignored_folders']));
                $folders = array_filter($folders); // Remove empty values
                $ignoredFoldersJson = json_encode(array_values($folders));
            }

            // Create project record
            $projectData = [
                'user_id' => Auth::id(),
                'name' => $validated['name'],
                'language' => $validated['language'],
                'upload_type' => $validated['upload_type'],
                'ignored_folders' => $ignoredFoldersJson,
                'status' => 'pending',
            ];

            // Handle ZIP upload
            if ($validated['upload_type'] === 'zip') {
                $projectData['zip_filename'] = $request->file('zip_file')->getClientOriginalName();
            } else {
                // Handle Git repository
                $projectData['git_repository_url'] = $validated['git_repository_url'];
            }

            $project = Project::create($projectData);

            // Process based on upload type
            $project->update(['status' => 'extracting']);
            
            if ($validated['upload_type'] === 'zip') {
                // Extract zip file
                $extractedPath = $this->analysisService->extractZip(
                    $request->file('zip_file'),
                    $project
                );
            } else {
                // Clone Git repository
                $extractedPath = $this->analysisService->cloneGitRepository(
                    $validated['git_repository_url'],
                    $project
                );
            }

            $project->update([
                'extracted_path' => $extractedPath,
                'status' => 'scanning',
            ]);

            // Scan files
            $files = $this->analysisService->scanProjectFiles($project);

            // Analyze files (async would be better, but for now synchronous)
            foreach ($files as $file) {
                $this->analysisService->analyzeFile($file, $project);
                $project->increment('scanned_files');
            }

            // Calculate quality score
            $qualityScore = $project->calculateQualityScore();
            $project->update([
                'quality_score' => $qualityScore,
                'status' => 'completed',
            ]);

            return redirect()->route('projects.show', $project)
                ->with('success', 'Project analyzed successfully!');

        } catch (\Exception $e) {
            Log::error('Project upload error: ' . $e->getMessage());
            
            if (isset($project)) {
                $project->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
            }

            return back()->withInput()
                ->withErrors(['error' => 'Failed to process project: ' . $e->getMessage()]);
        }
    }

    /**
     * Show project details
     */
    public function show(Project $project)
    {
        // Ensure user owns the project
        if ($project->user_id !== Auth::id()) {
            abort(403);
        }

        $project->load(['files.violations', 'violations']);
        
        return view('projects.show', compact('project'));
    }

    /**
     * List user's projects
     */
    public function index(Request $request)
    {
        $search = $request->get('search', '');
        $statusFilter = $request->get('status', '');
        $languageFilter = $request->get('language', '');
        
        $projectsQuery = Auth::user()->projects();
        
        // Apply search filter
        if ($search) {
            $projectsQuery->where(function($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                      ->orWhere('language', 'like', '%' . $search . '%');
            });
        }
        
        // Apply status filter
        if ($statusFilter) {
            $projectsQuery->where('status', $statusFilter);
        }
        
        // Apply language filter
        if ($languageFilter) {
            $projectsQuery->where('language', $languageFilter);
        }
        
        $projects = $projectsQuery->orderBy('created_at', 'desc')
            ->paginate(15)
            ->appends($request->query());

        // Get unique languages for filter dropdown
        $languages = Auth::user()->projects()
            ->distinct()
            ->pluck('language')
            ->filter()
            ->sort()
            ->values();

        return view('projects.index', compact('projects', 'search', 'statusFilter', 'languageFilter', 'languages'));
    }

    /**
     * Delete project
     */
    public function destroy(Project $project)
    {
        // Ensure user owns the project
        if ($project->user_id !== Auth::id()) {
            abort(403);
        }

        try {
            // Cleanup extracted files
            if ($project->extracted_path) {
                $fullPath = storage_path('app/' . $project->extracted_path);
                $this->analysisService->cleanupDirectory($fullPath);
            }

            $project->delete();

            return redirect()->route('projects.index')
                ->with('success', 'Project deleted successfully.');

        } catch (\Exception $e) {
            Log::error('Project deletion error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to delete project.']);
        }
    }
}