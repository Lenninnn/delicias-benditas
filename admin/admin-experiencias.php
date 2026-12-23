<?php
require_once __DIR__ . "/auth-admin.php";
require_admin();

require_once __DIR__ . "/../conexion.php";

$mensaje = "";
$error = "";

$uploadDir = __DIR__ . "/../uploads/experiencias/";
$publicDir = "uploads/experiencias/";

if (!is_dir($uploadDir)) {
  mkdir($uploadDir, 0755, true);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  verify_auth_form();
  $titulo = trim($_POST["titulo"] ?? "");
  $descripcion = trim($_POST["descripcion"] ?? "");
  $categoria = trim($_POST["categoria"] ?? "Galería");
  $destacado = isset($_POST["destacado"]) ? 1 : 0;
  $estado = $_POST["estado"] ?? "activo";

  if ($titulo === "") {
    $error = "El título es obligatorio.";
  } elseif (!isset($_FILES["archivo"]) || $_FILES["archivo"]["error"] !== UPLOAD_ERR_OK) {
    $error = "Debes seleccionar una foto o video válido.";
  } else {
    $file = $_FILES["archivo"];
    $maxSize = 120 * 1024 * 1024;

    if ($file["size"] > $maxSize) {
      $error = "El archivo supera el límite permitido de 120 MB.";
    } else {
      $allowedImages = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
      $allowedVideos = ["video/mp4" => "mp4", "video/webm" => "webm", "video/quicktime" => "mov"];

      $mime = mime_content_type($file["tmp_name"]);

      if (isset($allowedImages[$mime])) {
        $tipo = "foto";
        $extension = $allowedImages[$mime];
      } elseif (isset($allowedVideos[$mime])) {
        $tipo = "video";
        $extension = $allowedVideos[$mime];
      } else {
        $error = "Formato no permitido. Usa JPG, PNG, WEBP, MP4, WEBM o MOV.";
      }

      if (!$error) {
        $safeName = "experiencia_" . date("Ymd_His") . "_" . bin2hex(random_bytes(4)) . "." . $extension;

        $targetPath = $uploadDir . $safeName;
        $publicPath = $publicDir . $safeName;

        if (move_uploaded_file($file["tmp_name"], $targetPath)) {
          $stmt = $conn->prepare("
            INSERT INTO experiencias 
            (titulo, descripcion, tipo, archivo, categoria, destacado, estado) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
          ");

          if (!$stmt) {
            error_log("Delicias Benditas: error al preparar guardado de experiencia.");
            $error = "No se pudo guardar el contenido en este momento.";
          } else {
            $stmt->bind_param(
              "sssssis",
              $titulo,
              $descripcion,
              $tipo,
              $publicPath,
              $categoria,
              $destacado,
              $estado
            );

            if ($stmt->execute()) {
              $mensaje = "Contenido subido correctamente.";
            } else {
              error_log("Delicias Benditas: error al insertar experiencia (" . $stmt->errno . ").");
              $error = "No se pudo guardar el contenido en la base de datos.";
            }

            $stmt->close();
          }
        } else {
          $error = "No se pudo subir el archivo.";
        }
      }
    }
  }
}

$items = [];
$result = $conn->query("SELECT * FROM experiencias ORDER BY created_at DESC");

if ($result) {
  while ($row = $result->fetch_assoc()) {
    $items[] = $row;
  }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Experiencias | Delicias Benditas</title>
<link rel="icon" href="../images/favicon.webp" type="image/webp">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Lato:wght@300;400;700;900&display=swap" rel="stylesheet">

<style>
:root {
  --vino: #801D3A;
  --vino-dark: #801D3A;
  --crema: #fff;
  --crema-light: #fff;
  --amarillo: #FFE278;
  --texto: #801D3A;
  --texto-suave: #801D3A;
  --blanco: #fff;
  --font-display: 'Bebas Neue', sans-serif;
  --font-body: 'Lato', sans-serif;
  --shadow: 0 18px 50px rgba(128,29,58,.12);
}

* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

body {
  min-height: 100vh;
  font-family: var(--font-body);
  background:
    radial-gradient(circle at 10% 10%, rgba(255,226,120,.34), transparent 28%),
    radial-gradient(circle at 90% 0%, rgba(128,29,58,.10), transparent 30%),
    var(--crema-light);
  color: var(--texto);
  padding: 32px;
}

.admin-wrap {
  width: min(1180px, 100%);
  margin: 0 auto;
}

.admin-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 20px;
  margin-bottom: 28px;
}

.admin-head h1 {
  font-family: var(--font-display);
  color: var(--vino);
  font-size: clamp(3rem, 7vw, 5rem);
  line-height: .9;
  letter-spacing: .04em;
}

.admin-head p,
.admin-head small {
  display: block;
  margin-top: 8px;
  color: var(--texto-suave);
  line-height: 1.6;
}

.admin-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.btn {
  min-height: 44px;
  padding: 0 22px;
  border-radius: 999px;
  border: none;
  background: var(--vino);
  color: var(--crema);
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-weight: 900;
  text-transform: uppercase;
  letter-spacing: .08em;
  font-size: .82rem;
  cursor: pointer;
}

.btn:hover {
  background: var(--vino-dark);
}

.btn.alt {
  background: var(--amarillo);
  color: var(--vino);
}

.btn.danger {
  background: #801D3A;
  color: #fff;
}

.btn.submit {
  min-width: 220px;
}

.alert {
  padding: 14px 18px;
  border-radius: 16px;
  margin-bottom: 18px;
  font-weight: 900;
}

.alert.ok {
  background: rgba(255,226,120,.12);
  color: #801D3A;
  border: 1px solid rgba(255,226,120,.18);
}

.alert.error {
  background: rgba(128,29,58,.10);
  color: var(--vino);
  border: 1px solid rgba(128,29,58,.18);
}

.admin-panel {
  background: var(--blanco);
  border: 1px solid rgba(128,29,58,.12);
  border-radius: 28px;
  box-shadow: var(--shadow);
  overflow: hidden;
  margin-bottom: 28px;
}

.admin-panel-head {
  padding: 22px 26px;
  border-bottom: 1px solid rgba(128,29,58,.08);
  background: linear-gradient(180deg, #fff, #fff);
}

.admin-panel-head h2 {
  font-family: var(--font-display);
  color: var(--vino);
  font-size: 2rem;
  letter-spacing: .05em;
}

.admin-form-grid {
  padding: 26px;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 18px;
}

.form-group {
  display: grid;
  gap: 8px;
}

.form-group.full {
  grid-column: 1 / -1;
}

label {
  color: var(--vino);
  font-size: .76rem;
  font-weight: 900;
  letter-spacing: .12em;
  text-transform: uppercase;
}

input,
textarea,
select {
  width: 100%;
  border: 1px solid rgba(128,29,58,.16);
  border-radius: 16px;
  padding: 14px 16px;
  font: inherit;
  background: #fff;
  color: var(--texto);
  outline: none;
}

textarea {
  min-height: 120px;
  resize: vertical;
}

input:focus,
textarea:focus,
select:focus {
  border-color: rgba(128,29,58,.36);
  box-shadow: 0 0 0 4px rgba(128,29,58,.08);
}

.check-row {
  display: flex;
  align-items: center;
  gap: 10px;
}

.check-row input {
  width: auto;
}

.form-submit {
  grid-column: 1 / -1;
  display: flex;
  justify-content: flex-end;
}

.table-wrap {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  padding: 16px;
  text-align: left;
  border-bottom: 1px solid rgba(128,29,58,.08);
  vertical-align: middle;
}

th {
  color: var(--vino);
  font-size: .72rem;
  font-weight: 900;
  letter-spacing: .12em;
  text-transform: uppercase;
  background: var(--crema-light);
}

td {
  color: var(--texto-suave);
  font-size: .92rem;
}

.preview {
  width: 88px;
  height: 68px;
  border-radius: 14px;
  object-fit: contain;
  background: #fff;
}

.badge {
  display: inline-flex;
  padding: 6px 10px;
  border-radius: 999px;
  background: rgba(128,29,58,.08);
  color: var(--vino);
  font-size: .7rem;
  font-weight: 900;
  text-transform: uppercase;
}

.badge.ok {
  background: rgba(255,226,120,.12);
  color: #801D3A;
}

.badge.off {
  background: rgba(128,29,58,.10);
  color: var(--vino);
}

.delete-link {
  color: #801D3A;
  font-weight: 900;
  text-decoration: none;
}

.delete-link:hover {
  text-decoration: underline;
}

@media(max-width: 760px) {
  body {
    padding: 18px;
  }

  .admin-head {
    display: grid;
  }

  .admin-form-grid {
    grid-template-columns: 1fr;
    padding: 20px;
  }

  .form-submit {
    justify-content: stretch;
  }

  .btn {
    width: 100%;
  }
}

/* Preloader y modal de confirmación al eliminar/subir */
.exp-overlay {
  position: fixed;
  inset: 0;
  z-index: 9999;
  display: grid;
  place-items: center;
  padding: 20px;
  background: rgba(42, 10, 20, .58);
  backdrop-filter: blur(6px);
  opacity: 0;
  visibility: hidden;
  transition: opacity .24s ease, visibility .24s ease;
}
.exp-overlay.is-open { opacity: 1; visibility: visible; }
.exp-modal-card {
  width: min(420px, 100%);
  background: #fff;
  border-radius: 26px;
  padding: 32px 28px;
  text-align: center;
  border: 1px solid rgba(128, 29, 58, .15);
  box-shadow: 0 28px 70px rgba(42, 10, 20, .34);
  transform: translateY(14px) scale(.96);
  transition: transform .28s cubic-bezier(.2, .8, .2, 1);
}
.exp-overlay.is-open .exp-modal-card { transform: translateY(0) scale(1); }
.exp-spinner-wrap {
  position: relative;
  width: 72px;
  height: 72px;
  margin: 0 auto 18px;
  display: grid;
  place-items: center;
}
.exp-ring {
  position: absolute;
  inset: 0;
  border-radius: 50%;
  border: 4px solid rgba(128, 29, 58, .12);
  border-top-color: #801D3A;
  border-right-color: #FFE278;
  animation: expSpin .85s linear infinite;
}
.exp-ring-inner {
  position: absolute;
  inset: 10px;
  border-radius: 50%;
  border: 3px solid rgba(255, 226, 120, .25);
  border-bottom-color: #801D3A;
  animation: expSpin 1.25s linear infinite reverse;
}
.exp-spinner-icon {
  color: #801D3A;
  animation: expPulse 1.4s ease-in-out infinite;
}
.exp-modal-card h3 {
  font-family: var(--font-display);
  font-size: 2rem;
  letter-spacing: .04em;
  color: var(--vino);
  margin-bottom: 6px;
}
.exp-modal-card p {
  font-size: .94rem;
  color: #5c2a39;
  line-height: 1.5;
  margin-bottom: 18px;
}
.exp-progress {
  height: 6px;
  border-radius: 999px;
  background: rgba(128, 29, 58, .1);
  overflow: hidden;
}
.exp-progress-bar {
  height: 100%;
  width: 45%;
  border-radius: 999px;
  background: linear-gradient(90deg, #801D3A, #FFE278, #801D3A);
  animation: expSlide 1.15s ease-in-out infinite;
}
.exp-modal-actions {
  display: flex;
  gap: 10px;
  justify-content: center;
  flex-wrap: wrap;
}
.exp-modal-actions .btn { min-width: 130px; }
tr.is-deleting {
  background: #fff2f4;
  opacity: .45;
  transition: opacity .35s ease, transform .35s ease;
}
tr.is-deleted {
  opacity: 0;
  transform: translateX(18px);
}
@keyframes expSpin { to { transform: rotate(360deg); } }
@keyframes expPulse { 50% { transform: scale(1.12); opacity: .75; } }
@keyframes expSlide {
  0% { transform: translateX(-110%); }
  100% { transform: translateX(250%); }
}
</style>
</head>

<body>

<div class="admin-wrap">

  <div class="admin-head">
    <div>
      <h1>Admin Experiencias</h1>
      <p>Sube y administra el contenido público de experiencias.</p>
      <small>Sesión iniciada como: <?php echo htmlspecialchars($_SESSION["admin_nombre"] ?? "Admin"); ?></small>
    </div>

    <div class="admin-actions">
      <a href="admin-dashboard" class="btn alt">Panel</a>
      <a href="../experiencias" class="btn alt">Ver galería</a>
      <a href="admin-logout" class="btn danger">Cerrar sesión</a>
    </div>
  </div>

  <?php if ($mensaje): ?>
    <div class="alert ok"><?php echo htmlspecialchars($mensaje); ?></div>
  <?php elseif (isset($_GET["eliminado"])): ?>
    <div class="alert ok">✔ Experiencia eliminada correctamente.</div>
  <?php endif; ?>

  <div class="alert ok" id="expDynamicAlert" hidden></div>

  <?php if ($error): ?>
    <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <section class="admin-panel">
    <div class="admin-panel-head">
      <h2>Subir nuevo contenido</h2>
    </div>

    <form class="admin-form-grid" method="POST" enctype="multipart/form-data">
      <input type="hidden" name="auth_token" value="<?php echo auth_form_token(); ?>">
      <div class="form-group">
        <label for="titulo">Título</label>
        <input type="text" id="titulo" name="titulo" placeholder="Ej: Cliente disfrutando empanadas" required>
      </div>

      <div class="form-group">
        <label for="categoria">Etiqueta / Categoría</label>
        <select id="categoria" name="categoria">
          <option value="Galería">Galería</option>
          <option value="Community Manager">Community Manager</option>
          <option value="Clientes">Clientes</option>
          <option value="Eventos">Eventos</option>
          <option value="Productos">Productos</option>
          <option value="Puntos de venta">Puntos de venta</option>
          <option value="Redes sociales">Redes sociales</option>
          <option value="Instagram Post">Instagram Post</option>
          <option value="TikTok">TikTok</option>
        </select>
      </div>

      <div class="form-group full">
        <label for="descripcion">Mini descripción</label>
        <textarea id="descripcion" name="descripcion" placeholder="Escribe una descripción corta del contenido..."></textarea>
      </div>

      <div class="form-group">
        <label for="archivo">Foto o video</label>
        <input type="file" id="archivo" name="archivo" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime" required>
      </div>

      <div class="form-group">
        <label for="estado">Estado</label>
        <select id="estado" name="estado">
          <option value="activo">Activo</option>
          <option value="inactivo">Inactivo</option>
        </select>
      </div>

      <div class="form-group full">
        <label class="check-row">
          <input type="checkbox" name="destacado" value="1">
          Marcar como destacado
        </label>
      </div>

      <div class="form-submit">
        <button type="submit" class="btn submit">Subir contenido</button>
      </div>
    </form>
  </section>

  <section class="admin-panel">
    <div class="admin-panel-head">
      <h2>Contenido subido</h2>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Vista</th>
            <th>Título</th>
            <th>Tipo</th>
            <th>Etiqueta</th>
            <th>Estado</th>
            <th>Destacado</th>
            <th>Fecha</th>
            <th>Acción</th>
          </tr>
        </thead>

        <tbody>
          <?php if (count($items) > 0): ?>
            <?php foreach ($items as $item): ?>
              <tr>
                <td>
                  <?php if ($item["tipo"] === "foto"): ?>
                    <img class="preview" src="../<?php echo htmlspecialchars($item["archivo"]); ?>" alt="">
                  <?php else: ?>
                    <video class="preview" src="../<?php echo htmlspecialchars($item["archivo"]); ?>"></video>
                  <?php endif; ?>
                </td>

                <td><?php echo htmlspecialchars($item["titulo"]); ?></td>
                <td><span class="badge"><?php echo htmlspecialchars($item["tipo"]); ?></span></td>
                <td><?php echo htmlspecialchars($item["categoria"]); ?></td>

                <td>
                  <?php if ($item["estado"] === "activo"): ?>
                    <span class="badge ok">Activo</span>
                  <?php else: ?>
                    <span class="badge off">Inactivo</span>
                  <?php endif; ?>
                </td>

                <td><?php echo ((int)$item["destacado"] === 1) ? "Sí" : "No"; ?></td>
                <td><?php echo htmlspecialchars($item["created_at"]); ?></td>

                <td>
                  <form method="POST" action="experiencias-delete" class="delete-exp-form" data-title="<?php echo htmlspecialchars($item["titulo"], ENT_QUOTES, "UTF-8"); ?>" style="display:inline">
                    <input type="hidden" name="auth_token" value="<?php echo auth_form_token(); ?>">
                    <input type="hidden" name="id" value="<?php echo (int)$item["id"]; ?>">
                    <button type="submit" class="delete-link" style="border:0;cursor:pointer;font:inherit">Eliminar</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="8">Todavía no hay contenido subido.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

</div>

<!-- Modal de confirmación bonito -->
<div class="exp-overlay" id="expConfirmModal" role="dialog" aria-modal="true" aria-labelledby="expConfirmTitle" hidden>
  <div class="exp-modal-card">
    <div class="exp-spinner-wrap" style="background:rgba(192,36,63,.1);border-radius:50%;width:64px;height:64px">
      <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#c0243f" stroke-width="2" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg>
    </div>
    <h3 id="expConfirmTitle">¿Eliminar experiencia?</h3>
    <p id="expConfirmText">Esta acción eliminará el archivo y lo quitará de la galería pública.</p>
    <div class="exp-modal-actions">
      <button type="button" class="btn alt" id="expConfirmCancel">Cancelar</button>
      <button type="button" class="btn danger" id="expConfirmOk">Sí, eliminar</button>
    </div>
  </div>
</div>

<!-- Preloader animado al eliminar o subir -->
<div class="exp-overlay" id="expPreloader" role="status" aria-live="polite" hidden>
  <div class="exp-modal-card">
    <div class="exp-spinner-wrap" aria-hidden="true">
      <span class="exp-ring"></span>
      <span class="exp-ring-inner"></span>
      <svg class="exp-spinner-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
    </div>
    <h3 id="expPreloaderTitle">Eliminando experiencia…</h3>
    <p id="expPreloaderText">Estamos borrando el archivo y actualizando la galería.</p>
    <div class="exp-progress"><div class="exp-progress-bar"></div></div>
  </div>
</div>

<script>
(() => {
  const modal = document.getElementById('expConfirmModal');
  const confirmText = document.getElementById('expConfirmText');
  const btnCancel = document.getElementById('expConfirmCancel');
  const btnOk = document.getElementById('expConfirmOk');
  const preloader = document.getElementById('expPreloader');
  const preTitle = document.getElementById('expPreloaderTitle');
  const preText = document.getElementById('expPreloaderText');
  const dynAlert = document.getElementById('expDynamicAlert');
  const uploadForm = document.querySelector('.admin-form-grid');
  let activeDeleteForm = null;

  const showOverlay = (el) => {
    if (!el) return;
    el.hidden = false;
    requestAnimationFrame(() => el.classList.add('is-open'));
  };
  const hideOverlay = (el) => {
    if (!el) return;
    el.classList.remove('is-open');
    setTimeout(() => { el.hidden = true; }, 240);
  };

  const showNotice = (msg, isError = false) => {
    if (!dynAlert) return;
    dynAlert.className = isError ? 'alert error' : 'alert ok';
    dynAlert.textContent = (isError ? '✖ ' : '✔ ') + msg;
    dynAlert.hidden = false;
    dynAlert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  };

  if (uploadForm) {
    uploadForm.addEventListener('submit', () => {
      preTitle.textContent = 'Subiendo contenido…';
      preText.textContent = 'Estamos guardando tu archivo en la galería. No cierres esta ventana.';
      showOverlay(preloader);
    });
  }

  document.querySelectorAll('.delete-exp-form').forEach((form) => {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      activeDeleteForm = form;
      const title = form.dataset.title || 'este contenido';
      confirmText.textContent = `Se eliminará «${title}» de la galería pública y del servidor.`;
      showOverlay(modal);
    });
  });

  btnCancel?.addEventListener('click', () => {
    activeDeleteForm = null;
    hideOverlay(modal);
  });
  modal?.addEventListener('click', (e) => {
    if (e.target === modal) { activeDeleteForm = null; hideOverlay(modal); }
  });

  btnOk?.addEventListener('click', async () => {
    if (!activeDeleteForm) return;
    const form = activeDeleteForm;
    const row = form.closest('tr');
    const title = form.dataset.title || 'experiencia';
    activeDeleteForm = null;
    hideOverlay(modal);

    preTitle.textContent = 'Eliminando experiencia…';
    preText.textContent = `Borrando «${title}» y actualizando la galería.`;
    showOverlay(preloader);
    row?.classList.add('is-deleting');

    try {
      const [res] = await Promise.all([
        fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          credentials: 'same-origin'
        }),
        new Promise((r) => setTimeout(r, 450))
      ]);
      const data = await res.json();
      if (!res.ok || !data.ok) throw new Error(data.message || 'No se pudo eliminar.');

      row?.classList.add('is-deleted');
      setTimeout(() => {
        row?.remove();
        const tbody = document.querySelector('tbody');
        const remaining = tbody ? tbody.querySelectorAll('tr').length : 0;
        if (tbody && remaining === 0) {
          tbody.innerHTML = '<tr><td colspan="8">Todavía no hay contenido subido.</td></tr>';
        }
        const badge = document.querySelector('.admin-panel-head span');
        if (badge) badge.textContent = `${remaining} registros`;
      }, 280);

      showNotice(data.message || 'Experiencia eliminada correctamente.');
    } catch (err) {
      row?.classList.remove('is-deleting');
      showNotice(err.message || 'Error al eliminar. Inténtalo de nuevo.', true);
    } finally {
      hideOverlay(preloader);
    }
  });
})();
</script>

</body>
</html>
