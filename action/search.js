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

    if (!date || !time) return;

    fetch(`http://localhost/parking/action/get_slots.php?date=${date}&time=${time}`)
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
  let location = document.getElementById("searchBox").value;

  if (!date || !time || !location) {
    alert("Fill all fields");
    return;
  }

  fetch("http://localhost/parking/action/book_slot.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/x-www-form-urlencoded"
    },
    body: `slot=${slotName}&date=${date}&time=${time}&location=${location}`
  })
  .then(res => res.text())
  .then(data => {
    alert(data);
    location.reload();
  });
}