<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel me-2"></i>Filters</h5>
    </div>
    <div class="card-body">
        <form id="filterForm" class="row g-3">
            <div class="col-md-3">
                <label for="statusFilter" class="form-label">Status</label>
                <select class="form-select" id="statusFilter" name="status">
                    <option value="">All</option>
                    <option value="match">Match</option>
                    <option value="no_match">No Match</option>
                    <option value="error">Error</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="dateFilter" class="form-label">Date Range</label>
                <select class="form-select" id="dateFilter" name="date_filter">
                    <option value="">All Time</option>
                    <option value="7days">Last 7 Days</option>
                    <option value="30days">Last 30 Days</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="searchFilter" class="form-label">Search URL</label>
                <input type="text" class="form-control" id="searchFilter" name="search" placeholder="Search by URL...">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="button" class="btn btn-outline-secondary w-100" id="resetFilters">
                    <i class="bi bi-x-circle me-1"></i>Reset
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-table me-2"></i>Analyzed Vacancies</h5>
        <span class="badge bg-secondary" id="totalCount">0 total</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 120px;">Date</th>
                        <th>Company / Position</th>
                        <th>Stack</th>
                        <th style="width: 90px;">Status</th>
                        <th style="width: 100px;">Comment</th>
                        <th style="width: 130px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="historyTable">
                    <tr>
                        <td colspan="6" class="text-center py-4">
                            <div class="spinner-border spinner-border-sm" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            Loading...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer">
        <nav id="pagination" class="d-flex justify-content-center">
        </nav>
    </div>
</div>
