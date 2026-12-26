(function () {
  const statuses = ['En attente', 'En cours', 'Livrée', 'Annulée'];
  let orders = [];

  function addCell(row, value) {
    const cell = document.createElement('td');
    cell.textContent = value;
    row.appendChild(cell);
    return cell;
  }

  function createOrderRow(order) {
    const row = document.createElement('tr');
    const client = document.createElement('a');
    client.className = 'table-link';
    client.href = `pages/commande-detail.html?id=${encodeURIComponent(order.id)}`;
    client.textContent = order.nom_client;
    const clientCell = document.createElement('td');
    clientCell.appendChild(client);
    row.appendChild(clientCell);

    addCell(row, order.telephone);
    addCell(row, `${order.lieu_depart} → ${order.lieu_arrivee}`);

    const statusCell = document.createElement('td');
    const statusSelect = document.createElement('select');
    statusSelect.className = 'status-select';
    statusSelect.setAttribute('aria-label', `Statut de la commande ${order.nom_client}`);
    statuses.forEach(function (status) {
      const option = document.createElement('option');
      option.value = status;
      option.textContent = status;
      statusSelect.appendChild(option);
    });
    statusSelect.value = order.statut;
    statusCell.appendChild(statusSelect);
    row.appendChild(statusCell);

    addCell(row, window.WMUI.formatPrice(order.prix));
    addCell(row, window.WMUI.formatDate(order.date_creation));

    const actions = document.createElement('td');
    actions.className = 'row-actions';
    const detailLink = document.createElement('a');
    detailLink.className = 'small-action';
    detailLink.href = `pages/commande-detail.html?id=${encodeURIComponent(order.id)}`;
    detailLink.textContent = 'Détail';
    const editLink = document.createElement('a');
    editLink.className = 'small-action';
    editLink.href = `pages/commande-form.html?id=${encodeURIComponent(order.id)}`;
    editLink.textContent = 'Modifier';
    const deleteButton = document.createElement('button');
    deleteButton.className = 'small-action action-danger';
    deleteButton.type = 'button';
    deleteButton.textContent = 'Supprimer';
    actions.append(detailLink, editLink, deleteButton);
    row.appendChild(actions);

    statusSelect.addEventListener('change', async function () {
      statusSelect.disabled = true;
      try {
        await window.WMApi.patch(`commandes/${encodeURIComponent(order.id)}/statut`, {
          statut: statusSelect.value
        });
        order.statut = statusSelect.value;
        window.WMUI.showFeedback('Le statut de la commande a été mis à jour.', false);
      } catch (error) {
        statusSelect.value = order.statut;
        window.WMUI.showFeedback(error.message, true);
      } finally {
        statusSelect.disabled = false;
      }
    });

    deleteButton.addEventListener('click', async function () {
      if (!window.confirm(`Supprimer la commande de ${order.nom_client} ?`)) {
        return;
      }

      deleteButton.disabled = true;
      try {
        await window.WMApi.delete(`commandes/${encodeURIComponent(order.id)}`);
        orders = orders.filter(function (item) {
          return String(item.id) !== String(order.id);
        });
        renderOrders();
        window.WMUI.showFeedback('La commande a été supprimée.', false);
      } catch (error) {
        window.WMUI.showFeedback(error.message, true);
        deleteButton.disabled = false;
      }
    });

    return row;
  }

  function renderOrders() {
    const body = document.getElementById('orders-list');
    body.replaceChildren();
    document.getElementById('order-count').textContent =
      `${orders.length} commande${orders.length > 1 ? 's' : ''}`;

    if (orders.length === 0) {
      const row = document.createElement('tr');
      const cell = document.createElement('td');
      cell.colSpan = 7;
      cell.className = 'table-message';
      cell.textContent = 'Aucune commande enregistrée. Ajoutez votre première livraison.';
      row.appendChild(cell);
      body.appendChild(row);
      return;
    }

    orders.forEach(function (order) {
      body.appendChild(createOrderRow(order));
    });
  }

  document.addEventListener('DOMContentLoaded', async function () {
    const user = await window.WMUI.initializeAppPage();
    if (!user) {
      return;
    }

    try {
      const result = await window.WMApi.get('commandes');
      orders = result.commandes;
      renderOrders();
    } catch (error) {
      window.WMUI.showFeedback(error.message, true);
    }
  });
}());
