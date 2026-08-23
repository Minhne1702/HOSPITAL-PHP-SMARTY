// Notification helpers shared by clinic and clinic_admin templates.
(function () {
  function ensureToastContainer() {
    var container = document.getElementById("toast-container");
    if (container) return container;

    container = document.createElement("div");
    container.id = "toast-container";
    document.body.appendChild(container);
    return container;
  }

  function normalizeType(type) {
    if (type === "danger") return "error";
    if (type === "warning" || type === "error" || type === "success") return type;
    return "success";
  }

  function hideToast(toast) {
    toast.classList.remove("show");
    toast.classList.add("hide");
    setTimeout(function () {
      toast.remove();
    }, 400);
  }

  window.showToast = function (message, type, duration) {
    var toastType = normalizeType(type || "success");
    var container = ensureToastContainer();
    var toast = document.createElement("div");
    var icon = document.createElement("span");
    var text = document.createElement("span");
    var close = document.createElement("button");
    var timeout = typeof duration === "number" ? duration : 3000;

    toast.className = "toast " + toastType;
    toast.setAttribute("role", toastType === "error" ? "alert" : "status");
    toast.setAttribute("aria-live", toastType === "error" ? "assertive" : "polite");

    icon.className = "icon";
    icon.setAttribute("aria-hidden", "true");
    icon.textContent = toastType === "success" ? "✓" : toastType === "warning" ? "!" : "×";

    text.className = "toast__message";
    text.textContent = message || "";

    close.type = "button";
    close.className = "close";
    close.setAttribute("aria-label", "Đóng thông báo");
    close.innerHTML = "&times;";

    toast.appendChild(icon);
    toast.appendChild(text);
    toast.appendChild(close);
    container.appendChild(toast);

    setTimeout(function () {
      toast.classList.add("show");
    }, 10);

    var timer = setTimeout(function () {
      hideToast(toast);
    }, timeout);

    close.addEventListener("click", function () {
      clearTimeout(timer);
      hideToast(toast);
    });
  };

  document.addEventListener("DOMContentLoaded", function () {
    var el = document.getElementById("toast-data");
    if (!el) return;

    var success = el.dataset.success || "";
    var errors = [];

    try {
      errors = JSON.parse(el.dataset.errors || "[]");
    } catch (e) {
      errors = [];
    }

    if (success.trim() !== "") {
      window.showToast(success, "success");
    }

    if (Array.isArray(errors)) {
      errors.forEach(function (err, index) {
        setTimeout(function () {
          window.showToast(err, "error");
        }, index * 300);
      });
    }
  });
})();
