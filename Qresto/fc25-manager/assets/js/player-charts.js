/**
 * FC25 Manager - Player Charts
 * Chart.js integration for player analytics
 */

/**
 * Create performance trend line chart
 */
function createPerformanceTrendChart(canvasId, performanceData) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;

    const labels = performanceData.map(p => p.opponent.substring(0, 10));
    const ratings = performanceData.map(p => parseFloat(p.match_rating));
    const goals = performanceData.map(p => parseInt(p.goals));

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Match Rating',
                data: ratings,
                borderColor: 'rgb(124, 58, 237)',
                backgroundColor: 'rgba(124, 58, 237, 0.1)',
                tension: 0.4,
                fill: true,
                pointRadius: 6,
                pointHoverRadius: 8,
                pointBackgroundColor: 'rgb(124, 58, 237)',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                yAxisID: 'y'
            }, {
                label: 'Goals',
                data: goals,
                borderColor: 'rgb(16, 185, 129)',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.4,
                fill: false,
                pointRadius: 5,
                pointHoverRadius: 7,
                pointBackgroundColor: 'rgb(16, 185, 129)',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                yAxisID: 'y1'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: window.innerWidth < 768 ? 1.5 : 2.5,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        color: 'rgba(255, 255, 255, 0.8)',
                        font: {
                            size: 12,
                            weight: '600'
                        },
                        padding: 15
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.9)',
                    padding: 12,
                    titleFont: { size: 14, weight: 'bold' },
                    bodyFont: { size: 13 },
                    borderColor: 'rgba(124, 58, 237, 0.5)',
                    borderWidth: 1
                }
            },
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    beginAtZero: false,
                    min: 0,
                    max: 10,
                    ticks: {
                        stepSize: 1,
                        color: 'rgba(255, 255, 255, 0.6)',
                        font: { size: 11 }
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)',
                        drawBorder: false
                    },
                    title: {
                        display: true,
                        text: 'Rating',
                        color: 'rgba(255, 255, 255, 0.8)',
                        font: { size: 12, weight: '600' }
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        color: 'rgba(255, 255, 255, 0.6)',
                        font: { size: 11 }
                    },
                    grid: {
                        drawOnChartArea: false,
                        drawBorder: false
                    },
                    title: {
                        display: true,
                        text: 'Goals',
                        color: 'rgba(255, 255, 255, 0.8)',
                        font: { size: 12, weight: '600' }
                    }
                },
                x: {
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.6)',
                        maxRotation: 45,
                        minRotation: 45,
                        font: { size: 10 }
                    },
                    grid: {
                        display: false,
                        drawBorder: false
                    }
                }
            }
        }
    });
}

/**
 * Create form history bar chart
 */
function createFormHistoryChart(canvasId, formData) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;

    const labels = formData.map(f => new Date(f.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
    const ratings = formData.map(f => parseFloat(f.rating));

    // Color code by rating
    const backgroundColors = ratings.map(rating => {
        if (rating >= 8.0) return 'rgba(16, 185, 129, 0.8)'; // Green
        if (rating >= 7.0) return 'rgba(124, 58, 237, 0.8)'; // Purple
        if (rating >= 6.0) return 'rgba(245, 158, 11, 0.8)'; // Orange
        return 'rgba(239, 68, 68, 0.8)'; // Red
    });

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Match Rating',
                data: ratings,
                backgroundColor: backgroundColors,
                borderRadius: 6,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: window.innerWidth < 768 ? 1.5 : 2.5,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.9)',
                    padding: 12,
                    titleFont: { size: 14, weight: 'bold' },
                    bodyFont: { size: 13 }
                }
            },
            scales: {
                y: {
                    beginAtZero: false,
                    min: 0,
                    max: 10,
                    ticks: {
                        stepSize: 1,
                        color: 'rgba(255, 255, 255, 0.6)',
                        font: { size: 11 }
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)',
                        drawBorder: false
                    }
                },
                x: {
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.6)',
                        maxRotation: 45,
                        minRotation: 45,
                        font: { size: 10 }
                    },
                    grid: {
                        display: false,
                        drawBorder: false
                    }
                }
            }
        }
    });
}

/**
 * Create player comparison radar chart
 */
function createComparisonRadarChart(canvasId, playersData) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;

    const colors = [
        { border: 'rgb(124, 58, 237)', bg: 'rgba(124, 58, 237, 0.2)' },
        { border: 'rgb(16, 185, 129)', bg: 'rgba(16, 185, 129, 0.2)' },
        { border: 'rgb(245, 158, 11)', bg: 'rgba(245, 158, 11, 0.2)' },
        { border: 'rgb(239, 68, 68)', bg: 'rgba(239, 68, 68, 0.2)' }
    ];

    const datasets = playersData.map((player, index) => ({
        label: player.player_name,
        data: [
            parseFloat(player.overall_rating),
            parseFloat(player.average_rating),
            parseFloat(player.form_rating),
            parseFloat(player.goals_per_game) * 2, // Scale to 0-10
            parseFloat(player.assists_per_game) * 2 // Scale to 0-10
        ],
        borderColor: colors[index].border,
        backgroundColor: colors[index].bg,
        pointBackgroundColor: colors[index].border,
        pointBorderColor: '#fff',
        pointHoverBackgroundColor: '#fff',
        pointHoverBorderColor: colors[index].border,
        pointRadius: 4,
        pointHoverRadius: 6
    }));

    new Chart(ctx, {
        type: 'radar',
        data: {
            labels: ['Overall', 'Avg Rating', 'Form', 'Goals/Game', 'Assists/Game'],
            datasets: datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: window.innerWidth < 768 ? 1 : 1.5,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        color: 'rgba(255, 255, 255, 0.8)',
                        font: {
                            size: 12,
                            weight: '600'
                        },
                        padding: 15
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.9)',
                    padding: 12
                }
            },
            scales: {
                r: {
                    beginAtZero: true,
                    min: 0,
                    max: 10,
                    ticks: {
                        stepSize: 2,
                        color: 'rgba(255, 255, 255, 0.6)',
                        backdropColor: 'transparent',
                        font: { size: 10 }
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)'
                    },
                    pointLabels: {
                        color: 'rgba(255, 255, 255, 0.8)',
                        font: {
                            size: 11,
                            weight: '600'
                        }
                    }
                }
            }
        }
    });
}

/**
 * Responsive chart resize handler
 */
let resizeTimer;
window.addEventListener('resize', () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
        Chart.instances.forEach(chart => {
            if (window.innerWidth < 768) {
                chart.options.aspectRatio = chart.config.type === 'radar' ? 1 : 1.5;
            } else {
                chart.options.aspectRatio = chart.config.type === 'radar' ? 1.5 : 2.5;
            }
            chart.resize();
        });
    }, 250);
});
