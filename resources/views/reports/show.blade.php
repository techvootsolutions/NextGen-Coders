@extends('layouts.app')

@section('title', 'Report - ' . $project->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Code Review Report: {{ $project->name }}</h1>
    <div class="d-flex align-items-center gap-4">
        <!-- <a href="{{ route('reports.exportPdf', $project) }}" class="btn btn-danger">Export PDF</a> -->
        <a href="{{ route('projects.show', $project) }}" class="btn btn-secondary">Back to Project</a>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <h5>Violations by Severity</h5>
            </div>
            <div class="card-body">
                <canvas id="severityChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5>Violations by Category</h5>
            </div>
            <div class="card-body">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        <h5>Quality Score: {{ number_format($project->quality_score ?? 0, 1) }}/100</h5>
    </div>
    <div class="card-body">
        <div class="progress" style="height: 30px;">
            <div class="progress-bar bg-{{ ($project->quality_score ?? 0) >= 80 ? 'success' : (($project->quality_score ?? 0) >= 60 ? 'warning' : 'danger') }}" 
                 role="progressbar" 
                 style="width: {{ $project->quality_score ?? 0 }}%">
                {{ number_format($project->quality_score ?? 0, 1) }}%
            </div>
        </div>
    </div>
</div>

@if($project->violations->count() > 0)
    <div class="card">
        <div class="card-header">
            <h5>All Violations ({{ $project->violations->count() }})</h5>
        </div>
        <div class="card-body">
            <div class="accordion" id="violationsAccordion">
                @foreach($project->violations->groupBy('file.path') as $filePath => $fileViolations)
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $loop->index }}">
                                {{ $filePath }} <span class="badge bg-danger ms-2">{{ $fileViolations->count() }}</span>
                            </button>
                        </h2>
                        <div id="collapse{{ $loop->index }}" class="accordion-collapse collapse" data-bs-parent="#violationsAccordion">
                            <div class="accordion-body">
                                @foreach($fileViolations as $violation)
                                    <div class="card mb-2 border-{{ $violation->severity === 'High' ? 'danger' : ($violation->severity === 'Medium' ? 'warning' : 'info') }}">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between">
                                                <h6 class="card-title">
                                                    <span class="badge bg-{{ $violation->severity === 'High' ? 'danger' : ($violation->severity === 'Medium' ? 'warning' : 'info') }}">
                                                        {{ $violation->severity }}
                                                    </span>
                                                    {{ $violation->rule_name }}
                                                    @if($violation->line_number)
                                                        <small class="text-muted">(Line {{ $violation->line_number }})</small>
                                                    @endif
                                                </h6>
                                                <span class="badge bg-secondary d-inline-flex align-items-center justify-content-center">{{ $violation->category }}</span>
                                            </div>
                                            <p class="card-text">{{ $violation->description }}</p>
                                            @if($violation->code_snippet)
                                                <pre class="bg-light p-2"><code>{{ $violation->code_snippet }}</code></pre>
                                            @endif
                                            <p class="text-muted"><strong>Suggestion:</strong> {{ $violation->suggestion }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@else
    <div class="alert alert-success">
        <h5>No violations found!</h5>
        <p>Your code meets all the coding standards. Great job!</p>
    </div>
@endif

@push('scripts')
<script>
    // Severity Chart
    const severityData = @json($violationsBySeverity);
    const severityCtx = document.getElementById('severityChart').getContext('2d');

    new Chart(severityCtx, {
        type: 'bar',
        data: {
            labels: Object.keys(severityData),
            datasets: [{
                label: 'Violations',
                data: Object.values(severityData),
                backgroundColor: ['#dc3545', '#ffc107', '#17a2b8']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Category Chart
    const categoryData = @json($violationsByCategory);
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');

    new Chart(categoryCtx, {
        type: 'pie',
        data: {
            labels: Object.keys(categoryData),
            datasets: [{
                data: Object.values(categoryData),
                backgroundColor: ['#28a745', '#17a2b8', '#ffc107', '#dc3545', '#6c757d']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
</script>

@endpush
@endsection
