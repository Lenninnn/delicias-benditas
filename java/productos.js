/* ============================================================
   PRODUCTOS.JS — DELICIAS BENDITAS
   Animaciones para productos renderizados desde PHP
============================================================ */

document.addEventListener("DOMContentLoaded", () => {
  const cards = document.querySelectorAll(".store-product-card");
  const searchInput = document.querySelector("#q");
  const cart = document.querySelector(".store-cart");

  createToast();
  setupFloatingCart(cart);
  revealCards(cards);
  animateHeader();
  animateHero();
  setupCartForms();
  setupSearchTyping(searchInput);
  setupInitialCartFeedback();
  setupSmoothAnchors();
  setupLiveFilters();
  setupProductNavbar();
  setupProductNavActions();
});

function setupLiveFilters() {
  const cards = document.querySelectorAll(".store-product-card");
  const searchInput = document.querySelector("#q");
  const lineaInputs = document.querySelectorAll('input[name="linea"]');
  const categoriaSelect = document.querySelector("#categoria");
  const ordenSelect = document.querySelector("#orden");
  const productsGrid = document.querySelector(".store-grid");
  const resultTitle = document.querySelector(".store-products-head h2");
  const filterForm = document.querySelector(".store-filter-form");

  if (!cards.length || !productsGrid) return;

  const normalize = (value) => value
    .toLowerCase()
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .trim();

  cards.forEach(card => {
    card.dataset.search = normalize([
      card.dataset.nombre,
      card.dataset.categoria,
      card.dataset.detalle,
      card.dataset.lineaLabel
    ].filter(Boolean).join(" "));
  });

  const liveEmpty = document.querySelector(".live-empty-state");
  const mobile = matchMedia("(max-width: 900px)");
  const panel = document.querySelector("#filtros");
  const results = document.querySelector("#resultados");
  const back = document.querySelector(".mobile-filter-return");
  const header = document.querySelector("#navbar");
  const reducedMotion = matchMedia("(prefers-reduced-motion: reduce)");

  function scrollToSection(section) {
    section.focus({preventScroll: true});
    section.scrollIntoView({behavior: reducedMotion.matches ? "instant" : "smooth", block: "start"});
  }

  function updateReturnButton() {
    back.hidden = !mobile.matches || panel.getBoundingClientRect().bottom > header.getBoundingClientRect().bottom + 12;
  }
  window.addEventListener("scroll", updateReturnButton, {passive: true});
  window.addEventListener("resize", updateReturnButton);
  updateReturnButton();
  back.addEventListener("click", () => scrollToSection(panel));

  let filterFrame = 0;

  const filtrar = (goToResults = false, irA = null) => {
    cancelAnimationFrame(filterFrame);

    filterFrame = requestAnimationFrame(() => {
      const texto = normalize(searchInput?.value || "");
      const lineaActiva = document.querySelector('input[name="linea"]:checked')?.value || "todos";
      const categoriaActiva = categoriaSelect?.value || "todos";
      const orden = ordenSelect?.value || "destacados";

      const visibles = [];
      const grupos = document.querySelectorAll(".store-group[data-group]");

      cards.forEach(card => {
        const categoria = card.dataset.categoria || "";
        const coincideTexto = texto === "" || (card.dataset.search || "").includes(texto);
        const coincideCategoria = categoriaActiva === "todos" || categoria === categoriaActiva;
        const ok = coincideTexto && coincideCategoria;
        card.hidden = !ok;
        card.classList.remove("is-visible", "is-filter-hit");
        card.style.removeProperty("--filter-delay");
        if (ok) visibles.push(card);
      });

      const sorter = (a, b) => {
        if (orden === "precio_asc") {
          const pa = a.dataset.cotizar === "true" ? Number.MAX_SAFE_INTEGER : Number(a.dataset.precio);
          const pb = b.dataset.cotizar === "true" ? Number.MAX_SAFE_INTEGER : Number(b.dataset.precio);
          return pa - pb;
        }
        if (orden === "precio_desc") {
          const pa = a.dataset.cotizar === "true" ? -1 : Number(a.dataset.precio);
          const pb = b.dataset.cotizar === "true" ? -1 : Number(b.dataset.precio);
          return pb - pa;
        }
        if (orden === "nombre") return (a.dataset.nombre || "").localeCompare(b.dataset.nombre || "");
        return Number(a.dataset.orden) - Number(b.dataset.orden);
      };

      let index = 0;
      grupos.forEach(grupo => {
        const grid = grupo.querySelector(".store-grid");
        if (!grid) return;
        const mine = Array.from(grid.querySelectorAll(".store-product-card")).sort(sorter);
        const fragment = document.createDocumentFragment();
        mine.forEach(card => {
          if (!card.hidden) card.style.setProperty("--filter-delay", `${Math.min(index++ * 12, 120)}ms`);
          fragment.appendChild(card);
        });
        grid.appendChild(fragment);
        grupo.hidden = mine.every(card => card.hidden);
      });

      liveEmpty.hidden = visibles.length > 0;

      requestAnimationFrame(() => {
        visibles.forEach(card => card.classList.add("is-visible", "is-filter-hit"));
      });

      if (resultTitle) {
        resultTitle.textContent = `${visibles.length} resultados`;
      }
      if (goToResults && mobile.matches && !irA) scrollToSection(results);
    });
  };

  filterForm?.addEventListener("submit", (event) => {
    event.preventDefault();
    filtrar(true);
  });

  searchInput?.addEventListener("input", () => filtrar());
  categoriaSelect?.addEventListener("change", () => filtrar(true));
  ordenSelect?.addEventListener("change", () => filtrar(true));
  const irALinea = (linea, smooth = true) => {
    const destino = linea === "todos" ? results : document.getElementById("grupo-" + linea);
    if (!destino) return;
    const doScroll = () => {
      const top = destino.getBoundingClientRect().top + window.scrollY - (header?.getBoundingClientRect().height || 0) - 16;
      window.scrollTo({ top: Math.max(0, top), behavior: smooth && !reducedMotion.matches ? "smooth" : "auto" });
    };
    if (destino.hidden) {
      if (categoriaSelect) categoriaSelect.value = "todos";
      if (searchInput) searchInput.value = "";
      filtrar(false, linea);
      requestAnimationFrame(() => requestAnimationFrame(doScroll));
      return;
    }
    doScroll();
  };
  lineaInputs.forEach(input => input.addEventListener("click", () => irALinea(input.value)));
  const lineaInicial = document.querySelector('input[name="linea"]:checked')?.value;
  if (lineaInicial && lineaInicial !== "todos") setTimeout(() => irALinea(lineaInicial, false), 350);
  filterForm.querySelector(".store-clear").addEventListener("click", (event) => {
    if (!mobile.matches || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    filterForm.elements.linea.value = "todos";
    categoriaSelect.value = "todos";
    ordenSelect.value = "destacados";
    searchInput.value = "";
    const url = new URL(location.href);
    for (const key of ["linea", "categoria", "orden", "q"]) url.searchParams.delete(key);
    history.replaceState(null, "", url);
    filtrar(true);
  });

  filtrar();
}

function setupProductNavbar() {
  const navbar = document.getElementById("navbar");
  const hamburgerBtn = document.getElementById("hamburgerBtn");
  const mobileMenu = document.getElementById("mobileMenu");
  const mobileBackdrop = document.querySelector("[data-mobile-menu-backdrop]");

  if (navbar) {
    const updateNavbar = () => {
      navbar.classList.toggle("scrolled", window.scrollY > 60);
    };

    updateNavbar();
    window.addEventListener("scroll", updateNavbar);
  }

  if (hamburgerBtn && mobileMenu) {
    const setMobileMenuOpen = (open) => {
      mobileMenu.classList.toggle("open", open);
      mobileBackdrop?.classList.toggle("open", open);
      hamburgerBtn.classList.toggle("is-open", open);
      navbar?.classList.toggle("menu-open", open);
      document.body.classList.toggle("menu-open", open);
      hamburgerBtn.setAttribute("aria-expanded", open ? "true" : "false");
      hamburgerBtn.setAttribute("aria-label", open ? "Cerrar menú" : "Abrir menú");
    };

    hamburgerBtn.addEventListener("click", () => {
      setMobileMenuOpen(!mobileMenu.classList.contains("open"));
    });

    mobileBackdrop?.addEventListener("click", () => setMobileMenuOpen(false));

    mobileMenu.querySelectorAll("a").forEach(link => {
      link.addEventListener("click", () => setMobileMenuOpen(false));
    });

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape") setMobileMenuOpen(false);
    });

    window.addEventListener("resize", () => {
      if (window.innerWidth > 920) setMobileMenuOpen(false);
    });
  }
}

function setupProductNavActions() {
  const cartButtons = document.querySelectorAll("[data-cart-toggle]");
  const accountBtn = document.getElementById("accountBtn");

  cartButtons.forEach((button) => {
    button.addEventListener("click", async () => {
      if (window.DeliciasCart) {
        await window.DeliciasCart.refresh();
      }

      const loggedIn = document.body.dataset.loggedIn === "true";

      window.DeliciasFloatingCart?.toggle();
    });
  });

  accountBtn?.addEventListener("click", async () => {
    if (window.DeliciasCart) {
      await window.DeliciasCart.refresh();
    }

    const loggedIn = document.body.dataset.loggedIn === "true";

    window.location.href = loggedIn ? "./logout" : "login/";
  });
}

function setupFloatingCart(cart) {
  const cartButtons = document.querySelectorAll("[data-cart-toggle]");
  const backdrop = document.querySelector("[data-cart-backdrop]");
  const closeBtn = document.querySelector("[data-cart-close]");

  if (!cart) return;

  const setOpen = (open) => {
    cart.classList.toggle("is-open", open);
    backdrop?.classList.toggle("is-open", open);
    document.body.classList.toggle("cart-open", open);
    cartButtons.forEach((button) => {
      button.setAttribute("aria-expanded", open ? "true" : "false");
    });

    if (open) {
      cart.classList.add("pop");
      setTimeout(() => cart.classList.remove("pop"), 420);
    }
  };

  const open = () => setOpen(true);
  const close = () => setOpen(false);
  const toggle = () => setOpen(!cart.classList.contains("is-open"));

  closeBtn?.addEventListener("click", close);
  backdrop?.addEventListener("click", close);

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") close();
  });

  window.DeliciasFloatingCart = { open, close, toggle };

  if (document.body.dataset.cartOpen === "true" || window.location.hash === "#carrito") {
    open();
  }
}

/* Animación de entrada para cards */
function revealCards(cards) {
  if (!cards.length) return;

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, index) => {
      if (entry.isIntersecting) {
        setTimeout(() => {
          entry.target.classList.add("is-visible");
        }, index * 70);

        observer.unobserve(entry.target);
      }
    });
  }, {
    threshold: 0.12
  });

  cards.forEach((card) => observer.observe(card));
}

/* Header suave al entrar */
function animateHeader() {
  const topbar = document.querySelector(".store-topbar");

  if (!topbar) return;

  topbar.style.opacity = "0";
  topbar.style.transform = "translateY(-18px)";

  requestAnimationFrame(() => {
    topbar.style.transition = "opacity .55s ease, transform .55s ease";
    topbar.style.opacity = "1";
    topbar.style.transform = "translateY(0)";
  });
}

/* Hero entrada */
function animateHero() {
  const hero = document.querySelector(".store-hero");

  if (!hero) return;

  hero.style.opacity = "0";
  hero.style.transform = "translateY(22px)";

  setTimeout(() => {
    hero.style.transition = "opacity .7s ease, transform .7s ease";
    hero.style.opacity = "1";
    hero.style.transform = "translateY(0)";
  }, 160);
}

function setupCartForms() {
  document.addEventListener("submit", async (event) => {
    const form = event.target.closest("form[data-cart-form]");

    if (!form || event.submitter?.hasAttribute("data-buy-now")) return;

    event.preventDefault();

    const formData = new FormData(form);
    const action = formData.get("accion");
    const button = form.querySelector("button[type='submit'], button");
    const card = form.closest(".store-product-card");
    const originalText = button?.textContent || "";

    if (button) {
      button.disabled = true;
      if (action === "agregar") {
        button.classList.add("added");
        button.textContent = "Agregando";
      }
    }

    if (card) {
      card.classList.add("pop");
      setTimeout(() => card.classList.remove("pop"), 460);
    }

    try {
      const data = await submitCartForm(form, formData);

      if (!data.ok) {
        throw new Error(data.message || "No pudimos actualizar el carrito.");
      }

      renderCart(data);
      window.DeliciasCart?.apply?.({ unidades: data.unidades });

      if (action === "agregar") {
        const product = data.added_product || "Producto";
        showToast("Producto agregado", `${product} ya está en tu carrito.`);
        window.DeliciasFloatingCart?.open();
      } else if (action === "quitar") {
        showToast("Producto retirado", "Tu carrito quedó actualizado.");
      } else if (action === "vaciar") {
        showToast("Carrito vacío", "Puedes seguir agregando productos.");
      }

      pulseFloatingBubble();
    } catch (error) {
      showToast("No pudimos actualizar", error.message || "Inténtalo de nuevo.");
    } finally {
      if (button?.isConnected) {
        button.disabled = false;

        if (action === "agregar") {
          setTimeout(() => {
            if (!button.isConnected) return;
            button.classList.remove("added");
            button.textContent = originalText || "Agregar";
          }, 850);
        }
      }
    }
  });
}

async function submitCartForm(form, formData) {
  const response = await fetch(form.action || window.location.href, {
    method: "POST",
    body: formData,
    headers: {
      "Accept": "application/json",
      "X-Requested-With": "XMLHttpRequest"
    },
    credentials: "same-origin"
  });

  const data = await response.json();

  if (!response.ok) {
    throw new Error(data.message || "No pudimos actualizar el carrito.");
  }

  return data;
}

function renderCart(data) {
  const cart = document.querySelector(".store-cart");
  const count = cart?.querySelector("[data-cart-count]");
  const content = cart?.querySelector("[data-cart-content]");

  if (!cart || !content) return;

  const checkout = cart.querySelector("[data-checkout-link]");
  if (checkout) checkout.hidden = !(Number(data.unidades) > 0);

  if (count) {
    count.textContent = `${data.unidades || 0} ítems`;
  }

  const items = Array.isArray(data.items) ? data.items : [];

  if (!items.length) {
    content.innerHTML = '<p class="cart-empty">Tu carrito está listo para empezar.</p>';
    return;
  }

  const returnQuery = getCartReturnQuery();
  const itemsMarkup = items.map((item) => {
    const image = item.imagen || item.producto?.imagen || "";
    const name = item.nombre || item.producto?.nombre || "Producto";

    return `
      <div class="cart-item">
        ${renderCartItemImage(image, name)}
        <div class="cart-item-copy">
          <strong>${escapeHTML(name)}</strong>
          <span>${Number(item.cantidad || 0)} x ${escapeHTML(item.precio_formatted || "")}</span>
        </div>
        <form method="POST" data-cart-form>
          <input type="hidden" name="auth_token" value="${escapeAttr(content.dataset.token)}">
          <input type="hidden" name="accion" value="quitar">
          <input type="hidden" name="producto_id" value="${escapeAttr(item.id)}">
          <input type="hidden" name="return_query" value="${escapeAttr(returnQuery)}">
          <button type="submit">×</button>
        </form>
      </div>
    `;
  }).join("");

  content.innerHTML = `
    <div class="cart-list">${itemsMarkup}</div>
    <div class="cart-total">
      <span>Total</span>
      <strong>${escapeHTML(data.total_formatted || "$0 COP")}</strong>
    </div>
    <form method="POST" data-cart-form>
      <input type="hidden" name="auth_token" value="${escapeAttr(content.dataset.token)}">
      <input type="hidden" name="accion" value="vaciar">
      <input type="hidden" name="return_query" value="${escapeAttr(returnQuery)}">
      <button type="submit" class="store-clear cart-clear">Vaciar carrito</button>
    </form>
  `;
}

function renderCartItemImage(image, name) {
  if (!image) {
    return '<div class="cart-item-img cart-item-img-empty" aria-hidden="true"></div>';
  }

  return `<img class="cart-item-img" src="${escapeAttr(image)}" alt="${escapeAttr(name)}">`;
}

function getCartReturnQuery() {
  const params = new URLSearchParams(window.location.search);
  params.delete("added");
  params.delete("removed");
  params.delete("error");
  params.set("carrito", "1");
  return params.toString();
}

function pulseFloatingBubble() {
  document.querySelectorAll("[data-cart-toggle]").forEach((button) => {
    button.classList.add("is-pulsing");
    setTimeout(() => button.classList.remove("is-pulsing"), 460);
  });
}

function escapeHTML(value) {
  return String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

function escapeAttr(value) {
  return escapeHTML(value);
}

function setupInitialCartFeedback() {
  const addedProduct = document.body.dataset.addedProduct || "";

  if (!addedProduct) return;

  setTimeout(() => {
    showToast("Producto agregado", `${addedProduct} ya está en tu carrito.`);
    window.DeliciasFloatingCart?.open();
  }, 260);
}

/* Buscador con micro-interacción */
function setupSearchTyping(input) {
  if (!input) return;

  input.addEventListener("input", () => {
    input.classList.add("typing");

    clearTimeout(input._typingTimer);

    input._typingTimer = setTimeout(() => {
      input.classList.remove("typing");
    }, 450);
  });
}

/* Scroll suave para anchors internos */
function setupSmoothAnchors() {
  document.querySelectorAll('a[href^="#"]').forEach((link) => {
    link.addEventListener("click", (e) => {
      const id = link.getAttribute("href");
      const target = document.querySelector(id);

      if (!target) return;

      e.preventDefault();

      target.scrollIntoView({
        behavior: "smooth",
        block: "start"
      });
    });
  });
}
/* Toast */
function createToast() {
  if (document.querySelector(".store-toast")) return;

  const toast = document.createElement("div");
  toast.className = "store-toast";
  toast.setAttribute("role", "status");
  toast.innerHTML = "<strong>Listo</strong><span></span>";
  document.body.appendChild(toast);
}

function showToast(message, detail = "") {
  const toast = document.querySelector(".store-toast");

  if (!toast) return;

  const title = toast.querySelector("strong");
  const text = toast.querySelector("span");

  if (title) title.textContent = message;
  if (text) {
    text.textContent = detail;
    text.hidden = detail === "";
  }

  toast.classList.add("show");

  clearTimeout(toast._hideTimer);

  toast._hideTimer = setTimeout(() => {
    toast.classList.remove("show");
  }, 1800);
}

/* Promo miniproductos: lleva al primer producto mini y lo resalta */
function goToMiniProducts() {
  const card = document.querySelector('.store-product-card[data-mini20="true"]:not([hidden])');
  if (!card) return;
  const header = document.querySelector("#navbar");
  const top = card.getBoundingClientRect().top + window.scrollY - (header?.getBoundingClientRect().height || 0) - 24;
  window.scrollTo({ top: Math.max(0, top), behavior: "smooth" });
  card.classList.add("is-promo-hit");
  setTimeout(() => card.classList.remove("is-promo-hit"), 2200);
}
document.addEventListener("click", (event) => {
  if (!event.target.closest("[data-mini-promo]")) return;
  event.preventDefault();
  goToMiniProducts();
});
if (location.hash === "#minis") window.addEventListener("load", () => setTimeout(goToMiniProducts, 500));
