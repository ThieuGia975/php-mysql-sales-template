
document.addEventListener('DOMContentLoaded', () => {

    const toggle = document.querySelector('[data-nav-toggle]');
    const menu = document.querySelector('[data-nav-menu]');

    if (toggle && menu) {

        toggle.addEventListener('click', () => {

            const open = menu.classList.toggle('is-open');

            toggle.setAttribute(
                'aria-expanded',
                String(open)
            );

        });

    }

    document.querySelectorAll('[data-chat-toggle]').forEach(b => {

        b.addEventListener('click', () => {

            document
                .querySelector('[data-chat-panel]')
                ?.classList.toggle('is-open');

        });

    });

    document.querySelectorAll('[data-chat-question]').forEach(b => {

        b.addEventListener('click', () => {

            const a = document.querySelector('[data-chat-answer]');

            if (a) {
                a.textContent = b.dataset.chatQuestion;
            }

        });

    });

    const c = document.getElementById('revenueChart');

    if (c && window.Chart) {

        /* Lay du lieu bieu do */

        const labels = JSON.parse(c.dataset.labels || '[]');
        const values = JSON.parse(c.dataset.values || '[]');


        /* Kiem tra du lieu rong */

        if (!labels.length) {

            const empty = document.getElementById('chartEmpty');

            if (empty) {
                empty.hidden = false;
            }

        } else {

            /* Khoi tao bieu do doanh thu */

            new Chart(c, {

                type: 'line',

                data: {

                    labels,

                    datasets: [
                        {
                            label: 'Doanh thu',
                            data: values,
                            tension: 0.35,
                            fill: true,
                            borderWidth: 2
                        }
                    ]

                },

                options: {

                    responsive: true,

                    plugins: {
                        legend: {
                            display: false
                        }
                    },

                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }

                }

            });

        }

    }

});
