@extends('layouts.teacher')

@section('title', 'My Profile')
@section('user-role', 'Teacher')
@section('page-title', 'My Profile')
@section('page-description', 'Manage your personal information and teacher account')

@section('content')

@php
    $user = $user ?? auth()->user();
    $institute = $user?->institute;
    $initials = collect(preg_split('/\s+/', trim($user?->name ?? 'Teacher')))
        ->filter()
        ->map(fn ($word) => mb_substr($word, 0, 1))
        ->take(2)
        ->implode('');
@endphp

<div class="container-fluid px-0 teacher-profile">

    <div class="section-heading">
        <div>
            <h4>Account settings</h4>
            <p>Update your personal details and profile picture.</p>
        </div>
        <div class="section-icon"><i class="bi bi-sliders"></i></div>
    </div>

    <div class="row g-4">

        <div class="col-lg-7">
            <section class="ui-glass-card profile-card">
                <div class="card-heading">
                    <div class="card-icon"><i class="bi bi-person-lines-fill"></i></div>
                    <div>
                        <h5>Personal information</h5>
                        <p>Keep your account information up to date.</p>
                    </div>
                </div>

                <form id="profileForm" enctype="multipart/form-data" novalidate>
                    <input type="hidden" id="teacherId" value="{{ $user?->id }}">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full name</label>
                            <input type="text" class="form-control" id="name" name="name"
                                   value="{{ $user?->name }}"
                                   placeholder="Enter your full name" required>
                            <div class="field-error" data-error="name"></div>
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label">Email address</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="{{ $user?->email }}"
                                   placeholder="Enter your email address" required>
                            <div class="field-error" data-error="email"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Profile photo</label>

                            <div class="photo-upload">
                                <div class="photo-thumb" id="photoThumb">
                                    @if($user?->profile_image)
                                        <img src="{{ asset('storage/'.$user->profile_image) }}" alt="Current profile photo">
                                    @else
                                        <span>{{ strtoupper($initials) }}</span>
                                    @endif
                                </div>

                                <div class="photo-upload-details">
                                    <strong>Personalize your teacher account</strong>
                                    <p>Choose a photo that colleagues and students can recognize.</p>
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="chooseBtn">
                                        <i class="bi bi-upload me-1"></i> Choose photo
                                    </button>
                                    <small id="photoHint">JPG, PNG or WebP · Maximum 2 MB</small>
                                </div>

                                <input type="file" id="profile_image" name="profile_image"
                                       accept=".jpg,.jpeg,.png,.webp" hidden>
                            </div>

                            <div class="field-error" data-error="profile_image"></div>
                        </div>
                    </div>

                    <div class="form-footer">
                        <small id="dirtyNote">No changes yet.</small>

                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-light" id="resetButton" disabled>
                                Reset
                            </button>
                            <button type="submit" class="btn btn-primary" id="saveButton" disabled>
                                <i class="bi bi-check2-circle me-2"></i> Save changes
                            </button>
                        </div>
                    </div>
                </form>
            </section>
        </div>

        <div class="col-lg-5">

            <section class="ui-glass-card profile-card">
                <div class="card-heading">
                    <div class="card-icon"><i class="bi bi-building"></i></div>
                    <div>
                        <h5>Institute information</h5>
                        <p>Your professional affiliation.</p>
                    </div>
                </div>

                <div class="institute-detail">
                    <span class="detail-icon"><i class="bi bi-bank"></i></span>
                    <div>
                        <small>Institute name</small>
                        <strong>{{ $institute?->name ?? 'Not assigned' }}</strong>
                    </div>
                </div>

                <div class="institute-detail">
                    <span class="detail-icon"><i class="bi bi-envelope"></i></span>
                    <div>
                        <small>Institute email</small>
                        <strong>{{ $institute?->email ?? 'Not available' }}</strong>
                    </div>
                </div>

                <div class="institute-detail">
                    <span class="detail-icon"><i class="bi bi-telephone"></i></span>
                    <div>
                        <small>Contact</small>
                        <strong>{{ $institute?->phone ?? $institute?->phone ?? 'Not available' }}</strong>
                    </div>
                </div>

                <div class="institute-detail">
                    <span class="detail-icon"><i class="bi bi-geo-alt"></i></span>
                    <div>
                        <small>Address</small>
                        <strong>{{ $institute?->address ?? 'Not available' }}</strong>
                    </div>
                </div>
            </section>

        </div>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastBox"></div>

@endsection

@push('styles')
<style>
.teacher-profile {
    color: var(--text-color);
    padding-bottom: 25px;
}

.profile-card {
    height: 100%;
}

.section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 18px;
}

.section-heading h4 {
    margin: 0 0 4px;
    font-size: 19px;
    font-weight: 800;
}

.section-heading p {
    margin: 0;
    color: var(--slate);
    font-size: 13px;
}

.section-icon,
.card-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 44px;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: var(--primary-light);
    color: var(--primary-dark);
    font-size: 19px;
}

.card-heading {
    display: flex;
    align-items: center;
    gap: 13px;
    padding-bottom: 18px;
    margin-bottom: 21px;
    border-bottom: 1px solid var(--line);
}

.card-heading h5 {
    margin: 0 0 4px;
    font-size: 15px;
    font-weight: 800;
}

.card-heading p {
    margin: 0;
    color: var(--slate);
    font-size: 12px;
}

.teacher-profile .form-label {
    margin-bottom: 7px;
    font-size: 13px;
    font-weight: 700;
}

.teacher-profile .form-control {
    min-height: 44px;
    border-color: #dce3ec;
    border-radius: 9px;
    background-color: rgba(255, 255, 255, 0.9);
}

.teacher-profile .form-control:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 .2rem color-mix(in srgb, var(--primary-color) 20%, transparent);
}

.photo-upload {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 16px;
    border: 1px dashed #cbd5e1;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.55);
}

.photo-thumb {
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 65px;
    width: 65px;
    height: 65px;
    overflow: hidden;
    border-radius: 14px;
    background: var(--primary-light);
    color: var(--primary-dark);
    font-weight: 800;
}

.photo-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.photo-upload-details {
    min-width: 0;
}

.photo-upload-details strong,
.photo-upload-details p,
.photo-upload-details small {
    display: block;
}

.photo-upload-details strong {
    font-size: 13px;
}

.photo-upload-details p {
    margin: 4px 0 10px;
    color: var(--slate);
    font-size: 12px;
}

.photo-upload-details small {
    margin-top: 8px;
    color: var(--slate);
    overflow-wrap: anywhere;
}

.form-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 25px;
    padding-top: 19px;
    border-top: 1px solid var(--line);
}

#dirtyNote {
    color: var(--slate);
    font-size: 12px;
}

.teacher-profile #saveButton:disabled,
.teacher-profile #resetButton:disabled {
    opacity: .55;
    cursor: not-allowed;
}

.field-error {
    margin-top: 5px;
    color: #dc2626;
    font-size: 12px;
}

.field-error:empty {
    display: none;
}

.institute-detail {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 0;
    border-bottom: 1px solid var(--line);
}

.institute-detail:last-child {
    border-bottom: 0;
}

.detail-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 36px;
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: var(--primary-light);
    color: var(--primary-dark);
}

.institute-detail > div {
    min-width: 0;
}

.institute-detail small,
.institute-detail strong {
    display: block;
}

.institute-detail small {
    margin-bottom: 3px;
    color: var(--slate);
    font-size: 11px;
}

.institute-detail strong {
    font-size: 13px;
    font-weight: 600;
    overflow-wrap: anywhere;
}

.toast-container {
    z-index: 2000;
}

.notice-toast {
    border: 0;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
    min-width: 300px;
}

.notice-toast .toast-body {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 14px;
    white-space: pre-line;
}

.notice-toast.success {
    background: #dcfce7;
    color: #15803d;
}

.notice-toast.error {
    background: #fee2e2;
    color: #b91c1c;
}

@media (max-width: 767px) {
    .form-footer {
        align-items: stretch;
        flex-direction: column;
    }

    .form-footer .d-flex {
        justify-content: flex-end;
    }

    .photo-upload {
        align-items: flex-start;
    }
}
</style>
@endpush

@push('scripts')
<script>
$(function () {
    const ui = window.teacherUi;
    const token = window.token || localStorage.getItem('token');

    const UPDATE_PROFILE_URL = id => '/api/superAdmin/updateProfile/' + encodeURIComponent(id);

    const SAVE_HTML = '<i class="bi bi-check2-circle me-2"></i> Save changes';
    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const maxPhotoBytes = 2 * 1024 * 1024;

    const form = $('#profileForm');
    const fileInput = $('#profile_image')[0];

    const initial = {
        name: $('#name').val().trim(),
        email: $('#email').val().trim(),
        photoThumb: $('#photoThumb').html()
    };

    function showNotice(type, message) {
        const icon = type === 'success'
            ? 'bi-check-circle-fill'
            : 'bi-exclamation-circle-fill';

        const element = $(`
            <div class="toast notice-toast ${type}" role="alert"
                 aria-live="assertive" aria-atomic="true">
                <div class="toast-body">
                    <i class="bi ${icon}"></i>
                    <span class="flex-grow-1">${ui.escapeHtml(message)}</span>
                    <button type="button" class="btn-close"
                            data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        `);

        $('#toastBox').append(element);
        element.on('hidden.bs.toast', () => element.remove());

        if (window.bootstrap?.Toast) {
            new bootstrap.Toast(element[0], { delay: 4000 }).show();
        } else {
            alert(message);
        }
    }

    function clearFieldErrors() {
        form.find('.field-error').text('');
        form.find('.is-invalid').removeClass('is-invalid');
    }

    function setFieldError(field, message) {
        form.find('[data-error="' + field + '"]').text(message);
        form.find('[name="' + field + '"]').addClass('is-invalid');
    }

    function isDirty() {
        return $('#name').val().trim() !== initial.name
            || $('#email').val().trim() !== initial.email
            || !!fileInput.files[0];
    }

    function refreshState() {
        const dirty = isDirty();
        $('#saveButton, #resetButton').prop('disabled', !dirty);
        $('#dirtyNote').text(dirty ? 'You have unsaved changes.' : 'No changes yet.');
    }

    function setBusy(busy) {
        const $btn = $('#saveButton');
        if (busy) {
            ui.setButtonLoading($btn, true, '<span class="spinner-border spinner-border-sm me-2"></span> Saving...', SAVE_HTML);
        } else {
            ui.setButtonLoading($btn, false, null, SAVE_HTML);
            refreshState();
        }
    }

    $('#name, #email').on('input', function () {
        $(this).removeClass('is-invalid');
        form.find('[data-error="' + this.name + '"]').text('');
        refreshState();
    });

    $('#chooseBtn').on('click', function () {
        $('#profile_image').trigger('click');
    });

    $('#profile_image').on('change', function () {
        const file = this.files[0];

        form.find('[data-error="profile_image"]').text('');
        $('#profile_image').removeClass('is-invalid');

        if (!file) {
            refreshState();
            return;
        }

        let problem = '';

        if (!allowedTypes.includes(file.type)) {
            problem = 'Choose a JPG, PNG or WebP image.';
        } else if (file.size > maxPhotoBytes) {
            problem = 'The image must be 2 MB or smaller.';
        }

        if (problem) {
            this.value = '';
            setFieldError('profile_image', problem);
            $('#photoThumb').html(initial.photoThumb);
            $('#photoHint').text('JPG, PNG or WebP · Maximum 2 MB');
            refreshState();
            return;
        }

        const reader = new FileReader();

        reader.onload = function (event) {
            const image = $('<img>', {
                src: event.target.result,
                alt: 'Selected profile photo'
            });

            $('#photoThumb').empty().append(image);
        };

        reader.readAsDataURL(file);
        $('#photoHint').text(file.name);
        refreshState();
    });

    $('#resetButton').on('click', function () {
        $('#name').val(initial.name);
        $('#email').val(initial.email);
        $('#profile_image').val('');
        $('#photoThumb').html(initial.photoThumb);
        $('#photoHint').text('JPG, PNG or WebP · Maximum 2 MB');
        clearFieldErrors();
        refreshState();
    });

    form.on('submit', function (event) {
        event.preventDefault();
        clearFieldErrors();

        if (!token) {
            showNotice('error', 'Your login session was not found. Please log in again.');
            return;
        }

        let invalid = false;
        const name = $('#name').val().trim();
        const email = $('#email').val().trim();

        if (!name) {
            setFieldError('name', 'Please enter your name.');
            invalid = true;
        }

        if (!/^\S+@\S+\.\S+$/.test(email)) {
            setFieldError('email', 'Please enter a valid email address.');
            invalid = true;
        }

        if (invalid) return;

        const formData = new FormData(form[0]);
        formData.delete('password');
        formData.delete('password_confirmation');

        setBusy(true);

        ui.apiRequest({
            url: UPDATE_PROFILE_URL($('#teacherId').val()),
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,

            success: function (response) {
                showNotice(
                    'success',
                    response.message || 'Profile updated successfully.'
                );

                setTimeout(function () {
                    window.location.reload();
                }, 900);
            },

            error: function (xhr) {
                setBusy(false);

                if (xhr.status === 422 && xhr.responseJSON?.errors) {
                    Object.entries(xhr.responseJSON.errors).forEach(function ([field, messages]) {
                        setFieldError(field, messages[0]);
                    });

                    showNotice('error', 'Please correct the highlighted fields.');
                    return;
                }

                if (xhr.status === 401) {
                    showNotice('error', 'Your session has expired. Please log in again.');
                    return;
                }

                showNotice(
                    'error',
                    ui.getErrorMessage(xhr, 'Could not update your profile. Please try again.')
                );
            }
        });
    });

    refreshState();
});
</script>
@endpush