/* ============================================================
   DELICIAS BENDITAS — main.js
   Interacciones: navbar scroll, menú móvil, back-to-top,
   scroll reveal con IntersectionObserver.
============================================================ */

document.addEventListener('DOMContentLoaded', () => {

  /* ── 1. NAVBAR: fondo al hacer scroll ── */
  const navbar = document.getElementById('navbar');
  window.addEventListener('scroll', () => {
    navbar.classList.toggle('scrolled', window.scrollY > 60);
  });

  /* ── 2. MENÚ HAMBURGUESA (móvil) ── */
  const hamburgerBtn = document.getElementById('hamburgerBtn');
  const mobileMenu   = document.getElementById('mobileMenu');
  const mobileBackdrop = document.querySelector('[data-mobile-menu-backdrop]');

  const setMobileMenuOpen = (open) => {
    mobileMenu.classList.toggle('open', open);
    mobileBackdrop?.classList.toggle('open', open);
    hamburgerBtn.classList.toggle('is-open', open);
    navbar.classList.toggle('menu-open', open);
    document.body.classList.toggle('menu-open', open);
    hamburgerBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    hamburgerBtn.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
  };

  hamburgerBtn.addEventListener('click', () => {
    setMobileMenuOpen(!mobileMenu.classList.contains('open'));
  });

  mobileBackdrop?.addEventListener('click', () => setMobileMenuOpen(false));

  // Cerrar al tocar cualquier enlace del menú móvil
  mobileMenu.querySelectorAll('a').forEach(link => {
    link.addEventListener('click', () => setMobileMenuOpen(false));
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setMobileMenuOpen(false);
  });

  window.addEventListener('resize', () => {
    if (window.innerWidth > 920) setMobileMenuOpen(false);
  });

  /* ── 3. SCROLL REVEAL con IntersectionObserver ── */
  const revealEls = document.querySelectorAll('.reveal, .reveal-left, .reveal-right');

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
        }
      });
    },
    { threshold: 0.1 }
  );

  revealEls.forEach(el => observer.observe(el));

});
