(function () {
  const form = document.getElementById('auth-form');
  const feedback = document.getElementById('form-feedback');

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    feedback.textContent = '';

    if (!form.reportValidity()) {
      return;
    }

    const submitButton = form.querySelector('button[type="submit"]');
    const formData = new FormData(form);
    const payload = Object.fromEntries(formData.entries());
    submitButton.disabled = true;

    try {
      await window.WMApi.getCsrfToken();
      const route = form.dataset.mode === 'register' ? 'register' : 'login';
      await window.WMApi.post(route, payload);
      window.location.assign('./');
    } catch (error) {
      feedback.textContent = error.message;

      Object.entries(error.fields || {}).forEach(function ([name, message]) {
        const input = form.elements.namedItem(name);
        if (input) {
          input.setCustomValidity(message);
        }
      });
    } finally {
      submitButton.disabled = false;
    }
  });

  form.addEventListener('input', function (event) {
    if (event.target instanceof HTMLInputElement) {
      event.target.setCustomValidity('');
    }
  });
}());
