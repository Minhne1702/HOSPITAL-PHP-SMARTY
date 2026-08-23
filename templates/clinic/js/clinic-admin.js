// MedicalCare HMS admin/staff interactions.
(function () {
  var sidebar = document.getElementById("sidebar");
  var sidebarToggle = document.getElementById("sidebarToggle");
  var mobileSidebarToggle = document.getElementById("mobileSidebarToggle");

  function storageGet(key) {
    try {
      return window.localStorage.getItem(key);
    } catch (e) {
      return null;
    }
  }

  function storageSet(key, value) {
    try {
      window.localStorage.setItem(key, value);
    } catch (e) {}
  }

  function setSidebarCollapsed(collapsed) {
    if (!sidebar) return;
    sidebar.classList.toggle("collapsed", collapsed);
    document.body.classList.toggle("sidebar-collapsed", collapsed);

    if (sidebarToggle) {
      var icon = sidebarToggle.querySelector("i");
      if (icon) {
        icon.className = collapsed ? "fa-solid fa-chevron-right" : "fa-solid fa-chevron-left";
      }
      sidebarToggle.setAttribute("aria-expanded", String(!collapsed));
    }
  }

  function closeMobileSidebar() {
    if (!sidebar) return;
    sidebar.classList.remove("mobile-open");
    document.body.classList.remove("sidebar-mobile-open");
    if (mobileSidebarToggle) {
      mobileSidebarToggle.setAttribute("aria-expanded", "false");
    }
  }

  if (sidebarToggle && sidebar) {
    sidebarToggle.setAttribute("aria-expanded", "true");
    sidebarToggle.addEventListener("click", function () {
      var collapsed = !sidebar.classList.contains("collapsed");
      setSidebarCollapsed(collapsed);
      storageSet("sidebarCollapsed", String(collapsed));
    });

    setSidebarCollapsed(storageGet("sidebarCollapsed") === "true");
  }

  if (mobileSidebarToggle && sidebar) {
    mobileSidebarToggle.setAttribute("aria-expanded", "false");
    mobileSidebarToggle.addEventListener("click", function (event) {
      event.stopPropagation();
      var isOpen = !sidebar.classList.contains("mobile-open");
      sidebar.classList.toggle("mobile-open", isOpen);
      document.body.classList.toggle("sidebar-mobile-open", isOpen);
      mobileSidebarToggle.setAttribute("aria-expanded", String(isOpen));
    });

    document.addEventListener("click", function (event) {
      if (!sidebar.contains(event.target) && !mobileSidebarToggle.contains(event.target)) {
        closeMobileSidebar();
      }
    });
  }

  window.openModal = function (id) {
    var modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.add("open");
    modal.setAttribute("aria-hidden", "false");
    document.body.classList.add("modal-open");
  };

  window.closeModal = function (id) {
    var modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove("open");
    modal.setAttribute("aria-hidden", "true");

    if (!document.querySelector(".modal-overlay.open")) {
      document.body.classList.remove("modal-open");
    }
  };

  document.querySelectorAll(".modal-overlay").forEach(function (overlay) {
    overlay.setAttribute("aria-hidden", overlay.classList.contains("open") ? "false" : "true");
    overlay.addEventListener("click", function (event) {
      if (event.target === overlay) {
        window.closeModal(overlay.id);
      }
    });
  });

  document.addEventListener("keydown", function (event) {
    if (event.key !== "Escape") return;

    var openModal = document.querySelector(".modal-overlay.open");
    if (openModal && openModal.id) {
      window.closeModal(openModal.id);
      return;
    }

    closeMobileSidebar();
  });

  document.querySelectorAll(".alert:not([data-persist='true'])").forEach(function (alert) {
    setTimeout(function () {
      alert.style.transition = "opacity .35s ease, transform .35s ease";
      alert.style.opacity = "0";
      alert.style.transform = "translateY(-4px)";
      setTimeout(function () {
        alert.remove();
      }, 380);
    }, 4500);
  });
})();
