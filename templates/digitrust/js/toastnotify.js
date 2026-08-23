// Notification
function showToast(message, type = "success", duration = 3000) {
  const container = document.getElementById("toast-container");

  const toast = document.createElement("div");
  toast.className = `toast ${type}`;

  toast.innerHTML = `
    <span class="icon">${type === 'success' ? '✔' : '✖'}</span>
    <span>${message}</span>
    <span class="close">&times;</span>
  `;

  container.appendChild(toast);

  // show
  setTimeout(() => toast.classList.add("show"), 10);

  // auto hide
  const timer = setTimeout(() => hideToast(), duration);

  function hideToast() {
    toast.classList.remove("show");
    toast.classList.add("hide");

    setTimeout(() => toast.remove(), 400);
  }

  // click close
  toast.querySelector(".close").onclick = () => {
    clearTimeout(timer);
    hideToast();
  };
}

document.addEventListener("DOMContentLoaded", function () {
  const el = document.getElementById("toast-data");
  if (!el) return;

  const success = el.dataset.success;
  let errors = [];
  try {
    errors = JSON.parse(el.dataset.errors || "[]"); // <-- data-errors
  } catch (e) {
    console.error("Invalid error data:", el.dataset.errors);
  }

  if (success && success.trim() !== "") {
    showToast(success, "success");
  }

  errors.forEach((err, index) => {
    setTimeout(() => {
      showToast(err, "error");
    }, index * 300);
  });
});
// End Notification