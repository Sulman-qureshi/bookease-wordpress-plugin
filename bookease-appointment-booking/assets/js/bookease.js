(function () {
  "use strict";

  var widget = document.querySelector(".bookease-widget");
  if (!widget || typeof bookeaseData === "undefined") return;

  var serviceButtons = widget.querySelectorAll(".bookease-service");
  var dateInput = widget.querySelector("#bookease-date");
  var slotsBox = widget.querySelector("#bookease-slots");
  var form = widget.querySelector("#bookease-form");
  var submitBtn = widget.querySelector("#bookease-submit");
  var message = widget.querySelector("#bookease-message");
  var summaryService = widget.querySelector("#bookease-summary-service");
  var summaryMeta = widget.querySelector("#bookease-summary-meta");
  var summaryPrice = widget.querySelector("#bookease-summary-price");

  var selectedService = serviceButtons[0] || null;
  var selectedTime = null;

  function pkr(n) {
    return "PKR " + Number(n).toLocaleString("en-US");
  }

  function updateSummary() {
    if (!selectedService) return;
    summaryService.textContent = selectedService.dataset.name;
    summaryPrice.textContent = pkr(selectedService.dataset.price);
    if (selectedTime) {
      summaryMeta.textContent = dateInput.value + " at " + selectedTime;
      submitBtn.disabled = false;
      submitBtn.textContent = "Confirm Booking · " + pkr(selectedService.dataset.price);
    } else {
      summaryMeta.textContent = "Select a date and time";
      submitBtn.disabled = true;
      submitBtn.textContent = "Select a time slot to continue";
    }
  }

  function post(action, data) {
    var body = new FormData();
    body.append("action", action);
    body.append("nonce", bookeaseData.nonce);
    Object.keys(data).forEach(function (key) { body.append(key, data[key]); });
    return fetch(bookeaseData.ajaxUrl, { method: "POST", body: body, credentials: "same-origin" })
      .then(function (res) { return res.json(); });
  }

  function loadSlots() {
    selectedTime = null;
    updateSummary();
    slotsBox.innerHTML = '<span class="bookease-muted">Loading times…</span>';
    post("bookease_get_slots", { date: dateInput.value }).then(function (res) {
      if (!res.success) {
        slotsBox.innerHTML = '<span class="bookease-muted">Could not load times. Please try again.</span>';
        return;
      }
      slotsBox.innerHTML = "";
      res.data.slots.forEach(function (slot) {
        var btn = document.createElement("button");
        btn.type = "button";
        btn.className = "bookease-slot";
        btn.textContent = slot.label;
        btn.disabled = !slot.available;
        btn.addEventListener("click", function () {
          slotsBox.querySelectorAll(".bookease-slot").forEach(function (b) {
            b.classList.remove("is-selected");
          });
          btn.classList.add("is-selected");
          selectedTime = slot.time;
          updateSummary();
        });
        slotsBox.appendChild(btn);
      });
    }).catch(function () {
      slotsBox.innerHTML = '<span class="bookease-muted">Network error. Please refresh and try again.</span>';
    });
  }

  serviceButtons.forEach(function (btn) {
    btn.addEventListener("click", function () {
      serviceButtons.forEach(function (b) {
        b.classList.remove("is-selected");
        b.setAttribute("aria-pressed", "false");
      });
      btn.classList.add("is-selected");
      btn.setAttribute("aria-pressed", "true");
      selectedService = btn;
      updateSummary();
    });
  });

  dateInput.addEventListener("change", loadSlots);

  form.addEventListener("submit", function (event) {
    event.preventDefault();
    if (!selectedService || !selectedTime) return;
    submitBtn.disabled = true;
    submitBtn.textContent = "Booking…";
    message.textContent = "";
    message.className = "bookease-message";

    post("bookease_book", {
      service_id: selectedService.dataset.serviceId,
      name: form.name.value.trim(),
      email: form.email.value.trim(),
      phone: form.phone.value.trim(),
      date: dateInput.value,
      time: selectedTime
    }).then(function (res) {
      if (res.success) {
        message.textContent = res.data.message;
        message.classList.add("is-success");
        form.reset();
        loadSlots();
      } else {
        message.textContent = (res.data && res.data.message) || "Something went wrong.";
        message.classList.add("is-error");
        updateSummary();
      }
    }).catch(function () {
      message.textContent = "Network error. Please try again.";
      message.classList.add("is-error");
      updateSummary();
    });
  });

  updateSummary();
  loadSlots();
})();
