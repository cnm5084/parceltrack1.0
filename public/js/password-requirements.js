document.addEventListener('DOMContentLoaded', function () {
    const passwordInput = document.getElementById('password');

    if (!passwordInput) return;

    const requirements = {
        length: document.getElementById('req-length'),
        upper: document.getElementById('req-upper'),
        lower: document.getElementById('req-lower'),
        number: document.getElementById('req-number'),
        symbol: document.getElementById('req-symbol')
    };

    function updatePasswordRequirements() {
        const password = passwordInput.value;

        const checks = {
            length: Array.from(password).length >= 10,
            upper: /[A-Z]/.test(password),
            lower: /[a-z]/.test(password),
            number: /[0-9]/.test(password),
            symbol: /[^A-Za-z0-9]/.test(password)
        };

        for (const key in checks) {
            const item = requirements[key];

            if (!item) continue;

            const icon = item.querySelector('span');

            if (checks[key]) {
                item.classList.add('valid');
                icon.textContent = '✓';
            } else {
                item.classList.remove('valid');
                icon.textContent = '✗';
            }
        }
    }

    passwordInput.addEventListener('input', updatePasswordRequirements);
});
