fetch('mybookings.php')
.then(res => res.json())
.then(data => {
    const list = document.getElementById("bookingList");

    if (data.length === 0) {
        list.innerHTML = "<p>You have no bookings.</p>";
        return;
    }

    list.innerHTML = data.map(b => `
        <div class="card"  "data-booking-id="${b.id}" >
            <div class="card-content">
            <div class="card-image">
                <img src="${b.image}" alt="${b.title}">
            </div>
                <h3>${b.title}</h3>
                <p>${b.location}</p>
                <p>${b.event_date}</p>
                <p><strong>Seats:</strong> ${b.seats}</p>
                <p><strong>Total Price:</strong> $${b.price * b.seats}</p>
                <button class="cancel-btn">Cancel</button>
            </div>
        </div>
    `).join('');

    const cancelButtons = document.querySelectorAll('.cancel-btn');
    for (let i = 0; i < cancelButtons.length; i++) {
        cancelButtons[i].addEventListener('click', function() {
            const card = this.closest('.card');
            const bookingId = card.dataset.bookingId;

            if (confirm("Are you sure you want to cancel this booking?")) {
                fetch('cancel_booking.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ booking_id: bookingId })
                })
                .then(res => res.json())
                .then(resp => {
                    if (resp.success) {
                        card.remove(); 
                        alert('Booking canceled successfully.');
                    } else {
                        alert('Failed to cancel booking: ' + (resp.message || ''));
                    }
                });
            }
        });
    }
});
