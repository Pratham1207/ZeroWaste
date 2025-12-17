document.addEventListener("DOMContentLoaded", function () {
  // -------------------- REGISTER FORM --------------------
  const registerForm = document.getElementById("registerForm");
  if (registerForm) {
    const firstName = registerForm.querySelector("[name='firstName']");
    const lastName = registerForm.querySelector("[name='lastName']");
    const contact = registerForm.querySelector("[name='contactNo']");
    const email = registerForm.querySelector("[name='email']");
    const role = registerForm.querySelector("[name='role']");
    const password = registerForm.querySelector("[name='password']");
    const confirmPassword = registerForm.querySelector(
      "[name='confirmpassword']"
    );

    function showError(id, msg) {
      document.getElementById(id).textContent = msg;
    }
    function clearError(id) {
      document.getElementById(id).textContent = "";
    }

    firstName.addEventListener("blur", () => {
      if (firstName.value.trim() === "")
        showError("fnameError", "⚠️ First name required");
      else if (!/^[A-Za-z]+$/.test(firstName.value))
        showError("fnameError", "⚠️ Only alphabets allowed");
      else clearError("fnameError");
    });

    lastName.addEventListener("blur", () => {
      if (lastName.value.trim() === "")
        showError("lnameError", "⚠️ Last name required");
      else if (!/^[A-Za-z]+$/.test(lastName.value))
        showError("lnameError", "⚠️ Only alphabets allowed");
      else clearError("lnameError");
    });

    contact.addEventListener("blur", () => {
      if (contact.value.trim() === "")
        showError("contactError", "⚠️ Contact required");
      else if (!/^[6-9][0-9]{9}$/.test(contact.value))
        showError("contactError", "⚠️ Must be 10 digits starting with 6-9");
      else clearError("contactError");
    });

    email.addEventListener("blur", async () => {
      if (email.value.trim() === "") {
        showError("emailError", "⚠️ Email required");
        return;
      } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
        showError("emailError", "⚠️ Invalid email format");
        return;
      }
    });

    role.addEventListener("blur", () => {
      role.value === ""
        ? showError("roleError", "⚠️ Role is required")
        : clearError("roleError");
    });

    password.addEventListener("blur", () => {
      if (password.value.trim() === "")
        showError("passwordError", "⚠️ Password required");
      else if (password.value.length < 8)
        showError("passwordError", "⚠️ Minimum 8 characters required");
      else clearError("passwordError");
    });

    confirmPassword.addEventListener("blur", () => {
      if (confirmPassword.value.trim() === "")
        showError("cpasswordError", "⚠️ Confirm your password");
      else if (confirmPassword.value !== password.value)
        showError("cpasswordError", "⚠️ Passwords do not match");
      else clearError("cpasswordError");
    });

    // ----- On form submit -----
    registerForm.addEventListener("submit", async (e) => {
      e.preventDefault();

      // final empty field check
      if (
        !firstName.value ||
        !lastName.value ||
        !contact.value ||
        !email.value ||
        !role.value ||
        !password.value ||
        !confirmPassword.value
      ) {
        showError("formError", "⚠️ All fields are required");
        return;
      }

      let formData = new FormData(registerForm);
      let res = await fetch("register-process.php", {
        method: "POST",
        body: formData,
      });
      let result = await res.json();

      if (result.status === "success") {
        // Store message in session and redirect
        sessionStorage.setItem('registrationMessage', result.message);
        window.location.href = "email_verification.php";
      } else {
        alert(result.message);
      }
    });
  }

  // -------------------- LOGIN FORM --------------------
  const loginForm = document.getElementById("loginForm");
  if (loginForm) {
    const loginEmail = loginForm.querySelector("[name='email']");
    const loginPassword = loginForm.querySelector("[name='password']");

    loginEmail.addEventListener("blur", () => {
      if (!loginEmail.value) showError("emailError", "⚠️ Email required");
      else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(loginEmail.value))
        showError("emailError", "⚠️ Invalid email");
      else clearError("emailError");
    });

    loginPassword.addEventListener("blur", () => {
      if (!loginPassword.value)
        showError("passwordError", "⚠️ Password required");
      else if (loginPassword.value.length < 8)
        showError("passwordError", "⚠️ Minimum 8 characters");
      else clearError("passwordError");
    });

    loginForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      document
        .querySelectorAll("#loginForm .error")
        .forEach((el) => (el.textContent = ""));

      if (!loginEmail.value || !loginPassword.value) {
        if (!loginEmail.value) showError("emailError", "⚠️ Email required");
        if (!loginPassword.value)
          showError("passwordError", "⚠️ Password required");
        return;
      }

      const formData = new FormData(loginForm);
      const res = await fetch("login-process.php", {
        method: "POST",
        body: formData,
      });
      const result = await res.json();

      if (result.status === "success") {
        alert(result.message);

        window.location.href = "index.php";
      } else {
        alert(result.message);
      }
    });
  }
});
