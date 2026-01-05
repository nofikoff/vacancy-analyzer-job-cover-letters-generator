<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-search me-2"></i>Analyze Job Vacancy</h5>
    </div>
    <div class="card-body">
        <form id="analyzeForm">
            <div class="mb-3">
                <label for="sourceUrl" class="form-label">Source URL <span class="text-danger">*</span></label>
                <input type="url" class="form-control" id="sourceUrl" name="url" required
                       placeholder="https://example.com/job/123">
                <div class="invalid-feedback" id="urlError"></div>
                <div id="duplicateWarning" class="alert alert-warning mt-2 d-none">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <span id="duplicateMessage"></span>
                    <a href="#" id="duplicateLink" class="alert-link">View Details</a>
                </div>
            </div>

            <div class="mb-3">
                <label for="jobDescription" class="form-label">Job Description <span class="text-danger">*</span></label>
                <textarea class="form-control" id="jobDescription" name="description" rows="10" required
                          placeholder="Paste the full job description here (minimum 50 characters)..."></textarea>
                <div class="form-text">
                    <span id="charCount">0</span> / 50 characters minimum
                </div>
                <div class="invalid-feedback" id="descriptionError"></div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary" id="analyzeBtn">
                    <i class="bi bi-cpu me-2"></i>Analyze Job
                </button>
                <button type="button" class="btn btn-outline-secondary" id="clearBtn">
                    <i class="bi bi-x-circle me-2"></i>Clear
                </button>
            </div>
        </form>
    </div>
</div>

<div id="loadingOverlay" class="d-none">
    <div class="loading-content">
        <div class="spinner-border text-primary mb-3" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <p class="mb-0">Analyzing vacancy with AI...</p>
        <small class="text-muted">This may take up to 30 seconds</small>
    </div>
</div>
