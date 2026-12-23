(() => {
  const form = document.querySelector("form[data-wompi-form]");
  const result = form?.querySelector("[data-validation]");
  const diagList = document.querySelector("[data-diag-list]");
  const diagBadge = document.querySelector("[data-diag-badge]");

  const renderDiagnostics = (checks) => {
    if (!diagList || !Array.isArray(checks) || !checks.length) return;
    diagList.textContent = "";
    let failed = 0;

    checks.forEach((chk) => {
      const ok = Boolean(chk.ok);
      if (!ok) failed++;

      const li = document.createElement("li");
      li.className = ok ? "is-ok" : "is-fail";

      const ico = document.createElement("span");
      ico.className = "diag-ico";
      ico.setAttribute("aria-hidden", "true");
      ico.textContent = ok ? "✔" : "✖";

      const body = document.createElement("div");
      const title = document.createElement("strong");
      title.textContent = chk.item || "";
      const detail = document.createElement("span");
      detail.textContent = chk.detail || "";

      body.appendChild(title);
      body.appendChild(detail);
      li.appendChild(ico);
      li.appendChild(body);
      diagList.appendChild(li);
    });

    if (diagBadge) {
      diagBadge.className = "pill " + (failed === 0 ? "pagado" : "rechazado");
      diagBadge.textContent = failed === 0
        ? "✔ Todo listo"
        : `✖ ${failed} pendiente${failed === 1 ? "" : "s"}`;
    }
  };

  if (form && result) {
    form.addEventListener("submit", async (event) => {
      const button = event.submitter;
      if (button?.value !== "check") return;
      event.preventDefault();

      const data = new FormData(form);
      data.set("action", "check");
      data.delete("admin_password");

      button.disabled = true;
      result.hidden = false;
      result.className = "msg warn";
      result.textContent = "Validando campos, base de datos y conexión en vivo con Wompi…";

      try {
        const response = await fetch(location.href, {
          method: "POST",
          body: data,
          headers: { Accept: "application/json" }
        });
        const body = await response.json();
        renderDiagnostics(body.checks);

        if (response.ok && body.ok) {
          result.className = "msg ok";
          result.textContent = "✔ " + (body.message || "Conexión válida.");
        } else {
          result.className = "msg err";
          result.textContent = "✖ " + (body.message || "Revisa el diagnóstico arriba para ver qué falta.");
          diagList?.scrollIntoView({ behavior: "smooth", block: "nearest" });
        }
      } catch {
        result.className = "msg err";
        result.textContent = "✖ No se pudo completar la validación. Revisa tu conexión a internet o vuelve a iniciar sesión.";
      } finally {
        button.disabled = false;
      }
    });
  }

  const copyBtn = document.querySelector("[data-copy-webhook]");
  const webhookCode = document.querySelector("[data-webhook-url]");
  if (copyBtn && webhookCode) {
    copyBtn.addEventListener("click", async () => {
      const text = webhookCode.textContent?.trim() || "";
      if (!text) return;
      try {
        await navigator.clipboard.writeText(text);
        const orig = copyBtn.textContent;
        copyBtn.textContent = "✔ Copiada";
        setTimeout(() => { copyBtn.textContent = orig; }, 1800);
      } catch {
        const range = document.createRange();
        range.selectNodeContents(webhookCode);
        const sel = window.getSelection();
        sel?.removeAllRanges();
        sel?.addRange(range);
      }
    });
  }
})();
