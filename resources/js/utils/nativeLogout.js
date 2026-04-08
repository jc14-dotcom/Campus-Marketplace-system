const readCsrfToken = () => {
    const tokenElement = document.querySelector('meta[name="csrf-token"]');
    return tokenElement?.getAttribute('content') || '';
};

export const submitNativeLogout = (logoutUrl) => {
    const csrfToken = readCsrfToken();

    if (!logoutUrl || !csrfToken) {
        window.location.assign('/login');
        return;
    }

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = logoutUrl;
    form.style.display = 'none';

    const csrfField = document.createElement('input');
    csrfField.type = 'hidden';
    csrfField.name = '_token';
    csrfField.value = csrfToken;

    form.appendChild(csrfField);
    document.body.appendChild(form);
    form.submit();
};
