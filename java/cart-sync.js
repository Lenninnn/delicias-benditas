(() => {
  const state = {
    loggedIn: false,
    nombre: "",
    unidades: 0
  };

  const setBadges = (unidades) => {
    document.querySelectorAll(".cart-badge").forEach((badge) => {
      badge.textContent = unidades;
      badge.classList.toggle("is-empty", unidades === 0);
      badge.setAttribute("aria-label", `${unidades} productos en el carrito`);
    });
  };

  const syncAccountPill = (loggedIn, nombre) => {
    const existing = document.querySelector(".nav-user-pill");
    if (!loggedIn) {
      existing?.remove();
      return;
    }

    const firstName = (nombre || "Mi cuenta").trim().split(/\s+/)[0] || "Mi cuenta";
    const labelText = `Hola, ${firstName}`;

    if (existing) {
      const label = existing.querySelector(".nav-user-name");
      if (label) label.textContent = labelText;
      return;
    }

    const menu = document.querySelector("#navbar .main-menu");
    if (!menu) return;

    const pill = document.createElement("a");
    pill.className = "nav-user-pill";
    pill.href = "pagos/mis-pedidos";
    pill.title = `Sesión iniciada como ${nombre || firstName} · Ver mis pedidos`;
    pill.setAttribute("aria-label", `Sesión iniciada como ${nombre || firstName}. Ir a mis pedidos`);

    const dot = document.createElement("span");
    dot.className = "nav-user-dot";
    dot.setAttribute("aria-hidden", "true");

    const text = document.createElement("span");
    text.className = "nav-user-name";
    text.textContent = labelText;

    pill.appendChild(dot);
    pill.appendChild(text);

    const navActions = menu.querySelector(".nav-actions");
    const buyBtn = menu.querySelector(".nav-buy-btn");
    const storeCart = menu.querySelector(".store-nav-cart");

    if (navActions) {
      navActions.insertBefore(pill, navActions.firstChild);
    } else if (buyBtn) {
      buyBtn.insertAdjacentElement("afterend", pill);
    } else if (storeCart) {
      storeCart.insertAdjacentElement("afterend", pill);
    } else {
      menu.appendChild(pill);
    }
  };

  const showWelcomeToast = (flash) => {
    if (!flash || typeof flash !== "object") return;
    if (document.querySelector(".session-welcome-toast")) return;

    const toast = document.createElement("div");
    toast.className = "session-welcome-toast";
    toast.setAttribute("role", "status");
    toast.setAttribute("aria-live", "polite");

    const ico = document.createElement("span");
    ico.className = "swt-ico";
    ico.setAttribute("aria-hidden", "true");
    ico.textContent = "✔";

    const copy = document.createElement("div");
    copy.className = "swt-copy";
    const strong = document.createElement("strong");
    strong.textContent = flash.titulo || "¡Sesión iniciada!";
    const desc = document.createElement("span");
    desc.textContent = flash.texto || "";
    copy.appendChild(strong);
    if (desc.textContent) copy.appendChild(desc);

    const link = document.createElement("a");
    link.className = "swt-link";
    link.href = "pagos/mis-pedidos";
    link.textContent = "Mis pedidos";

    const close = document.createElement("button");
    close.type = "button";
    close.className = "swt-close";
    close.setAttribute("aria-label", "Cerrar aviso");
    close.textContent = "×";

    const dismiss = () => {
      toast.classList.remove("is-open");
      setTimeout(() => toast.remove(), 260);
    };
    close.addEventListener("click", dismiss);

    toast.appendChild(ico);
    toast.appendChild(copy);
    toast.appendChild(link);
    toast.appendChild(close);
    document.body.appendChild(toast);

    requestAnimationFrame(() => toast.classList.add("is-open"));
    setTimeout(dismiss, 7000);
  };

  const apply = (data) => {
    state.loggedIn = Boolean(data.logged_in ?? data.loggedIn ?? state.loggedIn);
    if (typeof data.nombre === "string") state.nombre = data.nombre;
    state.unidades = Number(data.unidades || 0);

    document.body.dataset.loggedIn = state.loggedIn ? "true" : "false";
    setBadges(state.unidades);
    syncAccountPill(state.loggedIn, state.nombre);
    if (data.flash) showWelcomeToast(data.flash);

    return { ...state };
  };

  const refresh = async () => {
    try {
      const response = await fetch("./carrito_estado", {
        headers: { "Accept": "application/json" },
        cache: "no-store",
        credentials: "same-origin"
      });

      if (!response.ok) {
        throw new Error("No se pudo leer el carrito");
      }

      const data = await response.json();
      return apply(data);
    } catch (error) {
      setBadges(state.unidades);
      return { ...state };
    }
  };

  window.DeliciasCart = {
    state,
    refresh,
    apply
  };

  document.addEventListener("DOMContentLoaded", refresh);
  window.addEventListener("pageshow", refresh);
})();
