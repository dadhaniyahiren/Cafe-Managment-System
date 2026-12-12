/**
 * ChartJS Renderer for Dashboard Analytics
 */

$(document).ready(function () {
    const data = window.dashboardData || { daily: { labels: [], values: [] }, categories: { labels: [], values: [] } };

    // --- 1. Daily Revenue Area Chart ---
    const ctxDaily = document.getElementById('dailyRevenueChart');
    if (ctxDaily) {
        // Gold/Bronze theme color variables
        const brandBronze = '#8c765c';
        
        // Setup gradient
        const chartCtx = ctxDaily.getContext('2d');
        const gradient = chartCtx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(140, 118, 92, 0.35)');
        gradient.addColorStop(1, 'rgba(140, 118, 92, 0.00)');
 
        new Chart(ctxDaily, {
            type: 'line',
            data: {
                labels: data.daily.labels.length > 0 ? data.daily.labels : ['No Data'],
                datasets: [{
                    label: 'Revenue',
                    data: data.daily.values.length > 0 ? data.daily.values : [0],
                    borderColor: brandBronze,
                    backgroundColor: gradient,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: brandBronze,
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 6,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        padding: 12,
                        backgroundColor: '#121212',
                        titleFont: { family: "'Outfit', sans-serif", weight: 'bold' },
                        bodyFont: { family: "'Outfit', sans-serif" },
                        borderColor: 'rgba(255, 255, 255, 0.08)',
                        borderWidth: 1,
                        callbacks: {
                            label: function(context) {
                                return ' ' + '₹' + context.parsed.y.toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#888888',
                            font: {
                                family: "'Outfit', sans-serif",
                                size: 11
                            }
                        }
                    },
                    y: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.06)'
                        },
                        ticks: {
                            color: '#888888',
                            font: {
                                family: "'Outfit', sans-serif",
                                size: 11
                            },
                            callback: function(value) {
                                return '₹' + value;
                            }
                        }
                    }
                }
            }
        });
    }
 
    // --- 2. Popular Categories Doughnut Chart ---
    const ctxCategories = document.getElementById('popularCategoriesChart');
    if (ctxCategories) {
        new Chart(ctxCategories, {
            type: 'doughnut',
            data: {
                labels: data.categories.labels.length > 0 ? data.categories.labels : ['No Categories'],
                datasets: [{
                    data: data.categories.values.length > 0 ? data.categories.values : [1],
                    backgroundColor: [
                        '#8c765c', // Bronze
                        '#d4af37', // Warm Gold
                        '#e6dfd3', // Cream
                        '#6e7f73', // Muted Sage Green
                        '#4f5d65'  // Slate Gray
                    ],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            usePointStyle: true,
                            color: '#888888',
                            font: {
                                family: "'Outfit', sans-serif",
                                size: 12
                            }
                        }
                    },
                    tooltip: {
                        padding: 12,
                        backgroundColor: '#121212',
                        borderColor: 'rgba(255, 255, 255, 0.08)',
                        borderWidth: 1
                    }
                },
                cutout: '70%'
            }
        });
    }
});
