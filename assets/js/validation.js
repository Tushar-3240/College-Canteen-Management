/**
 * SYLLABUS — Experiment 3: JavaScript form validation
 *
 * Any <form data-validate> is checked here before it is sent.
 * Each input says which rule it follows with data-rule="...":
 *   name | email | email-basic | password | required | match:<id of other input>
 *
 * Errors appear under the field when you leave it (blur) and on submit.
 * PHP checks everything AGAIN on the server — JavaScript checks can be
 * switched off by the user, so they are only for a faster, friendlier form.
 */
(function () {
    /* ---- Rules: each returns an error message, or '' if the value is fine ---- */
    const rules = {
        required(value) {
            return value.trim() === '' ? 'This field is required.' : '';
        },
        name(value) {
            const v = value.trim();
            if (v === '') return 'Please enter your full name.';
            if (v.length < 2) return 'Name is too short.';
            if (v.length > 100) return 'Name must be 100 characters or fewer.';
            if (!/^[\p{L} .'-]+$/u.test(v)) return 'Name can only contain letters, spaces, dots, hyphens and apostrophes.';
            return '';
        },
        'email-basic'(value) {
            const v = value.trim();
            if (v === '') return 'Please enter your email.';
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Please enter a valid email address.';
            return '';
        },
        email(value, input) {
            const basic = rules['email-basic'](value);
            if (basic) return basic.replace('your email', 'your college email');
            const domain = input.dataset.domain;                       // optional college domain
            if (domain && !value.trim().toLowerCase().endsWith('@' + domain.toLowerCase())) {
                return 'Please use your @' + domain + ' college email.';
            }
            return '';
        },
        password(value) {
            if (value.length < 8) return 'Password must be at least 8 characters.';
            if (value.length > 72) return 'Password must be 72 characters or fewer.';
            if (!/[A-Za-z]/.test(value)) return 'Password must contain at least one letter.';
            if (!/\d/.test(value)) return 'Password must contain at least one number.';
            return '';
        },
        'item-name'(value) {
            const v = value.trim();
            if (v.length < 2) return 'Item name must be at least 2 characters.';
            if (v.length > 100) return 'Item name must be 100 characters or fewer.';
            return '';
        },
        price(value) {
            if (!/^\d{1,4}(\.\d{1,2})?$/.test(value.trim())) return 'Enter a price like 45 or 45.50.';
            const n = Number(value);
            if (n < 1 || n > 5000) return 'Price must be between ₹1 and ₹5000.';
            return '';
        },
        max(value, input, limit) {
            return value.trim().length > Number(limit) ? 'Please keep this under ' + limit + ' characters.' : '';
        },
        range(value, input, spec) {                       // e.g. data-rule="range:1-500"
            const [lo, hi] = spec.split('-').map(Number);
            if (!/^\d+$/.test(value.trim())) return 'Please enter a whole number.';
            const n = Number(value);
            return n < lo || n > hi ? 'Must be between ' + lo + ' and ' + hi + '.' : '';
        },
        match(value, input, otherId) {
            const other = document.getElementById(otherId);
            if (value === '') return 'Please confirm your password.';
            return other && value !== other.value ? 'Passwords do not match.' : '';
        }
    };

    /** Run the input's rule and show/hide its error message. Returns true if valid. */
    function check(input) {
        const [ruleName, arg] = (input.dataset.rule || '').split(':');
        const rule = rules[ruleName];
        if (!rule) return true;

        const message = rule(input.value, input, arg);
        const field = input.closest('.field, .afield');
        const errorEl = document.getElementById(input.id + '-err');

        if (errorEl) errorEl.textContent = message;
        if (field) {
            field.classList.toggle('has-error', message !== '');
            field.classList.toggle('is-valid', message === '' && input.value !== '');
        }
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
        return message === '';
    }

    document.querySelectorAll('form[data-validate]').forEach(form => {
        const inputs = form.querySelectorAll('[data-rule]');

        inputs.forEach(input => {
            // Check when the user leaves a field…
            input.addEventListener('blur', () => { if (input.value !== '') check(input); });
            // …and re-check as they fix a field that already shows an error.
            input.addEventListener('input', () => {
                if (input.closest('.field, .afield')?.classList.contains('has-error')) check(input);
                // Typing a new password should re-check "confirm password" too.
                form.querySelectorAll('[data-rule^="match:' + input.id + '"]').forEach(c => { if (c.value) check(c); });
            });
        });

        form.addEventListener('submit', event => {
            let firstBad = null;
            inputs.forEach(input => {
                if (!check(input) && !firstBad) firstBad = input;
            });
            if (firstBad) {
                event.preventDefault();          // stop the form from being sent
                firstBad.focus();
                return;
            }
            // Prevent double-clicks sending the form twice.
            const btn = form.querySelector('[type="submit"]');
            if (btn) { btn.disabled = true; btn.dataset.label = btn.textContent; btn.textContent = 'Please wait…'; }
        });
    });

    // If the user comes back with the browser's Back button, re-enable the buttons.
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-validate] [type="submit"][disabled]').forEach(btn => {
            btn.disabled = false;
            if (btn.dataset.label) btn.textContent = btn.dataset.label;
        });
    });

    /* ---- Show / hide password ---- */
    document.querySelectorAll('[data-pw-toggle]').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.pwToggle);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            input.toggleAttribute('data-pw-shown', show);
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            btn.querySelector('use').setAttribute('href', show ? '#i-eye-off' : '#i-eye');
        });
    });

    /* ---- Password strength meter (register page) ---- */
    document.querySelectorAll('[data-pw-meter]').forEach(meter => {
        const input = document.getElementById(meter.dataset.pwMeter);
        const bar = meter.querySelector('.pw-bar span');
        const items = {
            length: meter.querySelector('[data-check="length"]'),
            letter: meter.querySelector('[data-check="letter"]'),
            number: meter.querySelector('[data-check="number"]')
        };
        input.addEventListener('input', () => {
            const v = input.value;
            const passed = {
                length: v.length >= 8,
                letter: /[A-Za-z]/.test(v),
                number: /\d/.test(v)
            };
            let score = 0;
            for (const key in passed) {
                items[key].classList.toggle('ok', passed[key]);
                if (passed[key]) score++;
            }
            // Bonus point for long passwords or mixing symbols/upper-case.
            if (score === 3 && (v.length >= 12 || /[^A-Za-z0-9]/.test(v) || (/[a-z]/.test(v) && /[A-Z]/.test(v)))) score++;

            const colours = ['#D33A2C', '#D33A2C', '#E5B400', '#22A35A', '#17773F'];
            bar.style.width = (v ? Math.max(score, 0.5) * 25 : 0) + '%';
            bar.style.background = colours[score];
        });
    });
})();
