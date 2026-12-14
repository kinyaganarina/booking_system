document.addEventListener('DOMContentLoaded', () => {
    // 1. Theme Toggle (remembers preference in localStorage)
    const themeToggle = document.getElementById('themeToggle');
    if (localStorage.getItem('theme') === 'dark') {
        document.body.classList.add('dark');
        themeToggle.textContent = 'Light Mode';
    }

    themeToggle.addEventListener('click', () => {
        document.body.classList.toggle('dark');
        const isDark = document.body.classList.contains('dark');
        themeToggle.textContent = isDark ? 'Light Mode' : 'Dark Mode';
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
    });

    // 2. Tab Switching
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');

    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            tabBtns.forEach(b => b.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));

            btn.classList.add('active');
            document.getElementById(btn.dataset.tab).classList.add('active');
        });
    });

    // 3. Live Search & Category Filter
    const searchInput = document.getElementById('searchInput');
    const categoryFilter = document.getElementById('categoryFilter');
    const eventCards = document.querySelectorAll('.event-card');
    const emptyMessage = document.getElementById('emptyMessage');

    function filterEvents() {
        const query = searchInput.value.toLowerCase().trim();
        const category = categoryFilter.value;
        let visibleCount = 0;

        eventCards.forEach(card => {
            const text = card.textContent.toLowerCase();
            const cardCat = card.dataset.category;
            const matchesSearch = text.includes(query);
            const matchesCat = category === 'all' || cardCat === category;

            if (matchesSearch && matchesCat) {
                card.style.display = 'flex';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        emptyMessage.classList.toggle('hidden', visibleCount > 0);
    }

    searchInput.addEventListener('input', filterEvents);
    categoryFilter.addEventListener('change', filterEvents);

    // 4. Booking Modal & Live Cost Calculator
    const modal = document.getElementById('bookingModal');
    const closeModal = document.getElementById('closeModal');
    const bookingForm = document.getElementById('bookingForm');
    const ticketQty = document.getElementById('ticketQty');
    const modalTotal = document.getElementById('modalTotal');

    let selectedCard = null;
    let unitPrice = 0;
    let myBookings = [];

    document.querySelectorAll('.book-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            selectedCard = e.target.closest('.event-card');
            unitPrice = parseFloat(selectedCard.dataset.price);
            const maxSlots = parseInt(selectedCard.dataset.slots, 10);

            document.getElementById('modalEventId').value = selectedCard.dataset.id;
            document.getElementById('modalEventTitle').textContent = selectedCard.dataset.title;
            document.getElementById('modalUnitPrice').textContent = `KES ${unitPrice.toLocaleString()}`;

            ticketQty.value = 1;
            ticketQty.max = maxSlots;
            modalTotal.textContent = `KES ${unitPrice.toLocaleString()}`;

            modal.classList.remove('hidden');
        });
    });

    ticketQty.addEventListener('input', () => {
        const qty = Math.max(1, parseInt(ticketQty.value, 10) || 1);
        modalTotal.textContent = `KES ${(qty * unitPrice).toLocaleString()}`;
    });

    closeModal.addEventListener('click', () => modal.classList.add('hidden'));
    modal.addEventListener('click', (e) => {
        if (e.target === modal) modal.classList.add('hidden');
    });

    // 5. Confirm Booking & Update Dashboard Stats
    bookingForm.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!selectedCard) return;

        const qty = parseInt(ticketQty.value, 10);
        const currentSlots = parseInt(selectedCard.dataset.slots, 10);

        if (qty > currentSlots) {
            showToast('Not enough slots available!', true);
            return;
        }

        // Update remaining slots on card
        const newSlots = currentSlots - qty;
        selectedCard.dataset.slots = newSlots;
        selectedCard.querySelector('.slots-left').textContent = `${newSlots} slots left`;

        if (newSlots === 0) {
            const btn = selectedCard.querySelector('.book-btn');
            btn.disabled = true;
            btn.textContent = 'Sold Out';
        }

        // Add to My Bookings state
        const totalCost = qty * unitPrice;
        myBookings.push({
            id: Date.now(),
            title: selectedCard.dataset.title,
            qty: qty,
            total: totalCost
        });

        renderBookings();
        modal.classList.add('hidden');
        showToast(`Booked ${qty} ticket(s) for ${selectedCard.dataset.title}!`);
    });

    function renderBookings() {
        const list = document.getElementById('bookingsList');
        const totalTickets = myBookings.reduce((sum, item) => sum + item.qty, 0);
        const totalSpent = myBookings.reduce((sum, item) => sum + item.total, 0);

        document.getElementById('statBookings').textContent = totalTickets;
        document.getElementById('ticketBadge').textContent = totalTickets;
        document.getElementById('statSpent').textContent = `KES ${totalSpent.toLocaleString()}`;

        if (myBookings.length === 0) {
            list.innerHTML = `<p class="empty-state">You haven't booked any tickets yet. Click "Book Seat" on an event!</p>`;
            return;
        }

        list.innerHTML = myBookings.map(item => `
            <div class="booking-item">
                <div>
                    <h4>${item.title}</h4>
                    <p class="meta">${item.qty} ticket(s) &bull; Paid KES ${item.total.toLocaleString()}</p>
                </div>
                <span class="badge">Confirmed</span>
            </div>
        `).join('');
    }

    // 6. Toast Notification Helper
    function showToast(message, isError = false) {
        const toast = document.getElementById('toast');
        toast.textContent = message;
        toast.style.background = isError ? 'var(--danger)' : 'var(--success)';
        toast.classList.remove('hidden');

        setTimeout(() => {
            toast.classList.add('hidden');
        }, 3000);
    }
});