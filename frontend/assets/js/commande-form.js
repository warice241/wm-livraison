(function () {
  const form = document.getElementById('commande-form');
  const feedback = document.getElementById('form-feedback');
  const query = new URLSearchParams(window.location.search);
  const orderId = query.get('id');

  function showError(error) {
    feedback.textContent = error.message;

    Object.entries(error.fields || {}).forEach(function ([name, message]) {
      const input = form.elements.namedItem(name);
      if (input) {
        input.setCustomValidity(message);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', async function () {
    const user = await window.WMUI.initializeAppPage();
    if (!user) {
      return;
    }

    if (orderId !== null) {
      if (!/^[1-9]\d*$/.test(orderId)) {
        feedback.textContent = 'Identifiant de commande invalide.';
        return;
      }

      try {
        const result = await window.WMApi.get(`commandes/${encodeURIComponent(orderId)}`);
        const order = result.commande;
        ['nom_client', 'telephone', 'lieu_depart', 'lieu_arrivee', 'description', 'prix']
          .forEach(function (name) {
            form.elements.namedItem(name).value = order[name];
          });
        document.getElementById('form-title').textContent = 'Modifier la commande';
        form.querySelector('button[type="submit"]').textContent = 'Enregistrer les modifications';
        document.title = 'Modifier la commande — WM Livraison';
      } catch (error) {
        feedback.textContent = error.message;
      }
    }
  });

  form.addEventListener('input', function (event) {
    if (event.target instanceof HTMLElement && 'setCustomValidity' in event.target) {
      event.target.setCustomValidity('');
    }
  });

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    feedback.textContent = '';

    if (!form.reportValidity()) {
      return;
    }

    const button = form.querySelector('button[type="submit"]');
    const payload = Object.fromEntries(new FormData(form).entries());
    button.disabled = true;

    try {
      const result = orderId
        ? await window.WMApi.put(`commandes/${encodeURIComponent(orderId)}`, payload)
        : await window.WMApi.post('commandes', payload);
      window.location.assign(`pages/commande-detail.html?id=${encodeURIComponent(result.commande.id)}`);
    } catch (error) {
      showError(error);
    } finally {
      button.disabled = false;
    }
  });
}());
