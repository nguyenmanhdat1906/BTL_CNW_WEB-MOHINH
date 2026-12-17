function switchTab(tab) {
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');
    const btnLogin = document.getElementById('btn-tab-login');
    const btnRegister = document.getElementById('btn-tab-register');

    if (tab === 'login') {
        loginForm.classList.add('active');
        registerForm.classList.remove('active');
        btnLogin.classList.add('active');
        btnRegister.classList.remove('active');
    } else {
        registerForm.classList.add('active');
        loginForm.classList.remove('active');
        btnRegister.classList.add('active');
        btnLogin.classList.remove('active');
    }
}

function togglePassword(inputId, iconSpan) {
    const input = document.getElementById(inputId);
    const eyeOpen = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`;
    const eyeSlash = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`;

    if (input.type === 'password') {
        input.type = 'text';
        iconSpan.innerHTML = eyeSlash;
        iconSpan.style.color = '#00d2ff';
    } else {
        input.type = 'password';
        iconSpan.innerHTML = eyeOpen;
        iconSpan.style.color = '#6c757d';
    }
}

document.querySelectorAll('[data-auth-tab]').forEach((button) => {
    button.addEventListener('click', () => switchTab(button.dataset.authTab));
});

document.querySelectorAll('[data-toggle-password]').forEach((icon) => {
    icon.addEventListener('click', () => togglePassword(icon.dataset.togglePassword, icon));
});
