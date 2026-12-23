<?php
require_once __DIR__ . "/../sesion.php";
$logout = isset($_GET["logout"]);
$guest = isset($_GET["guest"]);
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="../style.css">
  <link rel="stylesheet" href="../header-compact.css?v=sgs-wa-1">
  <link rel="stylesheet" href="auth.css?v=auth-split-4">
  <title>Clientes | Delicias Benditas</title>
  <link rel="icon" href="../images/favicon.webp" type="image/webp">
  <script src="../java/header-compact.js?v=sgs-wa-1" defer></script>
</head>

<body class="auth-page">
  <main class="auth-shell">
    <?php if (($_GET["error"] ?? "") === "acceso"): ?>
      <div class="auth-alert info" role="alert">No pudimos iniciar sesión. Revisa tu documento o correo y tu contraseña.</div>
    <?php endif; ?>
    <?php if ($logout): ?>
      <div class="auth-alert success">
        <span class="auth-alert-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span>
        Sesión cerrada correctamente
      </div>
    <?php endif; ?>

    <?php if (isset($_GET["checkout"])): ?>
      <div class="auth-alert info">
        Tu carrito está guardado. Inicia sesión o regístrate para finalizar tu pedido.
      </div>
    <?php endif; ?>

    <?php if ($guest): ?>
      <div class="auth-alert info">
        Puedes explorar como invitado, pero inicia sesión para guardar tus productos
      </div>
    <?php endif; ?>

    <div class="auth-card" id="authCard">

    <!-- LOGIN -->
      <section class="auth-form-panel login-panel">
        <a href="../" class="auth-brand-mark">
          <img src="../images/delicias benditas.webp" alt="Delicias Benditas">
          <span>Delicias Benditas</span>
        </a>

        <div class="auth-ornament" aria-hidden="true"><span></span></div>

        <h2>Ingresar</h2>
        <p class="auth-lead">Entra para guardar tus productos favoritos y hacer tu pedido más rápido.</p>

        <form action="login_process" method="post" class="auth-form">
          <input type="hidden" name="auth_token" value="<?php echo auth_form_token(); ?>">
          <label class="auth-field">
            <span class="auth-field-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg></span>
            <input type="text" name="username" placeholder="Documento o correo" required>
          </label>

          <label class="auth-field">
            <span class="auth-field-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span>
            <input type="password" name="password" placeholder="Contraseña" required data-password-input>
            <button type="button" class="password-toggle" aria-label="Mostrar contraseña" data-password-toggle>
              <svg viewBox="0 0 24 24"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18"/></svg>
            </button>
          </label>

          <a href="../contacto" class="forgot-link">¿Olvidaste tu contraseña?</a>

          <button type="submit" class="auth-main-btn">
            <span>Ingresar</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
          </button>
        </form>

        <div class="auth-or"><span>o</span></div>

        <a href="../productos?guest=1" class="guest-link">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg>
          <span>Continuar sin registrarme</span>
        </a>

        <div class="auth-benefits" aria-label="Beneficios de cliente">
          <span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v6l4 2"/></svg>Pedidos rápidos</span>
          <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6h15l-2 8H8L6 3H3"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>Carrito guardado</span>
          <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16v16H4z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>Catálogo completo</span>
        </div>
      </section>

    <!-- REGISTRO -->
      <section class="auth-form-panel register-panel">
        <a href="../" class="auth-brand-mark">
          <img src="../images/delicias benditas.webp" alt="Delicias Benditas">
          <span>Delicias Benditas</span>
        </a>
        <h2>Registrarse</h2>
        <p class="auth-lead">Crea tu cuenta y deja listo el acceso para tus próximos pedidos.</p>

        <form action="register_process" method="post" class="register-form">
          <input type="hidden" name="auth_token" value="<?php echo auth_form_token(); ?>">
          <input type="text" name="primer_nombre" placeholder="Primer Nombre" required>
          <input type="text" name="segundo_nombre" placeholder="Segundo Nombre">

          <input type="text" name="primer_apellido" placeholder="Primer Apellido" required>
          <input type="text" name="segundo_apellido" placeholder="Segundo Apellido">

          <input type="text" name="documento" placeholder="Documento" required>
          <input type="email" name="correo" placeholder="Correo" required>

          <input type="tel" name="telefono" placeholder="Teléfono / WhatsApp" maxlength="30" autocomplete="tel">
          <input type="text" name="ciudad" placeholder="Ciudad" maxlength="100" autocomplete="address-level2">
          <input type="text" name="direccion" placeholder="Dirección de entrega" maxlength="255" autocomplete="street-address" class="field-wide">

          <input type="password" name="password" placeholder="Contraseña" required>
          <input type="password" name="confirm_password" placeholder="Confirmar contraseña" required>

          <button type="submit" class="auth-main-btn"><span>Crear cuenta</span></button>
        </form>

        <a href="../productos?guest=1" class="register-guest-link">
          Ver productos sin registrarme
        </a>
      </section>

    <!-- PANEL ANIMADO -->
      <section class="auth-overlay">

        <div class="overlay-content overlay-register">
          <div class="auth-hero-photo">
            <img src="../images/consumir.jpg" alt="Empanadas Delicias Benditas">
          </div>
          <h2>¿Nuevo aquí?</h2>
          <p>Crea tu cuenta para guardar productos y hacer pedidos más rápido.</p>
          <div class="auth-overlay-tags">
            <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12c3-6 11-6 16 0-5 6-13 6-16 0Z"/><path d="M8 12h8"/></svg>Fritos</span>
            <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v18M5 7l14 10M19 7 5 17"/></svg>Congelados</span>
            <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-3 4 3 4H5l3-4-3-4Z"/></svg>Hojaldrados</span>
          </div>
          <button type="button" id="showRegister" class="overlay-action">
            <span>Registrarse</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
          </button>
        </div>

        <div class="overlay-content overlay-login">
          <div class="auth-hero-photo">
            <img src="../images/productos/empanada-de-papa-y-carne-30-gr.jpg" alt="Productos artesanales Delicias Benditas">
          </div>
          <h2>¡Bienvenido!</h2>
          <p>Ingresa con tu cuenta o continúa viendo el catálogo como invitado.</p>
          <div class="auth-overlay-tags">
            <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg>Clientes</span>
            <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5h14v14H5z"/><path d="M8 9h8M8 13h8"/></svg>Pedidos</span>
            <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3c4 4 6 7 6 10a6 6 0 0 1-12 0c0-3 2-6 6-10Z"/></svg>Sabor local</span>
          </div>
          <button type="button" id="showLogin" class="overlay-action overlay-return-btn">
            <span>Ingresar</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 5l-7 7 7 7"/></svg>
          </button>
        </div>

      </section>

    </div>
  </main>

  <footer id="footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <div class="footer-logo-main">Delicias Benditas</div>
          <div class="footer-logo-sub">Tradición & Sabor · Medellín</div>
          <p class="footer-desc">Fritos, congelados y hojaldrados artesanales para hogares, reuniones y negocios en Medellín y Antioquia. Tradición, calidad y frescura desde el año 2013.</p>
          <div class="social-links">
            <a href="../contacto" class="social-btn" title="Facebook" aria-label="Facebook"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a>
            <a href="../contacto" class="social-btn" title="Instagram" aria-label="Instagram"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a>
            <a href="../contacto" class="social-btn" title="TikTok" aria-label="TikTok"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-2.88 2.5 2.89 2.89 0 01-2.89-2.89 2.89 2.89 0 012.89-2.89c.28 0 .54.04.79.1V9.01a6.33 6.33 0 00-.79-.05 6.34 6.34 0 00-6.34 6.34 6.34 6.34 0 006.34 6.34 6.34 6.34 0 006.33-6.34V8.75a8.26 8.26 0 004.84 1.56V6.86a4.85 4.85 0 01-1.07-.17z"/></svg></a>
            <a href="https://wa.me/573046180514" class="social-btn" title="WhatsApp" aria-label="WhatsApp"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg></a>
          </div>
        </div>
        <div>
          <div class="footer-col-title">Navegación</div>
          <ul class="footer-links">
            <li><a href="../productos">Congelados</a></li>
            <li><a href="../productos?linea=listos">Listos para consumir y hojaldrados</a></li>
            <li><a href="../productos?linea=miniproductos">Miniproductos</a></li>
            <li><a href="../nosotros">Nosotros</a></li>
            <li><a href="../consejos">Consejos del Cura</a></li>
            <li><a href="../productos?carrito=1">Mi carrito</a></li>
            <li><a href="../login/">Ingresar / Registrarme</a></li>
          </ul>
        </div>
        <div>
          <div class="footer-col-title">Horarios</div>
          <div class="footer-hours-item"><span class="days">Lunes – Viernes</span><span class="time">7am – 5pm</span></div>
          <div style="font-size:.68rem;color:rgba(255,226,120,.3);padding:4px 0 9px;border-bottom:1px solid rgba(255,226,120,.07);letter-spacing:.1em;text-transform:uppercase;font-weight:900">Jornada continua</div>
          <div class="footer-hours-item"><span class="days">Sábados</span><span class="time">7am – 12m</span></div>
          <div class="footer-hours-item" style="border:none"><span class="days">Domingos</span><span class="time" style="color:rgba(255,226,120,.28)">Cerrado</span></div>
          <div style="margin-top:16px;padding:13px 15px;background:rgba(255,226,120,.06);border-radius:5px;border:1px solid rgba(255,226,120,.1)">
            <div style="font-size:.72rem;color:var(--amarillo);font-weight:900;letter-spacing:.1em;text-transform:uppercase;margin-bottom:5px">Despacho puntual</div>
            <div style="font-size:.78rem;color:rgba(255,226,120,.42);line-height:1.65;font-weight:300">Pedidos antes de las 4pm se despachan el mismo día.</div>
          </div>
        </div>
        <div>
          <div class="footer-col-title">Contacto</div>
          <div class="footer-contact-item"><div class="footer-contact-icon">Tel</div><div class="footer-contact-info"><div class="lbl">Teléfono fijo</div><div class="val">444-5046</div></div></div>
          <div class="footer-contact-item"><div class="footer-contact-icon">WA</div><div class="footer-contact-info"><div class="lbl">Celular / WhatsApp</div><div class="val">304 618 0514</div></div></div>
          <div class="footer-contact-item"><div class="footer-contact-icon">Dir</div><div class="footer-contact-info"><div class="lbl">Dirección</div><div class="val">Carrera 47 # 48 65 INT 803<br>Medellín, Antioquia</div></div></div>
          <a href="https://wa.me/573046180514?text=Hola,%20me%20interesa%20conocer%20sus%20productos" class="btn btn-amarillo" style="margin-top:10px;width:100%;justify-content:center;font-size:.9rem">Escribir por WhatsApp</a>
        </div>
      </div>
      <div class="footer-bottom">
        <div class="footer-copy"><strong>© 2026 Delicias Benditas.</strong> <span>Todos los derechos reservados.</span></div>
        <div class="footer-tagline">CON SABOR, CON BENDICIÓN</div>
      </div>
    </div>
  </footer>

  <script>
    const card = document.getElementById('authCard');
    const btnRegister = document.getElementById('showRegister');
    const btnLogin = document.getElementById('showLogin');

    btnRegister.addEventListener('click', () => {
      card.classList.add('active');
    });

    if (new URLSearchParams(location.search).get('modo') === 'registro') card.classList.add('active');

    btnLogin.addEventListener('click', () => {
      card.classList.remove('active');
    });

    setTimeout(() => {
      const alert = document.querySelector('.auth-alert');
      if (alert) alert.classList.add('hide');
    }, 3500);

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
      button.addEventListener('click', () => {
        const input = button.closest('.auth-field')?.querySelector('[data-password-input]');
        if (!input) return;

        const showPassword = input.type === 'password';
        input.type = showPassword ? 'text' : 'password';
        button.setAttribute('aria-label', showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
      });
    });
  </script>

</body>
</html>
