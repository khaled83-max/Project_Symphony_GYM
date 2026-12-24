import './stimulus_bootstrap.js';
import * as bootstrap from 'bootstrap';

// Make Bootstrap JS available globally (navbar toggler, dropdowns, tooltips).
window.bootstrap = bootstrap;

// Delegated handlers: the Content-Security-Policy blocks inline on* attributes.
document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-autosubmit]')) {
        event.target.form.submit();
    }
});

console.log('GymPulse assets loaded.');
