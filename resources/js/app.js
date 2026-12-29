const qrBox = document.getElementById('mfa-qr');

if (qrBox) {
    import('qrcode')
        .then(async ({ default: QRCode }) => {
            const otpauth = qrBox.dataset.otpauth;
            const dataUrl = await QRCode.toDataURL(otpauth, { width: 220, margin: 1 });
            qrBox.innerHTML = '';
            const img = document.createElement('img');
            img.src = dataUrl;
            img.alt = 'Scan this QR code with your authenticator app';
            img.width = 220;
            img.height = 220;
            qrBox.appendChild(img);
        })
        .catch(() => {
            qrBox.textContent = 'QR code unavailable — add the secret key manually.';
        });
}

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
