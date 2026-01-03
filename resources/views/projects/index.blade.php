@extends('layouts.app')

@section('title', 'Projects - CodeGuardian AI')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>My Projects</h1>
    <a href="{{ route('projects.create') }}" class="btn btn-primary">Upload New Project</a>
</div>

<!-- Search and Filter Form -->
<div class="card mb-4 border-0" style="background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(10px);">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-3">
                <label for="search" class="form-label small text-muted mb-2">Search</label>
                <div class="search-container position-relative">
                    <i data-lucide="search" class="search-icon" style="width: 18px; height: 18px;"></i>
                    <input type="text" 
                           id="search"
                           class="form-control search-input" 
                           placeholder="Search by name or language..." 
                           value="{{ $search }}"
                           autocomplete="off">
                    @if($search)
                        <button type="button" id="clearSearch" class="clear-search-btn">
                            <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                        </button>
                    @endif
                </div>
            </div>
            <div class="col-3">
                <label for="status" class="form-label small text-muted mb-2">Status</label>
                <select name="status" id="status" class="form-select filter-select">
                    <option value="">All Statuses</option>
                    <option value="completed" {{ $statusFilter === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="failed" {{ $statusFilter === 'failed' ? 'selected' : '' }}>Failed</option>
                </select>
            </div>
            <div class="col-3">
                <label for="language" class="form-label small text-muted mb-2">Language</label>
                <select name="language" id="language" class="form-select filter-select">
                    <option value="">All Languages</option>
                    @foreach($languages as $lang)
                        <option value="{{ $lang }}" {{ $languageFilter === $lang ? 'selected' : '' }}>{{ $lang }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto d-flex flex-column align-items-end justify-content-end">
                @if($search || $statusFilter || $languageFilter)
                    <a href="{{ route('projects.index') }}" class="btn btn-outline-danger d-inline-flex align-items-center justify-content-center" style="height: 46px; width: 46px;">
                        <i data-lucide="x" style="width: 16px; height: 16px; margin: 0;"></i> 
                    </a>
                @endif
            </div>
        </div>
</div>

@if($projects->count() > 0)
    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Language</th>
                    <th>Files</th>
                    <th>Quality Score</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($projects as $project)
                    <tr>
                        <td>
                            <a href="{{ route('projects.show', $project) }}">{{ $project->name }}</a>
                        </td>
                        <td>{{ $project->language }}</td>
                        <td>{{ $project->total_files }}</td>
                        <td>
                            @if($project->quality_score)
                                <span class="badge bg-{{ $project->quality_score >= 80 ? 'success' : ($project->quality_score >= 60 ? 'warning' : 'danger') }}">
                                    {{ number_format($project->quality_score, 1) }}/100
                                </span>
                            @else
                                <span class="text-muted">N/A</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-{{ $project->status === 'completed' ? 'success' : ($project->status === 'failed' ? 'danger' : 'warning') }}">
                                {{ ucfirst($project->status) }}
                            </span>
                        </td>
                        <td>{{ $project->created_at->format('M d, Y') }}</td>
                        <td>
                            <a href="{{ route('projects.show', $project) }}" class="btn btn-primary btn-sm">View</a>
                            <form action="{{ route('projects.destroy', $project) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure?')">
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

    <div class="d-flex justify-content-center">
        {{ $projects->links() }}
    </div>
@else
    <div class="alert alert-info">
        @if($search || $statusFilter || $languageFilter)
            <p>No projects found matching your search criteria. 
                <a href="{{ route('projects.index') }}">Clear filters</a> or 
                <a href="{{ route('projects.create') }}">upload a new project</a>.
            </p>
        @else
            <p>You don't have any projects yet. <a href="{{ route('projects.create') }}">Upload your first project</a> to get started!</p>
        @endif
    </div>
@endif

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Re-initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        // Real-time search and filter functionality
        const searchInput = document.getElementById('search');
        const statusSelect = document.getElementById('status');
        const languageSelect = document.getElementById('language');
        const clearSearchBtn = document.getElementById('clearSearch');
        let searchTimeout;
        const baseUrl = '{{ route("projects.index") }}';
        
        function updateFilters() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const params = new URLSearchParams();
                const search = searchInput.value.trim();
                const status = statusSelect.value;
                const language = languageSelect.value;
                
                if (search) params.set('search', search);
                if (status) params.set('status', status);
                if (language) params.set('language', language);
                
                const queryString = params.toString();
                const url = queryString ? `${baseUrl}?${queryString}` : baseUrl;
                
                // Update URL and reload
                window.location.href = url;
            }, 500); // 500ms debounce for search, immediate for selects
        }
        
        // Search input with debounce
        if (searchInput) {
            searchInput.addEventListener('keyup', function() {
                if (clearSearchBtn) {
                    clearSearchBtn.style.display = this.value.trim() ? 'block' : 'none';
                }
                updateFilters();
            });
        }
        
        // Status and language filters - immediate update
        if (statusSelect) {
            statusSelect.addEventListener('change', function() {
                updateFilters();
            });
        }
        
        if (languageSelect) {
            languageSelect.addEventListener('change', function() {
                updateFilters();
            });
        }
        
        // Clear search button
        if (clearSearchBtn) {
            clearSearchBtn.addEventListener('click', function() {
                searchInput.value = '';
                this.style.display = 'none';
                updateFilters();
            });
            
            // Show/hide clear button based on search input
            if (searchInput) {
                clearSearchBtn.style.display = searchInput.value.trim() ? 'block' : 'none';
            }
        }
    });
</script>

<style>
    .search-container {
        position: relative;
    }
    
    .search-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--color-muted);
        pointer-events: none;
        z-index: 2;
    }
    
    .search-input {
        padding-left: 44px !important;
        padding-right: 44px !important;
    }
    
    .search-input:focus {
        background: rgba(255, 255, 255, 0.08) !important;
        border-color: var(--color-primary) !important;
        box-shadow: 0 0 0 3px rgba(33, 202, 185, 0.1) !important;
        outline: none;
    }
    
    .clear-search-btn {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: transparent;
        border: none;
        color: var(--color-muted);
        cursor: pointer;
        padding: 6px;
        border-radius: 4px;
        transition: all 0.2s ease;
        z-index: 2;
    }
    
    .clear-search-btn:hover {
        background: rgba(255, 255, 255, 0.1);
        color: var(--color-foreground);
    }
</style>
@endpush
@endsection
