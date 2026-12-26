(function () {
  const statusClasses = {
    'En attente': 'status-pending',
    'En cours': 'status-progress',
    'Livrée': 'status-delivered',
    'Annulée': 'status-cancelled'
  };

  function showFeedback(message, isError) {
    const feedback = document.getElementById('page-feedback');

    if (!feedback) {
      return;
    }

    feedback.textContent = message || '';
    feedback.classList.toggle('feedback-error', Boolean(isError));
  }

  function mountLayout(user) {
    const sidebar = document.getElementById('sidebar');
    const topbar = document.getElementById('topbar');
    const activePage = document.body.dataset.page;
    const title = document.body.dataset.title || 'WM Livraison';

    sidebar.innerHTML = `
      <a class="brand" href="./"><span class="brand-mark">WM</span><span>WM <b>Livraison</b></span></a>
      <p class="nav-label">MENU PRINCIPAL</p>
      <nav class="side-nav" aria-label="Navigation principale">
        <a class="nav-link ${activePage === 'dashboard' ? 'active' : ''}" href="./"><span class="nav-icon">▦</span>Tableau de bord</a>
        <a class="nav-link ${activePage === 'commandes' ? 'active' : ''}" href="pages/commandes.html"><span class="nav-icon">▤</span>Commandes</a>
        <a class="nav-link" href="pages/commande-form.html"><span class="nav-icon">＋</span>Nouvelle commande</a>
      </nav>
      <div class="sidebar-bottom">
        <div class="sidebar-help"><span class="help-icon">i</span><span><b>Besoin d'aide ?</b><small>Gérez vos livraisons en toute simplicité.</small></span></div>
        <button class="nav-link logout-button" id="logout-button" type="button"><span class="nav-icon">↪</span>Déconnexion</button>
      </div>`;

    topbar.innerHTML = `
      <div class="mobile-brand"><span class="brand-mark">WM</span><b>WM Livraison</b></div>
      <div class="topbar-title">${title}</div>
      <div class="user-profile"><span class="avatar" aria-hidden="true"></span><span><b class="user-name"></b><small>Compte client</small></span></div>`;
    topbar.querySelector('.user-name').textContent = user.nom;

    document.getElementById('logout-button').addEventListener('click', async function () {
      this.disabled = true;
      try {
        await window.WMApi.post('logout', {});
        window.location.assign('pages/connexion.html');
      } catch (error) {
        showFeedback(error.message, true);
        this.disabled = false;
      }
    });
  }

  async function initializeAppPage() {
    try {
      const result = await window.WMApi.get('me');
      await window.WMApi.getCsrfToken();
      mountLayout(result.user);
      return result.user;
    } catch (error) {
      if (error.status === 401) {
        window.location.replace('pages/connexion.html');
        return null;
      }

      showFeedback(error.message, true);
      return null;
    }
  }

  function createStatusBadge(status) {
    const badge = document.createElement('span');
    badge.className = `status-badge ${statusClasses[status] || ''}`;
    badge.textContent = status;
    return badge;
  }

  function formatPrice(price) {
    return new Intl.NumberFormat('fr-GA', {
      style: 'currency',
      currency: 'XAF'
    }).format(Number(price));
  }

  function formatDate(date) {
    const value = new Date(`${date.replace(' ', 'T')}+01:00`);

    if (Number.isNaN(value.getTime())) {
      return '—';
    }

    return new Intl.DateTimeFormat('fr-GA', {
      timeZone: 'Africa/Libreville',
      day: '2-digit',
      month: 'short',
      year: 'numeric'
    }).format(value);
  }

  window.WMUI = {
    showFeedback: showFeedback,
    initializeAppPage: initializeAppPage,
    createStatusBadge: createStatusBadge,
    formatPrice: formatPrice,
    formatDate: formatDate
  };
}());
