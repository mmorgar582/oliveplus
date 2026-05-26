// Controla el grafico de la pagina de administracion y obtiene datos del backend.
document.addEventListener('DOMContentLoaded', () => {
    console.log('OlivePlus scripts cargados');

    const chartCanvas = document.getElementById('olivePlusRadialChart');
    if (!chartCanvas) {
        return;
    }

    fetch('../servidor/api/diagramas.php')
        .then((response) => {
            if (!response.ok) {
                throw new Error('Error al obtener los datos del gráfico');
            }
            return response.json();
        })
        .then((data) => {
            const { subscribers, registered } = data;
            const ctx = chartCanvas.getContext('2d');

            const centerTextPlugin = {
                id: 'centerText',
                afterDraw(chart) {
                    const { ctx, chartArea } = chart;
                    ctx.save();
                    ctx.fillStyle = '#253028';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.font = '700 1.4rem Inter, sans-serif';
                    ctx.fillText('40.000', chartArea.left + chartArea.width / 2, chartArea.top + chartArea.height / 2 - 10);
                    ctx.font = '400 0.9rem Inter, sans-serif';
                    ctx.fillText('agricultores', chartArea.left + chartArea.width / 2, chartArea.top + chartArea.height / 2 + 16);
                    ctx.restore();
                }
            };

            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Usuarios suscritos', 'Registrados gratuitos'],
                    datasets: [
                        {
                            data: [subscribers, registered],
                            backgroundColor: ['#5d7a2b', '#bba672'],
                            hoverOffset: 18,
                            borderColor: ['rgba(93, 122, 43, 0.95)', 'rgba(187, 166, 114, 0.95)'],
                            borderWidth: 4,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    animation: {
                        duration: 1200,
                        easing: 'easeOutQuart',
                    },
                    plugins: {
                        legend: {
                            display: false,
                        },
                        tooltip: {
                            backgroundColor: 'rgba(47, 61, 38, 0.95)',
                            titleColor: '#ffffff',
                            bodyColor: '#f3f0e8',
                            borderColor: 'rgba(255,255,255,0.08)',
                            borderWidth: 1,
                            callbacks: {
                                label(tooltipItem) {
                                    const label = tooltipItem.label || '';
                                    const value = tooltipItem.formattedValue || '0';
                                    return `${label}: ${value}`;
                                },
                            },
                        },
                    },
                },
                plugins: [centerTextPlugin],
            });
        })
        .catch((error) => {
            console.error(error);
        });
});
