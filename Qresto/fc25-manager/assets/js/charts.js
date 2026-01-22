/**
 * FC25 Manager - Charts & Visualizations
 * Uses Chart.js to render stats
 */

// Global Chart Options
Chart.defaults.color = '#94a3b8';
Chart.defaults.font.family = "'Segoe UI', 'Helvetica Neue', 'Helvetica', 'Arial', sans-serif";

/**
 * Initialize Dashboard Charts
 * @param {Object} data - The data object containing stats
 */
function initDashboardCharts(data) {
    if (!data) return;

    // 1. Form Distribution (Histogram)
    const formCtx = document.getElementById('formDistributionChart');
    if (formCtx && data.playerForms) {
        new Chart(formCtx, {
            type: 'bar',
            data: {
                labels: ['Bad (<6.0)', 'Average (6.0-7.0)', 'Good (7.0-8.0)', 'Excellent (8.0+)'],
                datasets: [{
                    label: 'Players',
                    data: data.playerForms,
                    backgroundColor: [
                        'rgba(239, 68, 68, 0.6)',  // Red
                        'rgba(245, 158, 11, 0.6)', // Orange
                        'rgba(59, 130, 246, 0.6)', // Blue
                        'rgba(16, 185, 129, 0.6)'  // Green
                    ],
                    borderColor: [
                        'rgba(239, 68, 68, 1)',
                        'rgba(245, 158, 11, 1)',
                        'rgba(59, 130, 246, 1)',
                        'rgba(16, 185, 129, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false },
                    title: { display: true, text: 'Squad Form Distribution' }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
    }

    // 2. Goal Contributions (Scatter Plot)
    const goalsCtx = document.getElementById('goalContributionChart');
    if (goalsCtx && data.goalContributions) {
        new Chart(goalsCtx, {
            type: 'scatter',
            data: {
                datasets: [{
                    label: 'Players',
                    data: data.goalContributions, // Array of {x: assists, y: goals, name: 'Player Name'}
                    backgroundColor: 'rgba(0, 255, 133, 0.6)',
                    borderColor: 'rgba(0, 255, 133, 1)',
                    borderWidth: 1,
                    pointRadius: 6,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: { display: true, text: 'Goal Contributions (Goals vs Assists)' },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                const point = context.raw;
                                return point.player_name + ': ' + point.y + ' Goals, ' + point.x + ' Assists';
                            }
                        }
                    }
                },
                scales: {
                    x: { title: { display: true, text: 'Assists' }, beginAtZero: true },
                    y: { title: { display: true, text: 'Goals' }, beginAtZero: true }
                }
            }
        });
    }
}

/**
 * Initialize Player Analysis Chart (Radar)
 * @param {string} canvasId - ID of the canvas element
 * @param {Object} stats - Object with labels and data values
 */
function initPlayerRadar(canvasId, stats) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;

    new Chart(ctx, {
        type: 'radar',
        data: {
            labels: stats.labels, // e.g., ['Pace', 'Shooting', 'Passing', 'Dribbling', 'Defending', 'Physical']
            datasets: [{
                label: 'Player Stats',
                data: stats.data,
                fill: true,
                backgroundColor: 'rgba(0, 255, 133, 0.2)',
                borderColor: 'rgb(0, 255, 133)',
                pointBackgroundColor: 'rgb(0, 255, 133)',
                pointBorderColor: '#fff',
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: 'rgb(0, 255, 133)'
            }]
        },
        options: {
            responsive: true,
            scales: {
                r: {
                    angleLines: { color: 'rgba(255, 255, 255, 0.2)' },
                    grid: { color: 'rgba(255, 255, 255, 0.2)' },
                    pointLabels: { color: '#fff', font: { size: 12 } },
                    suggestedMin: 0,
                    suggestedMax: 99
                }
            }
        }
    });
}
