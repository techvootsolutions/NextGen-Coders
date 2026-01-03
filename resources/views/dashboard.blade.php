@extends('layouts.app')

@section('title', 'Dashboard - CodeGuardian AI')

@section('content')
<!-- Page Header -->
<div class="mb-4 animate-fade-in">
    <h1 class="h3 fw-bold text-foreground mb-1">Dashboard</h1>
    <p class="text-muted mb-0">Monitor your code quality and security analysis</p>
</div>

<!-- Stats Cards -->
<div class="row g-3 mb-4">
    <!-- Total Projects -->
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="stat-card stat-card-primary animate-slide-up" style="animation-delay: 0s;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-uppercase text-muted small fw-medium mb-2" style="letter-spacing: 0.025em;">Total Projects</div>
                    <div class="display-4 fw-bold text-primary">{{ $totalProjects }}</div>
                </div>
                <div class="stat-icon text-primary">
                    <i data-lucide="folder-kanban" style="width: 24px; height: 24px;"></i>
                </div>
            </div>
            <div class="progress-bar-custom">
                <div class="progress-fill" style="width: {{ $totalProjects > 0 ? min(($totalProjects / 10) * 100, 100) : 0 }}%; background: linear-gradient(90deg, rgb(33, 202, 185), rgb(36, 168, 168));"></div>
            </div>
        </div>
    </div>

    <!-- Completed -->
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="stat-card stat-card-success animate-slide-up" style="animation-delay: 0.1s;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-uppercase text-muted small fw-medium mb-2" style="letter-spacing: 0.025em;">Completed</div>
                    <div class="display-4 fw-bold text-success">{{ $completedProjects }}</div>
                </div>
                <div class="stat-icon text-success">
                    <i data-lucide="circle-check" style="width: 24px; height: 24px;"></i>
                </div>
            </div>
            <div class="progress-bar-custom">
                <div class="progress-fill" style="width: {{ $totalProjects > 0 ? ($completedProjects / $totalProjects) * 100 : 0 }}%; background: linear-gradient(90deg, rgb(36, 194, 120), rgb(41, 163, 122));"></div>
            </div>
        </div>
    </div>

    <!-- Total Violations -->
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="stat-card stat-card-warning animate-slide-up" style="animation-delay: 0.2s;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-uppercase text-muted small fw-medium mb-2" style="letter-spacing: 0.025em;">Total Violations</div>
                    <div class="display-4 fw-bold text-warning">{{ $totalViolations }}</div>
                </div>
                <div class="stat-icon text-warning">
                    <i data-lucide="triangle-alert" style="width: 24px; height: 24px;"></i>
                </div>
            </div>
            <div class="progress-bar-custom">
                <div class="progress-fill" style="width: {{ $totalViolations > 0 ? min(($totalViolations / 100) * 100, 100) : 0 }}%; background: linear-gradient(90deg, rgb(251, 189, 35), rgb(242, 147, 13));"></div>
            </div>
        </div>
    </div>

    <!-- High Severity -->
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="stat-card stat-card-danger animate-slide-up" style="animation-delay: 0.3s;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-uppercase text-muted small fw-medium mb-2" style="letter-spacing: 0.025em;">High Severity</div>
                    <div class="display-4 fw-bold text-danger">{{ $highSeverityViolations }}</div>
                </div>
                <div class="stat-icon text-danger">
                    <i data-lucide="shield-alert" style="width: 24px; height: 24px;"></i>
                </div>
            </div>
            <div class="progress-bar-custom">
                <div class="progress-fill" style="width: {{ $totalViolations > 0 ? ($highSeverityViolations / $totalViolations) * 100 : 0 }}%; background: linear-gradient(90deg, rgb(223, 58, 58), rgb(189, 40, 40));"></div>
            </div>
        </div>
    </div>
</div>

<!-- Charts and Projects -->
<div class="row g-4">
    <!-- Projects by Status Chart -->
    <div class="col-12 col-lg-6">
        <div class="glass-card p-4 animate-slide-up h-100" style="animation-delay: 0.1s;">
            <h5 class="fw-semibold mb-4 text-foreground">Projects by Status</h5>
            <div class="d-flex flex-column align-items-center gap-5">
                <!-- Chart -->
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                    <div class="chart-center">
                        <div class="h2 fw-bold mb-0 text-foreground">{{ $totalProjects }}</div>
                        <div class="small text-muted">Total</div>
                    </div>
                </div>
                
                <!-- Legend -->
                <div class="d-flex flex-wrap gap-3" id="chartLegend">
                    <!-- Legend will be generated by JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Projects -->
    <div class="col-12 col-lg-6">
        <div class="glass-card p-4 animate-slide-up h-100" style="animation-delay: 0.2s;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-semibold mb-0 text-foreground">Recent Projects</h5>
                <a href="{{ route('projects.index') }}" class="btn btn-primary">View All Projects</a>
            </div>
            
            <!-- Search Form -->
            <div class="mb-4">
                <div class="search-container position-relative">
                    <i data-lucide="search" class="search-icon" style="width: 18px; height: 18px;"></i>
                    <input type="text" 
                           id="dashboardSearch"
                           class="form-control search-input" 
                           placeholder="Search projects by name, language, or status..." 
                           value="{{ $search ?? '' }}"
                           autocomplete="off">
                    <button type="button" id="clearDashboardSearch" class="clear-search-btn" style="display: {{ (isset($search) && $search) ? 'block' : 'none' }};">
                        <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                    </button>
                </div>
            </div>
            
            <div class="d-flex flex-column gap-3" id="projectsContainer">
                @if($recentProjects->count() > 0)
                    @foreach($recentProjects as $index => $project)
                        <a href="{{ route('projects.show', $project) }}" class="project-card text-decoration-none" style="animation-delay: {{ $index * 0.1 }}s;">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="project-icon text-primary">
                                        <i data-lucide="code-xml" style="width: 20px; height: 20px;"></i>
                                    </div>
                                    <div>
                                        <div class="fw-medium project-title text-foreground">{{ $project->name }}</div>
                                        <div class="small text-muted">
                                            Language: <span class="text-primary" style="font-family: 'JetBrains Mono', monospace;">{{ $project->language }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="small text-muted mb-1">{{ $project->created_at->diffForHumans() }}</div>
                                    <span class="status-badge status-{{ $project->status }}">{{ $project->status }}</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                @endif
            </div>
            
            <div id="noProjectsMessage" style="display: none;">
                <div class="text-center py-5">
                    <i data-lucide="folder-open" style="width: 48px; height: 48px;" class="text-muted mb-3"></i>
                    <p class="text-muted mb-3" id="noProjectsText">No projects found matching your search.</p>
                    <button type="button" id="clearSearchBtn" class="btn btn-outline-secondary me-2" style="display: none;">
                        <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                        Clear search
                    </button>
                    <a href="{{ route('projects.create') }}" class="btn btn-primary">
                        <i data-lucide="upload" style="width: 16px; height: 16px;"></i>
                        Upload your first project
                    </a>
                </div>
            </div>
            
            
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const statusData = @json($projectsByStatus);
        const ctx = document.getElementById('statusChart').getContext('2d');
        
        // Color mapping for different statuses
        const statusColors = {
            'completed': 'hsl(152, 69%, 45%)',
            'failed': 'hsl(0, 72%, 55%)',
            'pending': 'hsl(43, 96%, 56%)',
            'processing': 'hsl(174, 72%, 46%)',
            'cancelled': 'hsl(180, 10%, 60%)'
        };
        
        const labels = Object.keys(statusData);
        const data = Object.values(statusData);
        const backgroundColor = labels.map(label => statusColors[label] || 'hsl(180, 10%, 60%)');
        
        // Create donut chart
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels.map(l => l.charAt(0).toUpperCase() + l.slice(1)),
                datasets: [{
                    data: data,
                    backgroundColor: backgroundColor,
                    borderWidth: 0,
                    borderRadius: 4,
                    spacing: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                cutout: '70%',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(20, 33, 38, 0.95)',
                        titleColor: 'hsl(180, 10%, 95%)',
                        bodyColor: 'hsl(180, 10%, 95%)',
                        borderColor: 'rgba(255, 255, 255, 0.1)',
                        borderWidth: 1,
                        padding: 12,
                        displayColors: true,
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
        
        // Generate legend
        const legendContainer = document.getElementById('chartLegend');
        labels.forEach((label, index) => {
            const legendItem = document.createElement('div');
            legendItem.className = 'd-flex align-items-center gap-2 ms-3';
            legendItem.innerHTML = `
                <div style="width: 16px; height: 16px; background: ${backgroundColor[index]}; border-radius: 50%;"></div>
                <span class="small text-muted">${label.charAt(0).toUpperCase() + label.slice(1)}</span>
                <span class="small fw-semibold text-foreground ms-auto">${data[index]}</span>
            `;
            legendContainer.appendChild(legendItem);
        });
        
        // Re-initialize Lucide icons for dynamically added content
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        // Real-time search functionality
        const searchInput = document.getElementById('dashboardSearch');
        const projectsContainer = document.getElementById('projectsContainer');
        const noProjectsMessage = document.getElementById('noProjectsMessage');
        const clearSearchBtn = document.getElementById('clearDashboardSearch');
        const clearSearchBtn2 = document.getElementById('clearSearchBtn');
        let searchTimeout;
        
        // Store all projects for client-side filtering
        const allProjects = @json($projectsForJs);
        
        function filterProjects(searchTerm) {
            const term = searchTerm.toLowerCase().trim();
            if (!term) {
                // Show all projects
                location.href = '{{ route("dashboard") }}';
                return;
            }
            
            const filtered = allProjects.filter(project => 
                project.name.toLowerCase().includes(term) ||
                project.language.toLowerCase().includes(term) ||
                project.status.toLowerCase().includes(term)
            );
            
            // Update URL without reload
            const url = new URL(window.location.href);
            url.searchParams.set('search', term);
            window.history.pushState({}, '', url);
            
            // Update display
            if (filtered.length === 0) {
                projectsContainer.style.display = 'none';
                noProjectsMessage.style.display = 'block';
                document.getElementById('noProjectsText').textContent = `No projects found matching "${searchTerm}".`;
                if (clearSearchBtn2) clearSearchBtn2.style.display = 'inline-block';
            } else {
                projectsContainer.style.display = 'flex';
                noProjectsMessage.style.display = 'none';
                if (clearSearchBtn2) clearSearchBtn2.style.display = 'none';
                
                // Update projects list
                projectsContainer.innerHTML = filtered.map((project, index) => `
                    <a href="${project.url}" class="project-card text-decoration-none" style="animation-delay: ${index * 0.1}s;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-3">
                                <div class="project-icon text-primary">
                                    <i data-lucide="code-xml" style="width: 20px; height: 20px;"></i>
                                </div>
                                <div>
                                    <div class="fw-medium project-title text-foreground">${project.name}</div>
                                    <div class="small text-muted">
                                        Language: <span class="text-primary" style="font-family: 'JetBrains Mono', monospace;">${project.language}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="small text-muted mb-1">${project.created_at}</div>
                                <span class="status-badge status-${project.status}">${project.status}</span>
                            </div>
                        </div>
                    </a>
                `).join('');
                
                // Re-initialize icons
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }
        }
        
        // Debounced search on keyup
        if (searchInput) {
            searchInput.addEventListener('keyup', function(e) {
                clearTimeout(searchTimeout);
                const searchTerm = this.value;
                
                // Show/hide clear button
                if (clearSearchBtn) {
                    clearSearchBtn.style.display = searchTerm ? 'block' : 'none';
                }
                
                searchTimeout = setTimeout(() => {
                    filterProjects(searchTerm);
                }, 300); // 300ms debounce
            });
        }
        
        // Clear search
        if (clearSearchBtn) {
            clearSearchBtn.addEventListener('click', function() {
                searchInput.value = '';
                this.style.display = 'none';
                filterProjects('');
            });
        }
        
        if (clearSearchBtn2) {
            clearSearchBtn2.addEventListener('click', function() {
                searchInput.value = '';
                if (clearSearchBtn) clearSearchBtn.style.display = 'none';
                filterProjects('');
            });
        }
    });
    
    // Re-initialize icons after page load (for search form icons)
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>

<style>
    .search-container {
        position: relative;
    }
    
    .search-icon {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--color-muted);
        pointer-events: none;
        z-index: 2;
    }
    
    .search-input {
        padding-left: 48px !important;
        padding-right: 48px !important;
        background: rgba(255, 255, 255, 0.05) !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        color: var(--color-foreground) !important;
        border-radius: 8px !important;
        transition: all 0.3s ease;
        height: 44px;
    }
    
    .search-input:focus {
        background: rgba(255, 255, 255, 0.08) !important;
        border-color: var(--color-primary) !important;
        box-shadow: 0 0 0 3px rgba(33, 202, 185, 0.1) !important;
        outline: none;
    }
    
    .search-input::placeholder {
        color: var(--color-muted);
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
        display: none;
    }
    
    .clear-search-btn:hover {
        background: rgba(255, 255, 255, 0.1);
        color: var(--color-foreground);
    }
</style>
@endpush
@endsection