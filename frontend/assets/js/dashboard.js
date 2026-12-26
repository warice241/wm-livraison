(function () {
  function addCell(row, value) {
    const cell = document.createElement('td');
    cell.textContent = value;
    row.appendChild(cell);
    return cell;
  }

  function renderRecentOrders(orders) {
    const body = document.getElementById('recent-orders');
    body.replaceChildren();

    if (orders.length === 0) {
      const row = document.createElement('tr');
      const cell = document.createElement('td');
      cell.colSpan = 5;
      cell.className = 'table-message';
      cell.textContent = 'Aucune commande pour le moment. Créez votre première livraison.';
      row.appendChild(cell);
      body.appendChild(row);
      return;
    }

    orders.slice(0, 5).forEach(function (order) {
      const row = document.createElement('tr');
      addCell(row, order.nom_client);
      const link = document.createElement('a');
      link.className = 'table-link';
      link.href = `pages/commande-detail.html?id=${encodeURIComponent(order.id)}`;
      link.textContent = `${order.lieu_depart} → ${order.lieu_arrivee}`;
      const routeCell = document.createElement('td');
      routeCell.appendChild(link);
      row.appendChild(routeCell);

      const statusCell = document.createElement('td');
      statusCell.appendChild(window.WMUI.createStatusBadge(order.statut));
      row.appendChild(statusCell);
      addCell(row, window.WMUI.formatPrice(order.prix));
      addCell(row, window.WMUI.formatDate(order.date_creation));
      body.appendChild(row);
    });
  }

  document.addEventListener('DOMContentLoaded', async function () {
    const user = await window.WMUI.initializeAppPage();
    if (!user) {
      return;
    }

    try {
      const results = await Promise.all([
        window.WMApi.get('dashboard'),
        window.WMApi.get('commandes')
      ]);
      const statistics = results[0].statistiques;

      Object.entries(statistics).forEach(function ([name, value]) {
        const element = document.querySelector(`[data-stat="${name}"]`);
        if (element) {
          element.textContent = String(value);
        }
      });

      renderRecentOrders(results[1].commandes);
    } catch (error) {
      window.WMUI.showFeedback(error.message, true);
    }
  });
}());
