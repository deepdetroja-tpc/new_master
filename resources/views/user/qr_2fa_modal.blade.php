<div id="google2fa-section" class="mb-3 text-center">
    <p class="mb-2"><strong>Scan this QR Code using Google Authenticator</strong></p>
    <div class="text-center">
        <img src="{{ $qr_code }}" alt="QR Code" style="width: 200px; height: 200px;">
    </div>

    <label class="form-label mt-3 text-center">Enter 6-digit OTP</label>
    <div class="d-flex justify-content-center otp-inputs mt-2" style="gap: 10px; max-width: 280px; margin: 0 auto;">
        @for ($i = 0; $i < 6; $i++)
            <input type="text" name="otp[]" maxlength="1" class="form-control otp-digit text-center p-0 py-1"
                style="width: 40px;">
        @endfor
    </div>
    <button class="btn btn-success w-100 mt-3 2fa-verify-btn" type="submit">Verify OTP</button>
</div>
