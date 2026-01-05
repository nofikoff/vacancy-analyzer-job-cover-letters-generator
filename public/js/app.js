document.addEventListener('DOMContentLoaded', function() {
    initAnalyzeForm();
    initHistoryPage();
    initModals();
});

function showToast(message, type = 'success') {
    const toastEl = document.getElementById('toast');
    const titleEl = document.getElementById('toast-title');
    const messageEl = document.getElementById('toast-message');

    toastEl.className = 'toast';
    toastEl.classList.add('bg-' + type);

    titleEl.textContent = type === 'success' ? 'Success' : 'Error';
    messageEl.textContent = message;

    const toast = new bootstrap.Toast(toastEl);
    toast.show();
}

function initAnalyzeForm() {
    const form = document.getElementById('analyzeForm');
    if (!form) return;

    const urlInput = document.getElementById('sourceUrl');
    const descriptionInput = document.getElementById('jobDescription');
    const charCount = document.getElementById('charCount');
    const analyzeBtn = document.getElementById('analyzeBtn');
    const clearBtn = document.getElementById('clearBtn');
    const loadingOverlay = document.getElementById('loadingOverlay');
    const duplicateWarning = document.getElementById('duplicateWarning');

    descriptionInput.addEventListener('input', function() {
        charCount.textContent = this.value.length;
        charCount.parentElement.classList.toggle('text-success', this.value.length >= 50);
    });

    let duplicateTimeout;
    urlInput.addEventListener('blur', function() {
        clearTimeout(duplicateTimeout);
        let url = this.value.trim();

        if (!url) return;

        // Clean URL - remove GET parameters
        url = cleanUrl(url);
        this.value = url;

        duplicateTimeout = setTimeout(() => checkDuplicate(url), 300);
    });

    async function checkDuplicate(url) {
        try {
            const response = await fetch(`api.php?action=check_duplicate&url=${encodeURIComponent(url)}`);
            const data = await response.json();

            if (data.exists && data.data) {
                const vacancy = data.data;
                document.getElementById('duplicateMessage').textContent =
                    `Already analyzed on ${formatDate(vacancy.created_at)}. Status: ${vacancy.status}.`;
                document.getElementById('duplicateLink').onclick = (e) => {
                    e.preventDefault();
                    showDetails(vacancy.id);
                };
                duplicateWarning.classList.remove('d-none');
                analyzeBtn.disabled = true;
            } else {
                duplicateWarning.classList.add('d-none');
                analyzeBtn.disabled = false;
            }
        } catch (error) {
            console.error('Error checking duplicate:', error);
        }
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        const url = urlInput.value.trim();
        const description = descriptionInput.value.trim();

        urlInput.classList.remove('is-invalid');
        descriptionInput.classList.remove('is-invalid');

        if (!isValidUrl(url)) {
            urlInput.classList.add('is-invalid');
            document.getElementById('urlError').textContent = 'Please enter a valid URL';
            return;
        }

        if (description.length < 50) {
            descriptionInput.classList.add('is-invalid');
            document.getElementById('descriptionError').textContent = 'Description must be at least 50 characters';
            return;
        }

        loadingOverlay.classList.remove('d-none');
        analyzeBtn.disabled = true;

        try {
            const response = await fetch('api.php?action=analyze', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ url, description }),
            });

            const data = await response.json();

            if (data.duplicate) {
                showToast(data.message, 'warning');
                if (data.data) {
                    showDetails(data.data.id);
                }
            } else if (data.success) {
                showResult(data.data);
                showToast('Analysis completed successfully!');
            } else {
                if (data.data) {
                    showResult(data.data);
                }
                showToast(data.error || 'Analysis failed', 'danger');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Request failed: ' + error.message, 'danger');
        } finally {
            loadingOverlay.classList.add('d-none');
            analyzeBtn.disabled = false;
        }
    });

    clearBtn.addEventListener('click', function() {
        form.reset();
        charCount.textContent = '0';
        duplicateWarning.classList.add('d-none');
        analyzeBtn.disabled = false;
        hideResults();
    });

    document.getElementById('copyCoverLetter')?.addEventListener('click', function() {
        const text = document.getElementById('coverLetterText').textContent;
        navigator.clipboard.writeText(text).then(() => {
            showToast('Cover letter copied to clipboard!');
        }).catch(() => {
            showToast('Failed to copy', 'danger');
        });
    });
}

function showResult(vacancy) {
    const container = document.getElementById('resultContainer');
    const matchResult = document.getElementById('matchResult');
    const noMatchResult = document.getElementById('noMatchResult');
    const errorResult = document.getElementById('errorResult');

    matchResult.classList.add('d-none');
    noMatchResult.classList.add('d-none');
    errorResult.classList.add('d-none');

    const aiResponse = vacancy.ai_response || {};

    if (vacancy.status === 'match') {
        document.getElementById('matchCompany').textContent = aiResponse.company || '';
        document.getElementById('matchPosition').textContent = aiResponse.position || '';
        document.getElementById('matchStack').innerHTML = formatStack(aiResponse.stack);
        document.getElementById('coverLetterText').textContent = aiResponse.cover_letter || '';

        const notesSection = document.getElementById('notesSection');
        if (aiResponse.notes) {
            document.getElementById('notesText').textContent = aiResponse.notes;
            notesSection.classList.remove('d-none');
        } else {
            notesSection.classList.add('d-none');
        }

        matchResult.querySelector('.btn-add-comment').dataset.id = vacancy.id;
        matchResult.classList.remove('d-none');
    } else if (vacancy.status === 'no_match') {
        document.getElementById('noMatchCompany').textContent = aiResponse.company || '';
        document.getElementById('noMatchPosition').textContent = aiResponse.position || '';
        document.getElementById('noMatchStack').innerHTML = formatStack(aiResponse.stack);
        document.getElementById('reasonText').textContent = aiResponse.reason || 'No reason provided';
        noMatchResult.querySelector('.btn-add-comment').dataset.id = vacancy.id;
        noMatchResult.classList.remove('d-none');
    } else {
        document.getElementById('errorText').textContent = aiResponse.error || 'Unknown error occurred';
        errorResult.classList.remove('d-none');
    }

    container.classList.remove('d-none');
    container.scrollIntoView({ behavior: 'smooth' });
}

function formatStack(stack) {
    if (!stack) return '';
    return stack.split(',').map(s =>
        `<span class="badge bg-secondary me-1">${escapeHtml(s.trim())}</span>`
    ).join('');
}

function hideResults() {
    document.getElementById('resultContainer')?.classList.add('d-none');
}

function initHistoryPage() {
    const historyTable = document.getElementById('historyTable');
    if (!historyTable) return;

    const statusFilter = document.getElementById('statusFilter');
    const dateFilter = document.getElementById('dateFilter');
    const searchFilter = document.getElementById('searchFilter');
    const resetFilters = document.getElementById('resetFilters');

    let currentPage = 1;

    loadHistory();

    statusFilter.addEventListener('change', () => { currentPage = 1; loadHistory(); });
    dateFilter.addEventListener('change', () => { currentPage = 1; loadHistory(); });

    let searchTimeout;
    searchFilter.addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => { currentPage = 1; loadHistory(); }, 500);
    });

    resetFilters.addEventListener('click', () => {
        statusFilter.value = '';
        dateFilter.value = '';
        searchFilter.value = '';
        currentPage = 1;
        loadHistory();
    });

    async function loadHistory() {
        const params = new URLSearchParams({
            action: 'list',
            page: currentPage,
        });

        if (statusFilter.value) params.append('status', statusFilter.value);
        if (dateFilter.value) params.append('date_filter', dateFilter.value);
        if (searchFilter.value) params.append('search', searchFilter.value);

        try {
            const response = await fetch('api.php?' + params.toString());
            const data = await response.json();

            if (data.success) {
                renderTable(data.data);
                renderPagination(data.pagination);
                document.getElementById('totalCount').textContent = `${data.pagination.total} total`;
            }
        } catch (error) {
            console.error('Error loading history:', error);
            historyTable.innerHTML = `<tr><td colspan="5" class="text-center text-danger">Failed to load data</td></tr>`;
        }
    }

    function renderTable(vacancies) {
        if (vacancies.length === 0) {
            historyTable.innerHTML = `<tr><td colspan="6" class="text-center py-4">No vacancies found</td></tr>`;
            return;
        }

        historyTable.innerHTML = vacancies.map(v => {
            const ai = v.ai_response || {};
            return `
            <tr>
                <td>${formatDate(v.created_at)}</td>
                <td>
                    <strong>${escapeHtml(ai.company || '—')}</strong><br>
                    <small class="text-muted">${escapeHtml(ai.position || '')}</small>
                </td>
                <td class="stack-cell">${formatStackSmall(ai.stack)}</td>
                <td>
                    <span class="badge badge-${v.status.replace('_', '-')}">${formatStatus(v.status)}</span>
                </td>
                <td class="comment-cell" onclick="openCommentModal(${v.id}, '${escapeHtml(v.user_comment || '')}')" title="${escapeHtml(v.user_comment || 'Click to add comment')}">
                    ${v.user_comment ? escapeHtml(v.user_comment) : '<span class="text-muted">...</span>'}
                </td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <a href="${escapeHtml(v.source_url)}" target="_blank" class="btn btn-outline-secondary" title="Open URL">
                            <i class="bi bi-link-45deg"></i>
                        </a>
                        <button class="btn btn-outline-primary" onclick="showDetails(${v.id})" title="View Details">
                            <i class="bi bi-eye"></i>
                        </button>
                        <button class="btn btn-outline-danger" onclick="confirmDelete(${v.id})" title="Delete">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `}).join('');
    }

    function formatStackSmall(stack) {
        if (!stack) return '';
        return stack.split(',').slice(0, 3).map(s =>
            `<span class="badge bg-light text-dark me-1">${escapeHtml(s.trim())}</span>`
        ).join('');
    }

    function renderPagination(pagination) {
        const nav = document.getElementById('pagination');
        if (pagination.pages <= 1) {
            nav.innerHTML = '';
            return;
        }

        let html = '<ul class="pagination pagination-sm">';

        html += `<li class="page-item ${pagination.page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="changePage(${pagination.page - 1})">&laquo;</a>
        </li>`;

        for (let i = 1; i <= pagination.pages; i++) {
            if (i === 1 || i === pagination.pages || (i >= pagination.page - 2 && i <= pagination.page + 2)) {
                html += `<li class="page-item ${i === pagination.page ? 'active' : ''}">
                    <a class="page-link" href="#" onclick="changePage(${i})">${i}</a>
                </li>`;
            } else if (i === pagination.page - 3 || i === pagination.page + 3) {
                html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            }
        }

        html += `<li class="page-item ${pagination.page === pagination.pages ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="changePage(${pagination.page + 1})">&raquo;</a>
        </li>`;

        html += '</ul>';
        nav.innerHTML = html;
    }

    window.changePage = function(page) {
        currentPage = page;
        loadHistory();
    };

    window.refreshHistory = loadHistory;
}

function initModals() {
    document.querySelectorAll('.btn-add-comment').forEach(btn => {
        btn.addEventListener('click', function() {
            openCommentModal(this.dataset.id, '');
        });
    });

    document.getElementById('saveComment')?.addEventListener('click', saveComment);
    document.getElementById('confirmDelete')?.addEventListener('click', deleteVacancy);
}

window.openCommentModal = function(id, comment) {
    document.getElementById('commentVacancyId').value = id;
    document.getElementById('commentText').value = comment;
    new bootstrap.Modal(document.getElementById('commentModal')).show();
};

async function saveComment() {
    const id = document.getElementById('commentVacancyId').value;
    const comment = document.getElementById('commentText').value.trim();

    try {
        const response = await fetch('api.php?action=update_comment', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: parseInt(id), comment }),
        });

        const data = await response.json();

        if (data.success) {
            showToast('Comment saved!');
            bootstrap.Modal.getInstance(document.getElementById('commentModal')).hide();
            if (typeof refreshHistory === 'function') refreshHistory();
        } else {
            showToast(data.error || 'Failed to save comment', 'danger');
        }
    } catch (error) {
        showToast('Failed to save comment', 'danger');
    }
}

window.confirmDelete = function(id) {
    document.getElementById('deleteVacancyId').value = id;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
};

async function deleteVacancy() {
    const id = document.getElementById('deleteVacancyId').value;

    try {
        const response = await fetch('api.php?action=delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: parseInt(id) }),
        });

        const data = await response.json();

        if (data.success) {
            showToast('Vacancy deleted!');
            bootstrap.Modal.getInstance(document.getElementById('deleteModal')).hide();
            if (typeof refreshHistory === 'function') refreshHistory();
        } else {
            showToast(data.error || 'Failed to delete', 'danger');
        }
    } catch (error) {
        showToast('Failed to delete', 'danger');
    }
}

window.showDetails = async function(id) {
    try {
        const response = await fetch(`api.php?action=get&id=${id}`);
        const data = await response.json();

        if (data.success && data.data) {
            const v = data.data;
            const ai = v.ai_response || {};

            const content = `
                <div class="row mb-3">
                    <div class="col-md-6">
                        <small class="text-muted">Company</small>
                        <div class="fw-bold fs-5">${escapeHtml(ai.company || '—')}</div>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted">Position</small>
                        <div class="fw-bold">${escapeHtml(ai.position || '—')}</div>
                    </div>
                </div>
                <div class="details-section">
                    <h6>Stack</h6>
                    <div>${formatStack(ai.stack) || '—'}</div>
                </div>
                <div class="details-section">
                    <h6>Source URL</h6>
                    <a href="${escapeHtml(v.source_url)}" target="_blank">${escapeHtml(v.source_url)}</a>
                </div>
                <div class="details-section">
                    <h6>Status</h6>
                    <span class="badge badge-${v.status.replace('_', '-')}">${formatStatus(v.status)}</span>
                </div>
                ${v.status === 'match' ? `
                    <div class="details-section">
                        <h6>Cover Letter</h6>
                        <div class="bg-light p-3 rounded">
                            <pre style="white-space: pre-wrap; margin: 0;">${escapeHtml(ai.cover_letter || '')}</pre>
                        </div>
                    </div>
                ` : ''}
                ${v.status === 'no_match' && ai.reason ? `
                    <div class="details-section">
                        <h6>Reason</h6>
                        <p class="text-danger">${escapeHtml(ai.reason)}</p>
                    </div>
                ` : ''}
                ${ai.notes ? `
                    <div class="details-section">
                        <h6>Notes</h6>
                        <p class="text-muted">${escapeHtml(ai.notes)}</p>
                    </div>
                ` : ''}
                ${v.user_comment ? `
                    <div class="details-section">
                        <h6>Your Comment</h6>
                        <p>${escapeHtml(v.user_comment)}</p>
                    </div>
                ` : ''}
                <div class="details-section">
                    <h6>Job Description</h6>
                    <div class="job-description-preview">${escapeHtml(v.job_description)}</div>
                </div>
                <div class="details-section">
                    <small class="text-muted">
                        Created: ${formatDate(v.created_at)} | Updated: ${formatDate(v.updated_at)}
                    </small>
                </div>
            `;

            document.getElementById('detailsContent').innerHTML = content;
            new bootstrap.Modal(document.getElementById('detailsModal')).show();
        }
    } catch (error) {
        showToast('Failed to load details', 'danger');
    }
};

function isValidUrl(string) {
    try {
        new URL(string);
        return true;
    } catch (_) {
        return false;
    }
}

function cleanUrl(url) {
    try {
        const parsed = new URL(url);
        return parsed.origin + parsed.pathname;
    } catch (_) {
        return url;
    }
}

function formatDate(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleString('en-GB', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function formatStatus(status) {
    const map = {
        'match': 'Match',
        'no_match': 'No Match',
        'error': 'Error',
    };
    return map[status] || status;
}

function truncateUrl(url, maxLength = 50) {
    if (url.length <= maxLength) return url;
    return url.substring(0, maxLength) + '...';
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
