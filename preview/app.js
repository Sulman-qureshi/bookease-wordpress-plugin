"use strict";
/* BookEase — interactive demo preview.
   In the WordPress plugin this data is loaded from custom database
   tables via AJAX (see ../bookease-appointment-booking). Here it is
   local sample data so the preview runs by opening index.html. */

const SERVICES = [
  { id: 1, name: "Haircut & Styling",   desc: "Consultation, wash, cut and blow-dry finish", duration: 60, price: 2500 },
  { id: 2, name: "Bridal Makeup",       desc: "HD makeup with lashes and hairstyling",       duration: 120, price: 18000 },
  { id: 3, name: "Facial Treatment",    desc: "Deep-cleansing hydra facial for all skin types", duration: 75, price: 4500 },
  { id: 4, name: "Manicure & Pedicure", desc: "Soak, scrub, shaping and polish",             duration: 90, price: 3200 }
];

const ALL_SLOTS = ["10:00 AM", "11:00 AM", "12:00 PM", "1:00 PM", "2:00 PM",
                   "3:00 PM", "4:00 PM", "5:00 PM", "6:00 PM", "7:00 PM"];
/* Slots already taken, keyed by day offset from today (demo data). */
const BOOKED = {
  0: ["11:00 AM", "1:00 PM", "4:00 PM"],
  1: ["10:00 AM", "3:00 PM"],
  2: ["12:00 PM", "2:00 PM", "6:00 PM"],
  3: ["5:00 PM"],
  4: ["11:00 AM", "12:00 PM", "7:00 PM"],
  5: ["1:00 PM", "2:00 PM"],
  6: []
};

let ADMIN_BOOKINGS = [
  { time: "10:00 AM", name: "Areeba Siddiqui", service: "Haircut & Styling",   status: "Confirmed", color: "av-pink" },
  { time: "11:30 AM", name: "Zainab Tariq",    service: "Facial Treatment",    status: "Confirmed", color: "av-accent" },
  { time: "1:00 PM",  name: "Hira Naveed",     service: "Manicure & Pedicure", status: "Pending",   color: "av-sky" },
  { time: "2:30 PM",  name: "Iqra Batool",     service: "Haircut & Styling",   status: "Confirmed", color: "av-teal" },
  { time: "4:00 PM",  name: "Noor Jahan",      service: "Bridal Makeup Trial", status: "Pending",   color: "av-amber" },
  { time: "5:30 PM",  name: "Sana Khalid",     service: "Facial Treatment",    status: "Confirmed", color: "av-pink" }
];

const WEEK = [
  { label: "Thu", value: 7 }, { label: "Fri", value: 11 }, { label: "Sat", value: 14 },
  { label: "Sun", value: 9 }, { label: "Mon", value: 6 }, { label: "Tue", value: 8 },
  { label: "Wed", value: 9 }
];

const $ = (sel) => document.querySelector(sel);
const pkr = (n) => "PKR " + n.toLocaleString("en-US");
const initials = (name) => name.split(" ").map((p) => p[0]).slice(0, 2).join("").toUpperCase();

let selectedService = SERVICES[0];
let selectedDayOffset = 1;
let selectedSlot = null;

function dateForOffset(offset) {
  const d = new Date();
  d.setDate(d.getDate() + offset);
  return d;
}
function fmtDate(d) {
  return d.toLocaleDateString("en-GB", { weekday: "short", day: "numeric", month: "short" });
}

function renderServices() {
  $("#serviceGrid").innerHTML = SERVICES.map((s) => `
    <button type="button" class="service ${s.id === selectedService.id ? "selected" : ""}" data-service="${s.id}">
      <span class="service-top">
        <span>
          <span class="service-name">${s.name}</span>
          <span class="service-desc" style="display:block">${s.desc}</span>
        </span>
        <span class="service-check">${s.id === selectedService.id ? "✓" : ""}</span>
      </span>
      <span class="service-meta">
        <span>◷ ${s.duration} min</span>
        <span class="service-price">${pkr(s.price)}</span>
      </span>
    </button>`).join("");
  document.querySelectorAll("[data-service]").forEach((btn) => {
    btn.addEventListener("click", () => {
      selectedService = SERVICES.find((s) => s.id === Number(btn.dataset.service));
      renderServices();
      updateSummary();
    });
  });
}

function renderDates() {
  const dow = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
  const mon = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
  $("#dateStrip").innerHTML = Array.from({ length: 7 }, (_, offset) => {
    const d = dateForOffset(offset);
    return `
    <button type="button" class="date-btn ${offset === selectedDayOffset ? "selected" : ""}" data-day="${offset}">
      <span class="dow">${offset === 0 ? "Today" : dow[d.getDay()]}</span>
      <span class="dom">${d.getDate()}</span>
      <span class="mon">${mon[d.getMonth()]}</span>
    </button>`;
  }).join("");
  document.querySelectorAll("[data-day]").forEach((btn) => {
    btn.addEventListener("click", () => {
      selectedDayOffset = Number(btn.dataset.day);
      selectedSlot = null;
      renderDates();
      renderSlots();
      updateSummary();
    });
  });
}

function renderSlots() {
  const taken = BOOKED[selectedDayOffset] || [];
  $("#slotHint").textContent = "· " + fmtDate(dateForOffset(selectedDayOffset));
  $("#slotGrid").innerHTML = ALL_SLOTS.map((slot) => {
    const isTaken = taken.includes(slot);
    return `<button type="button" class="slot ${slot === selectedSlot ? "selected" : ""}"
              data-slot="${slot}" ${isTaken ? "disabled" : ""}>${slot}</button>`;
  }).join("");
  document.querySelectorAll("[data-slot]").forEach((btn) => {
    btn.addEventListener("click", () => {
      selectedSlot = btn.dataset.slot;
      renderSlots();
      updateSummary();
    });
  });
}

function updateSummary() {
  $("#summaryService").textContent = selectedService.name;
  $("#summaryPrice").textContent = pkr(selectedService.price);
  const btn = $("#confirmBtn");
  if (selectedSlot) {
    $("#summaryMeta").textContent =
      `${fmtDate(dateForOffset(selectedDayOffset))} at ${selectedSlot} · ${selectedService.duration} min`;
    btn.disabled = false;
    btn.textContent = `Confirm Booking · ${pkr(selectedService.price)}`;
  } else {
    $("#summaryMeta").textContent = "Select a date and time";
    btn.disabled = true;
    btn.textContent = "Select a time slot to continue";
  }
}

function renderAdmin(freshIndex = -1) {
  $("#bookingList").innerHTML = ADMIN_BOOKINGS.map((b, i) => `
    <li class="booking-item ${i === freshIndex ? "fresh" : ""}">
      <div class="booking-time">${b.time}</div>
      <div class="avatar ${b.color}">${initials(b.name)}</div>
      <div class="booking-main">
        <div class="booking-name">${b.name}</div>
        <div class="booking-meta">${b.service}</div>
      </div>
      <span class="badge ${b.status === "Confirmed" ? "badge-green" : "badge-amber"}">${b.status}</span>
    </li>`).join("");
  $("#bookingCount").textContent = `${ADMIN_BOOKINGS.length} appointments`;
  $("#kpiBookings").textContent = ADMIN_BOOKINGS.length;

  const max = Math.max(...WEEK.map((w) => w.value));
  $("#weekBars").innerHTML = WEEK.map((w, i) => `
    <div class="week-col">
      <div class="week-val">${w.value}</div>
      <div class="week-bar ${i === WEEK.length - 1 ? "today" : ""}" style="height:${Math.round((w.value / max) * 66)}px"></div>
      <div class="week-label">${w.label}</div>
    </div>`).join("");
}

function toast(message) {
  const el = $("#toast");
  el.textContent = message;
  el.hidden = false;
  clearTimeout(toast._timer);
  toast._timer = setTimeout(() => { el.hidden = true; }, 4200);
}

$("#bookingForm").addEventListener("submit", (e) => {
  e.preventDefault();
  if (!selectedSlot) return;
  const data = new FormData(e.target);
  const name = data.get("name").trim();
  const when = `${fmtDate(dateForOffset(selectedDayOffset))} at ${selectedSlot}`;

  /* Reflect the new booking in the admin panel, like the real plugin. */
  ADMIN_BOOKINGS.push({
    time: selectedSlot,
    name,
    service: selectedService.name,
    status: "Pending",
    color: "av-accent"
  });
  renderAdmin(ADMIN_BOOKINGS.length - 1);

  /* Mark the slot as taken so it cannot be double-booked. */
  (BOOKED[selectedDayOffset] = BOOKED[selectedDayOffset] || []).push(selectedSlot);
  selectedSlot = null;
  renderSlots();
  updateSummary();
  e.target.reset();
  toast(`Booking confirmed for ${name} — ${selectedService.name}, ${when}. Confirmation email sent (demo).`);
});

renderServices();
renderDates();
renderSlots();
renderAdmin();
updateSummary();
