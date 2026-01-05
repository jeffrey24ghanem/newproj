
fetch('mybookings.php')
.then(res=>res.json())
.then (data => {
    const list=document.getElementById("bookingList");
    if(data.length===0){
        list.innerHTML="<p>You have no bookings.</p>";
        return;
    }
    
    data.forEach(b=>{
        list.innerHTML += ` <div class="card">
        <div class="card-content">
        <h3>${b.title}</h3>
        <p>${b.location}</p>
        <p>${b.event_date}</p>
        <p><strong>Seats:</strong> ${b.seats}</p>
        </div>
        </div>`;
    });

    
});