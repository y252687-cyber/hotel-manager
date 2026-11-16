(function () {
    'use strict';

    const grid = document.getElementById('roomsGrid');
    const buttons = document.querySelectorAll('.filter-btn');
    if (!grid || !buttons.length) return;

    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            // Gérer l'état actif
            buttons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const filter = btn.dataset.filter;
            const cards = grid.querySelectorAll('.room-card');

            cards.forEach(card => {
                if (filter === 'all' || card.dataset.status === filter) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });
})();