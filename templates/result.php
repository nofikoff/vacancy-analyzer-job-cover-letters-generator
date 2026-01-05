<div id="resultContainer" class="mt-4 d-none">
    <div id="matchResult" class="card border-success d-none">
        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-check-circle me-2"></i>Match Found!</h5>
            <span class="badge bg-light text-success" id="matchCompany"></span>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <small class="text-muted">Position:</small>
                    <div class="fw-bold" id="matchPosition"></div>
                </div>
                <div class="col-md-6">
                    <small class="text-muted">Stack:</small>
                    <div id="matchStack"></div>
                </div>
            </div>
            <h6>Cover Letter:</h6>
            <div class="bg-light p-3 rounded mb-3 position-relative" id="coverLetterContainer">
                <pre class="mb-0" id="coverLetterText" style="white-space: pre-wrap;"></pre>
                <button class="btn btn-sm btn-outline-primary position-absolute top-0 end-0 m-2" id="copyCoverLetter">
                    <i class="bi bi-clipboard"></i> Copy
                </button>
            </div>

            <div id="notesSection" class="d-none">
                <h6>Notes:</h6>
                <p class="text-muted" id="notesText"></p>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-outline-primary btn-add-comment" data-id="">
                    <i class="bi bi-chat-left-text me-1"></i>Add Comment
                </button>
                <a href="history.php" class="btn btn-outline-secondary">
                    <i class="bi bi-clock-history me-1"></i>View History
                </a>
            </div>
        </div>
    </div>

    <div id="noMatchResult" class="card border-danger d-none">
        <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-x-circle me-2"></i>No Match</h5>
            <span class="badge bg-light text-danger" id="noMatchCompany"></span>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <small class="text-muted">Position:</small>
                    <div class="fw-bold" id="noMatchPosition"></div>
                </div>
                <div class="col-md-6">
                    <small class="text-muted">Stack:</small>
                    <div id="noMatchStack"></div>
                </div>
            </div>
            <h6>Reason:</h6>
            <p id="reasonText" class="text-danger"></p>

            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-outline-primary btn-add-comment" data-id="">
                    <i class="bi bi-chat-left-text me-1"></i>Add Comment
                </button>
                <a href="history.php" class="btn btn-outline-secondary">
                    <i class="bi bi-clock-history me-1"></i>View History
                </a>
            </div>
        </div>
    </div>

    <div id="errorResult" class="card border-warning d-none">
        <div class="card-header bg-warning">
            <h5 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Analysis Error</h5>
        </div>
        <div class="card-body">
            <p id="errorText" class="text-warning"></p>
            <p class="text-muted">The vacancy has been saved with an error status. You can try again later.</p>

            <div class="d-flex gap-2 mt-3">
                <a href="history.php" class="btn btn-outline-secondary">
                    <i class="bi bi-clock-history me-1"></i>View History
                </a>
            </div>
        </div>
    </div>
</div>
