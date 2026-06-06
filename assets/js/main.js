/* ==========================================================================
   PCRAS - Application JavaScript
   General client-side enhancements. Chart rendering is initialised per-page
   from data embedded in the HTML (see dashboards / reports).
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {

    /* ---- Password strength meter (register/profile) -------------------- */
    const pwInput = document.querySelector('[data-password-strength]');
    if (pwInput) {
        const meter = document.getElementById('passwordStrength');
        pwInput.addEventListener('input', function () {
            const val = pwInput.value;
            let score = 0;
            if (val.length >= 8) score++;
            if (/[A-Z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;
            const levels = [
                { text: 'Too weak', cls: 'text-danger', w: '20%', bar: 'bg-danger' },
                { text: 'Weak', cls: 'text-danger', w: '40%', bar: 'bg-danger' },
                { text: 'Fair', cls: 'text-warning', w: '60%', bar: 'bg-warning' },
                { text: 'Good', cls: 'text-info', w: '80%', bar: 'bg-info' },
                { text: 'Strong', cls: 'text-success', w: '100%', bar: 'bg-success' }
            ];
            const lvl = levels[score];
            if (meter && val.length > 0) {
                meter.innerHTML =
                    '<div class="progress" style="height:6px"><div class="progress-bar ' + lvl.bar +
                    '" style="width:' + lvl.w + '"></div></div>' +
                    '<small class="' + lvl.cls + '">' + lvl.text + '</small>';
            } else if (meter) {
                meter.innerHTML = '';
            }
        });
    }

    /* ---- Confirm dangerous actions ------------------------------------ */
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (event) {
            const message = el.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    /* ---- Questionnaire progress indicator ----------------------------- */
    const quizForm = document.getElementById('questionnaireForm');
    if (quizForm) {
        const total = quizForm.querySelectorAll('[data-question]').length;
        const progressBar = document.getElementById('quizProgress');
        const updateProgress = function () {
            const answered = quizForm.querySelectorAll('input[type=radio]:checked').length;
            const pct = total ? Math.round((answered / total) * 100) : 0;
            if (progressBar) {
                progressBar.style.width = pct + '%';
                progressBar.textContent = answered + ' / ' + total + ' answered';
                progressBar.setAttribute('aria-valuenow', pct);
            }
        };
        quizForm.addEventListener('change', updateProgress);
        updateProgress();
    }
});

/* ==========================================================================
   Chart helpers - called from pages with embedded JSON data.
   ========================================================================== */

function pcrasColors() {
    return {
        primary: '#2563EB',
        success: '#16A34A',
        warning: '#F59E0B',
        danger: '#DC2626',
        secondary: '#1E293B'
    };
}

/** Doughnut chart for Low / Medium / High risk distribution. */
function renderRiskDistribution(canvasId, data) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    const c = pcrasColors();
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Low Risk', 'Medium Risk', 'High Risk'],
            datasets: [{
                data: [data.low || 0, data.medium || 0, data.high || 0],
                backgroundColor: [c.success, c.warning, c.danger],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } }
        }
    });
}

/** Line chart for an individual user's risk score trend over time. */
function renderTrendChart(canvasId, labels, scores) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    const c = pcrasColors();
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Risk Score',
                data: scores,
                borderColor: c.primary,
                backgroundColor: 'rgba(37, 99, 235, 0.12)',
                fill: true,
                tension: 0.3,
                pointRadius: 4,
                pointBackgroundColor: c.primary
            }]
        },
        options: {
            responsive: true,
            scales: { y: { beginAtZero: true } },
            plugins: { legend: { display: false } }
        }
    });
}

/** Bar chart (generic) - used for monthly assessments & category analysis. */
function renderBarChart(canvasId, labels, values, label, color) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    const c = pcrasColors();
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: label || 'Count',
                data: values,
                backgroundColor: color || c.primary,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
            plugins: { legend: { display: false } }
        }
    });
}
