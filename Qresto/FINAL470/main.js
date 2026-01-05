let Events=[];
fetch("events.php")
.then(Response=>Response.json())
.then(data=>{
    Events=data;
    displayEvents(Events);
});

function displayEvents(Eventslist){
    const events=document.getElementById("listofevents");
    events.innerHTML="";

    Eventslist.forEach(event => {
        events.innerHTML+=
        `<div class="card" data-category="${event.category}">
            <img src="${event.image}" alt="${event.name}">
        <div class="card-content">
            <h3>${event.title}</h3>
            <p>${event.location}</p>
            <p>${event.event_date}</p>
            <p class="price">$${event.price}</p>
            <a class="buy" href="booking.html?id=${event.id}">Book Now</a>
        </div>
        </div>`;

        
    });
}

function filterCategory(category){
    if(category==="All"){
        displayEvents(Events);
    }
    else{
        const filtered=Events.filter(e=>e.category.toLowerCase()===category.toLowerCase());
        displayEvents(filtered);
        }

}

    document.getElementById("searchInput").addEventListener("keyup",function(){
        const search=this.value.toLowerCase();
        const filtered=Events.filter(e=>e.title.toLowerCase().includes(search));
        displayEvents(filtered);
    });