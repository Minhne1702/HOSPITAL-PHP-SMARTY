document.addEventListener("DOMContentLoaded", function () {
  //Đăng nhập bằng password
 
  var form = document.getElementById("clinic-login-form");
  if (form) {
    form.addEventListener("submit", function (event) {
      event.preventDefault();

      var username = form.querySelector('input[name="username"]').value.trim();
      var password = form.querySelector('input[name="password"]').value.trim();

      if (username === "" || password === "") {
        alert("Vui lòng nhập đầy đủ thông tin.");
        return;
      }

      var data = new URLSearchParams();
      data.append("op", "clinic_login");
      data.append("username", username);
      data.append("password", password);

      fetch("/ajax.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: data.toString(),
      })
        .then(function (response) {
          return response.json();
        })
        .then(function (result) {
          if (result.success) {
            window.location.href = result.redirect || "/dashboard";
          } else {
            alert(result.message);
          }
        })
        .catch(function () {
          alert("Lỗi hệ thống.");
        });
    });
  }

  //Đăng nhập bằng OTP
  var otpForm = document.getElementById("clinic-otp-form");

  if (otpForm) {
    var otpSent = false;
    var canResendOtp = true;
    var countdown = 60;
    var timer = null;

    var btnOtp = document.getElementById("btn_login_otp_action");
    var btnResendOtp = document.getElementById("btn_resend_login_otp");
    var otpCodeGroup = document.getElementById("otp-code-group");
    var countdownText = document.getElementById("otp-countdown-text");

    otpForm.onsubmit = function (event) {
      event.preventDefault();

      var login = document.getElementById("otp_login").value.trim();
      var otpCode = document.getElementById("otp_code").value.trim();

      if (login === "") {
        alert("Vui lòng nhập email hoặc số điện thoại.");
        return;
      }

      if (otpSent === false) {
        var dataSend = new URLSearchParams();
        dataSend.append("action", "send");
        dataSend.append("login", login);

        fetch("/ajax.php?op=clinic_login_otp", {
          method: "POST",
          headers: {
            "Content-Type": "application/x-www-form-urlencoded",
          },
          body: dataSend.toString(),
        })
          .then(function (res) {
            return res.json();
          })
          .then(function (result) {
            if (result.success) {
              otpSent = true;
              canResendOtp = false;
              countdown = 60;

              otpCodeGroup.style.display = "block";
              btnOtp.textContent = "Xác nhận đăng nhập";

              btnResendOtp.style.display = "none";
              countdownText.style.display = "inline";
              countdownText.textContent = "Gửi lại sau " + countdown + "s";

              timer = setInterval(function () {
                countdown--;
                countdownText.textContent = "Gửi lại sau " + countdown + "s";

                if (countdown <= 0) {
                  clearInterval(timer);
                  canResendOtp = true;
                  countdownText.style.display = "none";
                  btnResendOtp.style.display = "inline";
                }
              }, 1000);
            } else {
              alert(result.message);
            }
          });

        return;
      }

      if (otpCode === "") {
        alert("Vui lòng nhập mã OTP.");
        return;
      }

      var dataVerify = new URLSearchParams();
      dataVerify.append("action", "verify");
      dataVerify.append("otp_code", otpCode);

      fetch("/ajax.php?op=clinic_login_otp", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: dataVerify.toString(),
      })
        .then(function (res) {
          return res.json();
        })
        .then(function (result) {
          if (result.success) {
            window.location.href = result.redirect || "/dashboard";
          } else {
            alert(result.message);
          }
        });
    };

    btnResendOtp.onclick = function () {
      var login = document.getElementById("otp_login").value.trim();

      if (login === "") {
        alert("Vui lòng nhập email hoặc số điện thoại.");
        return;
      }

      if (canResendOtp === false) {
        return;
      }

      var dataResend = new URLSearchParams();
      dataResend.append("action", "send");
      dataResend.append("login", login);

      fetch("/ajax.php?op=clinic_login_otp", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: dataResend.toString(),
      })
        .then(function (res) {
          return res.json();
        })
        .then(function (result) {
          if (result.success) {
            canResendOtp = false;
            countdown = 60;

            btnResendOtp.style.display = "none";
            countdownText.style.display = "inline";
            countdownText.textContent = "Gửi lại sau " + countdown + "s";

            timer = setInterval(function () {
              countdown--;
              countdownText.textContent = "Gửi lại sau " + countdown + "s";

              if (countdown <= 0) {
                clearInterval(timer);
                canResendOtp = true;
                countdownText.style.display = "none";
                btnResendOtp.style.display = "inline";
              }
            }, 1000);
          } else {
            alert(result.message);
          }
        });
    };
  }

  // Quên mật khẩu
  var forgotForm = document.getElementById("clinic-forgot-form");

  if (forgotForm) {
    forgotForm.onsubmit = function (event) {
      event.preventDefault();

      var email = document.getElementById("forgot_email").value.trim();

      if (email === "") {
        alert("Vui lòng nhập email.");
        return;
      }

      var data = new URLSearchParams();
      data.append("email", email);

      fetch("/ajax.php?op=clinic_forgot_password", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: data.toString(),
      })
        .then(function (res) {
          return res.json();
        })
        .then(function (result) {
          if (result.success) {
            window.location.href = result.redirect || "/login";
          } else {
            alert(result.message);
          }
        })
        .catch(function () {
          alert("Lỗi hệ thống.");
        });
    };
  }

  // Đăng ký tài khoản
  var registerForm = document.getElementById("register_form");

  if (registerForm) {
    var btnSendOtp = document.getElementById("btn_send_otp");
    var btnRegister = document.getElementById("btn_register");
    var otpGroup = document.getElementById("otp_group");
    var btnResendOtp = document.getElementById("btn_resend_otp");
    var timerText = document.getElementById("timer");

    var countdownRegister = 60;
    var timerRegister = null;

    btnSendOtp.onclick = function () {
      var email = document.getElementById("email_reg").value.trim();
      var phone = registerForm
        .querySelector('input[name="phone"]')
        .value.trim();

      if (email === "" || phone === "") {
        alert("Vui lòng nhập email và số điện thoại.");
        return;
      }

      var data = new URLSearchParams();
      data.append("action", "send_otp");
      data.append("email", email);
      data.append("phone", phone);

      fetch("/ajax.php?op=clinic_signin", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: data.toString(),
      })
        .then(function (res) {
          return res.json();
        })
        .then(function (result) {
          if (result.success) {
            otpGroup.classList.remove("otp-group-hidden");
            otpGroup.style.display = "block";
            btnRegister.disabled = false;

            btnSendOtp.disabled = true;
            btnResendOtp.disabled = true;

            countdownRegister = 60;
            timerText.textContent = "(" + countdownRegister + "s)";

            timerRegister = setInterval(function () {
              countdownRegister--;
              timerText.textContent = "(" + countdownRegister + "s)";

              if (countdownRegister <= 0) {
                clearInterval(timerRegister);
                btnSendOtp.disabled = false;
                btnResendOtp.disabled = false;
                timerText.textContent = "";
              }
            }, 1000);
          } else {
            alert(result.message);
          }
        });
    };

    btnResendOtp.onclick = function () {
      btnSendOtp.click();
    };

    registerForm.onsubmit = function (event) {
      event.preventDefault();

      var data = new URLSearchParams();

      data.append("action", "create");
      data.append("full_name",registerForm.querySelector('input[name="full_name"]').value.trim());
      data.append("phone",registerForm.querySelector('input[name="phone"]').value.trim());
      data.append("email", document.getElementById("email_reg").value.trim());
      data.append("otp", document.getElementById("otp_reg").value.trim());
      data.append("birthday",registerForm.querySelector('input[name="birthday"]').value.trim());
      data.append("gender",registerForm.querySelector('select[name="gender"]').value);
      data.append("password",registerForm.querySelector('input[name="password"]').value);
      data.append("confirm_password",registerForm.querySelector('input[name="confirm_password"]').value);
      data.append("agree", registerForm.querySelector('input[name="agree"]')?.checked ? "1" : "");

      fetch("/ajax.php?op=clinic_signin", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: data.toString(),
      })
        .then(function (res) {
          return res.json();
        })
        .then(function (result) {
          if (result.success) {
            window.location.href = result.redirect || "/login";
          } else {
            alert(result.message);
          }
        });
    };
  }
});