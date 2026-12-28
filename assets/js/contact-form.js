(function () {
  "use strict";

  const forms = document.querySelectorAll(".php-email-form");

  forms.forEach(function (form) {
    form.addEventListener("submit", function (event) {
      event.preventDefault();

      const action = form.getAttribute("action");
      const loading = form.querySelector(".loading");
      const errorMessage = form.querySelector(".error-message");
      const sentMessage = form.querySelector(".sent-message");

      if (!action) {
        displayError(form, "The form action property is not set!");
        return;
      }

      loading.classList.add("d-block");
      errorMessage.classList.remove("d-block");
      sentMessage.classList.remove("d-block");

      const formData = new FormData(form);
      const payload = {};
      formData.forEach(function (value, key) {
        payload[key] = value;
      });
      payload._subject = "Pesan baru dari Website Portofolio - " + (payload.subject || "Contact");
      payload._replyto = payload.email || "";
      payload._captcha = "false";
      payload._template = "box";

      fetch(action, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "Accept": "application/json",
          "X-Requested-With": "XMLHttpRequest"
        },
        body: JSON.stringify(payload)
      })
        .then(function (response) {
          return response.text().then(function (text) {
            let data = null;
            try {
              data = JSON.parse(text);
            } catch (e) {
              data = null;
            }
            if (!response.ok) {
              const message = data && (data.message || data.error) ? (data.message || data.error) : (text || response.statusText);
              throw new Error(message);
            }
            return data;
          });
        })
        .then(function (data) {
          loading.classList.remove("d-block");
          if (data && (data.success === "true" || data.success === true || String(data.success).toLowerCase() === "true")) {
            sentMessage.classList.add("d-block");
            form.reset();
          } else {
            const message = data && (data.message || data.error) ? (data.message || data.error) : "Form submission failed.";
            throw new Error(message);
          }
        })
        .catch(function (error) {
          displayError(form, error.message || String(error));
        });
    });
  });

  function displayError(form, error) {
    form.querySelector(".loading").classList.remove("d-block");
    const errorEl = form.querySelector(".error-message");
    errorEl.textContent = error;
    errorEl.classList.add("d-block");
  }
})();
