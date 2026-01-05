
const params=new URLSearchParams(window.location.search);
const eventid=params.get("id");
fetch("event.php?id="+eventid)
.then(res=>res.json())
.then(event=>{
    document.getElementById("eventTitle").textContent=event.title;
    document.getElementById("eventDetails").textContent=`${event.location} | ${event.event_date}`;
    document.getElementById("eventPrice").textContent=`Price: $${event.price}`;
    document.getElementById("eventid").value=event.id;
});