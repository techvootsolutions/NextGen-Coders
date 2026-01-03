<?php

namespace Database\Seeders;

use App\Models\Rule;
use Illuminate\Database\Seeder;

class RuleSeeder extends Seeder
{
    public function run(): void
    {
        $defaultRules = [
            [
                'name' => 'No Global Variables',
                'description' => 'Avoid using global variables. Use dependency injection instead.',
                'language' => 'all',
                'severity' => 'High',
                'category' => 'architecture',
                'pattern' => '/\$GLOBALS|global\s+\$|superglobal/i',
                'is_active' => true,
                'is_custom' => false,
            ],
            [
                'name' => 'Proper Error Handling',
                'description' => 'All code should have proper error handling with try-catch blocks or equivalent.',
                'language' => 'all',
                'severity' => 'Medium',
                'category' => 'security',
                'is_active' => true,
                'is_custom' => false,
            ],
            [
                'name' => 'Function Complexity Limit',
                'description' => 'Functions should be under 50 lines and have low cyclomatic complexity.',
                'language' => 'all',
                'severity' => 'Medium',
                'category' => 'style',
                'is_active' => true,
                'is_custom' => false,
            ],
            [
                'name' => 'No Hardcoded Values',
                'description' => 'Avoid hardcoded values. Use constants or configuration files.',
                'language' => 'all',
                'severity' => 'Low',
                'category' => 'style',
                'is_active' => true,
                'is_custom' => false,
            ],
            [
                'name' => 'Meaningful Variable Names',
                'description' => 'Use meaningful and descriptive variable and function names.',
                'language' => 'all',
                'severity' => 'Low',
                'category' => 'style',
                'is_active' => true,
                'is_custom' => false,
            ],
            [
                'name' => 'SQL Injection Prevention',
                'description' => 'Use parameterized queries or prepared statements to prevent SQL injection.',
                'language' => 'all',
                'severity' => 'High',
                'category' => 'security',
                'pattern' => '/\$_(?:GET|POST|REQUEST)\[.*\]\s*\.\s*["\']\s*SELECT|INSERT|UPDATE|DELETE/i',
                'is_active' => true,
                'is_custom' => false,
            ],
            [
                'name' => 'Input Validation',
                'description' => 'Always validate and sanitize user input.',
                'language' => 'all',
                'severity' => 'High',
                'category' => 'security',
                'is_active' => true,
                'is_custom' => false,
            ],
            [
                'name' => 'Function Documentation Required',
                'description' => 'All functions and methods must have proper documentation (PHPDoc for PHP, docstrings for Python, JSDoc for JavaScript). Documentation should include description, parameters, and return type.',
                'language' => 'all',
                'severity' => 'Medium',
                'category' => 'style',
                'is_active' => true,
                'is_custom' => false,
            ],
        ];

        foreach ($defaultRules as $rule) {
            Rule::create($rule);
        }
    }
}
