function showLoading() {
  $("#loading-overlay").addClass("active");
}

function hideLoading() {
  $("#loading-overlay").removeClass("active");
}

// ----------- Vùng chức năng -------------
// 🧩 1️⃣ Include HTML Components
function includeHTML(callback) {
  const elements = document.querySelectorAll("[data-include]");
  if (!elements.length) {
    if (callback) callback();
    return;
  }

  let loaded = 0;

  Promise.all([...elements].map(async (el) => {
    const file = el.getAttribute("data-include");
    if (!file) return;

    const cacheKey = `comp-${file}`;
    let html = sessionStorage.getItem(cacheKey);

    if (!html) {
      const res = await fetch(`${file}?v=${Date.now()}`, { cache: "no-store" });
      html = await res.text();
      sessionStorage.setItem(cacheKey, html);
    }

    el.innerHTML = html;
    if (typeof initResponsive === "function") initResponsive(el);

    if (++loaded === elements.length) {
      document.dispatchEvent(new Event("includesLoaded"));
      if (callback) callback();
    }
  }));
}

// js thêm active
function initToggleSystem(configs = []) {
  if (!window._toggleSystemState) {
    window._toggleSystemState = { docKeys: new Set(), keyKeys: new Set() };
  }
  const state = window._toggleSystemState;

  configs.forEach((cfg, cfgIndex) => {
    if (!cfg || !cfg.trigger) return;

    const activeClass = cfg.activeClass || "active";
    const behavior = cfg.behavior || "toggle";
    const closeOnOutside = !!cfg.closeOnOutside;
    const closeOnEsc = !!cfg.closeOnEsc;
    const overlayCloses = !!cfg.overlayCloses;
    const innerSelector = cfg.innerSelector || null;
    const closeBtnSelector = cfg.closeBtn || null;
    const groupSelector = cfg.groupSelector || null;

    const triggers = Array.from(document.querySelectorAll(cfg.trigger));
    if (!triggers.length) return;

    const targets = cfg.target ? Array.from(document.querySelectorAll(cfg.target)) : [];

    const closeAll = () => {
      targets.forEach(t => t.classList.remove(activeClass));
      triggers.forEach(t => t.classList.remove(activeClass));
    };

    // bind sự kiện click cho từng trigger (chỉ bind 1 lần)
    triggers.forEach((trigger, idx) => {
      if (trigger.dataset._toggleBound === "true") return;
      trigger.dataset._toggleBound = "true";

      trigger.addEventListener("click", (e) => {
        e.stopPropagation();

        // Tìm target element ứng với trigger (nếu có)
        let targetEl = null;
        if (cfg.target) {
          if (trigger.dataset && trigger.dataset.target) {
            targetEl = document.querySelector(trigger.dataset.target);
          } else {
            targetEl = targets[idx] || targets[0] || null;
          }
        }

        // ---- behavior activate (tab-like) ----
        if (behavior === "activate") {
          if (groupSelector) {
            document.querySelectorAll(groupSelector).forEach(el => el.classList.remove(activeClass));
          } else {
            triggers.forEach(t => t.classList.remove(activeClass));
          }
          trigger.classList.add(activeClass);

          if (targets.length > 0 && targetEl) {
            targets.forEach(t => t.classList.remove(activeClass));
            targetEl.classList.add(activeClass);
          }
        }

        // ---- toggle mode ----
        else {
          if (targetEl) targetEl.classList.toggle(activeClass);
          else trigger.classList.toggle(activeClass);
        }

        // callback onToggle (nếu có)
        if (typeof cfg.onToggle === "function") {
          try { cfg.onToggle(trigger, idx); } catch (err) { /* ignore */ }
        }

        // -> GỌI onActiveChange bất kể có target hay không
        if (typeof cfg.onActiveChange === "function") {
          const isActive = targetEl ? targetEl.classList.contains(activeClass) : trigger.classList.contains(activeClass);
          try { cfg.onActiveChange(isActive, trigger, targetEl, idx); } catch (err) { /* ignore */ }
        }
      });
    });

    // bind nút đóng (nhiều selector)
    if (closeBtnSelector) {
      Array.from(document.querySelectorAll(closeBtnSelector)).forEach(btn => {
        if (btn.dataset._toggleCloseBound === "true") return;
        btn.dataset._toggleCloseBound = "true";
        btn.addEventListener("click", (e) => {
          e.stopPropagation();
          closeAll();
        });
      });
    }

    // click outside để đóng
    if (closeOnOutside) {
      const docKey = `doc_${cfg.trigger}|${cfg.target || ""}|${cfgIndex}`;
      if (!state.docKeys.has(docKey)) {
        state.docKeys.add(docKey);
        document.addEventListener("click", (e) => {
          const currTriggers = Array.from(document.querySelectorAll(cfg.trigger));
          const currTargets = cfg.target ? Array.from(document.querySelectorAll(cfg.target)) : [];

          const clickedOnTrigger = currTriggers.some(t => t.contains(e.target));
          const clickedOnOverlay = overlayCloses && currTargets.some(t => e.target === t);

          const clickedInsideTarget = currTargets.some(t => {
            const inner = innerSelector ? t.querySelector(innerSelector) : t;
            return inner && inner.contains(e.target);
          });

          if (clickedOnOverlay) {
            currTargets.forEach(t => t.classList.remove(activeClass));
            currTriggers.forEach(t => t.classList.remove(activeClass));
            return;
          }

          if (!clickedInsideTarget && !clickedOnTrigger) {
            currTargets.forEach(t => t.classList.remove(activeClass));
            currTriggers.forEach(t => t.classList.remove(activeClass));
          }
        });
      }
    }

    // ESC để đóng
    if (closeOnEsc) {
      const escKey = `esc_${cfg.trigger}|${cfg.target || ""}|${cfgIndex}`;
      if (!state.keyKeys.has(escKey)) {
        state.keyKeys.add(escKey);
        document.addEventListener("keydown", (e) => {
          if (e.key === "Escape") {
            const currTargets = cfg.target ? Array.from(document.querySelectorAll(cfg.target)) : [];
            const currTriggers = Array.from(document.querySelectorAll(cfg.trigger));
            currTargets.forEach(t => t.classList.remove(activeClass));
            currTriggers.forEach(t => t.classList.remove(activeClass));
          }
        });
      }
    }

    // === gọi onActiveChange cho trạng thái ban đầu (nếu có active sẵn trong DOM) ===
    if (typeof cfg.onActiveChange === "function") {
      // delay một tick để đảm bảo các class có sẵn đã gán xong (nếu include động)
      setTimeout(() => {
        Array.from(document.querySelectorAll(cfg.trigger)).forEach((tr, i) => {
          const targetEl = cfg.target ? (document.querySelectorAll(cfg.target)[i] || document.querySelectorAll(cfg.target)[0]) : null;
          const isActive = targetEl ? targetEl.classList.contains(activeClass) : tr.classList.contains(activeClass);
          if (isActive) {
            try { cfg.onActiveChange(true, tr, targetEl, i); } catch (err) { }
          }
        });
      }, 0);
    }
  });
}

// 🖼️ 2️⃣ Lazy Load + Set Dimensions
function applyImageEnhancements(root = document) {
  root.querySelectorAll("img").forEach(img => {
    // Lazy load
    if (!img.hasAttribute("loading")) img.setAttribute("loading", "lazy");

    // Alt text
    if (!img.hasAttribute("alt") || img.alt.trim() === "") {
      const fileName = img.src.split("/").pop().split(".")[0] || "image";
      img.setAttribute("alt", fileName.replace(/[-_]/g, " "));
    }

    // Hàm set kích thước an toàn
    const setDim = () => {
      if (img.naturalWidth > 0 && img.naturalHeight > 0) {
        if (!img.hasAttribute("width")) img.setAttribute("width", img.naturalWidth);
        if (!img.hasAttribute("height")) img.setAttribute("height", img.naturalHeight);
      }
    };

    // Nếu ảnh đã load sẵn (cache hoặc render sớm)
    if (img.complete) setTimeout(setDim, 50);
    else img.addEventListener("load", setDim);

    // Chỉ xử lý khi xuất hiện trong viewport
    const io = new IntersectionObserver((entries, obs) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          setDim();
          obs.unobserve(entry.target);
        }
      });
    }, { rootMargin: "200px 0px" });
    io.observe(img);
  });
}

// ✨ 3️⃣ Scroll Reveal Effect
function initRevealEffect() {
  const sections = document.querySelectorAll("section, footer");
  if (!sections.length) return;

  sections.forEach(sec => sec.classList.add("hidden-section"));

  let revealIndex = 0;
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const el = entry.target;
        el.style.transitionDelay = `${revealIndex * 20}ms`;
        revealIndex++;
        el.classList.add("show-up");
        observer.unobserve(el);
      }
    });
  }, { threshold: 0.08, rootMargin: "0px 0px -10% 0px" });

  sections.forEach(sec => observer.observe(sec));
}

// 🧩 1️⃣ Hàm dùng chung cho tất cả slick
function initSlickSlider({
  mainSelector,
  navSelector = null,
  minSlides = 0,
  mainOptions = {},
  navOptions = {},
  prevBtnSelector = null,
  nextBtnSelector = null
}) {
  const $main = $(mainSelector);
  if (!$main.length) return;

  // --- Helper: clone thêm slide nếu ít hơn minSlides ---
  const ensureMinSlides = ($el, minCount) => {
    const $items = $el.children();
    let count = $items.length;
    let i = 0;
    while (count < minCount) {
      $el.append($items.eq(i % $items.length).clone());
      count++;
      i++;
    }
  };

  // --- Có nav → slider kép ---
  if (navSelector) {
    const $nav = $(navSelector);
    if (!$nav.length) return;

    if (minSlides > 0) ensureMinSlides($nav, minSlides);

    if (!$main.hasClass("slick-initialized")) {
      $main.slick({
        slidesToShow: 1,
        slidesToScroll: 1,
        fade: true,
        infinite: true,
        arrows: false,
        asNavFor: navSelector,
        ...mainOptions
      });
    }

    if (!$nav.hasClass("slick-initialized")) {
      $nav.slick({
        slidesToShow: 8,
        slidesToScroll: 1,
        focusOnSelect: true,
        infinite: true,
        arrows: false,
        centerMode: true,
        centerPadding: "0px",
        asNavFor: mainSelector,
        ...navOptions
      });
    }

    // --- Nút prev/next riêng (nếu có) ---
    if (prevBtnSelector) {
      const prevBtn = document.querySelector(prevBtnSelector);
      if (prevBtn) prevBtn.addEventListener("click", () => $main.slick("slickPrev"));
    }

    if (nextBtnSelector) {
      const nextBtn = document.querySelector(nextBtnSelector);
      if (nextBtn) nextBtn.addEventListener("click", () => $main.slick("slickNext"));
    }
  }

  // --- Không có nav → slider đơn ---
  else {
    if (minSlides > 0) ensureMinSlides($main, minSlides);

    if (!$main.hasClass("slick-initialized")) {
      $main.slick({
        slidesToShow: 1,
        slidesToScroll: 1,
        arrows: true,
        infinite: true,
        ...mainOptions
      });
    }

    if (prevBtnSelector) {
      const prevBtn = document.querySelector(prevBtnSelector);
      if (prevBtn) prevBtn.addEventListener("click", () => $main.slick("slickPrev"));
    }

    if (nextBtnSelector) {
      const nextBtn = document.querySelector(nextBtnSelector);
      if (nextBtn) nextBtn.addEventListener("click", () => $main.slick("slickNext"));
    }
  }
}

// js chức năng bấm hình sản phẩm
function initProductGallery({
  containerSelector,
  mainSelector,
  thumbSelector
}) {
  const container = document.querySelector(containerSelector);
  if (!container) return;

  const mainImage = container.querySelector(mainSelector);
  const thumbItems = container.querySelectorAll(thumbSelector);
  const prevBtn = container.querySelector("button:first-child");
  const nextBtn = container.querySelector("button:last-child");

  if (!mainImage || !thumbItems.length) return;

  let currentIndex = 0;

  // Đổi ảnh chính
  const showImage = (index) => {
    currentIndex = index;
    mainImage.src = thumbItems[currentIndex].src;
  };

  // Click thumbnail
  thumbItems.forEach((img, index) => {
    img.addEventListener("click", () => showImage(index));
  });

  // Nút prev / next
  prevBtn?.addEventListener("click", () => {
    currentIndex = (currentIndex - 1 + thumbItems.length) % thumbItems.length;
    showImage(currentIndex);
  });

  nextBtn?.addEventListener("click", () => {
    currentIndex = (currentIndex + 1) % thumbItems.length;
    showImage(currentIndex);
  });
}

// chức năng swiper ở mục tab và sản phẩm trang chủ
function enableHorizontalSwipe(selector, speed = 1) {
  const container = document.querySelector(selector);
  if (!container) return;

  let isDown = false;
  let startX, scrollLeft;

  const startDrag = e => {
    isDown = true;
    container.classList.add("grabbing");
    startX = e.pageX || e.touches[0].pageX;
    scrollLeft = container.scrollLeft;
  };

  const moveDrag = e => {
    if (!isDown) return;
    e.preventDefault();
    const x = e.pageX || e.touches[0].pageX;
    const walk = (x - startX) * speed;
    container.scrollLeft = scrollLeft - walk;
  };

  const endDrag = () => {
    isDown = false;
    container.classList.remove("grabbing");
  };

  // Gán event cho cả chuột & cảm ứng
  container.addEventListener("mousedown", startDrag);
  container.addEventListener("touchstart", startDrag);
  container.addEventListener("mousemove", moveDrag);
  container.addEventListener("touchmove", moveDrag);
  container.addEventListener("mouseup", endDrag);
  container.addEventListener("mouseleave", endDrag);
  container.addEventListener("touchend", endDrag);
}

// chức năng đổi tên và gán link vào a và đạc biệt thêm thẻ li a vào mục lục bài viét
function generateHeadingLinks({
  contentSelector,
  outputSelector = null,
  linkSelector = null,
  toggleSelector = null
}) {
  const content = document.querySelector(contentSelector);
  if (!content) return;

  const headings = content.querySelectorAll("h1, h2, h3, h4, h5, h6");
  if (!headings.length) return;

  const toSlug = str => str
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .replace(/đ/g, "d").replace(/Đ/g, "D")
    .replace(/\s+/g, "-")
    .replace(/[^\w\-]/g, "")
    .toLowerCase();

  headings.forEach((h, i) => {
    const text = h.textContent.trim();
    const id = toSlug(text) || `heading-${i}`;
    h.id = id;
  });

  if (outputSelector) {
    const tocBody = document.querySelector(outputSelector);
    if (tocBody) {
      tocBody.innerHTML = "";
      headings.forEach(h => {
        const li = document.createElement("li");
        const a = document.createElement("a");
        a.href = `#${h.id}`;
        a.textContent = h.textContent.trim();
        li.appendChild(a);
        tocBody.appendChild(li);
      });
    }


    if (toggleSelector && tocBody) {
      const toggle = document.querySelector(toggleSelector);
      toggle.addEventListener("click", e => {
        e.stopPropagation();
        tocBody.classList.toggle("open");
      });
      document.addEventListener("click", e => {
        if (!e.target.closest(toggleSelector)) tocBody.classList.remove("open");
      });
    }
  }


  if (linkSelector) {
    const links = document.querySelectorAll(linkSelector);
    const count = Math.min(headings.length, links.length);
    for (let i = 0; i < count; i++) {
      const heading = headings[i];
      const link = links[i];
      link.setAttribute("href", `#${heading.id}`);
      link.addEventListener("click", e => {
        e.preventDefault();
        heading.scrollIntoView({ behavior: "smooth", block: "start" });
      });
    }
  }
}
// js bật tắt menu
function toggleMenu(buttonSelector, menuSelector) {
  const button = document.querySelector(buttonSelector);
  const menu = document.querySelector(menuSelector);
  const overlay = document.getElementById("mobile-overlay") || document.querySelector(".mobile-nav-overlay");
  const closeBtn = menu ? menu.querySelector("#mobile-close, .mobile-nav__close") : null;

  if (!button || !menu) return;

  if (button.dataset.menuToggleBound === "true") return;
  button.dataset.menuToggleBound = "true";

  const setExpandedState = (isOpen) => {
    button.setAttribute("aria-expanded", isOpen ? "true" : "false");
  };

  const openMenu = () => {
    menu.classList.add("active");
    button.classList.add("active");
    if (overlay) overlay.classList.add("active");
    document.body.classList.add("nav-open");
    setExpandedState(true);
  };

  const closeMenu = () => {
    menu.classList.remove("active");
    button.classList.remove("active");
    if (overlay) overlay.classList.remove("active");
    document.body.classList.remove("nav-open");
    setExpandedState(false);
  };

  setExpandedState(false);

  button.addEventListener('click', (e) => {
    e.stopPropagation();
    if (menu.classList.contains('active')) closeMenu();
    else openMenu();
  });

  if (closeBtn) {
    closeBtn.addEventListener("click", (e) => {
      e.stopPropagation();
      closeMenu();
    });
  }

  if (overlay) {
    overlay.addEventListener("click", () => closeMenu());
  }

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeMenu();
  });

  document.addEventListener('click', (e) => {
    if (!menu.contains(e.target) && !button.contains(e.target)) {
      closeMenu();
    }
  });
}

function initHeaderScrollState(headerSelector = "#main-header", threshold = 40) {
  const header = document.querySelector(headerSelector);
  if (!header) return;

  const updateState = () => {
    header.classList.toggle("scrolled", window.scrollY > threshold);
  };

  updateState();
  window.addEventListener("scroll", updateState, { passive: true });
}

// js roll to top
function initScrollToTop(btnId = "btnToTop", showOffset = 1000) {
  const scrollBtn = document.getElementById(btnId);
  if (!scrollBtn) return;

  window.addEventListener("scroll", () => {
    if (window.scrollY > showOffset) {
      scrollBtn.classList.add("show");
    } else {
      scrollBtn.classList.remove("show");
    }
  });

  scrollBtn.addEventListener("click", () => {
    window.scroll({
      top: 0,
      behavior: "smooth",
    });
  });
}

// js menu con 
function initMobileMenuSimple() {

  // ===== LEVEL 1 =====
  document.querySelectorAll(".m-menu__link").forEach(link => {
    link.addEventListener("click", function (e) {
      const currentItem = this.closest(".m-menu__item");
      if (!currentItem) return;

      const submenu = currentItem.querySelector(".m-submenu");

      // 👉 Nếu KHÔNG có submenu → cho đi bình thường
      if (!submenu) return;

      e.preventDefault();

      // đóng các item khác cùng cấp
      document.querySelectorAll(".m-menu__item.is-active").forEach(item => {
        if (item !== currentItem) {
          item.classList.remove("is-active");
        }
      });

      // toggle item hiện tại
      currentItem.classList.toggle("is-active");
    });
  });


  // ===== LEVEL 2 =====
  document.querySelectorAll(".m-submenu__item > a").forEach(link => {
    link.addEventListener("click", function (e) {
      const currentItem = this.closest(".m-submenu__item");
      if (!currentItem) return;

      const submenu = currentItem.querySelector(".m-submenu");

      // 👉 Nếu KHÔNG có submenu → cho đi bình thường
      if (!submenu) return;

      e.preventDefault();

      // đóng các item cùng level
      const siblings = currentItem
        .closest(".m-submenu")
        .querySelectorAll(".m-submenu__item.is-active");

      siblings.forEach(item => {
        if (item !== currentItem) {
          item.classList.remove("is-active");
        }
      });

      currentItem.classList.toggle("is-active");
    });
  });

}

// js chạy thanh bar ở trang giới thiệu
function runCoreProgress() {
  document.querySelectorAll(".progress-bar").forEach(bar => {
    const percent = bar.dataset.percent || 0;

    bar.style.transition = "none";
    bar.style.width = "0";

    requestAnimationFrame(() => {
      bar.style.transition = "width 1.2s ease";
      bar.style.width = percent + "%";
    });
  });
}

// js vuôt table
function initHorizontalDragScroll(selector = ".table-scroll") {
  const elements = document.querySelectorAll(selector);

  elements.forEach((el) => {
    // tránh bind trùng
    if (el.dataset.dragScrollBound === "true") return;
    el.dataset.dragScrollBound = "true";

    let isDown = false;
    let startX;
    let scrollLeft;

    el.addEventListener("mousedown", (e) => {
      isDown = true;
      el.classList.add("is-dragging");
      startX = e.pageX - el.offsetLeft;
      scrollLeft = el.scrollLeft;
    });

    el.addEventListener("mouseleave", () => {
      isDown = false;
      el.classList.remove("is-dragging");
    });

    el.addEventListener("mouseup", () => {
      isDown = false;
      el.classList.remove("is-dragging");
    });

    el.addEventListener("mousemove", (e) => {
      if (!isDown) return;
      e.preventDefault();
      const x = e.pageX - el.offsetLeft;
      const walk = x - startX;
      el.scrollLeft = scrollLeft - walk;
    });
  });
}

// js validate form
// function validateField(input) {
//   const group = input.closest(".form-group");
//   const error = group?.querySelector(".error-msg");
//   let message = "";

//   const value = input.value.trim();

//   if (input.hasAttribute("required") && !value) {
//     message = input.dataset.msg || "Vui lòng không để trống";
//   }

//   if (!message && input.type === "email" && value) {
//     const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
//     if (!emailRegex.test(value)) message = "Email không hợp lệ";
//   }

//   if (!message && input.hasAttribute("minlength")) {
//     const min = +input.getAttribute("minlength");
//     if (value.length < min) {
//       message = input.dataset.msg || `Tối thiểu ${min} ký tự`;
//     }
//   }

//   if (!message && input.tagName === "SELECT" && input.required) {
//     if (!input.value) message = "Vui lòng chọn một giá trị";
//   }

//   if (!message && input.type === "checkbox" && input.required) {
//     if (!input.checked) message = "Vui lòng xác nhận";
//   }

//   if (!message && input.pattern && input.value) {
//     const regex = new RegExp(input.pattern);
//     if (!regex.test(input.value)) {
//       message = input.dataset.msg || "Giá trị không hợp lệ";
//     }
//   }

//   if (group) group.classList.toggle("error", !!message);
//   if (error) error.textContent = message;

//   return !message;
// }

function validateField(input) {
  const group = input.closest(".form-group");
  const error = group?.querySelector(".error-msg");
  let message = "";

  const value = input.value.trim();

  // required
  if (input.hasAttribute("required") && !value) {
    message = input.dataset.msg || "Vui lòng không để trống";
  }

  // minlength
  if (!message && input.hasAttribute("minlength")) {
    const min = +input.getAttribute("minlength");
    if (value.length < min) {
      message = input.dataset.msg || `Tối thiểu ${min} ký tự`;
    }
  }

  // email
  if (!message && input.type === "email" && value) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(value)) {
      message = "Email không hợp lệ";
    }
  }

  // phone
  if (!message && input.name === "phone" && value) {
    if (!/^[0-9]{9,11}$/.test(value)) {
      message = "Số điện thoại không hợp lệ";
    }
  }

  // confirm password
  if (!message && input.name === "confirmPassword") {
    const password = document.querySelector("input[name='password']").value;
    if (value !== password) {
      message = "Mật khẩu không khớp";
    }
  }

  // pattern
  if (!message && input.pattern && value) {
    const regex = new RegExp(input.pattern);
    if (!regex.test(value)) {
      message = input.dataset.msg || "Giá trị không hợp lệ";
    }
  }

  // render UI
  if (group) group.classList.toggle("error", !!message);
  if (error) error.textContent = message;

  return !message;
}

function validateForm(form) {
  let isValid = true;
  form.querySelectorAll("input, textarea").forEach(input => {
    if (!validateField(input)) isValid = false;
  });
  return isValid;
}
function initFormValidation(root = document) {
  root.querySelectorAll(".contact-form-ajax").forEach(form => {
    if (form.dataset._validated) return;
    form.dataset._validated = "true";

    const $form = $(form);
    const $btn = $form.find("button[type='submit']");
    const defaultBtnText = $btn.text();

    // ===== Realtime validation =====
    form.querySelectorAll("input, textarea, select").forEach(input => {
      input.addEventListener("input", () => validateField(input));
      input.addEventListener("change", () => validateField(input));
    });

    // ===== Submit =====
    form.addEventListener("submit", function (e) {
      e.preventDefault();

      if (!validateForm(form)) return;

      // ===== Kiểm tra reCAPTCHA =====
      const recaptchaResponse = grecaptcha.getResponse();
      if (!recaptchaResponse) {
        alert("Vui lòng xác nhận bạn không phải robot.");
        return;
      }
      // Tạo object data thay vì serializeArray + $.param
      let formData = $form.serialize();
      formData += "&op=contact_form";

      $btn.prop("disabled", true).text("Đang gửi...");

      $.ajax({
        url: "/ajax.php",
        method: "POST",
        data: formData,
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            alert(res.message || "Gửi yêu cầu thành công!");
            form.reset();
          } else {
            alert(res?.message || "Có lỗi xảy ra!");
          }
        })
        .fail(function () {
          alert("Lỗi hệ thống, vui lòng thử lại!");
        })
        .always(function () {
          $btn.prop("disabled", false).text(defaultBtnText);
        });
    });
  });
}

// js lick thẻ đẩy ra link
function makeDivActLikeLink(targetClass) {
  const items = document.querySelectorAll(`.${targetClass}`);

  items.forEach(item => {
    item.style.cursor = "pointer";

    item.addEventListener('click', function () {
      const link = item.dataset.link;

      if (link) {
        window.location.href = link;
      }
    });
  });
}

// js phần table trong email
function initTechBoxToggle({
  techBoxSelector = ".tech-box",
  tableSelector = ".table-scroll",
  activeClass = "active",
} = {}) {
  const techBoxes = document.querySelectorAll(techBoxSelector);
  const tables = document.querySelectorAll(tableSelector);

  if (!techBoxes.length || !tables.length) return;

  techBoxes.forEach((box, index) => {
    if (box.dataset._techBound === "true") return;
    box.dataset._techBound = "true";

    box.addEventListener("click", () => {
      techBoxes.forEach(b => b.classList.remove(activeClass));
      tables.forEach(t => t.classList.remove(activeClass));

      box.classList.add(activeClass);
      if (tables[index]) {
        tables[index].classList.add(activeClass);
      }
    });
  });
}

// js tăng số lượng sản phẩm
function setupQuantity(wrapperSelector) {
  const qtyWrappers = document.querySelectorAll(wrapperSelector);

  qtyWrappers.forEach(wrapper => {
    if (wrapper.dataset.initialized) return;
    wrapper.dataset.initialized = "true";

    const btnMinus = wrapper.querySelector('.btn-minus');
    const btnPlus = wrapper.querySelector('.btn-plus');
    const inputQty = wrapper.querySelector('.qty-input');

    if (!btnMinus || !btnPlus || !inputQty) return;

    btnMinus.addEventListener('click', () => {
      let currentVal = parseInt(inputQty.value) || 1;
      if (currentVal > 1) {
        inputQty.value = currentVal - 1;
      }
    });

    btnPlus.addEventListener('click', () => {
      let currentVal = parseInt(inputQty.value) || 1;
      inputQty.value = currentVal + 1;
    });

    inputQty.addEventListener('change', () => {
      if (parseInt(inputQty.value) < 1 || isNaN(inputQty.value)) {
        inputQty.value = 1;
      }
    });
  });
}

// js option product
function handleProductTypeChange(selectId, targetId) {
  const select = document.getElementById(selectId);
  const target = document.getElementById(targetId);

  if (!select || !target) {
    return;
  }

  select.addEventListener("change", function () {
    const value = this.value;

    if (["129", "130", "131", "132"].includes(value)) {
      target.classList.remove("hidden");
    } else {
      target.classList.add("hidden");
    }
  });
}

// js điều chỉnh hình trong bài viết
function debounce(fn, delay) {
  let timeout;
  return function () {
    clearTimeout(timeout);
    timeout = setTimeout(fn, delay);
  };
}

function initSmartImage(selector) {
  const containers = document.querySelectorAll(selector);

  if (containers.length === 0) return;

  function calculateAndApplyClass(img, containerWidth) {
    const naturalWidth = img.naturalWidth;
    const ratio = (naturalWidth / containerWidth) * 100;

    img.classList.remove("img-small", "img-medium", "img-full");

    if (ratio <= 40) {
      img.classList.add("img-small");
    } else if (ratio <= 70) {
      img.classList.add("img-medium");
    } else {
      img.classList.add("img-full");
    }
  }

  function process() {
    containers.forEach(container => {
      const containerWidth = container.clientWidth;
      if (containerWidth === 0) return;

      const images = container.querySelectorAll("img");

      images.forEach(img => {
        if (img.complete) {
          calculateAndApplyClass(img, containerWidth);
        } else {
          img.onload = () => {
            calculateAndApplyClass(img, containerWidth);
          };
        }
      });
    });
  }
  process();
  window.addEventListener("resize", debounce(process, 200));
}

// ----------- Vùng gọi biến --------------
document.addEventListener("DOMContentLoaded", () => {
  includeHTML(() => {

    // 📚 1️⃣ MỤC LỤC & MENU LIÊN KẾT
    generateHeadingLinks({
      contentSelector: ".blog-content",
      outputSelector: ".table-heading__body ul",
      toggleSelector: ".table-heading__top"
    });

    generateHeadingLinks({
      contentSelector: "#intro-content",
      linkSelector: ".menu-shortcut__container .intro-banner__shortcut"
    });

    // 🧭 2️⃣ SWIPE NGANG / DRAG TAB
    enableHorizontalSwipe(".product-container", 1);
    enableHorizontalSwipe(".product-container__mb", 1.2);

    // 🎞️ 3️⃣ SLICK SLIDER CÁC PHẦN

    // 🟢 Slide banner chính
    initSlickSlider({
      mainSelector: '.slide-container',
      minSlides: 3,
      mainOptions: {
        infinite: true,
        autoplay: true,
        dots: true,
        arrows: false,
        slidesToShow: 1,
        slidesToScroll: 1,
        fade: false,
        appendDots: $('.custom-dots')
      }
    });

    initSlickSlider({
      mainSelector: ".logo-partner__container",
      minSlides: 20,
      mainOptions: {
        slidesToShow: 5,
        slidesToScroll: 2,
        rows: 2,
        infinite: true,
        autoplay: true,
        arrows: false,
        responsive: [
          {
            breakpoint: 1200,
            settings: {
              slidesToShow: 4,
            }
          },
          {
            breakpoint: 992,
            settings: {
              slidesToShow: 4,
            }
          },
          {
            breakpoint: 768,
            settings: {
              slidesToShow: 3,
            }
          },
          {
            breakpoint: 576,
            settings: {
              slidesToShow: 3,
            }
          }
        ]
      }
    });

    // 🟣 Feedback slide
    initSlickSlider({
      mainSelector: '.feedback-item__container',
      mainOptions: {
        infinite: true,
        autoplay: true,
        dots: false,
        arrows: false,
        slidesToShow: 1,
        slidesToScroll: 1,
        fade: false
      }
    });

    // 🟡 Intro slide chạy ngang
    initSlickSlider({
      mainSelector: '.intro-slide',
      minSlides: 6,
      mainOptions: {
        slidesToShow: 3,
        slidesToScroll: 1,
        autoplay: true,
        autoplaySpeed: 0,
        speed: 4000,
        cssEase: 'linear',
        arrows: false,
        dots: false,
        infinite: true,
        pauseOnHover: false,
        pauseOnFocus: false,
        variableWidth: true
      }
    });

    initSlickSlider({
      mainSelector: ".next-blog__container",
      minSlides: 3,
      prevBtnSelector: ".next-blog__previous",
      nextBtnSelector: ".next-blog__next",
      mainOptions: {
        slidesToShow: 1,
        slidesToScroll: 1,
        infinite: true,
        arrows: false,
        adaptiveHeight: true
      }
    });

    // 🟡 roll to the top
    initScrollToTop();

    // 🔵 Popup gallery (for–nav)
    initSlickSlider({
      mainSelector: ".gallery-slider-for",
      navSelector: ".gallery-slider-nav",
      popupSelector: ".gallery-section",
      triggerSelector: ".intro-slide__img img, .intro-slide__folderImage img",
      closeBtnSelector: ".gallery-section .btn-close",
      prevBtnSelector: ".gallery-section .btn-prev",
      nextBtnSelector: ".gallery-section .btn-next",
      minSlides: 9,
      mainOptions: {
        speed: 500
      },
      navOptions: {
        variableWidth: true
      }
    });

    // gallery hình ảnh sản phẩm
    initProductGallery({
      containerSelector: ".product-container__image",
      mainSelector: ".product-image > img",
      thumbSelector: ".product-image__item img"
    });
    // ✨ 4️⃣ HIỆU ỨNG ẢNH & REVEAL
    applyImageEnhancements();
    initRevealEffect();

    // THỰC THI ADD ACTIVE VÀO VÙNG CẦN
    initToggleSystem([
      {
        trigger: ".btn-submit-review",
        target: "#popupReview",
        closeBtn: "#popupReview .btn-close, #popupReview .popup-close",
        closeOnOutside: true,
        closeOnEsc: true,
        behavior: "toggle"
      },
      {
        trigger: ".pagination .pagination-btn__custom",
        behavior: "activate",
        activeClass: "active"
      },
      {
        trigger: ".help-category-item",
        behavior: "activate",
        activeClass: "active"
      },
      {
        trigger: ".search-btn",
        target: ".search-container",
        closeOnOutside: true,
        closeOnEsc: true,
        behavior: "activate"
      },
      {
        trigger: ".js-faq-trigger",
        target: ".js-faq-target",
        activeClass: "active",
        behavior: "activate",
        closeOnOutside: true,
        onActiveChange: function (isActive, trigger, target) {
          // nếu đang active mà bấm lại chính nó → đóng
          if (isActive && trigger._justClicked) {
            trigger.classList.remove("active");
            target && target.classList.remove("active");
          }

          trigger._justClicked = true;
          setTimeout(() => trigger._justClicked = false, 0);
        }
      }
    ]);
    // thực thi bật tắt menu
    toggleMenu('.menu-container__bar', '.m-menu');
    initHeaderScrollState();
    initMobileMenuSimple();
    runCoreProgress();
    initFormValidation();
    initHorizontalDragScroll();
    initTechBoxToggle();
    handleProductTypeChange("filterBrand", "sslOptions");
    makeDivActLikeLink('infrastructure-system__item');
    makeDivActLikeLink('service-item');
    initSmartImage('.blog-content__left');
    setupQuantity('.product-count');
  });
});

// 🔁 Cập nhật khi include hoặc slick load lại
document.addEventListener("includesLoaded", () => applyImageEnhancements());
$(document).on("init reInit afterChange", ".slick-slider", function () {
  applyImageEnhancements(this);
});

document.addEventListener("DOMContentLoaded", function () {
  const items = document.querySelectorAll(".feature-product__item");
  if (items.length) {
    items.forEach(item => {
      item.addEventListener("mouseenter", () => {
        items.forEach(el =>
          el.classList.remove("feature-product__active")
        );
      });
    });
  }
});

function getFilterValue(id) {
  if ($("#sslOptions").hasClass("hidden")) return "";
  return $(id).val();
}

$(document).ready(function () {
  var ajaxRequest = null;
  var currentPage = 1;
  function loadProducts(page = 1) {
    currentPage = page;
    var data = {
      op: "filter_product",
      page: page,
      brand: $("#filterBrand").val(),
      level: $("#filterLevel").val(),
      isMultiDomain: getFilterValue("#filterMultiDomain"),
      isSubdomain: getFilterValue("#filterSubdomain"),
      isMalwareScan: getFilterValue("#filterMalwareScan"),
      isVulnerabilityAssessment: getFilterValue("#filterVulnerabilityAssessment")
    };
    // Hủy request cũ nếu có
    if (ajaxRequest) {
      ajaxRequest.abort();
    }
    ajaxRequest = $.ajax({
      url: "/ajax.php",
      type: "POST",
      dataType: "json",
      data: data,
      beforeSend: function () {
        $("#resultCount").html("");
        $("#productList").html(`
                    <div class="loading-box">
                        <div class="spinner"></div>
                        <p>Đang tải sản phẩm...</p>
                    </div>
                `);
        $(".pagination").html("");
      },
      success: function (response) {
        if (!response || !response.products) {
          $("#productList").html("<p>Không có dữ liệu</p>");
          return;
        }
        var products = response.products;
        var html = "";
        if (products.length > 0) {
          $("#resultCount").html(
            "Tìm thấy <strong>" + response.totalRows + "</strong> sản phẩm"
          );
          $.each(products, function (i, product) {
            html += `
                        <div class="product-item">
                            <div class="product-item__content flex flex-col">
                                <div class="product-item__desc flex flex-col">
                                    <img src="${product.avatar}" />
                                    <h5>${product.name}</h5>
                                    <p>${product.description}</p>
                                </div>
                                <div>
                                    <p class="product-item__price flex flex-col">
                                        <em>Chỉ từ :</em>
                                        <span>
                                            <strong>${product.price}</strong> vnđ/1 năm
                                        </span>
                                    </p>
                                    <a href="/${product.slug}" 
                                       class="btn-custom flex center-ver center-hor">
                                       XEM CHI TIẾT
                                    </a>
                                </div>
                            </div>
                        </div>
                        `;
          });
        } else {
          $("#resultCount").html("Tìm thấy <strong>0</strong> sản phẩm");
          html = "<p>Không tìm thấy sản phẩm</p>";
        }
        $("#productList").html(html);
        renderPagination(response.totalPages, response.currentPage);
      },
      error: function () {
        $("#productList").html("<p>Có lỗi xảy ra, vui lòng thử lại</p>");
      }
    });
  }
  /* =========================
     RENDER PAGINATION
  ========================= */
  function renderPagination(totalPages, currentPage) {
    if (!totalPages || totalPages <= 1) {
      $(".pagination").html("");
      return;
    }
    let html = "";
    // ===== Previous =====
    if (currentPage > 1) {
      html += `
            <a href="javascript:void(0)" 
               class="btn-custom-fit text-center custom-item pagination-btn__custom bg-white page-item"
               data-page="${currentPage - 1}">
               ←
            </a>
        `;
    }
    // ===== Tính start - end giống Smarty =====
    let start = currentPage - 2;
    let end = currentPage + 2;
    if (start < 1) start = 1;
    if (end > totalPages) end = totalPages;

    // ===== Danh sách số trang =====
    for (let i = start; i <= end; i++) {
      html += `
            <a href="javascript:void(0)" 
               class="btn-custom-fit text-center custom-item pagination-btn__custom bg-white page-item ${i === currentPage ? 'active' : ''}"
               data-page="${i}">
               ${i}
            </a>
        `;
    }
    // ===== Next =====
    if (currentPage < totalPages) {
      html += `
            <a href="javascript:void(0)" 
               class="btn-custom-fit text-center custom-item pagination-btn__custom bg-white page-item"
               data-page="${currentPage + 1}">
               →
            </a>
        `;
    }

    $(".pagination").html(html);
  }
  /* =========================
     CLICK PAGINATION
  ========================= */
  $(document).on("click", ".page-item", function () {
    var page = $(this).data("page");
    if (page) {
      loadProducts(page);
      // scroll lên top list cho đẹp UX
      $('html, body').animate({
        scrollTop: $("#productList").offset().top - 100
      }, 300);
    }
  });
  /* =========================
     FILTER CHANGE
  ========================= */
  $(".product-filter__select").on("change", function () {
    loadProducts(1); // reset về trang 1 khi đổi filter
  });

  $("#filterBrand").on("change", function () {
    const brand = $(this).find("option:selected").text().toLowerCase();
    const url = new URL(window.location);
    url.searchParams.set("brand", brand);
    window.history.replaceState({}, "", url);
  });

});

$(document).ready(function () {
  const params = new URLSearchParams(window.location.search);
  const brandSlug = params.get("brand");
  const brandMap = {
    digicert: "129",
    geotrust: "130",
    rapidssl: "131",
    thawte: "132"
  };
  if (brandSlug && brandMap[brandSlug]) {
    $("#filterBrand")
      .val(brandMap[brandSlug])
      .trigger("change");

    document.getElementById("sslOptions").classList.remove("hidden");
  }
});

document.addEventListener("DOMContentLoaded", function () {
  const faqSection = document.querySelector("#faq");
  if (!faqSection) return;

  const faqItems = faqSection.querySelectorAll(".faq-item");
  if (!faqItems.length) return;

  const faqEntities = [];
  const limit = 8;

  faqItems.forEach((item, index) => {
    if (index >= limit) return;
    const questionEl = item.querySelector(".faq-question");
    const answerEl = item.querySelector(".faq-answer");
    if (!questionEl || !answerEl) return;
    // Clean question
    let question = questionEl.innerText
      .replace("▼", "")
      .replace(/\s+/g, " ")
      .trim();
    // Clean answer
    let answer = answerEl.innerText
      .replace(/\s+/g, " ")
      .trim();
    if (!question || !answer) return;
    faqEntities.push({
      "@type": "Question",
      "name": question,
      "acceptedAnswer": {
        "@type": "Answer",
        "text": answer
      }
    });
  });
  if (!faqEntities.length) return;
  const schema = {
    "@context": "https://schema.org/",
    "@type": "FAQPage",
    "mainEntity": faqEntities
  };
  const script = document.createElement("script");
  script.type = "application/ld+json";
  script.text = JSON.stringify(schema, null, 2);
  document.head.appendChild(script);
});

// js chạy chức năng tìm kiếm

$(document).ready(function () {

  const domainInput = document.getElementById("domainInput");
  const btnDomainSearch = document.getElementById("btnDomainSearch");

  function searchDomain() {

    let domain = domainInput.value.trim();

    $.ajax({
      url: "/ajax.php",
      method: "POST",
      data: {
        op: "check_ssl_domain",
        domain: domain
      },

      beforeSend: function () {

        showLoading();

        $("#domain-results").html(
          '<tr><td colspan="3">Đang kiểm tra...</td></tr>'
        );

      },

      success: function (res) {

        hideLoading();

        let html = "";

        if (res.length > 0) {

          res.forEach(function (item) {

            html += `
            <tr>
              <td>${item.name}</td>
              <td>${item.price}</td>
              <td>
                <a class="bg-primary btn-primary text-color-white"
                href="https://zalo.me/0977503750"
                target="_blank">Đặt mua</a>
              </td>
            </tr>`;

          });

        } else {

          html = '<tr><td colspan="3">Không tìm thấy domain khả dụng</td></tr>';

        }

        $("#domain-results").html(html);

      },

      error: function () {

        hideLoading();

        $("#domain-results").html(
          '<tr><td colspan="">Có lỗi xảy ra</td></tr>'
        );

      }

    });

  }

  if (btnDomainSearch) {
    btnDomainSearch.addEventListener("click", searchDomain);
  }

  if (domainInput) {
    domainInput.addEventListener("keydown", function (e) {
      if (e.key === "Enter") {
        searchDomain();
      }
    });
  }

});

// // đăng ký
// document.addEventListener("DOMContentLoaded", function () {
//   const form = document.querySelector('form[data-form="register"]');
//   if (!form) return;

//   const $form = $(form);
//   const $btn = $form.find("button[type='submit']");
//   const defaultBtnText = $btn.text();
//   const $errorBox = $(".auth-error");

//   function showError(msg) {
//     $errorBox.html(`<div class="error-item">${msg}</div>`).show();
//   }

//   function showSuccess(msg) {
//     $errorBox.html(`<div class="success-item">${msg}</div>`).show();
//   }

//   function clearError() {
//     $errorBox.html("").hide();
//   }

//   function setFieldError(field, message) {
//     if (field === "form") {
//       showError(message);
//       return;
//     }

//     if (field === "recaptcha") {
//       const box = document.querySelector(".captcha-box");
//       const err = box?.querySelector(".error-msg");

//       if (box) box.classList.add("error");
//       if (err) err.textContent = message;

//       box?.scrollIntoView({ behavior: "smooth", block: "center" });
//       return;
//     }

//     const input = form.querySelector(`[name="${field}"]`);
//     if (!input) {
//       showError(message);
//       return;
//     }

//     const group = input.closest(".form-group");
//     const error = group?.querySelector(".error-msg");

//     if (group) group.classList.add("error");
//     if (error) error.textContent = message;

//     input.focus();
//     input.scrollIntoView({ behavior: "smooth", block: "center" });
//   }

//   function clearFieldErrors() {
//     form.querySelectorAll(".form-group").forEach(group => {
//       group.classList.remove("error");
//       const err = group.querySelector(".error-msg");
//       if (err) err.textContent = "";
//     });

//     clearError();
//     const captchaBox = document.querySelector(".captcha-box");
//     if (captchaBox) {
//       captchaBox.classList.remove("error");
//       const err = captchaBox.querySelector(".error-msg");
//       if (err) err.textContent = "";
//     }
//   }
//   form.querySelectorAll("input").forEach(input => {
//     input.addEventListener("input", () => {
//       const group = input.closest(".form-group");
//       const err = group?.querySelector(".error-msg");

//       if (group) group.classList.remove("error");
//       if (err) err.textContent = "";
//     });
//   });

//   form.addEventListener("submit", function (e) {
//     e.preventDefault();
//     clearFieldErrors();

//     let formData = $form.serialize();

//     formData += "&op=register";

//     // ===== loading =====
//     showLoading();
//     $btn.prop("disabled", true).text("Đang đăng ký...");

//     $.ajax({
//       url: "/ajax.php",
//       method: "POST",
//       data: formData,
//       dataType: "json"
//     })
//       .done(function (res) {
//         if (res && res.success) {
//           // showSuccess(res.message || "Đăng ký thành công!");

//           form.reset();

//           if (res.redirect) {
//             setTimeout(() => {
//               window.location.href = res.redirect;
//             }, 1000); // delay 1s
//           }

//           if (!res.success && res.field === "recaptcha") {
//             if (typeof grecaptcha !== "undefined") {
//               grecaptcha.reset();
//             }
//           }
//         } else {
//           if (res?.field) {
//             setFieldError(res.field, res.message);
//           } else {
//             showError(res?.message || "Có lỗi xảy ra!");
//           }

//           if (typeof grecaptcha !== "undefined") {
//             grecaptcha.reset();
//           }
//         }
//       })
//       .fail(function () {
//         showError("Lỗi hệ thống, vui lòng thử lại!");
//       })
//       .always(function () {
//         hideLoading();
//         $btn.prop("disabled", false).text(defaultBtnText);
//       });
//   });
// });

// // đăng nhập
// document.addEventListener("DOMContentLoaded", function () {
//   const form = document.querySelector('form[data-form="login"]');
//   if (!form) return;

//   const $form = $(form);
//   const $btn = $form.find("button[type='submit']");
//   const defaultBtnText = $btn.text();
//   const $errorBox = $(".auth-error");

//   function showError(msg) {
//     $errorBox.html(`<div class="error-item">${msg}</div>`).show();
//   }

//   function showSuccess(msg) {
//     $errorBox.html(`<div class="success-item">${msg}</div>`).show();
//   }

//   function clearError() {
//     $errorBox.html("").hide();
//   }

//   function setFieldError(field, message) {
//     if (field === "form") {
//       showError(message);
//       return;
//     }

//     const input = form.querySelector(`[name="${field}"]`);
//     if (!input) {
//       showError(message);
//       return;
//     }

//     const group = input.closest(".form-group");
//     const error = group?.querySelector(".error-msg");

//     if (group) group.classList.add("error");
//     if (error) error.textContent = message;

//     input.focus();
//     input.scrollIntoView({ behavior: "smooth", block: "center" });
//   }

//   function clearFieldErrors() {
//     form.querySelectorAll(".form-group").forEach(group => {
//       group.classList.remove("error");
//       const err = group.querySelector(".error-msg");
//       if (err) err.textContent = "";
//     });

//     clearError();
//   }
//   form.querySelectorAll("input").forEach(input => {
//     input.addEventListener("input", () => {
//       const group = input.closest(".form-group");
//       const err = group?.querySelector(".error-msg");

//       if (group) group.classList.remove("error");
//       if (err) err.textContent = "";
//     });
//   });

//   form.addEventListener("submit", function (e) {
//     e.preventDefault();
//     clearFieldErrors();

//     const username = form.username.value.trim();
//     const password = form.password.value.trim();

//     // ===== validate =====
//     if (!username && !password) {
//       setFieldError("form", "Vui lòng nhập tên đăng nhập và mật khẩu");
//       return;
//     } else if (!username) {
//       setFieldError("username", "Vui lòng nhập tên đăng nhập");
//       return;
//     } else if (!password) {
//       setFieldError("password", "Vui lòng nhập mật khẩu");
//       return;
//     }

//     let formData = $form.serialize();
//     formData += "&op=login";

//     // ===== loading =====
//     showLoading();
//     $btn.prop("disabled", true).text("Đang đăng nhập...");

//     $.ajax({
//       url: "/ajax.php",
//       method: "POST",
//       data: formData,
//       dataType: "json"
//     })
//       .done(function (res) {
//         if (res && res.success) {
//           if (res.redirect) {
//             window.location.href = res.redirect;
//           } else {
//             location.reload();
//           }
//         } else {
//           if (res?.field) {
//             setFieldError(res.field, res.message);
//           } else {
//             showError(res?.message || "Sai tài khoản hoặc mật khẩu!");
//           }
//         }
//       })
//       .fail(function () {
//         showError("Lỗi hệ thống!");
//       })
//       .always(function () {
//         hideLoading();
//         $btn.prop("disabled", false).text(defaultBtnText);
//       });
//   });
// });

// // Notification
// function showToast(message, type = "success", duration = 3000) {
//   const container = document.getElementById("toast-container");

//   const toast = document.createElement("div");
//   toast.className = `toast ${type}`;

//   toast.innerHTML = `
//     <span class="icon">${type === 'success' ? '✔' : '✖'}</span>
//     <span>${message}</span>
//     <span class="close">&times;</span>
//   `;

//   container.appendChild(toast);

//   // show
//   setTimeout(() => toast.classList.add("show"), 10);

//   // auto hide
//   const timer = setTimeout(() => hideToast(), duration);

//   function hideToast() {
//     toast.classList.remove("show");
//     toast.classList.add("hide");

//     setTimeout(() => toast.remove(), 400);
//   }

//   // click close
//   toast.querySelector(".close").onclick = () => {
//     clearTimeout(timer);
//     hideToast();
//   };
// }

// document.addEventListener("DOMContentLoaded", function () {
//   const el = document.getElementById("toast-data");
//   if (!el) return;

//   const success = el.dataset.success;
//   let errors = [];
//   try {
//     errors = JSON.parse(el.dataset.errors || "[]"); // <-- data-errors
//   } catch (e) {
//     console.error("Invalid error data:", el.dataset.errors);
//   }

//   if (success && success.trim() !== "") {
//     showToast(success, "success");
//   }

//   errors.forEach((err, index) => {
//     setTimeout(() => {
//       showToast(err, "error");
//     }, index * 300);
//   });
// });
// // End Notification

// ADD CART 
$(document).on('click', '.btn-add-cart', function (e) {
  e.preventDefault();

  let btn = $(this);
  let productId = btn.data('id');
  let quantity = btn.data('quantity') || 1;
  let year = btn.data('year') || 1;

  if (!productId) return;

  // tránh spam click
  if (btn.prop('disabled')) return;
  btn.prop('disabled', true);

  $.ajax({
    url: '/ajax.php',
    type: 'POST',
    dataType: 'json',
    data: {
      op: 'cart',
      action: 'add',
      product_id: productId,
      quantity: quantity,
      year: year,
      csrf_token: window.csrfToken
    },
    success: function (res) {
      if (res && res.success) {
        $('.cart-count').text(res.total);
        alert(res.message || 'Đã thêm vào giỏ hàng');
      } else {
        alert(res?.message || 'Có lỗi xảy ra');
      }
    },
    error: function () {
      alert('Không thể kết nối server');
    },
    complete: function () {
      btn.prop('disabled', false);
    }
  });
});

function formatMoney(n) {
  return Number(n).toLocaleString('vi-VN') + ' VNĐ';
}
//  PRICE UI 
function updatePriceUI(item) {
  let qty = parseInt(item.find('.qtyInput').val()) || 1;

  let select = item.find('.yearSelect');
  let year = parseInt(select.val());

  let price1Year = parseFloat(select.attr('data-price-1'));
  let priceYear = parseFloat(select.find(':selected').attr('data-price'));

  if (!price1Year || !priceYear) return;

  let currentPrice = priceYear * qty;
  let originalPrice = price1Year * year * qty;
  let savePrice = originalPrice - currentPrice;

  let originalEl = item.find('.originalPrice');
  let saveWrap = item.find('.checkout-right__save p');
  let saveEl = item.find('.savePrice');

  // current price
  item.find('.currentPrice').text(formatMoney(currentPrice));

  // year label
  item.find('.yearLabel').text(year + ' năm');

  // save logic
  if (savePrice > 0) {
    originalEl.text(formatMoney(originalPrice)).removeClass('hidden');
    saveEl.text(formatMoney(savePrice));
    saveWrap.removeClass('hidden');
  } else {
    originalEl.addClass('hidden');
    saveWrap.addClass('hidden');
  }
}

// Update summary
function updateSummary() {
  let totalQty = 0;
  let subtotal = 0;


  $('.checkout-right__item').each(function () {
    let item = $(this);

    let qty = parseInt(item.find('.qtyInput').val()) || 1;

    let select = item.find('.yearSelect');
    let priceYear = parseFloat(select.find(':selected').attr('data-price')) || 0;

    let itemTotal = priceYear * qty;

    totalQty += qty;
    subtotal += itemTotal;
  });

  let vatRate = parseFloat($('.summary-content').attr('data-vat')) || 0;

  let vat = Math.round(subtotal * vatRate);
  let total = subtotal + vat;

  // update UI
  $('.summary-qty').text(totalQty);
  $('.summary-subtotal').text(formatMoney(subtotal));
  $('.summary-vat').text(formatMoney(vat));
  $('.summary-total-final').text(formatMoney(total));
  $('.summary-final').text(formatMoney(total));
}


//  DEBOUNCE 
let updateTimeouts = {};

function debounceUpdate(item, key, newQty, oldQty) {
  if (updateTimeouts[key]) {
    clearTimeout(updateTimeouts[key]);
  }

  updateTimeouts[key] = setTimeout(function () {
    updateCart(item, key, newQty, oldQty);
  }, 400);
}


//  UPDATE QUANTITY 
$(document).on('click', '.btn-plus, .btn-minus', function () {
  let item = $(this).closest('.checkout-right__item');
  let wrap = item.find('.product-count');
  wrap.addClass('loading');
  let input = wrap.find('.qtyInput');
  let key = wrap.data('key');

  if (!key) return;

  let oldQty = parseInt(input.val()) || 1;
  let newQty = $(this).hasClass('btn-plus') ? oldQty + 1 : Math.max(1, oldQty - 1);

  if (newQty > 100) {
    newQty = 100;
    alert('Số lượng tối đa là 100');
  }

  input.val(newQty);
  updatePriceUI(item);
  updateSummary();

  // debounce API với rollback nếu fail
  debounceUpdate(wrap, key, newQty, oldQty);
});


// UPDATE INPUT
$(document).on('change', '.qtyInput', function () {
  let item = $(this).closest('.checkout-right__item');
  let wrap = item.find('.product-count');
  let input = $(this);
  let key = wrap.data('key');

  let oldQty = parseInt(input.val()) || 1;

  let newQty = parseInt(input.val()) || 1;
  if (newQty < 1) newQty = 1;
  if (newQty > 100) {
    newQty = 100;
    alert('Số lượng tối đa là 100');
  }

  input.val(newQty);

  updatePriceUI(item);
  updateSummary();

  debounceUpdate(wrap, key, newQty, oldQty);
});


//CHANGE YEAR 
$(document).on('change', '.yearSelect', function () {
  let item = $(this).closest('.checkout-right__item');
  let wrap = item.find('.product-count');
  let productId = wrap.data('product-id');
  let year = $(this).val();

  wrap.addClass('loading');

  updatePriceUI(item);
  updateSummary();

  $.ajax({
    url: '/ajax.php',
    type: 'POST',
    dataType: 'json',
    data: {
      op: 'cart',
      action: 'update_year',
      product_id: productId,
      year: year,
      old_year: item.data('year'),
      csrf_token: window.csrfToken
    },
    success: function (res) {
      if (res && res.success) {
        $('.cart-count').text(res.total);
        item.remove();
        location.reload();
      } else {
        alert(res?.message || 'Cập nhật thất bại');
      }
    },
    error: function () {
      alert('Không thể kết nối server');
    },
    complete: function () {
      wrap.removeClass('loading');
    }
  });
});
let currentRequests = {};

// UPDATE CART
function updateCart(item, key, newQty, oldQty) {
  let input = item.find('.qtyInput');
  let year = item.closest('.checkout-right__item').find('.yearSelect').val();
  let productId = item.data('product-id');
  if (currentRequests[key]) {
    currentRequests[key].abort();
  }

  currentRequests[key] = $.ajax({
    url: '/ajax.php',
    type: 'POST',
    dataType: 'json',
    data: {
      op: 'cart',
      action: 'update',
      product_id: productId,
      quantity: newQty,
      year: year,
      csrf_token: window.csrfToken
    },
    success: function (res) {
      if (res && res.success) {
        $('.cart-count').text(res.total);
      } else {
        input.val(oldQty);
        updatePriceUI(item.closest('.checkout-right__item'));
        updateSummary();
      }
    },
    error: function () {
      input.val(oldQty);
      updatePriceUI(item.closest('.checkout-right__item'));
      updateSummary();
    },
    complete: function () {
      item.removeClass('loading');
    }
  });
}

//  REMOVE CART 
$(document).on('click', '.btn-remove', function () {
  if (!confirm('Bạn muốn xóa sản phẩm khỏi giỏ hàng ?')) return;

  let item = $(this).closest('.checkout-right__item');
  let productId = item.data('product-id');
  let year = item.data('year');

  $.ajax({
    url: '/ajax.php',
    type: 'POST',
    dataType: 'json',
    data: {
      op: 'cart',
      action: 'remove',
      product_id: productId,
      year: year,
      csrf_token: window.csrfToken
    },
    success: function (res) {
      if (res.success) {
        item.remove();
        $('.cart-count').text(res.total);
        updateSummary();
         if (res.total == 0) {
          window.location.href = '/';
        }
      }
    }
  });
});

//  INIT
$(document).ready(function () {
  $('.checkout-right__item').each(function () {
    updatePriceUI($(this));
  });
  updateSummary();
});

// select2
$(document).ready(function () {
  if ($.fn.select2 && $(".js-example-tags").length) {
      $(".js-example-tags").select2({
      tags: false,
      width: '100%', // hoặc '100%'
    });
  }
});

// Địa chỉ - Tỉnh thành phố - Quận huyện - Phường xã Form OrderInfo
$(document).ready(function () {
    const $country = $('#countrySelect');
    const $city = $('#citySelect');
    const $ward = $('#wardsSelect');

    const $areas = $('.areas__container');
    const $wards = $('.wards__container');

    let currentRequest = null;

    function handleCountryChange() {
        if ($country.val() === 'VNM') {
            $areas.addClass('active');
        } else {
            $areas.removeClass('active');
            $wards.removeClass('active');

            $city.val(null).trigger('change');
            $ward.html('<option value="">Chọn Phường/Xã</option>');
            $ward.val(null).trigger('change');
        }
    }

    function handleCityChange() {
        const areaId = $city.val();

        $ward.html('<option value="">Chọn Phường/Xã</option>');
        $wards.removeClass('active');

        if (!areaId) return;

        $ward.html('<option value="">Đang tải...</option>');
        $ward.prop('disabled', true);

        if (currentRequest) currentRequest.abort();

        currentRequest = $.ajax({
            url: "/ajax.php",
            method: 'POST',
            dataType: 'json',
            data: { 
                area_id: areaId,
                op: 'load_ward'
            },

            success: function (res) {
                $ward.html('<option value="">Chọn Phường/Xã</option>');

                if (res && res.length) {
                    res.forEach(w => {
                        $ward.append(
                            `<option value="${w.id}">${w.name}</option>`
                        );
                    });

                    $wards.addClass('active');
                }

                $ward.prop('disabled', false);
                $ward.trigger('change.select2');
            },

            error: function () {
                console.error('Load wards failed');
                $ward.html('<option value="">Không tải được dữ liệu</option>');
                $ward.prop('disabled', false);
            }
        });
    }

    $country.on('change', handleCountryChange);
    $city.on('change', handleCityChange);

    handleCountryChange();
});

// Validate form order info
function validateBillingField(input) {
  const group = input.closest(".form-group, .flex");
  const error = group?.querySelector(".error-msg");
  let message = "";

  const value = input.value.trim();

  // REQUIRED
  if (input.hasAttribute("required") && !value) {
    message = input.dataset.msg || "Vui lòng không để trống";
  }

  // MIN LENGTH
  if (!message && input.hasAttribute("minlength")) {
    const min = +input.getAttribute("minlength");
    if (value.length < min) {
      message = input.dataset.msg || `Tối thiểu ${min} ký tự`;
    }
  }

  // MAX LENGTH
  if (!message && input.hasAttribute("maxlength")) {
    const max = +input.getAttribute("maxlength");
    if (value.length > max) {
      message = input.dataset.msg || `Tối đa ${max} ký tự`;
    }
  }

  // EMAIL
  if (!message && input.type === "email" && value) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(value)) {
      message = "Email không hợp lệ";
    }
  }

  // PHONE (chuẩn theo PHP)
  if (!message && input.name === "phone" && value) {
    if (!/^(0|\+84)[0-9]{9}$/.test(value)) {
      message = "Số điện thoại phải bắt đầu bằng 0 hoặc +84 và đủ 10 số";
    }
  }

  // PATTERN
  if (!message && input.pattern && value) {
    const regex = new RegExp(input.pattern);
    if (!regex.test(value)) {
      message = input.dataset.msg || "Giá trị không hợp lệ";
    }
  }

  // UI
  if (group) group.classList.toggle("error", !!message);
  if (error) error.textContent = message;

  return !message;
}

$(document).on(
  "input blur",
  ".js-validate-form[data-form='billing'] input, .js-validate-form[data-form='billing'] select",
  function () {
    validateBillingField(this);
  }
);

$(".js-validate-form[data-form='billing']").on("submit", function (e) {
  let isValid = true;

  $(this).find("input, select").each(function () {
    if (!validateBillingField(this)) {
      isValid = false;
    }
  });

  if (!isValid) e.preventDefault();
});

