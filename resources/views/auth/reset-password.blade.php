
@extends('layouts.auth')

@section('title', 'Reset Password | Quiz Management System')

@push('styles')
<style>
    .reset-container {
        max-width: 460px;
        margin: 50px auto;
        padding: 32px;
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
    }

    .reset-container h2 {
        text-align: center;
        margin-bottom: 10px;
        font-weight: 700;
    }

    .reset-description {
        text-align: center;
        color: #6b7280;
        margin-bottom: 25px;
    }

    .reset-container label {
        display: block;
        font-weight: 600;
        margin-bottom: 7px;
    }

    .reset-container .form-control {
        min-height: 46px;
        border-radius: 8px;
    }

    .reset-button {
        width: 100%;
        padding: 12px;
        border: none;
        border-radius: 8px;
        background: #198754;
        color: white;
        font-weight: 600;
    }

    .reset-button:hover {
        background: #157347;
    }

    .reset-button:disabled {
        opacity: 0.7;
        cursor: not-allowed;
    }

    #resetMessage {
        margin-top: 16px;
    }
    .password-wrapper {
    position: relative;
}

.password-wrapper .form-control {
    padding-right: 45px;
}

.password-toggle {
    position: absolute;
    top: 50%;
    right: 14px;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: #6b7280;
    cursor: pointer;
    font-size: 18px;
    padding: 5px;
}

.password-toggle:hover {
    color: #198754;
}
</style>
@endpush

@section('content')
<div class="container">
    <div class="reset-container">
        <h2>Reset Password</h2>

        <p class="reset-description">
            Choose a new password for your account.
        </p>

        <form id="resetPasswordForm">
            <input type="hidden" id="reset_token">

            <div class="mb-3">
                <label for="email">Email Address</label>

                <input
                    type="email"
                    class="form-control"
                    id="email"
                    readonly
                >
            </div>

           <div class="mb-3">
    <label for="password">New Password</label>

    <div class="password-wrapper">
        <input
            type="password"
            class="form-control"
            id="password"
            minlength="8"
            autocomplete="new-password"
            required
        >

        <button
            type="button"
            class="password-toggle"
            data-target="password"
            aria-label="Show password"
            aria-pressed="false"
        >
            <i class="bi bi-eye"></i>
        </button>
    </div>
</div>

            <div class="mb-3">
    <label for="password_confirmation">Confirm New Password</label>

    <div class="password-wrapper">
        <input
            type="password"
            class="form-control"
            id="password_confirmation"
            minlength="8"
            autocomplete="new-password"
            required
        >

        <button
            type="button"
            class="password-toggle"
            data-target="password_confirmation"
            aria-label="Show password"
            aria-pressed="false"
        >
            <i class="bi bi-eye"></i>
        </button>
    </div>
</div>

            <button type="submit" class="reset-button" id="resetButton">
                Update Password
            </button>

            <div id="resetMessage" class="alert d-none" role="alert"></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {


    const resetToken = sessionStorage.getItem('reset_token');
    const email = sessionStorage.getItem('recovery_email');
    

    $('#reset_token').val(resetToken || '');
    $('#email').val(email || '');

    if (!resetToken || !email) {
        showMessage(
            'Your password reset session is incomplete or expired. Please verify your OTP again.',
            'danger'
        );

        $('#resetButton').prop('disabled', true);
    }

    $('#resetPasswordForm').on('submit', function (e) {

        e.preventDefault();

        const password = $('#password').val();
        const confirmation = $('#password_confirmation').val();

        if (password !== confirmation) {
            showMessage('The passwords do not match.', 'danger');
            return;
        }

        if (!resetToken) {
            showMessage(
                'Your reset authorization is missing. Please verify your OTP again.',
                'danger'
            );
            return;
        }

        $('#resetButton').prop('disabled', true).text('Updating...');

        $.ajax({
            url: '/api/reset-password',
            method: 'POST',
            contentType: 'application/json',

            data: JSON.stringify({
                reset_token: resetToken,
                password: password,
                password_confirmation: confirmation
            }),

            success: function (response) {

                showMessage(
                    response.message || 'Your password has been reset successfully.',
                    'success'
                );

                sessionStorage.removeItem('reset_token');
                sessionStorage.removeItem('recovery_email');

                $('#resetPasswordForm')[0].reset();

                setTimeout(function () {
                    window.location.href = '/';
                }, 2500);
            },

            error: function (xhr) {

                let message = 'Unable to reset your password. Please try again.';

                if (xhr.responseJSON) {
                    if (xhr.responseJSON.errors) {
                        message = Object.values(xhr.responseJSON.errors)
                            .flat()
                            .join(' ');
                    } else if (xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                }

                showMessage(message, 'danger');
            },

            complete: function () {
                $('#resetButton')
                    .prop('disabled', false)
                    .text('Update Password');
            }
        });
    });

    function showMessage(message, type) {
        $('#resetMessage')
            .removeClass('d-none alert-success alert-danger')
            .addClass('alert-' + type)
            .text(message);
    }
    $('.password-toggle').on('click', function () {

    const targetId = $(this).data('target');
    const passwordInput = $('#' + targetId);
    const icon = $(this).find('i');

    if (passwordInput.attr('type') === 'password') {

        passwordInput.attr('type', 'text');

        icon.removeClass('bi-eye').addClass('bi-eye-slash');

        $(this)
            .attr('aria-label', 'Hide password')
            .attr('aria-pressed', 'true');

    } else {

        passwordInput.attr('type', 'password');

        icon.removeClass('bi-eye-slash').addClass('bi-eye');

        $(this)
            .attr('aria-label', 'Show password')
            .attr('aria-pressed', 'false');
    }

});
});
</script>
@endpush
