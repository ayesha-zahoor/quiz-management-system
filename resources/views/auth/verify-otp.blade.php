
@extends('layouts.auth')

@section('title', 'Verify OTP | Quiz Management System')

@section('content')

<div class="verify-header">
    <div class="verify-badge">
        <i class="bi bi-shield-check"></i>
        Account Verification
    </div>

    <h2>Verify Your Email</h2>

    <p>Enter the six-digit verification code sent to your verified recovery email address.</p>
</div>

<div id="otpAlert" class="otp-alert" role="alert"></div>

<form id="verifyOtpForm" novalidate>

    <div class="otp-label">
        <label>Verification Code</label>
        <span>Enter 6-digit OTP</span>
    </div>

    <div class="otp-inputs">
        @for ($i = 0; $i < 6; $i++)
            <input
                type="text"
                class="otp-box"
                maxlength="1"
                inputmode="numeric"
                autocomplete="one-time-code"
                aria-label="OTP digit {{ $i + 1 }}"
                required
            >
        @endfor
    </div>

    <div id="otpError" class="field-error"></div>

    <button type="submit" class="verify-button" id="verifyButton">

        <span id="verifyButtonContent">
            <i class="bi bi-check-circle"></i>
            Verify OTP
        </span>

        <span id="verifyButtonLoading" style="display: none;">
            <span class="spinner-border spinner-border-sm"></span>
            Verifying...
        </span>

    </button>

</form>

<div class="resend-section">
    <p>Didn't receive the code?</p>

    <button type="button" id="resendButton" disabled>
        Resend OTP
    </button>

    <p id="resendTimer">You can request another code in <span id="countdown">60</span> seconds.</p>
</div>

<div class="verify-footer">

    <a href="/forgot-password" class="back-link">
        <i class="bi bi-arrow-left"></i>
        Back to Forgot Password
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

    .verify-header {
        margin-bottom: 30px;
    }

    .verify-badge {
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

    .verify-header h2 {
        margin: 0 0 9px;
        color: #0B1120;
        font-size: 32px;
        font-weight: 800;
        letter-spacing: -0.8px;
    }

    .verify-header p {
        margin: 0;
        color: #64748B;
        font-size: 14px;
        line-height: 1.7;
    }

    .otp-alert {
        display: none;
        padding: 12px 14px;
        margin-bottom: 20px;
        border-radius: 9px;
        font-size: 13px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .otp-alert.show {
        display: block;
    }

    .otp-alert.success {
        background: #F0FDF4;
        border: 1px solid #BBF7D0;
        color: #166534;
    }

    .otp-alert.error {
        background: #FEF2F2;
        border: 1px solid #FECACA;
        color: #B91C1C;
    }

    .otp-label {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
    }

    .otp-label label {
        color: #111827;
        font-size: 13px;
        font-weight: 700;
    }

    .otp-label span {
        color: #94A3B8;
        font-size: 11px;
    }

    .otp-inputs {
        display: flex;
        justify-content: space-between;
        gap: 9px;
        margin-bottom: 10px;
    }

    .otp-box {
        width: 100%;
        max-width: 54px;
        height: 58px;
        border: 1px solid #E2E8F0;
        border-radius: 9px;
        background: #FFFFFF;
        color: #0B1120;
        font-size: 23px;
        font-weight: 800;
        text-align: center;
        outline: none;
        transition: all 0.2s ease;
    }

    .otp-box:focus {
        border-color: #84CC16;
        box-shadow: 0 0 0 3px rgba(132, 204, 22, 0.14);
    }

    .otp-box.input-error {
        border-color: #EF4444;
    }

    .field-error {
        display: none;
        margin: 8px 0 15px;
        color: #DC2626;
        font-size: 12px;
    }

    .field-error.show {
        display: block;
    }

    .verify-button {
        width: 100%;
        min-height: 51px;
        margin-top: 20px;
        border: 0;
        border-radius: 9px;
        background: #84CC16;
        color: #0B1120;
        font-size: 14px;
        font-weight: 800;
        box-shadow: 0 7px 18px rgba(132, 204, 22, 0.20);
        cursor: pointer;
    }

    .verify-button:hover {
        background: #65A30D;
        color: #FFFFFF;
    }

    .verify-button:disabled {
        cursor: not-allowed;
        opacity: 0.7;
    }

    .resend-section {
        margin-top: 25px;
        text-align: center;
    }

    .resend-section p {
        margin: 0 0 5px;
        color: #64748B;
        font-size: 13px;
    }

    #resendButton {
        padding: 3px 5px;
        border: none;
        background: transparent;
        color: #65A30D;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
    }

    #resendButton:disabled {
        color: #94A3B8;
        cursor: not-allowed;
    }

    #resendTimer {
        margin-top: 5px;
        color: #94A3B8;
        font-size: 11px;
    }

    .verify-footer {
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

    .verify-footer p {
        margin: 0;
        color: #94A3B8;
        font-size: 11px;
    }

    @media (max-width: 380px) {
        .otp-inputs {
            gap: 5px;
        }

        .otp-box {
            height: 50px;
            font-size: 20px;
        }
    }

</style>
@endpush


@push('scripts')
<script>

$(document).ready(function () {

    const email = sessionStorage.getItem('recovery_email');

    const otpBoxes = $('.otp-box');
    const alertBox = $('#otpAlert');
    const otpError = $('#otpError');

    let countdownInterval = null;

    if (!email) {
        window.location.href = '/forgot-password';
        return;
    }

    function showAlert(message, type) {

        alertBox
            .removeClass('show success error')
            .addClass('show ' + type)
            .text(message);

    }

    function clearAlert() {

        alertBox.removeClass('show success error').text('');

        otpError.removeClass('show').text('');

        otpBoxes.removeClass('input-error');

    }

    function getOtp() {

        return otpBoxes.map(function () {
            return $(this).val();
        }).get().join('');

    }

    function clearOtp() {

        otpBoxes.val('');

        otpBoxes.removeClass('input-error');

        otpBoxes.first().trigger('focus');

    }

    function startCountdown() {

        clearInterval(countdownInterval);

        let remaining = 60;

        $('#resendButton').prop('disabled', true);

        $('#resendTimer').show();

        $('#countdown').text(remaining);

        countdownInterval = setInterval(function () {

            remaining--;

            $('#countdown').text(remaining);

            if (remaining <= 0) {

                clearInterval(countdownInterval);

                $('#resendButton').prop('disabled', false);

                $('#resendTimer').hide();

            }

        }, 1000);

    }

    otpBoxes.on('input', function () {

        const value = $(this).val().replace(/\D/g, '').slice(-1);

        $(this).val(value);

        clearAlert();

        if (value) {

            $(this).next('.otp-box').trigger('focus');

        }

    });

    otpBoxes.on('keydown', function (event) {

        if (event.key === 'Backspace' && !$(this).val()) {

            $(this).prev('.otp-box').trigger('focus');

        }

        if (event.key === 'ArrowLeft') {

            $(this).prev('.otp-box').trigger('focus');

        }

        if (event.key === 'ArrowRight') {

            $(this).next('.otp-box').trigger('focus');

        }

    });

    otpBoxes.on('paste', function (event) {

        event.preventDefault();

        const clipboardData = event.originalEvent.clipboardData;

        const pastedValue = clipboardData
            .getData('text')
            .replace(/\D/g, '')
            .slice(0, 6);

        otpBoxes.each(function (index) {

            $(this).val(pastedValue[index] || '');

        });

        clearAlert();

        otpBoxes.eq(Math.min(pastedValue.length, 5)).trigger('focus');

    });

    $('#verifyOtpForm').on('submit', function (event) {

        event.preventDefault();

        clearAlert();

        const otp = getOtp();

        if (otp.length !== 6) {

            otpError
                .text('Please enter the complete six-digit verification code.')
                .addClass('show');

            otpBoxes.addClass('input-error');

            return;

        }

        $('#verifyButton').prop('disabled', true);

        $('#verifyButtonContent').hide();

        $('#verifyButtonLoading').show();

        $.ajax({

            url: '/api/verify-otp',

            type: 'POST',

            data: {
                email: email,
                otp: otp
            },

            success: function (response) {

                if (!response.reset_token) {

                    showAlert(
                        'Unable to verify your code. Please try again.',
                        'error'
                    );

                    return;

                }

                sessionStorage.setItem(
                    'reset_token',
                    response.reset_token
                );

                showAlert(
                    'OTP verified successfully. Redirecting you...',
                    'success'
                );

                setTimeout(function () {

                    window.location.href = '/reset-password';

                }, 1000);

            },

            error: function (xhr) {

                const response = xhr.responseJSON;

                let message = response?.message ||
                    'OTP verification failed. Please try again.';

                if (response?.errors?.otp) {

                    message = response.errors.otp[0];

                }

                showAlert(message, 'error');

                clearOtp();

            },

            complete: function () {

                $('#verifyButton').prop('disabled', false);

                $('#verifyButtonContent').show();

                $('#verifyButtonLoading').hide();

            }

        });

    });

    $('#resendButton').on('click', function () {

        clearAlert();

        const button = $(this);

        button.prop('disabled', true).text('Sending...');

        $.ajax({

            url: '/api/forgot-password',

            type: 'POST',

            data: {
                email: email
            },

            success: function (response) {

                showAlert(
                    response.message ||
                    'If your account is eligible, a new verification code will be sent.',
                    'success'
                );

                clearOtp();

                startCountdown();

            },

            error: function (xhr) {

                const response = xhr.responseJSON;

                showAlert(
                    response?.message ||
                    'Unable to resend the code. Please try again later.',
                    'error'
                );

            },

            complete: function () {

                button.text('Resend OTP');

                if (!countdownInterval || $('#countdown').text() === '0') {

                    button.prop('disabled', false);

                }

            }

        });

    });

    startCountdown();

    otpBoxes.first().trigger('focus');

});

</script>
@endpush
