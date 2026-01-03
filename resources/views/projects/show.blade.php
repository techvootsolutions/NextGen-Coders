@extends('layouts.app')

@section('title', $project->name . ' - CodeGuardian AI')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>{{ $project->name }}</h1>
    <div class="d-flex align-items-center gap-4">
        <a href="{{ route('reports.show', $project) }}" class="btn btn-info">View Report</a>
        <a href="{{ route('projects.index') }}" class="btn btn-secondary">Back to Projects</a>
    </div>
</div>

<div class="row mb-4">
    <div class="col-4">
        <div class="card h-100">
            <div class="card-body p-3 d-flex flex-column gap-2">
                <h6 class="card-title">Language</h6>
                <p class="text-muted">{{ $project->language }}</p>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card h-100">
            <div class="card-body p-3 d-flex flex-column gap-2">
                <h6 class="card-title">Upload Type</h6>
                <div class="d-flex align-items-center gap-2">
                <p class="text-muted m-0">
                    <span class="badge bg-info">{{ strtoupper($project->upload_type ?? 'zip') }}</span>
                </p>
                @if($project->upload_type === 'git' && $project->git_repository_url)
                    <small class="text-muted d-block">
                        <a href="{{ $project->git_repository_url }}" target="_blank" class="text-decoration-none">
                            {{ \Illuminate\Support\Str::limit($project->git_repository_url, 40) }}
                            <i class="bi bi-box-arrow-up-right"></i>
                        </a>
                    </small>
                @elseif($project->upload_type === 'zip' && $project->zip_filename)
                    <small class="text-muted d-block">{{ $project->zip_filename }}</small>
                @endif
            </div>
            </div>
        </div>
    </div>
    @if(!empty($project->getIgnoredFoldersArray()))
    <div class="col-4">
        <div class="card h-100">
            <div class="card-body p-3 d-flex flex-column gap-2">
                <h6 class="card-title">Ignored Folders</h6>
                <p class="text-muted">
                    @foreach($project->getIgnoredFoldersArray() as $folder)
                        <span class="badge bg-secondary me-1 mb-1">{{ $folder }}</span>
                    @endforeach
                </p>
            </div>
        </div>
    </div>
    @endif
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body p-3 d-flex flex-column gap-2">
                <h6 class="card-title">Quality Score</h6>
                <p class="text-muted">
                    @if($project->quality_score)
                        <span class="badge bg-{{ $project->quality_score >= 80 ? 'success' : ($project->quality_score >= 60 ? 'warning' : 'danger') }}">
                            {{ number_format($project->quality_score, 1) }}/100
                        </span>
                    @else
                        <span class="text-muted">N/A</span>
                    @endif
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body p-3 d-flex flex-column gap-2">
                <h6 class="card-title">Total Files</h6>
                <p class="text-muted">{{ $project->total_files }}</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body p-3 d-flex flex-column gap-2">
                <h6 class="card-title">Status</h6>
                <p class="text-muted">
                    <span class="badge bg-{{ $project->status === 'completed' ? 'success' : ($project->status === 'failed' ? 'danger' : 'warning') }}">
                        {{ ucfirst($project->status) }}
                    </span>
                </p>
            </div>
        </div>
    </div>
</div>

@if($project->violations->count() > 0)
    <div class="card mb-4">
        <div class="card-header">
            <h5>Violations Summary</h5>
        </div>
        <div class="card-body p-3 d-flex flex-column gap-2">
            <div class="row">
                <div class="col-md-4">
                <p class="text-muted">
                    <strong>High:</strong> {{ $project->violations->where('severity', 'High')->count() }}
                </p>
                </div>
                <div class="col-md-4">
                <p class="text-muted">
                    <strong>Medium:</strong> {{ $project->violations->where('severity', 'Medium')->count() }}
                </div>
                <div class="col-md-4">
                <p class="text-muted">
                    <strong>Low:</strong> {{ $project->violations->where('severity', 'Low')->count() }}
                </div>
            </div>
        </div>
    </div>
@endif

<div class="card h-100">
    <div class="card-header">
        <h5>Files ({{ $project->files->count() }})</h5>
    </div>
    <div class="card-body p-3 d-flex flex-column gap-2">
        @if($project->files->count() > 0)
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>File Path</th>
                            <th>Lines of Code</th>
                            <th>Violations</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($project->files as $file)
                            <tr>
                                <td style="max-width: 400px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $file->path }}</td>
                                <td>{{ $file->lines_of_code }}</td>
                                <td>
                                    <span class="badge bg-{{ $file->violation_count > 0 ? 'danger' : 'success' }}">
                                        {{ $file->violation_count }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $file->scanned ? 'success' : 'warning' }}">
                                        {{ $file->scanned ? 'Scanned' : 'Pending' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-muted">No files found in this project.</p>
        @endif
    </div>
</div>
@endsection
