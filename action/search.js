console.log("JS Loaded");

document.addEventListener("DOMContentLoaded", function () {

  // ================= SEARCH =================
  const searchBox = document.getElementById("searchBox");
  const suggestions = document.getElementById("suggestions");

  searchBox.addEventListener("keyup", function () {

    let query = this.value;

    if (query.length < 1) {
      suggestions.innerHTML = "";
      return;
    }

    fetch("http://localhost/parking/action/search_location.php?query=" + query)
      .then(res => res.json())
      .then(data => {

        suggestions.innerHTML = "";

        data.forEach(item => {
          let div = document.createElement("div");
          div.innerText = item;
          div.classList.add("suggestion-item");

          div.onclick = () => {
            searchBox.value = item;
            suggestions.innerHTML = "";
            loadSlots();
          };

          suggestions.appendChild(div);
        });

      });

  });


  // ================= SLOTS CLICK =================
  const slots = document.querySelectorAll(".slot");

  slots.forEach(slot => {
    slot.addEventListener("click", function () {

      if (slot.classList.contains("booked")) return;

      slots.forEach(s => s.classList.remove("selected"));

      slot.classList.add("selected");

    });
  });


  // ================= LOAD SLOTS FUNCTION =================
  function loadSlots() {
    let date = document.querySelector("input[type='date']").value;
    let time = document.querySelector("input[type='time']").value;
    let locName = searchBox ? searchBox.value.trim() : "";

    if (!date || !time) return;

    const params = new URLSearchParams({ date, time, location: locName });
    fetch("http://localhost/parking/action/get_slots.php?" + params.toString())
      .then(res => res.json())
      .then(data => {

        // reset all
        slots.forEach(slot => {
          slot.classList.remove("booked");
        });

        // mark booked
        data.forEach(bookedSlot => {
          slots.forEach(slot => {
            if (slot.innerText.trim() === bookedSlot) {
              slot.classList.add("booked");
            }
          });
        });

      });
  }

  // ================= CALL LOAD ON CHANGE =================
  document.querySelector("input[type='date']").addEventListener("change", loadSlots);
  document.querySelector("input[type='time']").addEventListener("change", loadSlots);

});


// ================= BOOK FUNCTION =================
function bookSlot() {
  let selected = document.querySelector(".selected");

  if (!selected) {
    alert("Select a slot");
    return;
  }

  let slotName = selected.innerText;
  let date = document.querySelector("input[type='date']").value;
  let time = document.querySelector("input[type='time']").value;
  let locName = document.getElementById("searchBox").value;

  if (!date || !time || !locName) {
    alert("Fill all fields");
    return;
  }

  const body = new URLSearchParams({
    slot: slotName,
    date: date,
    time: time,
    location: locName
  });

  fetch("http://localhost/parking/action/book_slot.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/x-www-form-urlencoded"
    },
    body: body.toString()
  })
  .then(res => res.text())
  .then(data => {
    alert(data);
    window.location.reload();
  });
}