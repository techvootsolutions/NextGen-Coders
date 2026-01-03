@extends('layouts.app')

@section('title', 'Upload Project - CodeGuardian AI')

@section('content')
<h1 class="mb-4">Upload Project</h1>

<div class="card">
    <div class="card-header">
        <h5>Upload Project</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('projects.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="row g-4">
                <div class="col-6">
                    <label for="name" class="form-label">Project Name</label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror" 
                            id="name" name="name" value="{{ old('name') }}" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-6">
                    <label for="language" class="form-label">Programming Language</label>
                    <select class="form-select @error('language') is-invalid @enderror" 
                            id="language" name="language" required>
                        <option value="">Select Language</option>
                        <option value="Python" {{ old('language') === 'Python' ? 'selected' : '' }}>Python</option>
                        <option value="JavaScript" {{ old('language') === 'JavaScript' ? 'selected' : '' }}>JavaScript</option>
                        <option value="Java" {{ old('language') === 'Java' ? 'selected' : '' }}>Java</option>
                        <option value="PHP" {{ old('language') === 'PHP' ? 'selected' : '' }}>PHP</option>
                        <option value="C++" {{ old('language') === 'C++' ? 'selected' : '' }}>C++</option>
                        <option value="C" {{ old('language') === 'C' ? 'selected' : '' }}>C</option>
                        <option value="Ruby" {{ old('language') === 'Ruby' ? 'selected' : '' }}>Ruby</option>
                        <option value="Go" {{ old('language') === 'Go' ? 'selected' : '' }}>Go</option>
                        <option value="Rust" {{ old('language') === 'Rust' ? 'selected' : '' }}>Rust</option>
                        <option value="Swift" {{ old('language') === 'Swift' ? 'selected' : '' }}>Swift</option>
                        <option value="Kotlin" {{ old('language') === 'Kotlin' ? 'selected' : '' }}>Kotlin</option>
                    </select>
                    @error('language')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-12">
                    <label class="form-label">Upload Type</label>
                    <div class="d-flex gap-4">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="upload_type" id="upload_type_zip" 
                                value="zip" {{ old('upload_type', 'zip') === 'zip' ? 'checked' : '' }} required>
                        <label class="form-check-label" for="upload_type_zip">
                            Upload ZIP File
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="upload_type" id="upload_type_git" 
                                value="git" {{ old('upload_type') === 'git' ? 'checked' : '' }}>
                        <label class="form-check-label" for="upload_type_git">
                            Git Repository URL
                        </label>
                    </div>
                    </div>
                    @error('upload_type')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-12" id="zip_file_container">
                    <label for="zip_file" class="form-label">ZIP File (Max 5GB)</label>
                    <input type="file" class="form-control @error('zip_file') is-invalid @enderror" 
                            id="zip_file" name="zip_file" accept=".zip">
                    @error('zip_file')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="form-text text-muted mt-2 d-block">Upload a ZIP file containing your project source code.</small>
                </div>
                <div class="col-12" id="git_url_container" style="display: none;">
                    <label for="git_repository_url" class="form-label">Git Repository URL</label>
                    <input type="url" class="form-control @error('git_repository_url') is-invalid @enderror" 
                            id="git_repository_url" name="git_repository_url" 
                            value="{{ old('git_repository_url') }}" 
                            placeholder="https://github.com/username/repository.git">
                    @error('git_repository_url')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="form-text text-muted mt-2 d-block">
                        Enter the Git repository URL. Supports HTTPS URLs (e.g., https://github.com/username/repo.git). 
                        Public repositories only, or ensure proper authentication is configured on the server.
                    </small>
                </div>
                <div class="col-12">
                    <label for="ignored_folders" class="form-label">Folders to Ignore (Optional)</label>
                    <input type="text" class="form-control @error('ignored_folders') is-invalid @enderror" 
                            id="ignored_folders" name="ignored_folders" 
                            value="{{ old('ignored_folders', '') }}" 
                            placeholder="vendor, node_modules, .git">
                    @error('ignored_folders')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="form-text text-muted mt-2 d-block">
                        Enter folder names separated by commas. These folders will be excluded from code analysis. 
                        Examples: <code>vendor, node_modules, .git, dist, build</code>
                    </small>
                </div>
                <div class="col-12 d-flex gap-4">
                    <button type="submit" class="btn btn-primary">Upload & Analyze</button>
                    <a href="{{ route('projects.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const zipRadio = document.getElementById('upload_type_zip');
    const gitRadio = document.getElementById('upload_type_git');
    const zipContainer = document.getElementById('zip_file_container');
    const gitContainer = document.getElementById('git_url_container');
    const zipFileInput = document.getElementById('zip_file');
    const gitUrlInput = document.getElementById('git_repository_url');

    function toggleUploadFields() {
        if (zipRadio.checked) {
            zipContainer.style.display = 'block';
            gitContainer.style.display = 'none';
            zipFileInput.setAttribute('required', 'required');
            gitUrlInput.removeAttribute('required');
            gitUrlInput.value = '';
        } else if (gitRadio.checked) {
            zipContainer.style.display = 'none';
            gitContainer.style.display = 'block';
            zipFileInput.removeAttribute('required');
            gitUrlInput.setAttribute('required', 'required');
            zipFileInput.value = '';
        }
    }

    zipRadio.addEventListener('change', toggleUploadFields);
    gitRadio.addEventListener('change', toggleUploadFields);
    
    // Initialize on page load
    toggleUploadFields();
});
</script>
@endsection
