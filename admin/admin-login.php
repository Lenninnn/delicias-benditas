<?php


require_once __DIR__ . "/../sesion.php";

if (isset($_SESSION["admin_id"])) {
  header("Location: admin-dashboard");
  exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  verify_auth_form();
  require_once __DIR__ . "/../conexion.php";
  $email = trim($_POST["email"] ?? "");
  $password = $_POST["password"] ?? "";

  if ($email === "" || $password === "") {
    $error = "Ingresa el correo y la contraseña.";
  } else {
    $stmt = $conn->prepare("SELECT id, nombre, email, password FROM admins WHERE email = ? LIMIT 1");

    if (!$stmt) {
      error_log("Delicias Benditas: error al preparar consulta de admin.");
      $error = "El acceso no está disponible en este momento. Intenta de nuevo más tarde.";
    } else {
      $stmt->bind_param("s", $email);
      $stmt->execute();

      $stmt->bind_result($id, $nombre, $adminEmail, $hash);
      $adminExists = $stmt->fetch();
      $stmt->close();

      if ($adminExists && password_verify($password, $hash)) {
        session_regenerate_id(true);
        $_SESSION["admin_id"] = $id;
        $_SESSION["admin_nombre"] = $nombre;
        $_SESSION["admin_email"] = $adminEmail;

        header("Location: admin-dashboard");
        exit;
      } else {
        $error = "Correo o contraseña incorrectos.";
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Admin | Delicias Benditas</title>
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
}

* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

body {
  min-height: 100vh;
  display: grid;
  place-items: center;
  padding: 24px;
  font-family: var(--font-body);
  background:
    radial-gradient(circle at 20% 20%, rgba(255,226,120,.35), transparent 28%),
    linear-gradient(135deg, var(--vino-dark), var(--vino));
  color: var(--texto);
}

.login-card {
  width: min(430px, 100%);
  background: var(--blanco);
  border-radius: 28px;
  padding: 34px;
  box-shadow: 0 24px 70px rgba(128,29,58,.25);
  border: 1px solid rgba(255,226,120,.35);
}

.login-logo {
  display: flex;
  justify-content: center;
  margin-bottom: 24px;
}

.login-logo img {
  width: 220px;
  max-width: 80%;
}

h1 {
  font-family: var(--font-display);
  font-size: 3rem;
  line-height: .95;
  letter-spacing: .04em;
  color: var(--vino);
  text-align: center;
  margin-bottom: 8px;
}

p {
  color: var(--texto-suave);
  text-align: center;
  line-height: 1.6;
  margin-bottom: 26px;
}

.login-form {
  display: grid;
  gap: 16px;
}

label {
  display: grid;
  gap: 8px;
  color: var(--vino);
  font-size: .75rem;
  font-weight: 900;
  letter-spacing: .12em;
  text-transform: uppercase;
}

input {
  width: 100%;
  height: 52px;
  border: 1px solid rgba(128,29,58,.18);
  border-radius: 14px;
  background: #fff;
  padding: 0 16px;
  font: inherit;
  outline: none;
}

input:focus {
  border-color: var(--vino);
  box-shadow: 0 0 0 4px rgba(128,29,58,.08);
}

button {
  height: 52px;
  border: none;
  border-radius: 999px;
  background: var(--vino);
  color: var(--crema);
  font-weight: 900;
  text-transform: uppercase;
  letter-spacing: .1em;
  cursor: pointer;
}

button:hover {
  background: var(--vino-dark);
}

.alert {
  padding: 12px 14px;
  border-radius: 14px;
  font-weight: 900;
  text-align: center;
  margin-bottom: 16px;
}

.alert.error {
  background: rgba(128,29,58,.10);
  color: var(--vino);
  border: 1px solid rgba(128,29,58,.18);
}

.back-link {
  display: block;
  margin-top: 18px;
  text-align: center;
  color: var(--vino);
  font-weight: 900;
  text-decoration: none;
}
</style>
</head>

<body>

<div class="login-card">
  <div class="login-logo">
    <img src="../images/delicias-benditas-logo-500.png" alt="Delicias Benditas">
  </div>

  <h1>Panel Admin</h1>
  <p>Ingresa para administrar fotos, videos, posts y experiencias.</p>

  <?php if ($error): ?>
    <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <form method="POST" class="login-form">
    <input type="hidden" name="auth_token" value="<?php echo auth_form_token(); ?>">
    <label>
      Correo
      <input type="email" name="email" placeholder="admin@deliciasbenditas.com" required>
    </label>

    <label>
      Contraseña
      <input type="password" name="password" placeholder="••••••••" required>
    </label>

    <button type="submit">Ingresar</button>
  </form>

  <a href="../" class="back-link">Volver al inicio</a>
</div>

</body>
</html>
