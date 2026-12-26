(function () {
  const orderId = new URLSearchParams(window.location.search).get('id');
  const feedback = document.getElementById('page-feedback');
  let order = null;

  function setText(id, value) {
    document.getElementById(id).textContent = value;
  }

  document.addEventListener('DOMContentLoaded', async function () {
    const user = await window.WMUI.initializeAppPage();
    if (!user) {
      return;
    }

    if (!orderId || !/^[1-9]\d*$/.test(orderId)) {
      feedback.textContent = 'Identifiant de commande invalide.';
      feedback.classList.add('feedback-error');
      return;
    }

    try {
      const result = await window.WMApi.get(`commandes/${encodeURIComponent(orderId)}`);
      order = result.commande;
      setText('order-reference', `Commande #${order.id}`);
      setText('detail-client', order.nom_client);
      setText('detail-phone', order.telephone);
      setText('detail-start', order.lieu_depart);
      setText('detail-destination', order.lieu_arrivee);
      setText('detail-price', window.WMUI.formatPrice(order.prix));
      setText('detail-date', window.WMUI.formatDate(order.date_creation));
      setText('detail-description', order.description);
      document.getElementById('detail-status').value = order.statut;
      document.getElementById('edit-order').href =
        `pages/commande-form.html?id=${encodeURIComponent(order.id)}`;
    } catch (error) {
      feedback.textContent = error.message;
      feedback.classList.add('feedback-error');
    }
  });

  document.getElementById('save-status').addEventListener('click', async function () {
    if (!order) {
      return;
    }

    const button = this;
    const status = document.getElementById('detail-status').value;
    button.disabled = true;

    try {
      const result = await window.WMApi.patch(
        `commandes/${encodeURIComponent(order.id)}/statut`,
        { statut: status }
      );
      order = result.commande;
      window.WMUI.showFeedback('Le statut de la commande a été mis à jour.', false);
    } catch (error) {
      window.WMUI.showFeedback(error.message, true);
    } finally {
      button.disabled = false;
    }
  });
}());
