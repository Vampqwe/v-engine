(() => {
    const refreshButton = document.querySelector('#admin-captcha-refresh');
    const captchaImage = document.querySelector('#admin-captcha-image');
    if (!refreshButton || !captchaImage) return;

    refreshButton.addEventListener('click', () => {
        const refreshUrl = new URL(captchaImage.dataset.refreshUrl, window.location.href);
        refreshUrl.searchParams.set('refresh', String(Date.now()));
        captchaImage.src = refreshUrl.toString();
    });
})();
