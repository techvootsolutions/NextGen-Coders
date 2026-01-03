@extends('layouts.app')

@section('title', 'Settings - CodeGuardian AI')

@section('content')
<h1 class="mb-4">Settings</h1>

<div class="row gy-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5>System Rules</h5>
            </div>
            <div class="card-body">
                @if($systemRules->count() > 0)
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Language</th>
                                    <th>Severity</th>
                                    <th>Category</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($systemRules as $rule)
                                    <tr>
                                        <td>{{ $rule->name }}</td>
                                        <td>{{ $rule->language }}</td>
                                        <td><span class="badge bg-{{ strtolower($rule->severity) === 'high' ? 'danger' : (strtolower($rule->severity) === 'medium' ? 'warning' : 'info') }}">{{ $rule->severity }}</span></td>
                                        <td>{{ $rule->category }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted">No system rules available.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5>Custom Rules</h5>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addRuleModal">Add Rule</button>
            </div>
            <div class="card-body">
                @if($userRules->count() > 0)
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Language</th>
                                    <th>Severity</th>
                                    <th>Category</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($userRules as $rule)
                                    <tr>
                                        <td>{{ $rule->name }}</td>
                                        <td>{{ $rule->language }}</td>
                                        <td><span class="badge bg-{{ strtolower($rule->severity) === 'high' ? 'danger' : (strtolower($rule->severity) === 'medium' ? 'warning' : 'info') }}">{{ $rule->severity }}</span></td>
                                        <td>{{ $rule->category }}</td>
                                        <td>
                                            <span class="badge bg-{{ $rule->is_active ? 'success' : 'secondary' }}">
                                                {{ $rule->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td>
                                            <form action="{{ route('settings.deleteRule', $rule) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted">No custom rules. Click "Add Rule" to create one.</p>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Add Rule Modal -->
<div class="modal modal-lg fade" id="addRuleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Custom Rule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('settings.storeRule') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-4">
                        <div class="col-6">
                            <label for="name" class="form-label">Rule Name</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                      
                        <div class="col-6">
                            <label for="language" class="form-label">Language</label>
                            <select class="form-select" id="language" name="language" required>
                                <option value="all">All Languages</option>
                                <option value="Python">Python</option>
                                <option value="JavaScript">JavaScript</option>
                                <option value="Java">Java</option>
                                <option value="PHP">PHP</option>
                                <option value="C++">C++</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="severity" class="form-label">Severity</label>
                            <select class="form-select" id="severity" name="severity" required>
                                <option value="Low">Low</option>
                                <option value="Medium">Medium</option>
                                <option value="High">High</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="category" class="form-label">Category</label>
                            <input type="text" class="form-control" id="category" name="category" value="general" required>
                        </div>
                        <div class="col-12">
                            <label for="pattern" class="form-label">Pattern (Regex - Optional)</label>
                            <input type="text" class="form-control" id="pattern" name="pattern">
                        </div>
                        <div class="col-6">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                        </div>
                        <div class="col-6">
                            <label for="ai_prompt" class="form-label">Custom AI Prompt (Optional)</label>
                            <textarea class="form-control" id="ai_prompt" name="ai_prompt" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Rule</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
