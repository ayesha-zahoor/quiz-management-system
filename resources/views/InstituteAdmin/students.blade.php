@extends('layouts.institute')

@section('title', 'Student Management')
@section('user-role', 'Institute Admin')
@section('page-title', 'Student Management')
@section('page-description', 'Manage students enrolled in your institute')

@section('content')
<div class="container-fluid px-0">

    {{-- Page heading --}}
    <div class="page-head">
        <div>
            <h4 class="mb-1">Students</h4>
            <p class="text-muted mb-0">Manage students enrolled in your institute</p>
        </div>

        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#studentModal">
            <i class="bi bi-plus-lg me-1"></i> Add Student
        </button>
    </div>

    {{-- Stat cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="icon-box me-3">
                        <i class="bi bi-people"></i>
                    </div>
                    <div>
                        <small class="text-muted">Total Students</small>
                        <h4 class="mb-0" id="totalStudents">0</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="icon-box me-3">
                        <i class="bi bi-person-plus"></i>
                    </div>
                    <div>
                        <small class="text-muted">New This Month</small>
                        <h4 class="mb-0" id="newThisMonth">0</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Bulk Student Import --}}
    <div class="card border-0 shadow-sm mb-4 bulk-import-card">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start align-items-sm-center flex-wrap gap-3 pb-3 mb-3 border-bottom">
                <div>
                    <h5 class="mb-1">Bulk Import Students</h5>
                    <small class="text-muted">Upload a spreadsheet to create multiple student accounts at once.</small>
                </div>

                <a href="/api/bulk-import/students/template"
                   class="btn btn-theme-outline btn-sm px-3 py-2"
                   id="downloadStudentTemplate">
                    <i class="bi bi-download me-1"></i> Download Template
                </a>
            </div>

            <form id="studentBulkImportForm">
                <label for="studentImportFile" class="form-label fw-semibold small mb-2">
                    Select Spreadsheet File
                </label>
                <div class="row g-2 align-items-center">
                    <div class="col-md-8 col-lg-9">
                        <input type="file"
                               class="form-control"
                               id="studentImportFile"
                               accept=".xlsx,.xls,.csv"
                               required>
                    </div>
                    <div class="col-md-4 col-lg-3">
                        <button type="submit" class="btn btn-primary w-100" id="studentImportBtn">
                            <i class="bi bi-upload me-1"></i> Import Students
                        </button>
                    </div>
                </div>
                <small class="text-muted d-block mt-2">
                    Supported formats: <strong>.xlsx</strong>, <strong>.xls</strong>, and <strong>.csv</strong> (Max size: 10 MB).
                </small>
            </form>

            <div id="studentImportResult" class="mt-3" style="display:none;"></div>

            <div class="credentials-box mt-4 pt-3 border-top">
    <div class="mb-2">
        <label for="studentCredentialsBatch" class="form-label fw-semibold mb-1">
            Student Credentials
        </label>
        <small class="text-muted d-block">
            Select an import batch to download or delete its credentials.
        </small>
    </div>

    <div class="row g-2 align-items-center">
        <div class="col-md-8 col-lg-9">
            <div class="credentials-select-wrap">
                <i class="bi bi-folder2-open"></i>
                <select id="studentCredentialsBatch" class="form-select credentials-select">
                    <option value="">Choose an import batch...</option>
                </select>
            </div>
        </div>

        <div class="col-md-4 col-lg-3">
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-success flex-grow-1"
                        id="downloadStudentCredentials">
                    <i class="bi bi-download me-1"></i> Download
                </button>

                <button type="button" class="btn btn-outline-danger px-3"
                        id="deleteStudentCredentials"
                        title="Delete selected credentials">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </div>
    </div>
</div>
        </div>
    </div>

    {{-- Student list --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 px-4 py-3">
            <div class="list-head">
                <div>
                    <h5 class="mb-1">Student List</h5>
                    <small class="text-muted" id="studentCount">
                        Students registered in this institute
                    </small>
                </div>

                <div class="input-group search-box">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" class="form-control" id="studentSearch"
                           placeholder="Search name, email, roll no. or class" autocomplete="off">
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 student-table">
                    <thead>
                        <tr>
                            <th class="col-index ps-4">#</th>
                            <th class="col-student">Student</th>
                            <th class="col-roll">Roll Number</th>
                            <th class="col-class">Class</th>
                            <th class="col-quiz">Quizzes Attempted</th>
                            <th class="col-joined">Joined</th>
                            <th class="col-actions text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="studentTableBody">
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                Loading students...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer bg-white border-0 px-4 py-3 pager-bar" id="studentPager"></div>
    </div>
</div>

{{-- Add / Edit modal --}}
<div class="modal fade" id="studentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" data-permission="create_students" id="studentModalTitle">Add Student</h5>
                    <small class="text-muted">Enter student account details</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form id="studentForm" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="studentId">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="studentName">Student Name</label>
                            <input type="text" class="form-control" name="name" id="studentName" required>
                            <div class="field-error" data-error="name"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="studentEmail">Email Address</label>
                            <input type="email" class="form-control" name="email" id="studentEmail" required>
                            <div class="field-error" data-error="email"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="studentRoll">Roll Number</label>
                            <input type="text" class="form-control" name="student_roll_no" id="studentRoll" required>
                            <div class="field-error" data-error="student_roll_no"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="studentClass">Class</label>
                            <select class="form-select" name="class_id" id="studentClass" required>
                                <option value="">Select Class</option>
                            </select>
                            <div class="field-error" data-error="class_id"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="studentPassword">Password</label>
                            <input type="password" class="form-control" name="password"
                                   id="studentPassword" autocomplete="new-password">
                            <small class="text-muted" id="passwordHint">
                                Required when creating a student.
                            </small>
                            <div class="field-error" data-error="password"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="studentPasswordConfirmation">Confirm Password</label>
                            <input type="password" class="form-control" name="password_confirmation"
                                   id="studentPasswordConfirmation" autocomplete="new-password">
                            <div class="field-error" data-error="password_confirmation"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="studentPhoto">Profile Photo</label>
                            <div class="photo-row">
                                <img id="studentPhotoPreview" class="photo-preview" alt="" style="display:none">
                                <div class="flex-grow-1">
                                    <input type="file" class="form-control" name="profile_image" id="studentPhoto"
                                           accept=".jpg,.jpeg,.png,.webp">
                                    <small class="text-muted">JPG, PNG or WebP, up to 2 MB.</small>
                                    <div class="field-error" data-error="profile_image"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveStudentBtn">Save Student</button>
                </div>
            </form>
        </div>
    </div>
</div>



{{-- Delete confirmation modal --}}
<div class="modal fade" id="deleteStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">

            <div class="modal-body text-center p-4">
                <div class="delete-icon mb-3">
                    <i class="bi bi-trash"></i>
                </div>

                <h5 id="deleteModalTitle">Delete Student?</h5>

                <p class="text-muted mb-3">
                    <strong id="deleteStudentName">This student</strong>
                    <span id="deleteModalMessage">
                        will be removed permanently. This action cannot be undone.
                    </span>
                </p>

                <input type="hidden" id="deleteStudentId">

                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="button" class="btn btn-danger px-4" id="confirmDeleteStudent">
                        Delete
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
    .page-head, .list-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }

    .page-head { margin-bottom: 24px; }

    .icon-box {
        width: 45px;
        height: 45px;
        flex: 0 0 45px;
        border-radius: 10px;
        background: rgba(132, 204, 22, .12);
        color: #65a30d;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .search-box { width: 320px; max-width: 100%; }
    .search-box .form-control { border-left: 0; }
    .search-box .input-group-text { border-right: 0; }

    /* Bulk Import Card */
    .bulk-import-card .form-control,
    .bulk-import-card .form-select,
    .bulk-import-card .btn {
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .bulk-import-card .form-control[type="file"] {
        padding-top: 0.45rem;
    }

    .btn-theme-outline {
        border: 1px solid var(--primary-color);
        color: var(--primary-color);
        background-color: transparent;
        font-weight: 500;
        transition: all 0.15s ease;
    }

    .btn-theme-outline:hover {
        background-color: var(--primary-color);
        color: var(--background-color);
    }

    /* ---------- Table ---------- */
    .student-table { min-width: 900px; transition: opacity .15s ease; }
    .student-table.is-loading { opacity: .55; }

    .student-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
        padding-top: 12px;
        padding-bottom: 12px;
    }

    .student-table tbody td {
        font-size: 14px;
        padding-top: 12px;
        padding-bottom: 12px;
        vertical-align: middle;
    }

    .col-index   { width: 64px; }
    .col-student { width: 30%; }
    .col-roll    { width: 120px; }
    .col-class   { width: 130px; }
    .col-quiz    { width: 150px; }
    .col-joined  { width: 130px; }
    .col-actions { width: 190px; }

    .student-table td.cell-nowrap { white-space: nowrap; }

    .student-cell {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .student-cell strong { display: block; overflow-wrap: anywhere; }
    .student-cell small { display: block; color: #64748b; overflow-wrap: anywhere; }

    .student-avatar {
        width: 40px;
        height: 40px;
        flex: 0 0 40px;
        border-radius: 50%;
        background: #ecfccb;
        color: #4d7c0f;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        font-weight: 600;
        object-fit: cover;
    }

    .class-tag,
    .attempt-pill {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        background: #ecfccb;
        color: #4d7c0f;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .attempt-pill i { margin-right: 4px; }

    .action-buttons { display: inline-flex; gap: 8px; }

    .action-btn {
        border: 0;
        border-radius: 8px;
        padding: 6px 12px;
        font-size: 13px;
        font-weight: 600;
        transition: filter .15s ease;
    }

    .action-btn:hover { filter: brightness(.95); }
    .edit-btn { background: #ecfccb; color: #4d7c0f; }
    .delete-btn { background: #fee2e2; color: #dc2626; }

    /* ---------- Pagination ---------- */
    .pager-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .pager-bar:empty { display: none; }

    /* ---------- Modal form ---------- */
    .field-error { color: #dc2626; font-size: 12px; margin-top: 4px; }
    .field-error:empty { display: none; }

    .photo-row { display: flex; align-items: center; gap: 14px; }

    .photo-preview {
        width: 64px;
        height: 64px;
        flex: 0 0 64px;
        border-radius: 50%;
        object-fit: cover;
        border: 1px solid #e2e8f0;
    }

    .delete-icon {
        width: 60px;
        height: 60px;
        margin: auto;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fee2e2;
        color: #dc2626;
        font-size: 25px;
    }

    @media (max-width: 768px) {
        .search-box { width: 100%; }
        .list-head { align-items: stretch; }
        .page-head .btn { width: 100%; }
        .pager-bar { justify-content: center; }
    }

    /* Theme-based Student Management colors */
    .icon-box {
        background: color-mix(in srgb, var(--secondary-color) 15%, var(--background-color));
        color: var(--primary-color);
    }

    .student-table thead th {
        background: var(--background-color);
        color: var(--text-color);
    }

    .student-cell small {
        color: var(--secondary-color);
    }

    .student-avatar,
    .class-tag,
    .attempt-pill,
    .edit-btn {
        background: color-mix(in srgb, var(--secondary-color) 15%, var(--background-color));
        color: var(--primary-color);
    }

    .delete-btn,
    .delete-icon {
        background: color-mix(in srgb, var(--accent-color) 15%, var(--background-color));
        color: var(--accent-color);
    }

    .field-error {
        color: var(--accent-color);
    }

    .photo-preview {
        border-color: var(--secondary-color);
    }

    .btn-primary {
        background-color: var(--primary-color) !important;
        border-color: var(--primary-color) !important;
        color: var(--background-color) !important;
    }

    .btn-primary:hover {
        background-color: var(--secondary-color) !important;
        border-color: var(--secondary-color) !important;
        color: var(--background-color) !important;
    }

    .btn-primary:focus {
        box-shadow: 0 0 0 3px var(--accent-color) !important;
    }

    .btn-danger {
        background-color: var(--accent-color) !important;
        border-color: var(--accent-color) !important;
        color: var(--background-color) !important;
    }

    .btn-light {
        background-color: var(--background-color) !important;
        border-color: var(--secondary-color) !important;
        color: var(--text-color) !important;
    }

    .bg-white {
        background-color: var(--background-color) !important;
    }
    .credentials-select-wrap {
    position: relative;
}

.credentials-select-wrap > i {
    position: absolute;
    left: 13px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--primary-color);
    z-index: 2;
    pointer-events: none;
}

.credentials-select {
    height: 44px !important;
    padding-left: 38px !important;
    border: 1px solid var(--secondary-color);
    border-radius: 8px;
    background-color: var(--background-color);
    color: var(--text-color);
    font-size: 14px;
    cursor: pointer;
}

.credentials-select:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary-color) 15%, transparent);
}
</style>
@endpush

@push('scripts')
<script>
    let allStudents = [];
    let currentPage = 1;
    let searchTimer = null;
    let pendingDeleteType = 'student';
let pendingCredentialImportId = null;

    // ---------- Helpers ----------
    function escapeHtml(value) {
        return $('<div>').text(value ?? '').html();
    }

    function studentInitials(name) {
        return (name || '?').trim()
            .split(/\s+/)
            .map(word => word[0])
            .slice(0, 2)
            .join('')
            .toUpperCase();
    }

    function formatJoined(value) {
        return value
            ? new Date(value).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
            : '—';
    }

    function showStudentMessage(type, message) {
        if (typeof showResultModal === 'function') {
            showResultModal(type, type === 'success' ? 'Success' : 'Request Failed', message);
        } else {
            alert(message);
        }
    }

    function getStudentError(xhr, fallback) {
        const response = xhr.responseJSON;

        if (response?.errors) {
            return Object.values(response.errors).flat().join('\n');
        }

        return response?.message || fallback;
    }

    function responseItems(response) {
        if (Array.isArray(response)) return response;
        if (Array.isArray(response?.data)) return response.data;
        if (Array.isArray(response?.data?.data)) return response.data.data;
        if (Array.isArray(response?.classes)) return response.classes;
        if (Array.isArray(response?.data?.classes)) return response.data.classes;

        return [];
    }

    function studentClassList(student) {
        return student.student_classes || [];
    }

    function studentClassNames(student) {
        return studentClassList(student).map(c => c.class_name).join(', ');
    }

    function clearFieldErrors() {
        $('#studentForm .field-error').text('');
        $('#studentForm .is-invalid').removeClass('is-invalid');
    }

    function setFieldError(field, message) {
        $('#studentForm [data-error="' + field + '"]').text(message);
        $('#studentForm [name="' + field + '"]').addClass('is-invalid');
    }

    // ---------- Classes ----------
    function loadClasses(selectedId = '') {
        $.ajax({
            url: '/api/classes',
            type: 'GET',
            headers: {
                'Authorization': 'Bearer ' + token,
                'Accept': 'application/json'
            },
            success: function (response) {
                const classes = responseItems(response);

                let options = '<option value="">Select Class</option>';
                classes.forEach(function (item) {
                    options += `<option value="${item.id}">${escapeHtml(item.class_name)}</option>`;
                });

                $('#studentClass').html(options);
                if (selectedId) $('#studentClass').val(String(selectedId));
            },
            error: function (xhr) {
                showStudentMessage('error', getStudentError(xhr, 'Unable to load classes.'));
            }
        });
    }

    // ---------- Students list (server-side search + pagination) ----------
    function loadStudents(page = 1) {
        currentPage = page;
        $('.student-table').addClass('is-loading');

        $.ajax({
            url: '/api/students',
            type: 'GET',
            data: {
                search: ($('#studentSearch').val() || '').trim(),
                page: page
            },
            headers: {
                'Authorization': 'Bearer ' + token,
                'Accept': 'application/json'
            },
            success: function (response) {
                const paginator = response.data || {};
                allStudents = paginator.data || [];

                $('#totalStudents').text(response.stats?.total ?? paginator.total ?? 0);
                $('#newThisMonth').text(response.stats?.new_this_month ?? 0);

                renderStudents(allStudents, paginator);
                renderPager(paginator);
            },
            error: function (xhr) {
                $('#studentTableBody').html(`
                    <tr>
                        <td colspan="7" class="text-center py-5 text-danger">
                            ${escapeHtml(getStudentError(xhr, 'Unable to load students.'))}
                        </td>
                    </tr>
                `);
                $('#studentPager').empty();
            },
            complete: function () {
                $('.student-table').removeClass('is-loading');
            }
        });
    }

    function renderStudents(students, paginator) {
        const query = ($('#studentSearch').val() || '').trim();

        $('#studentCount').text(
            query
                ? `${paginator.total ?? 0} result${paginator.total === 1 ? '' : 's'} for "${query}"`
                : 'Students registered in this institute'
        );

        if (!students.length) {
            $('#studentTableBody').html(`
                <tr>
                    <td colspan="7" class="text-center py-5">
                        ${query
                            ? 'No matching students found.'
                            : 'No students found. Add a student to get started.'}
                    </td>
                </tr>
            `);
            return;
        }

        const startAt = paginator.from || 1;
        let rows = '';
        const canEdit = Perm.can('edit_students');
        const canDelete = Perm.can('delete_students');
        const showActions = canEdit || canDelete;
        $('th.col-actions').toggleClass('d-none', !showActions);

        students.forEach(function (student, index) {
            const photo = student.profile_image
                ? `<img src="/storage/${escapeHtml(student.profile_image)}" class="student-avatar" alt="">`
                : `<div class="student-avatar">${escapeHtml(studentInitials(student.name))}</div>`;

            const className = studentClassNames(student);
            const classCell = className
                ? `<span class="class-tag">${escapeHtml(className)}</span>`
                : '<span class="text-muted">—</span>';

            rows += `
                <tr>
                    <td class="ps-4 text-muted">${startAt + index}</td>
                    <td>
                        <div class="student-cell">
                            ${photo}
                            <div>
                                <strong>${escapeHtml(student.name)}</strong>
                                <small>${escapeHtml(student.email)}</small>
                            </div>
                        </div>
                    </td>
                    <td class="cell-nowrap">${escapeHtml(student.student_roll_no || '—')}</td>
                    <td>${classCell}</td>
                    <td><span class="attempt-pill"><i class="bi bi-journal-check"></i>${student.quiz_attempts_count ?? 0}</span></td>
                    <td class="cell-nowrap">${formatJoined(student.created_at)}</td>
                    ${showActions ? `
                    <td class="text-end pe-4">
                        <div class="action-buttons">
                            ${canEdit ? `<button type="button" class="action-btn edit-btn" data-id="${student.id}"
                                data-bs-toggle="modal" data-bs-target="#studentModal"><i class="bi bi-pencil"></i> Edit</button>` : ''}
                            ${canDelete ? `<button type="button" class="action-btn delete-btn" data-id="${student.id}"
                                data-bs-toggle="modal" data-bs-target="#deleteStudentModal"><i class="bi bi-trash"></i> Delete</button>` : ''}
                        </div>
                    </td>` : ''}
                </tr>
            `;
        });

        $('#studentTableBody').html(rows);
    }

    function renderPager(p) {
        if (!p || !p.total || p.last_page <= 1) {
            $('#studentPager').html(
                p && p.total ? `<small class="text-muted">Showing all ${p.total} student${p.total === 1 ? '' : 's'}</small>` : ''
            );
            return;
        }

        $('#studentPager').html(`
            <small class="text-muted">Showing ${p.from}–${p.to} of ${p.total} students</small>
            <div class="btn-group">
                <button type="button" class="btn btn-light btn-sm" data-page="${p.current_page - 1}"
                    ${p.current_page <= 1 ? 'disabled' : ''}>
                    <i class="bi bi-chevron-left"></i> Previous
                </button>
                <button type="button" class="btn btn-light btn-sm disabled">
                    Page ${p.current_page} of ${p.last_page}
                </button>
                <button type="button" class="btn btn-light btn-sm" data-page="${p.current_page + 1}"
                    ${p.current_page >= p.last_page ? 'disabled' : ''}>
                    Next <i class="bi bi-chevron-right"></i>
                </button>
            </div>
        `);
    }

    $(document).on('click', '#studentPager [data-page]', function () {
        loadStudents(Number($(this).data('page')));
    });

    $('#studentSearch').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { loadStudents(1); }, 300);
    });

    // ---------- Add / Edit modal ----------
    function resetStudentForm() {
        $('#studentForm')[0].reset();
        clearFieldErrors();
        $('#studentId').val('');
        $('#studentModalTitle').text('Add Student');
        $('#studentPassword, #studentPasswordConfirmation').prop('required', true);
        $('#passwordHint').text('Required when creating a student.');
        $('#saveStudentBtn').text('Save Student');
        $('#studentPhotoPreview').hide().attr('src', '');
    }

    $('#studentModal').on('show.bs.modal', function (event) {
        const trigger = event.relatedTarget ? $(event.relatedTarget).closest('.edit-btn') : $();
        const isEdit = trigger.length > 0;
        if (isEdit ? !Perm.can('edit_students') : !Perm.can('create_students')) { event.preventDefault(); return; }

        resetStudentForm();

        if (!trigger.length) {
            return;
        }

        const student = allStudents.find(item => String(item.id) === String(trigger.data('id')));

        if (!student) {
            showStudentMessage('error', 'Student details could not be found.');
            return;
        }

        const classId = studentClassList(student)[0]?.id || '';

        $('#studentId').val(student.id);
        $('#studentName').val(student.name || '');
        $('#studentEmail').val(student.email || '');
        $('#studentRoll').val(student.student_roll_no || '');
        $('#studentPassword, #studentPasswordConfirmation').prop('required', false);
        $('#studentModalTitle').text('Edit Student');
        $('#saveStudentBtn').text('Update Student');
        $('#passwordHint').text('Leave blank to keep the current password.');

        if (student.profile_image) {
            $('#studentPhotoPreview').attr('src', '/storage/' + student.profile_image).show();
        }

        if ($('#studentClass option').length > 1) {
            $('#studentClass').val(String(classId));
        } else {
            loadClasses(classId);
        }
    });

    $('#studentPhoto').on('change', function () {
        const file = this.files[0];

        if (file) {
            $('#studentPhotoPreview').attr('src', URL.createObjectURL(file)).show();
        }
    });

    $('#studentForm').on('submit', function (event) {
        event.preventDefault();
        clearFieldErrors();

        const id = $('#studentId').val();
        const password = $('#studentPassword').val();
        const confirmation = $('#studentPasswordConfirmation').val();

        let invalid = false;

        if (!id && !password) {
            setFieldError('password', 'Please enter a password for the new student.');
            invalid = true;
        }

        if (password !== confirmation) {
            setFieldError('password_confirmation', 'Passwords do not match.');
            invalid = true;
        }

        if (invalid) {
            return;
        }

        const formData = new FormData(this);
        const url = id ? '/api/students/' + encodeURIComponent(id) : '/api/students';

        if (id) {
            formData.append('_method', 'PUT');
        }

        if (!password) {
            formData.delete('password');
            formData.delete('password_confirmation');
        }

        $('#saveStudentBtn').prop('disabled', true);

        $.ajax({
            url: url,
            type: 'POST',
            headers: {
                'Authorization': 'Bearer ' + token,
                'Accept': 'application/json'
            },
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('studentModal')).hide();
                loadStudents(id ? currentPage : 1);
                showStudentMessage(
                    'success',
                    response.message || (id ? 'Student updated successfully.' : 'Student created successfully.')
                );
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON?.errors) {
                    Object.entries(xhr.responseJSON.errors).forEach(function ([field, messages]) {
                        setFieldError(field, messages[0]);
                    });
                    return;
                }

                showStudentMessage('error', getStudentError(xhr, 'Unable to save student.'));
            },
            complete: function () {
                $('#saveStudentBtn').prop('disabled', false);
            }
        });
    });

    // ---------- Delete (always asks first) ----------
  $('#deleteStudentModal').on('show.bs.modal', function (event) {

    if (pendingDeleteType === 'credentials') {
        const importId = pendingCredentialImportId;

        $('#deleteStudentId').val('');
        $('#deleteStudentName').text(`Import Batch #${importId}`);
        $('#deleteModalTitle').text('Delete Credentials File?');
        $('#deleteModalMessage').text(
            ' credentials will be permanently deleted. Student accounts and their current passwords will not be affected.'
        );
        $('#confirmDeleteStudent').text('Delete File');

        return;
    }

    pendingDeleteType = 'student';

    const trigger = $(event.relatedTarget).closest('.delete-btn');

    if (!Perm.can('delete_students')) {
        event.preventDefault();
        return;
    }

    const student = allStudents.find(
        item => String(item.id) === String(trigger.data('id'))
    );

    $('#deleteStudentId').val(trigger.data('id') || '');
    $('#deleteStudentName').text(student ? student.name : 'This student');
    $('#deleteModalTitle').text('Delete Student?');
    $('#deleteModalMessage').text(
        'will be removed permanently. This action cannot be undone.'
    );
    $('#confirmDeleteStudent').text('Delete');
});

   $('#confirmDeleteStudent').on('click', function () {

    if (pendingDeleteType === 'credentials') {

        const importId = pendingCredentialImportId;

        if (!importId) {
            showStudentMessage('error', 'Select an import batch first.');
            return;
        }

        const button = $(this).prop('disabled', true).text('Deleting...');

        $.ajax({
            url: `/api/bulk-import/${importId}/credentials`,
            type: 'DELETE',
            headers: {
                'Authorization': 'Bearer ' + token,
                'Accept': 'application/json'
            },
            success: function (response) {
                bootstrap.Modal.getOrCreateInstance(
                    document.getElementById('deleteStudentModal')
                ).hide();

                $('#studentCredentialsBatch').val('');

                showStudentMessage(
                    'success',
                    response.message || 'Credentials file deleted successfully.'
                );

                loadStudentCredentialBatches();
            },
            error: function (xhr) {
                showStudentMessage(
                    'error',
                    getStudentError(xhr, 'Unable to delete the credentials file.')
                );
            },
            complete: function () {
                button.prop('disabled', false);
            }
        });

        return;
    }

    const id = $('#deleteStudentId').val();

    if (!id) {
        showStudentMessage('error', 'Select a student to delete.');
        return;
    }

    const button = $(this).prop('disabled', true).text('Deleting...');

    $.ajax({
        url: '/api/students/' + encodeURIComponent(id),
        type: 'DELETE',
        headers: {
            'Authorization': 'Bearer ' + token,
            'Accept': 'application/json'
        },
        success: function (response) {
            bootstrap.Modal.getOrCreateInstance(
                document.getElementById('deleteStudentModal')
            ).hide();

            loadStudents(
                allStudents.length === 1 && currentPage > 1
                    ? currentPage - 1
                    : currentPage
            );

            showStudentMessage(
                'success',
                response.message || 'Student deleted successfully.'
            );
        },
        error: function (xhr) {
            showStudentMessage(
                'error',
                getStudentError(xhr, 'Unable to delete student.')
            );
        },
        complete: function () {
            button.prop('disabled', false);
            $('#deleteStudentId').val('');
        }
    });
});

    // ---------- Download authenticated files ----------
    function triggerBlobDownload(blob, fileName) {
        const fileUrl = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = fileUrl;
        link.download = fileName;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(function () {
            URL.revokeObjectURL(fileUrl);
        }, 1000);
    }

   

function downloadAuthenticatedFile(url, fallbackFileName) {
    $.ajax({
        url: url,
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + token,
            'Accept': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/octet-stream'
        },
        xhrFields: {
            responseType: 'blob'
        },
        success: function (file, status, xhr) {
            console.log('HTTP status:', xhr.status);
            console.log('Content-Length:', xhr.getResponseHeader('Content-Length'));
            console.log('Content-Type:', xhr.getResponseHeader('Content-Type'));
            console.log('Blob size:', file.size);

            if (!(file instanceof Blob) || file.size === 0) {
                showStudentMessage('error', 'The downloaded file is empty or invalid.');
                return;
            }

            file.slice(0, 8).arrayBuffer().then(function (buffer) {
                const bytes = Array.from(new Uint8Array(buffer));

                console.log('First 8 bytes:', bytes);

                const contentType = (
                    xhr.getResponseHeader('Content-Type') || file.type || ''
                ).toLowerCase();

                if (contentType.includes('application/json') ||
                    contentType.includes('text/html')) {
                    file.text().then(function (text) {
                        let message = 'Unable to download the file.';

                        try {
                            const parsed = JSON.parse(text);
                            message = parsed.message || message;
                        } catch (e) {}

                        showStudentMessage('error', message);
                    });

                    return;
                }

                if (
                    bytes[0] !== 80 ||
                    bytes[1] !== 75 ||
                    bytes[2] !== 3 ||
                    bytes[3] !== 4
                ) {
                    showStudentMessage(
                        'error',
                        'The downloaded response does not begin with a valid XLSX signature.'
                    );
                    return;
                }

                let fileName = fallbackFileName;

                const disposition = xhr.getResponseHeader('Content-Disposition') || '';
                const match = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/i);

                if (match && match[1]) {
                    fileName = match[1].replace(/['"]/g, '').trim();
                }

                triggerBlobDownload(file, fileName);
            });
        },
        error: function (xhr) {
            showStudentMessage(
                'error',
                getStudentError(xhr, 'Unable to download the file.')
            );
        }
    });
}



    // ---------- Load credentials import history ----------
  
function loadStudentCredentialBatches(autoSelectLatest = false) {
    $.ajax({
        url: '/api/bulk-import/credentials/student',
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + token,
            'Accept': 'application/json'
        },
        success: function (response) {
            const dropdown = $('#studentCredentialsBatch');

            dropdown.empty();
            dropdown.append(new Option('Select an import batch...', ''));

            const imports = response.imports || [];

            imports.forEach(function (item) {
                const dateLabel = item.created_at
    ? formatJoined(item.created_at)
    : 'Date unavailable';

const studentCount = item.successful_records ?? 0;

const label = `Batch #${item.id}  |  ${studentCount} students  |  ${dateLabel}`;

dropdown.append(new Option(label, item.id));
            });

            if (autoSelectLatest && imports.length > 0) {
                dropdown.val(String(imports[0].id));
            }
        },
        error: function (xhr) {
            showStudentMessage(
                'error',
                getStudentError(xhr, 'Unable to load credentials history.')
            );
        }
    });
}
   let importResultTimer = null;

function showStudentImportAlert(type, title, bodyHtml, autoHideMs) {
    clearTimeout(importResultTimer);
    const box = $('#studentImportResult');

    box.stop(true, true).html(`
        <div class="alert alert-${type} alert-dismissible mb-0" role="alert">
            <h6 class="mb-2">${title}</h6>
            ${bodyHtml}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `).show();

    box[0].scrollIntoView({ behavior: 'smooth', block: 'center' });

    if (autoHideMs) {
        importResultTimer = setTimeout(function () {
            box.fadeOut(300, function () { box.empty(); });
        }, autoHideMs);
    }
}

function renderStudentImportResult(response) {
    const total = response.total_records ?? 0;
    const successful = response.successful_records ?? 0;
    const failed = response.failed_records ?? 0;
    const errors = response.errors || [];

    const type = successful === 0 ? 'danger' : (failed > 0 ? 'warning' : 'success');
    const title = successful === 0
        ? 'Import Failed'
        : (failed > 0 ? 'Import Completed With Errors' : 'Import Successful');

    let body = `
        <p class="mb-1">Total Records: ${total}</p>
        <p class="mb-1">Successfully Imported: ${successful}</p>
        <p class="mb-0">Failed Records: ${failed}</p>
    `;

    if (errors.length) {
        body += `<hr class="my-2"><strong class="small">Why rows failed:</strong>
            <ul class="mb-0 mt-1 ps-3 small">
                ${errors.map(e => `<li>Row ${e.row_number}${e.email ? ' (' + escapeHtml(e.email) + ')' : ''}: ${escapeHtml(e.error_message)}</li>`).join('')}
            </ul>`;
        if (failed > errors.length) {
            body += `<small class="d-block mt-2">Showing the first ${errors.length} of ${failed} errors.</small>`;
        }
    }

    showStudentImportAlert(type, title, body, type === 'success' ? 6000 : 0);

    if (successful > 0) {
        showStudentMessage(
            'success',
            failed > 0
                ? `${successful} student(s) imported, ${failed} failed. See details below.`
                : `${successful} student(s) imported successfully.`
        );
    } else {
        showStudentMessage('error', 'No students were imported. See the reasons below.');
    }
}

    // ---------- Submit bulk student import ----------
    function submitStudentBulkImport(event) {
        event.preventDefault();

        const file = $('#studentImportFile')[0].files[0];

        if (!file) {
            showStudentMessage('error', 'Please select an Excel file.');
            return;
        }

        const formData = new FormData();
        formData.append('file', file);

        const button = $('#studentImportBtn');
        button.prop('disabled', true).text('Importing...');

        $.ajax({
            url: '/api/bulk-import/students',
            type: 'POST',
            headers: {
                'Authorization': 'Bearer ' + token,
                'Accept': 'application/json'
            },
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
    $('#studentBulkImportForm')[0].reset();
    renderStudentImportResult(response);

    if ((response.successful_records ?? 0) > 0) {
        loadStudents(1);
        loadStudentCredentialBatches(true);
    }
},
error: function (xhr) {
    const r = xhr.responseJSON;

    if (r && r.total_records !== undefined) {
        $('#studentBulkImportForm')[0].reset();
        renderStudentImportResult(r);
        return;
    }

    const message = getStudentError(xhr, 'Unable to import students.');
    showStudentImportAlert('danger', 'Import Failed', `<p class="mb-0">${escapeHtml(message)}</p>`, 0);
    showStudentMessage('error', message);
},
            complete: function () {
                button.prop('disabled', false).html(
                    '<i class="bi bi-upload me-1"></i> Import Students'
                );
            }
        });
    }

    // ---------- Download selected credentials ----------
    $('#downloadStudentCredentials').on('click', function () {
        const importId = $('#studentCredentialsBatch').val();

        if (!importId) {
            showStudentMessage('error', 'Please select an import batch.');
            return;
        }

        downloadAuthenticatedFile(
            `/api/bulk-import/${importId}/credentials`,
            `students_credentials_${importId}.xlsx`
        );
    });

    // ---------- Delete selected credentials ----------
    $('#deleteStudentCredentials').on('click', function () {

    const importId = $('#studentCredentialsBatch').val();

    if (!importId) {
        showStudentMessage('error', 'Please select an import batch.');
        return;
    }

    pendingDeleteType = 'credentials';
    pendingCredentialImportId = importId;

    bootstrap.Modal.getOrCreateInstance(
        document.getElementById('deleteStudentModal')
    ).show();
});

    // ---------- Download student import template ----------
    $('#downloadStudentTemplate').on('click', function (event) {
        event.preventDefault();

        downloadAuthenticatedFile(
            '/api/bulk-import/students/template',
            'students_import_template.xlsx'
        );
    });

    // ---------- Page initialization ----------
    $(document).ready(function () {
        Perm.ready.always(function () {
            if (!Perm.can('view_students')) {
                $('#studentTableBody').html(`
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            You do not have permission to view students.
                        </td>
                    </tr>
                `);
                return;
            }

            if (Perm.can('view_classes')) {
                loadClasses();
            }

            loadStudents();
        });

        $('#studentBulkImportForm').on('submit', submitStudentBulkImport);
        loadStudentCredentialBatches();
    });
</script>
@endpush