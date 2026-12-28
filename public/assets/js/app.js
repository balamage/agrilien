const menu = document.getElementById('menu');
const menuToggle = document.querySelector('.menu-toggle');

if (menu && menuToggle) {
  const setMenu = (open) => {
    menuToggle.setAttribute('aria-expanded', String(open));
    menu.classList.toggle('is-open', open);
  };
  menuToggle.addEventListener('click', () => setMenu(!menu.classList.contains('is-open')));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setMenu(false);
  });
  document.addEventListener('click', (event) => {
    if (event.target.closest('#menu a') || !event.target.closest('#menu, .menu-toggle')) setMenu(false);
  });
}

document.addEventListener('submit', (event) => {
  const question = event.target.dataset.confirm;
  if (question && !window.confirm(question)) event.preventDefault();
});

const marketSearchForm = document.querySelector('[data-market-search]');
const marketResults = document.querySelector('[data-market-results]');
const marketSearchStatus = document.querySelector('[data-market-status]');

if (marketSearchForm && marketResults && marketSearchStatus) {
  let marketSearchTimer;
  let marketSearchController;

  const searchMarket = async () => {
    const parameters = new URLSearchParams();
    new FormData(marketSearchForm).forEach((value, name) => {
      if (typeof value === 'string' && value.trim() !== '') {
        parameters.append(name, value.trim());
      }
    });

    const url = new URL(marketSearchForm.action, window.location.href);
    url.search = parameters.toString();
    url.hash = 'marche';

    if (marketSearchController) {
      marketSearchController.abort();
    }
    const controller = new AbortController();
    marketSearchController = controller;
    marketResults.setAttribute('aria-busy', 'true');
    marketSearchStatus.textContent = 'Recherche en cours…';
    marketSearchStatus.hidden = false;

    try {
      const response = await fetch(url.href, { signal: controller.signal });
      if (!response.ok) {
        throw new Error(`La recherche a retourné le statut ${response.status}.`);
      }

      const html = await response.text();
      const page = new DOMParser().parseFromString(html, 'text/html');
      const nextResults = page.querySelector('[data-market-results]');
      if (!nextResults) {
        throw new Error('Les résultats de recherche sont introuvables.');
      }

      marketResults.innerHTML = nextResults.innerHTML;
      window.history.replaceState({}, '', `${url.pathname}${url.search}${url.hash}`);
      marketSearchStatus.hidden = true;
      marketSearchStatus.textContent = '';
    } catch (error) {
      if (error.name === 'AbortError') {
        return;
      }
      console.error('Échec de la recherche des produits.', error);
      marketSearchStatus.textContent = 'La recherche n’a pas abouti. Réessayez.';
      marketSearchStatus.hidden = false;
    } finally {
      if (marketSearchController === controller) {
        marketSearchController = null;
        marketResults.setAttribute('aria-busy', 'false');
      }
    }
  };

  const scheduleMarketSearch = () => {
    if (marketSearchController) {
      marketSearchController.abort();
    }
    window.clearTimeout(marketSearchTimer);
    marketSearchTimer = window.setTimeout(searchMarket, 250);
  };

  marketSearchForm.addEventListener('input', scheduleMarketSearch);
  marketSearchForm.addEventListener('change', scheduleMarketSearch);
  marketSearchForm.addEventListener('submit', (event) => {
    event.preventDefault();
    window.clearTimeout(marketSearchTimer);
    searchMarket();
  });
}

const orderQuantity = document.querySelector('[data-order-quantity]');
const orderTotal = document.querySelector('[data-order-total]');

if (orderQuantity && orderTotal) {
  const updateOrderTotal = () => {
    const quantity = Number.parseFloat(orderQuantity.value) || 0;
    const unitPrice = Number.parseFloat(orderQuantity.dataset.unitPrice) || 0;
    const { currency } = orderQuantity.dataset;
    orderTotal.textContent = `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: currency === '$' ? 2 : 0 }).format(quantity * unitPrice)} ${currency}`;
  };
  orderQuantity.addEventListener('input', updateOrderTotal);
  updateOrderTotal();
}

const profilePhone = document.querySelector('[data-cd-phone]');
if (profilePhone) {
  profilePhone.addEventListener('input', () => {
    let digits = profilePhone.value.replace(/\D/g, '');
    if (digits.startsWith('243') && digits.length > 9) {
      digits = digits.slice(3);
    }
    profilePhone.value = digits.slice(0, 9);
  });
}

const thread = document.querySelector('[data-thread]');
if (thread) {
  thread.scrollTop = thread.scrollHeight;
  // shortcut: asks the server every 10 s, use server-sent events if many people chat at once
  window.setInterval(async () => {
    if (document.hidden) return;
    try {
      const page = new DOMParser().parseFromString(await (await fetch(window.location.href)).text(), 'text/html');
      const next = page.querySelector('[data-thread]');
      if (next && next.children.length !== thread.children.length) {
        thread.innerHTML = next.innerHTML;
        thread.scrollTop = thread.scrollHeight;
      }
    } catch {
      // offline: the next round tries again
    }
  }, 10000);
}

const clock = document.querySelector('[data-clock]');
if (clock) {
  const zone = { timeZone: 'Africa/Lubumbashi' }; // the zone of Goma
  const date = new Intl.DateTimeFormat('fr-CD', { ...zone, weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
  const time = new Intl.DateTimeFormat('fr-CD', { ...zone, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' });
  const tick = () => {
    const now = new Date();
    clock.firstElementChild.textContent = date.format(now);
    clock.lastElementChild.textContent = time.format(now);
  };
  tick();
  window.setInterval(tick, 1000);
}
