document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-sidebar-toggle]');

    if (toggle) {
        document.body.classList.toggle('sidebar-open');
        return;
    }

    const sidebar = event.target.closest('.app-sidebar');

    if (!sidebar && document.body.classList.contains('sidebar-open')) {
        document.body.classList.remove('sidebar-open');
    }
});

const transactionChart = document.querySelector('#transactionChart');

if (transactionChart && window.Chart) {
    const labels = JSON.parse(transactionChart.dataset.labels || '[]');
    const savings = JSON.parse(transactionChart.dataset.savings || '[]');
    const sales = JSON.parse(transactionChart.dataset.sales || '[]');

    new Chart(transactionChart, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Simpanan',
                    data: savings,
                    borderColor: '#16a34a',
                    backgroundColor: 'rgba(22, 163, 74, .12)',
                    tension: .35,
                    fill: true,
                },
                {
                    label: 'Penjualan',
                    data: sales,
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, .12)',
                    tension: .35,
                    fill: true,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 10,
                        usePointStyle: true,
                    },
                },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (value) => new Intl.NumberFormat('id-ID').format(value),
                    },
                },
            },
        },
    });
}

const realtimeSearch = document.querySelector('[data-realtime-search]');

if (realtimeSearch) {
    let searchTimer = null;
    realtimeSearch.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            realtimeSearch.form?.submit();
        }, 500);
    });
}
