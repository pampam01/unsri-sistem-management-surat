import './bootstrap';

if (document.getElementById('qr-scan-btn')) {
    import('./qr-scanner').then(({ initQrScanner }) => initQrScanner());
}
