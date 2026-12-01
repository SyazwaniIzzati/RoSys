
<x-admin-layout>
    @push('styles')
        @vite('resources/css/admin-settings.css')
    @endpush

    <section class="settings-page">
        <div class="settings-heading">
            <div>
                <p class="settings-eyebrow">SYSTEM CONFIGURATION</p>
                <h1>Payment Settings</h1>
                <p class="settings-subtitle">
                    Manage the QR code displayed to customers during checkout.
                </p>
            </div>
        </div>

        <a href="{{ route('admin.settings') }}"
           class="payment-back-link">
            &larr; Back to Settings
        </a>

        @if (session('success'))
            <div class="payment-alert payment-alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="payment-alert payment-alert-error">
                <strong>Unable to upload the QR code.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="payment-settings-card">
            <div class="payment-settings-header">
                <div>
                    <h2>QR Payment Configuration</h2>
                    <p>
                        Upload the official QR code customers should scan
                        to make payment.
                    </p>
                </div>

                <span class="settings-tag">QR Payment</span>
            </div>

            <div class="payment-qr-preview">
                @if ($qrExists)
                    <img
                        src="{{ $qrUrl }}"
                        alt="Current shop payment QR code"
                        class="payment-qr-image"
                    >
                    <p class="payment-preview-caption">
                        Current QR code
                    </p>
                @else
                    <div class="payment-qr-empty">
                        <span class="payment-qr-empty-icon">+</span>
                        <h3>No QR code uploaded yet</h3>
                        <p>
                            Upload your payment QR code to see its preview here.
                        </p>
                    </div>
                @endif
            </div>

            <form
                action="{{ route('admin.settings.payment.update') }}"
                method="POST"
                enctype="multipart/form-data"
                class="payment-qr-form"
            >
                @csrf

                <label for="qr_image">Choose QR Code Image</label>

                <input
                    type="file"
                    name="qr_image"
                    id="qr_image"
                    accept=".png,.jpg,.jpeg,image/png,image/jpeg"
                    required
                >

                <p class="payment-help-text">
                    Accepted formats: PNG or JPG. Maximum file size: 2 MB.
                </p>

                <div class="payment-upload-preview" id="uploadPreview"
                     hidden>
                    <p>New image preview</p>
                    <img id="newQrPreview" alt="New QR code preview">
                </div>

                <button type="submit" class="payment-save-button">
                    Save QR Code
                </button>
            </form>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.getElementById('qr_image');
            const preview = document.getElementById('uploadPreview');
            const image = document.getElementById('newQrPreview');

            input.addEventListener('change', function () {
                const file = this.files[0];

                if (!file) {
                    preview.hidden = true;
                    image.removeAttribute('src');
                    return;
                }

                if (!['image/png', 'image/jpeg'].includes(file.type)) {
                    this.value = '';
                    preview.hidden = true;
                    image.removeAttribute('src');
                    alert('Please select a PNG or JPG image.');
                    return;
                }

                if (file.size > 2 * 1024 * 1024) {
                    this.value = '';
                    preview.hidden = true;
                    image.removeAttribute('src');
                    alert('The image must not exceed 2 MB.');
                    return;
                }

                image.src = URL.createObjectURL(file);
                preview.hidden = false;
            });
        });
    </script>
</x-admin-layout>
