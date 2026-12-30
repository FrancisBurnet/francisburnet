document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('a[target="_blank"]').forEach((link) => {
        const existingRel = (link.getAttribute('rel') || '')
            .split(/\s+/)
            .filter(Boolean);
        const relValues = new Set(existingRel);
        relValues.add('noopener');
        relValues.add('noreferrer');
        link.setAttribute('rel', Array.from(relValues).join(' '));
    });

    const mainContent = document.getElementById('main-content');
    if (mainContent && !mainContent.hasAttribute('tabindex')) {
        mainContent.setAttribute('tabindex', '-1');
    }

    const chartCanvas = document.getElementById('demoChart');

    if (!chartCanvas || typeof Chart === 'undefined') {
        return;
    }

    // Demo chart while API integration is wired for each capstone.
    const labels = ['Baseline', 'Model A', 'Model B', 'Best'];
    const maeData = [1230, 980, 865, 810];

    new Chart(chartCanvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'MAE (USD)',
                    data: maeData,
                    backgroundColor: ['#0b3c5d', '#328cc1', '#d9b310', '#16a34a'],
                    borderRadius: 8,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false,
                },
                title: {
                    display: true,
                    text: 'Sample Capstone Metrics Preview',
                },
            },
            scales: {
                y: {
                    title: {
                        display: true,
                        text: 'MAE (USD)',
                    },
                },
            },
        },
    });
});
