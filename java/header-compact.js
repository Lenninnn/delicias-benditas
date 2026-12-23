(() => {
  const ensureFloatingLinks = () => {
    if (!document.querySelector('.floating-instagram')) {
      const instagram = document.createElement('a');
      instagram.className = 'floating-instagram';
      instagram.href = 'https://instagram.com/deliciasbenditas';
      instagram.target = '_blank';
      instagram.rel = 'noopener';
      instagram.setAttribute('aria-label', 'Ver perfil en Instagram');
      instagram.innerHTML = `
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <rect x="3" y="3" width="18" height="18" rx="5"/>
          <circle cx="12" cy="12" r="4"/>
          <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
        </svg>
        <span>Instagram</span>
      `;
      document.body.appendChild(instagram);
    }

    if (document.querySelector('.floating-whatsapp')) return;

    const link = document.createElement('a');
    link.className = 'floating-whatsapp';
    link.href = 'https://wa.me/573046180514?text=Hola,%20quiero%20informaci%C3%B3n%20de%20Delicias%20Benditas';
    link.target = '_blank';
    link.rel = 'noopener';
    link.setAttribute('aria-label', 'Escribir por WhatsApp');
    link.innerHTML = `
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path fill="currentColor" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
      </svg>
      <span>WhatsApp</span>
    `;

    document.body.appendChild(link);
  };

  const scriptUrl = document.currentScript && document.currentScript.src;

  // Carrito + Comprar en el navbar de todas las páginas.
  // En productos ya existe su propio botón de carrito (abre el panel), así que se respeta.
  const ensureNavActions = () => {
    const menu = document.querySelector('#navbar .main-menu');
    if (!menu) return;

    // En productos el carrito ya existe (abre el panel): solo se suma Comprar, que baja al catálogo.
    const storeCart = menu.querySelector('.store-nav-cart');
    if (storeCart) {
      if (!menu.querySelector('.nav-buy-btn')) {
        const buy = document.createElement('a');
        buy.className = 'nav-buy-btn';
        buy.href = '#resultados';
        buy.textContent = 'Comprar';
        storeCart.insertAdjacentElement('afterend', buy);
      }
      return;
    }
    if (menu.querySelector('.nav-actions')) return;

    const actions = document.createElement('div');
    actions.className = 'nav-actions';
    actions.innerHTML = `
      <a class="nav-cart-btn" href="productos?carrito=1" aria-label="Ver mi carrito">
        <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24"><path fill="#FFE278" d="M5.588 21.413Q5 20.825 5 20t.588-1.412T7 18t1.413.588T9 20t-.587 1.413T7 22t-1.412-.587m10 0Q15 20.825 15 20t.588-1.412T17 18t1.413.588T19 20t-.587 1.413T17 22t-1.412-.587M5.2 4h14.75q.575 0 .875.513t.025 1.037l-3.55 6.4q-.275.5-.737.775T15.55 13H8.1L7 15h11q.425 0 .713.288T19 16t-.288.713T18 17H7q-1.125 0-1.7-.987t-.05-1.963L6.6 11.6L3 4H2q-.425 0-.712-.288T1 3t.288-.712T2 2h1.625q.275 0 .525.15t.375.425z"/></svg>
        <span class="nav-btn-label">Carrito</span>
        <span class="cart-badge">0</span>
      </a>
      <a class="nav-buy-btn" href="productos">Comprar</a>
    `;
    menu.appendChild(actions);

    // El contador del carrito lo mantiene cart-sync.js (lee carrito_estado).
    if (!window.DeliciasCart && scriptUrl) {
      const sync = document.createElement('script');
      sync.src = new URL('cart-sync.js', scriptUrl).href;
      document.body.appendChild(sync);
    }
  };

  // Franja promocional de miniproductos pegada al borde inferior del navbar (todas las páginas).
  const ensurePromoBar = () => {
    const nav = document.getElementById('navbar');
    if (!nav || nav.querySelector('.mini-promo-bar')) return;
    const bar = document.createElement('a');
    bar.className = 'mini-promo-bar';
    bar.href = 'productos#minis';
    bar.setAttribute('data-mini-promo', '');
    bar.innerHTML = `
      <span class="mini-promo-badge">Nuevo</span>
      <span class="mini-promo-text"><strong>¿Ya probaste nuestros miniproductos?</strong> Ideales para compartir en casa, pasabocas y eventos.</span>
      <span class="mini-promo-cta">Ver minis →</span>
    `;
    nav.appendChild(bar);
  };

  const initChrome = () => {
    ensureFloatingLinks();
    ensureNavActions();
    ensurePromoBar();
  };

  if (document.body) {
    initChrome();
  } else {
    document.addEventListener('DOMContentLoaded', initChrome, { once: true });
  }

  const header = document.getElementById('navbar');
  if (!header) return;

  const desktopQuery = window.matchMedia('(min-width: 961px)');
  let ticking = false;

  const syncStoreHeaderOffset = () => {
    if (!document.body?.classList.contains('store-page')) return;

    const compact = header.classList.contains('is-compact');
    // Sin compactar, la franja promo cuelga bajo el navbar: se reserva su alto + aire.
    const promo = header.querySelector('.mini-promo-bar');
    const promoSpace = !compact && promo ? Math.ceil(promo.getBoundingClientRect().height) + 20 : 0;
    const breathingRoom = compact ? 24 : promoSpace;
    const offset = Math.ceil(header.getBoundingClientRect().height + breathingRoom);

    document.body.style.setProperty('--store-nav-offset', `${offset}px`);
  };

  const syncHeader = () => {
    const compact = desktopQuery.matches && window.scrollY > 84;
    header.classList.toggle('is-compact', compact);
    document.body?.classList.toggle('header-is-compact', compact);
    syncStoreHeaderOffset();
    window.requestAnimationFrame(syncStoreHeaderOffset);
  };

  const requestSync = () => {
    if (ticking) return;
    ticking = true;
    window.requestAnimationFrame(() => {
      syncHeader();
      ticking = false;
    });
  };

  syncHeader();
  window.addEventListener('scroll', requestSync, { passive: true });
  window.addEventListener('resize', syncHeader);

  if ('ResizeObserver' in window) {
    new ResizeObserver(syncStoreHeaderOffset).observe(header);
  }

  if (desktopQuery.addEventListener) {
    desktopQuery.addEventListener('change', syncHeader);
  } else if (desktopQuery.addListener) {
    desktopQuery.addListener(syncHeader);
  }

  // Actualiza automáticamente los años transcurridos desde 2013
  document.querySelectorAll('[data-years-since]').forEach((el) => {
    const startYear = parseInt(el.getAttribute('data-years-since'), 10);
    const currentYear = new Date().getFullYear();
    if (!isNaN(startYear) && currentYear >= startYear) {
      el.textContent = String(currentYear - startYear);
    }
  });
})();
