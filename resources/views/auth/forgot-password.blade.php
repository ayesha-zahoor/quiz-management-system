
@extends('layouts.auth')

@section('title', 'Forgot Password | Quiz Management System')

@section('content')

<div class="forgot-header">
    <div class="forgot-badge">
        <i class="bi bi-shield-lock"></i>
        Account Recovery
    </div>

    <h2>Forgot Password?</h2>

   <p>Enter your registered email address and we'll send a verification code to your verified recovery email.</p>
</div>

<div id="forgotAlert" class="forgot-alert" role="alert"></div>

<form id="forgotPasswordForm" novalidate>
    <div class="form-group">
        <label for="email">Email Address</label>

        <div class="input-wrapper">
            <i class="bi bi-envelope input-icon"></i>

            <input
                type="email"
                id="email"
                name="email"
                class="form-control custom-input"
                placeholder="Enter your registered email"
                autocomplete="email"
                required
            >
        </div>

        <div class="field-error" id="emailError"></div>
    </div>

    <button type="submit" class="signin-button" id="resetLinkButton">
        <span id="buttonContent">
            <i class="bi bi-send"></i>
            Send Verification Code
        </span>

        <span id="buttonLoading" style="display: none;">
            <span class="spinner-border spinner-border-sm"></span>
            Sending...
        </span>
    </button>
</form>

<div class="forgot-footer">
    <a href="/login" class="back-link">
        <i class="bi bi-arrow-left"></i>
        Back to Login
    </a>

    <div class="footer-line">
        <span></span>
        <small>Quiz Management System</small>
        <span></span>
    </div>

    <p>Voice-enabled quizzes for Classes 1–12</p>
</div>

@endsection

@push('styles')
<style>
    .forgot-header {
        margin-bottom: 30px;
    }

    .forgot-badge {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 11px;
        margin-bottom: 18px;
        border-radius: 7px;
        background: rgba(132, 204, 22, 0.12);
        color: #65A30D;
        font-size: 12px;
        font-weight: 700;
    }

    .forgot-header h2 {
        margin: 0 0 9px;
        color: #0B1120;
        font-size: 32px;
        font-weight: 800;
        letter-spacing: -0.8px;
    }

    .forgot-header p {
        margin: 0;
        color: #64748B;
        font-size: 14px;
        line-height: 1.7;
    }

    .forgot-alert {
        display: none;
        padding: 12px 14px;
        margin-bottom: 20px;
        border-radius: 9px;
        font-size: 13px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .forgot-alert.show {
        display: block;
    }

    .forgot-alert.success {
        background: #F0FDF4;
        border: 1px solid #BBF7D0;
        color: #166534;
    }

    .forgot-alert.error {
        background: #FEF2F2;
        border: 1px solid #FECACA;
        color: #B91C1C;
    }

    .form-group {
        margin-bottom: 24px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        color: #111827;
        font-size: 13px;
        font-weight: 700;
    }

    .input-wrapper {
        position: relative;
    }

    .input-icon {
        position: absolute;
        top: 50%;
        left: 15px;
        z-index: 2;
        color: #94A3B8;
        font-size: 16px;
        transform: translateY(-50%);
        pointer-events: none;
    }

    .custom-input {
        min-height: 50px;
        padding: 12px 44px;
        border: 1px solid #E2E8F0;
        border-radius: 9px;
        background: #FFFFFF;
        color: #111827;
        font-size: 14px;
        box-shadow: none !important;
    }

    .custom-input:focus {
        border-color: #84CC16;
        box-shadow: 0 0 0 3px rgba(132, 204, 22, 0.14) !important;
    }

    .custom-input.input-error {
        border-color: #EF4444;
    }

    .field-error {
        display: none;
        margin-top: 6px;
        color: #DC2626;
        font-size: 12px;
    }

    .field-error.show {
        display: block;
    }

    .signin-button {
        width: 100%;
        min-height: 51px;
        border: 0;
        border-radius: 9px;
        background: #84CC16;
        color: #0B1120;
        font-size: 14px;
        font-weight: 800;
        box-shadow: 0 7px 18px rgba(132, 204, 22, 0.20);
        cursor: pointer;
    }

    .signin-button:hover {
        background: #65A30D;
        color: #FFFFFF;
    }

    .signin-button:disabled {
        cursor: not-allowed;
        opacity: 0.7;
    }

    .forgot-footer {
        margin-top: 30px;
        text-align: center;
    }

    .back-link {
        display: inline-block;
        margin-bottom: 30px;
        color: #65A30D;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }

    .back-link:hover {
        color: #4D7C0F;
        text-decoration: underline;
    }

    .footer-line {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 9px;
    }

    .footer-line span {
        height: 1px;
        flex: 1;
        background: #E2E8F0;
    }

    .footer-line small {
        color: #94A3B8;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 1px;
        white-space: nowrap;
    }

    .forgot-footer p {
        margin: 0;
        color: #94A3B8;
        font-size: 11px;
    }
</style>
@endpush

@push('scripts')
<script>
   
$('#forgotPasswordForm').on('submit', function (event) {

    event.preventDefault();

    const email = $('#email').val().trim();
    const alertBox = $('#forgotAlert');
    const button = $('#resetLinkButton');
    const emailError = $('#emailError');

    alertBox.removeClass('show success error').text('');
    emailError.removeClass('show').text('');
    $('#email').removeClass('input-error');

    if (!email) {
        $('#email').addClass('input-error');
        emailError.text('Please enter your email address.').addClass('show');
        return;
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        $('#email').addClass('input-error');
        emailError.text('Please enter a valid email address.').addClass('show');
        return;
    }

    button.prop('disabled', true);
    $('#buttonContent').hide();
    $('#buttonLoading').show();

    $.ajax({
        url: '/api/forgot-password',
        type: 'POST',
        data: {
            email: email
        },

        success: function (response) {

            sessionStorage.setItem('recovery_email', email);

            alertBox
                .addClass('show success')
                .text('If your account is eligible, a verification code will be sent to your recovery email.');

            setTimeout(function () {
                window.location.href = '/verify-otp';
            }, 1200);

        },

        error: function (xhr) {

            const response = xhr.responseJSON;

            let message = response?.message || 'Unable to process your request. Please try again.';

            if (response?.errors?.email) {
                message = response.errors.email[0];
            }

            alertBox
                .addClass('show error')
                .text(message);

        },

        complete: function () {
            button.prop('disabled', false);
            $('#buttonContent').show();
            $('#buttonLoading').hide();
        }
    });

});

</script>
@endpush
