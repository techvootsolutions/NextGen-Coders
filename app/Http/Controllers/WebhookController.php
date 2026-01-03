<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Services\CodeAnalysisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WebhookController extends Controller
{
    protected CodeAnalysisService $analysisService;

    public function __construct(CodeAnalysisService $analysisService)
    {
        $this->analysisService = $analysisService;
    }

    /**
     * Handle CI/CD webhook for automated code review
     */
    public function handle(Request $request)
    {
        // Validate webhook token
        $token = $request->header('X-Webhook-Token');
        $expectedToken = env('WEBHOOK_SECRET_TOKEN', 'default-secret-token');

        if ($token !== $expectedToken) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        try {
            $validated = $request->validate([
                'user_email' => ['required', 'email'],
                'project_name' => ['required', 'string'],
                'language' => ['required', 'string'],
                'zip_url' => ['required', 'url'], // URL to download zip file
            ]);

            // Find or create user
            $user = User::firstOrCreate(
                ['email' => $validated['user_email']],
                [
                    'name' => $validated['user_email'],
                    'password' => bcrypt(Str::random(32)), // Random password, user should reset
                ]
            );

            // Download zip file
            $zipContent = file_get_contents($validated['zip_url']);
            $tempZipPath = storage_path('app/temp/' . Str::random(20) . '.zip');
            
            if (!is_dir(storage_path('app/temp'))) {
                mkdir(storage_path('app/temp'), 0755, true);
            }

            file_put_contents($tempZipPath, $zipContent);

            // Create project
            $project = Project::create([
                'user_id' => $user->id,
                'name' => $validated['project_name'],
                'language' => $validated['language'],
                'zip_filename' => basename($validated['zip_url']),
                'status' => 'pending',
            ]);

            // Create a temporary uploaded file object
            $zipFile = new \Illuminate\Http\UploadedFile(
                $tempZipPath,
                basename($validated['zip_url']),
                'application/zip',
                null,
                true
            );

            // Extract and analyze
            $project->update(['status' => 'extracting']);
            $extractedPath = $this->analysisService->extractZip($zipFile, $project);

            $project->update([
                'extracted_path' => $extractedPath,
                'status' => 'scanning',
            ]);

            $files = $this->analysisService->scanProjectFiles($project);

            foreach ($files as $file) {
                $this->analysisService->analyzeFile($file, $project);
                $project->increment('scanned_files');
            }

            $qualityScore = $project->calculateQualityScore();
            $project->update([
                'quality_score' => $qualityScore,
                'status' => 'completed',
            ]);

            // Cleanup temp file
            @unlink($tempZipPath);

            return response()->json([
                'success' => true,
                'project_id' => $project->id,
                'quality_score' => $qualityScore,
                'violation_count' => $project->violations()->count(),
                'report_url' => route('reports.show', $project),
            ], 201);

        } catch (\Exception $e) {
            Log::error('Webhook error: ' . $e->getMessage());
            return response()->json([
                'error' => 'Failed to process webhook: ' . $e->getMessage()
            ], 500);
        }
    }
}