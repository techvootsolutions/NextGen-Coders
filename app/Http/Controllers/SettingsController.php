<?php

namespace App\Http\Controllers;

use App\Models\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SettingsController extends Controller
{
    /**
     * Show settings page with rules
     */
    public function index()
    {
        $systemRules = Rule::whereNull('user_id')
            ->where('is_active', true)
            ->get();

        $userRules = Auth::user()->rules()
            ->orderBy('created_at', 'desc')
            ->get();

        return view('settings.index', compact('systemRules', 'userRules'));
    }

    /**
     * Store new custom rule
     */
    public function storeRule(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'language' => ['required', 'string'],
            'severity' => ['required', 'in:Low,Medium,High'],
            'category' => ['required', 'string', 'max:255'],
            'pattern' => ['nullable', 'string'],
            'ai_prompt' => ['nullable', 'string'],
        ]);

        Rule::create([
            'user_id' => Auth::id(),
            'name' => $validated['name'],
            'description' => $validated['description'],
            'language' => $validated['language'],
            'severity' => $validated['severity'],
            'category' => $validated['category'],
            'pattern' => $validated['pattern'] ?? null,
            'ai_prompt' => $validated['ai_prompt'] ?? null,
            'is_active' => true,
            'is_custom' => true,
        ]);

        return redirect()->route('settings.index')
            ->with('success', 'Custom rule created successfully.');
    }

    /**
     * Update rule
     */
    public function updateRule(Request $request, Rule $rule)
    {
        // Ensure user owns the rule
        if ($rule->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'severity' => ['required', 'in:Low,Medium,High'],
            'category' => ['required', 'string', 'max:255'],
            'pattern' => ['nullable', 'string'],
            'ai_prompt' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $rule->update($validated);

        return redirect()->route('settings.index')
            ->with('success', 'Rule updated successfully.');
    }

    /**
     * Delete rule
     */
    public function deleteRule(Rule $rule)
    {
        // Ensure user owns the rule
        if ($rule->user_id !== Auth::id()) {
            abort(403);
        }

        $rule->delete();

        return redirect()->route('settings.index')
            ->with('success', 'Rule deleted successfully.');
    }
}