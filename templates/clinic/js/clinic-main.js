// Public MedicalCare interactions.
(function () {
  function initHeaderScroll() {
    var header = document.getElementById("main-header");
    if (!header) return;

    function update() {
      header.classList.toggle("scrolled", window.scrollY > 40);
    }

    update();
    window.addEventListener("scroll", update, { passive: true });
  }

  function initMobileNav() {
    var hamburger = document.getElementById("hamburger");
    var mobileNav = document.getElementById("mobile-nav");
    var overlay = document.getElementById("mobile-overlay");
    var closeBtn = document.getElementById("mobile-close");

    if (!hamburger || !mobileNav || !overlay) return;

    function setOpen(isOpen) {
      mobileNav.classList.toggle("open", isOpen);
      overlay.classList.toggle("open", isOpen);
      hamburger.classList.toggle("active", isOpen);
      hamburger.setAttribute("aria-expanded", String(isOpen));
      document.body.classList.toggle("nav-open", isOpen);
      document.body.style.overflow = isOpen ? "hidden" : "";
    }

    hamburger.setAttribute("aria-expanded", "false");
    hamburger.addEventListener("click", function () {
      setOpen(!mobileNav.classList.contains("open"));
    });

    if (closeBtn) {
      closeBtn.addEventListener("click", function () {
        setOpen(false);
      });
    }

    overlay.addEventListener("click", function () {
      setOpen(false);
    });

    mobileNav.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", function () {
        setOpen(false);
      });
    });

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape") setOpen(false);
    });
  }

  function initScrollToTop() {
    var button = document.getElementById("btnToTop") || document.querySelector(".btntotop__container");
    if (!button) return;

    function update() {
      button.classList.toggle("show", window.scrollY > 700);
    }

    update();
    window.addEventListener("scroll", update, { passive: true });
    button.addEventListener("click", function () {
      window.scrollTo({ top: 0, behavior: "smooth" });
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initHeaderScroll();
    initMobileNav();
    initScrollToTop();
  });
})();
