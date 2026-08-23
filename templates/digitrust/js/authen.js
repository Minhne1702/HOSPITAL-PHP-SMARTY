function showLoading() {
  $("#loading-overlay").addClass("active");
}

function hideLoading() {
  $("#loading-overlay").removeClass("active");
}

// đăng ký
document.addEventListener("DOMContentLoaded", function () {
  const form = document.querySelector('form[data-form="register"]');
  if (!form) return;

  const $form = $(form);
  const $btn = $form.find("button[type='submit']");
  const defaultBtnText = $btn.text();
  const $errorBox = $(".auth-error");

  function showError(msg) {
    $errorBox.html(`<div class="error-item">${msg}</div>`).show();
  }

  function showSuccess(msg) {
    $errorBox.html(`<div class="success-item">${msg}</div>`).show();
  }

  function clearError() {
    $errorBox.html("").hide();
  }

  function setFieldError(field, message) {
    if (field === "form") {
      showError(message);
      return;
    }

    if (field === "recaptcha") {
      const box = document.querySelector(".captcha-box");
      const err = box?.querySelector(".error-msg");

      if (box) box.classList.add("error");
      if (err) err.textContent = message;

      box?.scrollIntoView({ behavior: "smooth", block: "center" });
      return;
    }

    const input = form.querySelector(`[name="${field}"]`);
    if (!input) {
      showError(message);
      return;
    }

    const group = input.closest(".form-group");
    const error = group?.querySelector(".error-msg");

    if (group) group.classList.add("error");
    if (error) error.textContent = message;

    input.focus();
    input.scrollIntoView({ behavior: "smooth", block: "center" });
  }

  function clearFieldErrors() {
    form.querySelectorAll(".form-group").forEach(group => {
      group.classList.remove("error");
      const err = group.querySelector(".error-msg");
      if (err) err.textContent = "";
    });

    clearError();
    const captchaBox = document.querySelector(".captcha-box");
    if (captchaBox) {
      captchaBox.classList.remove("error");
      const err = captchaBox.querySelector(".error-msg");
      if (err) err.textContent = "";
    }
  }
  form.querySelectorAll("input").forEach(input => {
    input.addEventListener("input", () => {
      const group = input.closest(".form-group");
      const err = group?.querySelector(".error-msg");

      if (group) group.classList.remove("error");
      if (err) err.textContent = "";
    });
  });

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    clearFieldErrors();

    let formData = $form.serialize();

    formData += "&op=register";

    // ===== loading =====
    showLoading();
    $btn.prop("disabled", true).text("Đang đăng ký...");

    $.ajax({
      url: "/ajax.php",
      method: "POST",
      data: formData,
      dataType: "json"
    })
      .done(function (res) {
        if (res && res.success) {
          // showSuccess(res.message || "Đăng ký thành công!");

          form.reset();

          if (res.redirect) {
            setTimeout(() => {
              window.location.href = res.redirect;
            }, 1000); // delay 1s
          }

          if (!res.success && res.field === "recaptcha") {
            if (typeof grecaptcha !== "undefined") {
              grecaptcha.reset();
            }
          }
        } else {
          if (res?.field) {
            setFieldError(res.field, res.message);
          } else {
            showError(res?.message || "Có lỗi xảy ra!");
          }

          if (typeof grecaptcha !== "undefined") {
            grecaptcha.reset();
          }
        }
      })
      .fail(function () {
        showError("Lỗi hệ thống, vui lòng thử lại!");
      })
      .always(function () {
        hideLoading();
        $btn.prop("disabled", false).text(defaultBtnText);
      });
  });
});

// đăng nhập
document.addEventListener("DOMContentLoaded", function () {
  const form = document.querySelector('form[data-form="login"]');
  if (!form) return;

  const $form = $(form);
  const $btn = $form.find("button[type='submit']");
  const defaultBtnText = $btn.text();
  const $errorBox = $(".auth-error");

  function showError(msg) {
    $errorBox.html(`<div class="error-item">${msg}</div>`).show();
  }

  function showSuccess(msg) {
    $errorBox.html(`<div class="success-item">${msg}</div>`).show();
  }

  function clearError() {
    $errorBox.html("").hide();
  }

  function setFieldError(field, message) {
    if (field === "form") {
      showError(message);
      return;
    }

    const input = form.querySelector(`[name="${field}"]`);
    if (!input) {
      showError(message);
      return;
    }

    const group = input.closest(".form-group");
    const error = group?.querySelector(".error-msg");

    if (group) group.classList.add("error");
    if (error) error.textContent = message;

    input.focus();
    input.scrollIntoView({ behavior: "smooth", block: "center" });
  }

  function clearFieldErrors() {
    form.querySelectorAll(".form-group").forEach(group => {
      group.classList.remove("error");
      const err = group.querySelector(".error-msg");
      if (err) err.textContent = "";
    });

    clearError();
  }
  form.querySelectorAll("input").forEach(input => {
    input.addEventListener("input", () => {
      const group = input.closest(".form-group");
      const err = group?.querySelector(".error-msg");

      if (group) group.classList.remove("error");
      if (err) err.textContent = "";
    });
  });

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    clearFieldErrors();

    const username = form.username.value.trim();
    const password = form.password.value.trim();

    // ===== validate =====
    if (!username && !password) {
      setFieldError("form", "Vui lòng nhập tên đăng nhập và mật khẩu");
      return;
    } else if (!username) {
      setFieldError("username", "Vui lòng nhập tên đăng nhập");
      return;
    } else if (!password) {
      setFieldError("password", "Vui lòng nhập mật khẩu");
      return;
    }

    let formData = $form.serialize();
    formData += "&op=login";

    // ===== loading =====
    showLoading();
    $btn.prop("disabled", true).text("Đang đăng nhập...");

    $.ajax({
      url: "/ajax.php",
      method: "POST",
      data: formData,
      dataType: "json"
    })
      .done(function (res) {
        if (res && res.success) {
          if (res.redirect) {
            window.location.href = res.redirect;
          } else {
            location.reload();
          }
        } else {

          if (res?.field === "not_verified") {
              showError(`
                  ${res.message}
                  <br><br>
                  <button type="button" class="btn-resend" data-email="${res.email}">
                      Gửi lại email xác nhận
                  </button>
              `);
              return;
          }

          if (res?.field) {
            setFieldError(res.field, res.message);
          } else {
            showError(res?.message || "Sai tài khoản hoặc mật khẩu!");
          }
        }
      })
      .fail(function () {
        showError("Lỗi hệ thống!");
      })
      .always(function () {
        hideLoading();
        $btn.prop("disabled", false).text(defaultBtnText);
      });
  });
});


// Gửi lại email xác nhận
$(document).on("click", ".btn-resend", function () {

  const $btn = $(this);
  const email = $btn.data("email");

  // loading
  $btn.prop("disabled", true).text("Đang gửi...");

  $.ajax({
    url: "/ajax.php",
    method: "POST",
    data: {
      op: "resend_verify",
      email: email
    },
    dataType: "json"
  })

  .done(function (res) {

    if (res.success) {

      $btn.closest(".error-item").remove();

      $(".auth-error").empty();

      $(".auth-error").html(`
        <div class="success-item">
          ${res.message}
        </div>
      `).show();

    } else {

      showError(res.message);

      $btn.prop("disabled", false).text("Gửi lại email xác nhận");
    }
  })

  .fail(function () {

    showError("Lỗi hệ thống!");

    $btn.prop("disabled", false).text("Gửi lại email xác nhận");
  });

});