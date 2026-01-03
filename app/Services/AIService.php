<?php

namespace App\Services;

use OpenAI\Contracts\ClientContract;
use Illuminate\Support\Facades\Log;

class AIService
{
    protected ClientContract $client;

    public function __construct(ClientContract $client)
    {
        $this->client = $client;
    }

    /**
     * Analyze code snippet using OpenAI GPT-4
     *
     * @param string $code
     * @param string $language
     * @param array $rules
     * @return array
     */
    public function analyzeCode(string $code, string $language, array $rules = []): array
    {
        try {
            // Check if API key is properly configured
            $apiKey = config('openai.api_key');
            if (empty($apiKey) || $apiKey === 'placeholder-key-please-set-openai-api-key-in-env') {
                Log::warning('OpenAI API key is not configured. AI analysis will be skipped.');
                return [];
            }

            $rulesText = $this->formatRulesForPrompt($rules);
            
            $prompt = "Analyze the following {$language} code for violations against these internal coding standards:\n\n{$rulesText}\n\nCode to analyze:\n```{$language}\n{$code}\n```\n\nIMPORTANT: For function documentation checks, verify that:\n- PHP: Functions have PHPDoc comments (/** ... */) with @param and @return tags\n- Python: Functions have docstrings with description, parameters, and return info\n- JavaScript: Functions have JSDoc comments with @param and @returns tags\n- Java: Functions have JavaDoc comments\n- Report functions/methods that are missing documentation or have incomplete documentation\n\nFor each violation found, provide:\n1. A clear description of the violation\n2. Severity (Low/Medium/High)\n3. The line number where it occurs (if applicable)\n4. A specific, actionable fix suggestion\n5. Category (security, performance, style, architecture, etc.)\n\nFormat your response as JSON array with this structure:\n[\n  {\n    \"rule_name\": \"Name of violated rule\",\n    \"description\": \"Clear description\",\n    \"severity\": \"High|Medium|Low\",\n    \"line_number\": 123,\n    \"code_snippet\": \"the problematic code\",\n    \"suggestion\": \"how to fix it\",\n    \"category\": \"security|performance|style|architecture\"\n  }\n]\n\nIf no violations are found, return an empty array [].";

            $response = $this->client->chat()->create([
                'model' => 'gpt-4',
                'messages' => [
                    ['role' => 'system', 'content' => 'You are an expert code reviewer specializing in identifying violations of coding standards, security issues, performance problems, and architectural anti-patterns.'],
                    ['role' => 'user', 'content' => $prompt]
                ],
                'temperature' => 0.3,
                'max_tokens' => 2000,
            ]);

            $content = $response->choices[0]->message->content;
            
            // Try to extract JSON from the response
            $violations = $this->extractJsonFromResponse($content);

            return $violations;

        } catch (\Exception $e) {
            Log::error('AI Analysis Error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Format rules array for AI prompt
     *
     * @param array $rules
     * @return string
     */
    private function formatRulesForPrompt(array $rules): string
    {
        if (empty($rules)) {
            return "General coding standards:\n- No global variables (use dependency injection)\n- Proper error handling (try-catch blocks, validation)\n- Code complexity limits (functions should be under 50 lines)\n- Meaningful variable and function names\n- No hardcoded values\n- Proper separation of concerns\n- Security best practices (input validation, SQL injection prevention)\n- Performance optimization (avoid N+1 queries, efficient algorithms)\n- Function documentation: All functions/methods must have proper documentation (PHPDoc for PHP, docstrings for Python, JSDoc for JavaScript) with description, parameters, and return types";
        }

        $rulesText = "Coding Standards:\n";
        foreach ($rules as $rule) {
            $rulesText .= "- {$rule['name']}: {$rule['description']}\n";
            if (!empty($rule['pattern'])) {
                $rulesText .= "  Pattern to detect: {$rule['pattern']}\n";
            }
        }

        return $rulesText;
    }

    /**
     * Extract JSON array from AI response
     *
     * @param string $content
     * @return array
     */
    private function extractJsonFromResponse(string $content): array
    {
        // Try to find JSON in the response
        $jsonStart = strpos($content, '[');
        $jsonEnd = strrpos($content, ']');

        if ($jsonStart !== false && $jsonEnd !== false) {
            $jsonString = substr($content, $jsonStart, $jsonEnd - $jsonStart + 1);
            $decoded = json_decode($jsonString, true);
            
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        // Fallback: return empty array
        return [];
    }

    /**
     * Analyze code for architectural patterns
     *
     * @param string $code
     * @param string $language
     * @return array
     */
    public function analyzeArchitecture(string $code, string $language): array
    {
        try {
            // Check if API key is properly configured
            $apiKey = config('openai.api_key');
            if (empty($apiKey) || $apiKey === 'placeholder-key-please-set-openai-api-key-in-env') {
                Log::warning('OpenAI API key is not configured. AI analysis will be skipped.');
                return [];
            }

            $prompt = "Analyze the following {$language} code for architectural issues and best-practice violations:\n\n```{$language}\n{$code}\n```\n\nFocus on:\n- Business logic placement (should be in appropriate layers)\n- Separation of concerns\n- Design patterns usage\n- Code organization\n- Dependencies and coupling\n\nProvide suggestions as JSON array with severity and fixes.";

            $response = $this->client->chat()->create([
                'model' => 'gpt-4',
                'messages' => [
                    ['role' => 'system', 'content' => 'You are an expert software architect specializing in clean code and design patterns.'],
                    ['role' => 'user', 'content' => $prompt]
                ],
                'temperature' => 0.3,
                'max_tokens' => 1500,
            ]);

            $content = $response->choices[0]->message->content;
            return $this->extractJsonFromResponse($content);

        } catch (\Exception $e) {
            Log::error('Architecture Analysis Error: ' . $e->getMessage());
            return [];
        }
    }
}
