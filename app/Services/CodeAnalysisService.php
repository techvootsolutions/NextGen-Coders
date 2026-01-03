<?php

namespace App\Services;

use App\Models\Project;
use App\Models\File;
use App\Models\Violation;
use App\Models\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class CodeAnalysisService
{
    protected AIService $aiService;

    public function __construct(AIService $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * Language file extensions mapping
     */
    protected function getLanguageExtensions(string $language): array
    {
        return match(strtolower($language)) {
            'python' => ['.py'],
            'javascript' => ['.js', '.jsx', '.ts', '.tsx'],
            'java' => ['.java'],
            'php' => ['.php'],
            'c++' => ['.cpp', '.cxx', '.cc', '.hpp', '.h'],
            'c' => ['.c', '.h'],
            'ruby' => ['.rb'],
            'go' => ['.go'],
            'rust' => ['.rs'],
            'swift' => ['.swift'],
            'kotlin' => ['.kt', '.kts'],
            default => ['.php', '.js', '.py', '.java']
        };
    }

    /**
     * Get ignored folders/directories for a specific language
     *
     * @param string $language
     * @return array
     */
    protected function getIgnoredFolders(string $language): array
    {
        return match(strtolower($language)) {
            'php' => ['vendor', 'database', 'public', 'storage', 'node_modules', '.git'],
            'python' => ['__pycache__', 'venv', 'env', '.venv', 'node_modules', '.git'],
            'javascript' => ['node_modules', 'dist', 'build', '.git'],
            'java' => ['target', '.gradle', 'build', '.git'],
            default => ['.git']
        };
    }

    /**
     * Check if a file path should be ignored based on project-specific or language-specific rules
     *
     * @param string $relativePath
     * @param Project $project
     * @return bool
     */
    protected function shouldIgnoreFile(string $relativePath, Project $project): bool
    {
        // Get ignored folders from project settings, or fall back to language defaults
        $ignoredFolders = [];
        
        if (!empty($project->ignored_folders)) {
            // Parse ignored folders (can be comma-separated or JSON)
            $userFolders = is_string($project->ignored_folders) 
                ? json_decode($project->ignored_folders, true) 
                : $project->ignored_folders;
            
            if (is_array($userFolders)) {
                $ignoredFolders = array_map('trim', $userFolders);
            } else {
                // If it's a string (comma-separated), split it
                $ignoredFolders = array_map('trim', explode(',', $project->ignored_folders));
            }
            
            // Filter out empty values
            $ignoredFolders = array_filter($ignoredFolders);
        }
        
        // If no user-specified folders, use language defaults
        if (empty($ignoredFolders)) {
            $ignoredFolders = $this->getIgnoredFolders($project->language);
        }
        
        // Normalize path separators to forward slashes
        $normalizedPath = str_replace('\\', '/', $relativePath);
        
        // Split path into segments
        $pathSegments = explode('/', $normalizedPath);
        
        // Check if any segment matches an ignored folder
        foreach ($pathSegments as $segment) {
            if (in_array($segment, $ignoredFolders, true)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Extract and validate zip file
     *
     * @param \Illuminate\Http\UploadedFile $zipFile
     * @param Project $project
     * @return string|false
     */
    public function extractZip($zipFile, Project $project)
    {
        try {
            // Validate file type
            if ($zipFile->getMimeType() !== 'application/zip' && 
                $zipFile->getClientOriginalExtension() !== 'zip') {
                throw new \Exception('Invalid file type. Only ZIP files are allowed.');
            }

            // Validate file size (150MB max)
            if ($zipFile->getSize() > 150 * 1024 * 1024) {
                throw new \Exception('File size exceeds 150MB limit.');
            }

            // Create unique extraction directory
            $extractPath = 'projects/' . $project->id . '_' . Str::random(10);
            $fullPath = storage_path('app/' . $extractPath);

            // Create directory if it doesn't exist
            if (!is_dir($fullPath)) {
                mkdir($fullPath, 0755, true);
            }

            // Extract zip file
            $zip = new ZipArchive();
            if ($zip->open($zipFile->getRealPath()) === true) {
                // Security: Prevent path traversal attacks
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $filename = $zip->getNameIndex($i);
                    // Check for path traversal
                    if (strpos($filename, '..') !== false || strpos($filename, '/') === 0) {
                        $zip->close();
                        $this->cleanupDirectory($fullPath);
                        throw new \Exception('Invalid file path detected in zip archive.');
                    }
                }

                $zip->extractTo($fullPath);
                $zip->close();

                return $extractPath;
            } else {
                throw new \Exception('Failed to extract zip file.');
            }

        } catch (\Exception $e) {
            \Log::error('Zip extraction error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Clone Git repository
     *
     * @param string $repositoryUrl
     * @param Project $project
     * @return string
     * @throws \Exception
     */
    public function cloneGitRepository(string $repositoryUrl, Project $project): string
    {
        try {
            // Validate Git URL format (supports HTTPS, HTTP, SSH, and Git protocols)
            $isValidUrl = filter_var($repositoryUrl, FILTER_VALIDATE_URL);
            $isValidSsh = preg_match('/^([a-zA-Z0-9-]+@)?[a-zA-Z0-9.-]+(:|\/)[a-zA-Z0-9\/._-]+(\.git)?$/', $repositoryUrl);
            $isValidGitProtocol = preg_match('/^git:\/\//', $repositoryUrl);
            
            if (!$isValidUrl && !$isValidSsh && !$isValidGitProtocol) {
                throw new \Exception('Invalid Git repository URL format. Please provide a valid HTTPS, SSH, or Git URL.');
            }

            // Create unique directory for clone
            $clonePath = 'projects/' . $project->id . '_' . Str::random(10);
            $fullPath = storage_path('app/' . $clonePath);

            // Create directory if it doesn't exist
            if (!is_dir($fullPath)) {
                mkdir($fullPath, 0755, true);
            }

            // Security: Sanitize repository URL to prevent command injection
            $sanitizedUrl = escapeshellarg($repositoryUrl);
            
            // Check if git command is available
            $gitCheck = shell_exec('which git 2>&1');
            if (empty($gitCheck) || strpos($gitCheck, 'not found') !== false || strpos($gitCheck, 'which: no git') !== false) {
                throw new \Exception('Git is not installed or not available in PATH. Please install Git to use this feature.');
            }

            // Clone repository (shallow clone for speed, depth 1)
            // Use PHP's proc_open for better timeout control across platforms
            // Note: Removed --quiet flag to capture error messages properly
            $descriptorspec = [
                0 => ['pipe', 'r'],  // stdin
                1 => ['pipe', 'w'],  // stdout
                2 => ['pipe', 'w'],  // stderr
            ];

            $command = sprintf(
                'cd %s && git clone --depth 1 %s .',
                escapeshellarg($fullPath),
                $sanitizedUrl
            );

            $process = proc_open($command, $descriptorspec, $pipes);

            if (!is_resource($process)) {
                throw new \Exception('Failed to start Git clone process.');
            }

            // Set timeout (5 minutes)
            $timeout = 300;
            $startTime = time();
            
            // Close stdin
            fclose($pipes[0]);
            
            // Set streams to non-blocking mode to read while process runs
            stream_set_blocking($pipes[1], false);
            stream_set_blocking($pipes[2], false);
            
            // Read output with timeout
            $output = '';
            $errorOutput = '';
            $running = true;
            
            while ($running) {
                $status = proc_get_status($process);
                
                if (!$status['running']) {
                    $running = false;
                    break;
                }
                
                if ((time() - $startTime) > $timeout) {
                    // Kill the process
                    proc_terminate($process, 9);
                    proc_close($process);
                    $this->cleanupDirectory($fullPath);
                    throw new \Exception('Git clone operation timed out after 5 minutes.');
                }
                
                // Read from stdout
                $read = fread($pipes[1], 8192);
                if ($read !== false) {
                    $output .= $read;
                }
                
                // Read from stderr
                $errorRead = fread($pipes[2], 8192);
                if ($errorRead !== false) {
                    $errorOutput .= $errorRead;
                }
                
                usleep(100000); // Sleep 100ms
            }
            
            // Get the exit code from proc_get_status before closing
            $finalStatus = proc_get_status($process);
            $exitCode = $finalStatus['exitcode'] ?? -1;
            
            // Read remaining output (set blocking mode for final read)
            stream_set_blocking($pipes[1], true);
            stream_set_blocking($pipes[2], true);
            
            // Small delay to ensure all output is flushed
            usleep(50000); // 50ms
            
            while (!feof($pipes[1])) {
                $read = fread($pipes[1], 8192);
                if ($read !== false && $read !== '') {
                    $output .= $read;
                } else {
                    break;
                }
            }
            
            while (!feof($pipes[2])) {
                $read = fread($pipes[2], 8192);
                if ($read !== false && $read !== '') {
                    $errorOutput .= $read;
                } else {
                    break;
                }
            }
            
            fclose($pipes[1]);
            fclose($pipes[2]);
            
            // Close the process and get return code
            $procReturnCode = proc_close($process);
            
            // Use exit code from proc_get_status if proc_close returned -1
            $returnCode = ($exitCode !== -1) ? $exitCode : $procReturnCode;
            
            // Combine both outputs since git sends progress messages to stderr
            $combinedOutput = trim($errorOutput . $output);
            
            // Check if the output contains "Cloning into" which is normal git output (not an error)
            $isNormalCloneOutput = stripos($combinedOutput, 'Cloning into') !== false;
            
            // If return code is -1, check if process actually succeeded by verifying files
            if ($returnCode === -1) {
                // Wait a bit more and check if files were cloned
                usleep(200000); // 200ms
                $hasGitDir = is_dir($fullPath . '/.git');
                $items = scandir($fullPath);
                $hasFiles = false;
                foreach ($items as $item) {
                    if ($item !== '.' && $item !== '..' && $item !== '.git') {
                        $hasFiles = true;
                        break;
                    }
                }
                
                // If we have files or .git directory, the clone likely succeeded
                if ($hasGitDir || $hasFiles) {
                    $returnCode = 0; // Treat as success
                }
            }

            if ($returnCode !== 0) {
                // Filter out normal git progress messages
                $errorMessage = $combinedOutput;
                
                // Remove normal clone progress messages
                $errorMessage = preg_replace('/Cloning into\s+[\'"].*?[\'"]\.\.\.\s*/i', '', $errorMessage);
                $errorMessage = trim($errorMessage);
                
                $this->cleanupDirectory($fullPath);
                
                // Log the actual error for debugging
                \Log::error('Git clone failed', [
                    'return_code' => $returnCode,
                    'exit_code' => $exitCode,
                    'proc_return_code' => $procReturnCode,
                    'error_output' => $errorOutput,
                    'stdout' => $output,
                    'combined_output' => $combinedOutput,
                    'repository_url' => $repositoryUrl,
                    'command' => $command
                ]);
                
                // Provide user-friendly error messages
                if (empty($errorMessage)) {
                    $errorMessage = "Git clone failed with return code {$returnCode}. Please check the repository URL and ensure it's accessible.";
                }
                
                if (stripos($errorMessage, 'Authentication failed') !== false || 
                    stripos($errorMessage, 'Permission denied') !== false ||
                    stripos($errorMessage, 'could not read Username') !== false ||
                    stripos($errorMessage, 'fatal: could not read Password') !== false ||
                    stripos($errorMessage, 'fatal: Authentication failed') !== false) {
                    throw new \Exception('Failed to clone repository: Authentication failed. Please check if the repository is public or ensure proper credentials are configured on the server.');
                } elseif (stripos($errorMessage, 'not found') !== false || 
                          stripos($errorMessage, 'does not exist') !== false ||
                          stripos($errorMessage, 'Repository not found') !== false ||
                          stripos($errorMessage, 'fatal: repository not found') !== false ||
                          stripos($errorMessage, 'fatal: remote error:') !== false) {
                    throw new \Exception('Repository not found. Please check the URL and ensure the repository exists and is accessible.');
                } elseif (stripos($errorMessage, 'already exists') !== false) {
                    // This shouldn't happen with unique directories, but handle it
                    throw new \Exception('Directory already exists. Please try again.');
                } elseif (stripos($errorMessage, 'fatal:') !== false) {
                    // Extract the actual error message after "fatal:"
                    $fatalMatch = preg_match('/fatal:\s*(.+)/i', $errorMessage, $matches);
                    if ($fatalMatch && !empty($matches[1])) {
                        $cleanError = trim($matches[1]);
                        throw new \Exception('Failed to clone repository: ' . $cleanError);
                    }
                } elseif (stripos($errorMessage, 'error:') !== false) {
                    // Extract the actual error message after "error:"
                    $errorMatch = preg_match('/error:\s*(.+)/i', $errorMessage, $matches);
                    if ($errorMatch && !empty($matches[1])) {
                        $cleanError = trim($matches[1]);
                        throw new \Exception('Failed to clone repository: ' . $cleanError);
                    }
                }
                
                // If we couldn't parse a specific error, use the full message (truncated if too long)
                $cleanError = strlen($errorMessage) > 200 ? substr($errorMessage, 0, 200) . '...' : $errorMessage;
                throw new \Exception('Failed to clone repository: ' . $cleanError);
            }

            // Verify that the clone was successful
            // Check if .git directory exists (for normal clones) or if there are any files/directories (for shallow clones)
            $hasGitDir = is_dir($fullPath . '/.git');
            $hasFiles = false;
            
            // Check for files/directories excluding .git
            $items = scandir($fullPath);
            foreach ($items as $item) {
                if ($item !== '.' && $item !== '..' && $item !== '.git') {
                    $hasFiles = true;
                    break;
                }
            }
            
            if (!$hasGitDir && !$hasFiles) {
                $this->cleanupDirectory($fullPath);
                throw new \Exception('Repository clone completed but no files were found. The repository might be empty.');
            }

            return $clonePath;

        } catch (\Exception $e) {
            \Log::error('Git clone error: ' . $e->getMessage());
            if (isset($fullPath) && is_dir($fullPath)) {
                $this->cleanupDirectory($fullPath);
            }
            throw $e;
        }
    }

    /**
     * Scan project files and create File records
     *
     * @param Project $project
     * @return array
     */
    public function scanProjectFiles(Project $project): array
    {
        $extractedPath = storage_path('app/' . $project->extracted_path);
        
        if (!is_dir($extractedPath)) {
            throw new \Exception('Extracted project directory not found.');
        }

        $extensions = $this->getLanguageExtensions($project->language);
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($extractedPath, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $extension = strtolower($file->getExtension());
                
                // Check if file matches language extensions
                if (in_array('.' . $extension, $extensions)) {
                    $relativePath = str_replace($extractedPath . DIRECTORY_SEPARATOR, '', $file->getPathname());
                    $relativePath = str_replace('\\', '/', $relativePath);
                    
                    // Skip files in ignored folders
                    if ($this->shouldIgnoreFile($relativePath, $project)) {
                        continue;
                    }
                    
                    $linesOfCode = $this->countLinesOfCode($file->getPathname());
                    
                    $fileModel = File::create([
                        'project_id' => $project->id,
                        'path' => $relativePath,
                        'filename' => $file->getFilename(),
                        'extension' => $extension,
                        'lines_of_code' => $linesOfCode,
                        'scanned' => false,
                    ]);

                    $files[] = $fileModel;
                }
            }
        }

        $project->update(['total_files' => count($files)]);
        return $files;
    }

    /**
     * Analyze a single file for violations
     *
     * @param File $file
     * @param Project $project
     * @return void
     */
    public function analyzeFile(File $file, Project $project): void
    {
        try {
            $fullPath = storage_path('app/' . $project->extracted_path . '/' . $file->path);
            
            if (!file_exists($fullPath)) {
                \Log::warning("File not found: {$fullPath}");
                return;
            }

            $code = file_get_contents($fullPath);
            if (empty($code)) {
                $file->update(['scanned' => true]);
                return;
            }

            // Get active rules for this language
            $rules = Rule::where(function($query) use ($project) {
                $query->where('language', $project->language)
                      ->orWhere('language', 'all');
            })
            ->where('is_active', true)
            ->get()
            ->map(function($rule) {
                return [
                    'name' => $rule->name,
                    'description' => $rule->description,
                    'pattern' => $rule->pattern,
                    'ai_prompt' => $rule->ai_prompt,
                ];
            })
            ->toArray();

            // Basic rule checking (pattern matching)
            $patternViolations = $this->checkPatternRules($code, $rules, $project->language);

            // AI analysis
            $aiViolations = $this->aiService->analyzeCode($code, $project->language, $rules);

            // Merge violations
            $allViolations = array_merge($patternViolations, $aiViolations);

            // Save violations
            foreach ($allViolations as $violationData) {
                Violation::create([
                    'file_id' => $file->id,
                    'project_id' => $project->id,
                    'rule_id' => $violationData['rule_id'] ?? null,
                    'rule_name' => $violationData['rule_name'] ?? 'Custom Rule',
                    'description' => $violationData['description'],
                    'severity' => $violationData['severity'] ?? 'Medium',
                    'line_number' => $violationData['line_number'] ?? null,
                    'code_snippet' => $violationData['code_snippet'] ?? null,
                    'suggestion' => $violationData['suggestion'] ?? 'Review and fix the code.',
                    'category' => $violationData['category'] ?? 'general',
                ]);
            }

            $file->update([
                'scanned' => true,
                'violation_count' => count($allViolations),
            ]);

        } catch (\Exception $e) {
            \Log::error("Error analyzing file {$file->id}: " . $e->getMessage());
            $file->update(['scanned' => true]);
        }
    }

    /**
     * Check pattern-based rules
     *
     * @param string $code
     * @param array $rules
     * @param string $language
     * @return array
     */
    protected function checkPatternRules(string $code, array $rules, string $language): array
    {
        $violations = [];
        $lines = explode("\n", $code);

        foreach ($rules as $rule) {
            if (empty($rule['pattern'])) {
                continue;
            }

            // Simple regex pattern matching
            if (@preg_match($rule['pattern'], $code, $matches)) {
                $lineNumber = $this->findLineNumber($code, $matches[0]);
                
                $violations[] = [
                    'rule_name' => $rule['name'],
                    'description' => "Violates rule: {$rule['name']}",
                    'severity' => $rule['severity'] ?? 'Medium',
                    'line_number' => $lineNumber,
                    'code_snippet' => $matches[0],
                    'suggestion' => "Review and fix according to: {$rule['description']}",
                    'category' => $rule['category'] ?? 'style',
                ];
            }
        }

        // Check for missing function documentation (language-specific patterns)
        $docViolations = $this->checkMissingFunctionDocumentation($code, $language);
        $violations = array_merge($violations, $docViolations);

        return $violations;
    }

    /**
     * Check for missing function documentation using pattern matching
     *
     * @param string $code
     * @param string $language
     * @return array
     */
    protected function checkMissingFunctionDocumentation(string $code, string $language): array
    {
        $violations = [];
        $lines = explode("\n", $code);

        switch (strtolower($language)) {
            case 'php':
                // Check for functions without PHPDoc comments
                // Find all function declarations
                $pattern = '/\bfunction\s+(\w+)\s*\(/';
                preg_match_all($pattern, $code, $matches, PREG_OFFSET_CAPTURE);
                
                foreach ($matches[0] as $index => $match) {
                    $offset = $match[1];
                    $lineNumber = substr_count(substr($code, 0, $offset), "\n") + 1;
                    $functionName = $matches[1][$index][0];
                    $functionLine = trim($lines[$lineNumber - 1] ?? '');
                    
                    // Skip if it's a closure or anonymous function
                    if (strpos($functionLine, 'function') === 0 || preg_match('/\=\s*function/', $code, $prevMatches, 0, max(0, $offset - 50))) {
                        continue;
                    }
                    
                    // Check if there's a PHPDoc block before this function (look back up to 20 lines)
                    $lookBackLines = min($lineNumber - 1, 20);
                    $beforeFunction = implode("\n", array_slice($lines, max(0, $lineNumber - 1 - $lookBackLines), $lookBackLines));
                    
                    // Check for PHPDoc pattern /** ... */
                    if (!preg_match('/\/\*\*[\s\S]*?\*\//', $beforeFunction)) {
                        $violations[] = [
                            'rule_name' => 'Function Documentation Required',
                            'description' => "Function '{$functionName}' at line {$lineNumber} is missing PHPDoc documentation. Functions should have /** ... */ comments with @param and @return tags.",
                            'severity' => 'Medium',
                            'line_number' => $lineNumber,
                            'code_snippet' => $functionLine,
                            'suggestion' => "Add PHPDoc comment above the function:\n/**\n * Brief description of what the function does\n * @param type \$paramName Description\n * @return type Description\n */",
                            'category' => 'style',
                        ];
                    }
                }
                break;

            case 'python':
                // Check for functions without docstrings
                $pattern = '/^\s*def\s+(\w+)\s*\(/m';
                preg_match_all($pattern, $code, $matches, PREG_OFFSET_CAPTURE);
                
                foreach ($matches[0] as $index => $match) {
                    $lineNumber = substr_count(substr($code, 0, $match[1]), "\n") + 1;
                    $functionName = $matches[1][$index][0];
                    
                    // Check if docstring exists within next 10 lines
                    $startPos = $match[1];
                    $nextLines = substr($code, $startPos, 500);
                    if (!preg_match('/"""[\s\S]*?"""|\'\'\'[\s\S]*?\'\'\'/', $nextLines)) {
                        $violations[] = [
                            'rule_name' => 'Function Documentation Required',
                            'description' => "Function '{$functionName}' at line {$lineNumber} is missing a docstring.",
                            'severity' => 'Medium',
                            'line_number' => $lineNumber,
                            'code_snippet' => trim($lines[$lineNumber - 1] ?? ''),
                            'suggestion' => "Add a docstring immediately after the function definition:\n\"\"\"\nBrief description of what the function does.\n\nArgs:\n    param_name: Description\n\nReturns:\n    Description of return value\n\"\"\"",
                            'category' => 'style',
                        ];
                    }
                }
                break;

            case 'javascript':
            case 'java':
                // Similar pattern-based checks can be added for JavaScript/Java
                // For now, AI will handle these languages
                break;
        }

        return $violations;
    }

    /**
     * Find line number of a code snippet
     *
     * @param string $code
     * @param string $snippet
     * @return int|null
     */
    protected function findLineNumber(string $code, string $snippet): ?int
    {
        $lines = explode("\n", $code);
        $snippetLines = explode("\n", $snippet);
        $firstLine = $snippetLines[0];

        foreach ($lines as $num => $line) {
            if (strpos($line, trim($firstLine)) !== false) {
                return $num + 1;
            }
        }

        return null;
    }

    /**
     * Count lines of code (excluding comments and blanks)
     *
     * @param string $filePath
     * @return int
     */
    protected function countLinesOfCode(string $filePath): int
    {
        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $count = 0;

        foreach ($lines as $line) {
            $trimmed = trim($line);
            // Skip comments
            if (!empty($trimmed) && 
                !preg_match('/^(\/\/|\*|\#|\/\*)/', $trimmed)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Cleanup extracted directory
     *
     * @param string $directory
     * @return void
     */
    /**
     * Clean up directory and all its contents
     *
     * @param string $directory
     * @return void
     */
    public function cleanupDirectory(string $directory): void
    {
        if (is_dir($directory)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($files as $fileinfo) {
                $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
                @$todo($fileinfo->getRealPath());
            }

            @rmdir($directory);
        }
    }
}
