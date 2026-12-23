<?php
require_once __DIR__ . "/sesion.php";
require_once __DIR__ . "/pagos/wompi.php";

$logueado = isset($_SESSION["cliente_id"]);
$cliente_nombre = $_SESSION["cliente_nombre"] ?? "Invitado";

require __DIR__ . "/pagos/catalogo.php";

if (!isset($_SESSION["carrito"])) {
    $_SESSION["carrito"] = [];
}

function format_price(int $price): string {
    return "$" . number_format($price, 0, ",", ".") . " COP";
}

function clean_text(string $value): string {
    return trim(strtolower($value));
}

function is_mini_producto(array $producto): bool {
    if (($producto["linea"] ?? "") === "temporada") return false;
    $texto = clean_text(($producto["nombre"] ?? "") . " " . ($producto["categoria"] ?? "") . " " . ($producto["detalle"] ?? ""));
    return preg_match('/\b(15|17|20|25|30)gr\b/', $texto) === 1 || strpos($texto, "coctel") !== false || strpos($texto, "mini") !== false;
}

function current_query_without(array $remove): string {
    $params = $_GET;
    foreach ($remove as $key) unset($params[$key]);
    return http_build_query($params);
}

function is_json_request(): bool {
    $accept = $_SERVER["HTTP_ACCEPT"] ?? "";
    $requested_with = $_SERVER["HTTP_X_REQUESTED_WITH"] ?? "";

    return stripos($accept, "application/json") !== false || strtolower($requested_with) === "xmlhttprequest";
}

function build_cart_state(array $productos_por_id): array {
    $total_carrito = 0;
    $unidades_carrito = 0;
    $carrito_items = [];

    foreach ($_SESSION["carrito"] as $id => $cantidad) {
        if (!isset($productos_por_id[$id])) continue;

        $producto = $productos_por_id[$id];
        if (!empty($producto["consultar_whatsapp"]) || (int)($producto["precio"] ?? 0) <= 0) continue;
        $cantidad = max(0, (int)$cantidad);
        $subtotal = $producto["precio"] * $cantidad;

        $total_carrito += $subtotal;
        $unidades_carrito += $cantidad;

        $carrito_items[] = [
            "producto" => $producto,
            "id" => $producto["id"],
            "nombre" => $producto["nombre"],
            "imagen" => $producto["imagen"] ?? "",
            "cantidad" => $cantidad,
            "precio" => $producto["precio"],
            "precio_formatted" => format_price($producto["precio"]),
            "subtotal" => $subtotal,
            "subtotal_formatted" => format_price($subtotal)
        ];
    }

    return [
        "total" => $total_carrito,
        "total_formatted" => format_price($total_carrito),
        "unidades" => $unidades_carrito,
        "items" => $carrito_items,
        "payment_ref" => wompi_cart_reference($carrito_items),
    ];
}

/* El carrito vive en la sesión: los invitados también pueden llenarlo. Iniciar sesión se pide al finalizar. */
if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST") {
    $json_request = is_json_request();

    verify_auth_form();
    $accion = $_POST["accion"] ?? "";
    if ($accion === "pagar_wompi") {
        if (!$logueado) { header("Location: login/"); exit; }
        $checkout = build_cart_state($productos_por_id);
        if (!$checkout['payment_ref'] || $checkout['payment_ref'] !== ($_POST['referencia'] ?? null)) {
            http_response_code(409);
            exit('Actualiza el carrito y revisa el total antes de pagar.');
        }
        wompi_start($checkout);
    }
    $return_query = $_POST["return_query"] ?? current_query_without(["added", "removed", "error"]);
    $message = "Carrito actualizado.";
    $added_product = "";

    if ($accion === "agregar") {
        $id = $_POST["producto_id"] ?? "";
        $cantidad = max(1, min(99, (int)($_POST["cantidad"] ?? 1)));

        if (isset($productos_por_id[$id]) && empty($productos_por_id[$id]["consultar_whatsapp"]) && (int)($productos_por_id[$id]["precio"] ?? 0) > 0) {
            $_SESSION["carrito"][$id] = ($_SESSION["carrito"][$id] ?? 0) + $cantidad;
            $added_product = $productos_por_id[$id]["nombre"];
            $message = "Producto agregado.";

            if (($_POST["ir_checkout"] ?? "") === "1" && !$json_request) {
                header("Location: pagos/checkout");
                exit;
            }

            if ($json_request) {
                header("Content-Type: application/json; charset=utf-8");
                echo json_encode(array_merge([
                    "ok" => true,
                    "message" => $message,
                    "added_product" => $added_product
                ], build_cart_state($productos_por_id)), JSON_UNESCAPED_UNICODE);
                exit;
            }

            $separator = $return_query ? "&" : "";
            header("Location: productos?" . $return_query . $separator . "added=" . urlencode($id));
            exit;
        }

        if ($json_request) {
            http_response_code(400);
            header("Content-Type: application/json; charset=utf-8");
            echo json_encode([
                "ok" => false,
                "message" => "No encontramos ese producto."
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    if ($accion === "quitar") {
        $id = $_POST["producto_id"] ?? "";
        unset($_SESSION["carrito"][$id]);
        $message = "Producto retirado.";

        if ($json_request) {
            header("Content-Type: application/json; charset=utf-8");
            echo json_encode(array_merge([
                "ok" => true,
                "message" => $message,
                "added_product" => ""
            ], build_cart_state($productos_por_id)), JSON_UNESCAPED_UNICODE);
            exit;
        }

        $separator = $return_query ? "&" : "";
        header("Location: productos?" . $return_query . $separator . "removed=1");
        exit;
    }

    if ($accion === "vaciar") {
        $_SESSION["carrito"] = [];

        if ($json_request) {
            header("Content-Type: application/json; charset=utf-8");
            echo json_encode(array_merge([
                "ok" => true,
                "message" => "Carrito vacío.",
                "added_product" => ""
            ], build_cart_state($productos_por_id)), JSON_UNESCAPED_UNICODE);
            exit;
        }

        header("Location: productos" . ($return_query ? "?" . $return_query : ""));
        exit;
    }

    if ($json_request) {
        http_response_code(400);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode([
            "ok" => false,
            "message" => "Acción no válida."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$linea = $_GET["linea"] ?? "todos";
if ($linea === "listos") $linea = "fritos";
$categoria = $_GET["categoria"] ?? "todos";
$busqueda = trim($_GET["q"] ?? "");
$orden = $_GET["orden"] ?? "destacados";

/* Las líneas NO filtran: llevan a su sección. Solo categoría y búsqueda ocultan productos. */
$lineas = [
    "todos" => "Todos",
    "fritos" => "Fritos",
    "congelados" => "Congelados",
    "hojaldrados" => "Hojaldrados",
    "temporada" => "Por temporada",
];
$grupos = [
    "fritos" => "Fritos",
    "congelados" => "Congelados",
    "hojaldrados" => "Hojaldrados",
    "temporada" => "Por temporada",
];

/* Orden del catálogo: categoría → producto → tamaño (de menor a mayor) */
$orden_categorias = ["Empanadas", "Pasteles de pollo", "Arepas de huevo", "Papas rellenas", "Palitos de queso", "Cajas navideñas"];
$base_nombre = fn($p) => clean_text(trim(preg_replace('/\s*\d+\s*gr\b/i', "", $p["nombre"])));
$orden_producto = [];
foreach ($productos as $p) {
    $k = $p["linea"] . "|" . $base_nombre($p);
    $orden_producto[$k] ??= count($orden_producto);
}
$gramos = fn($p) => preg_match('/(\d+)\s*gr\b/i', $p["nombre"], $m) ? (int)$m[1] : 0;
usort($productos, function ($a, $b) use ($orden_categorias, $orden_producto, $base_nombre, $gramos) {
    $ca = array_search($a["categoria"], $orden_categorias); $cb = array_search($b["categoria"], $orden_categorias);
    return [$ca === false ? 99 : $ca, $orden_producto[$a["linea"] . "|" . $base_nombre($a)], $gramos($a)]
       <=> [$cb === false ? 99 : $cb, $orden_producto[$b["linea"] . "|" . $base_nombre($b)], $gramos($b)];
});
$orden_catalogo = array_flip(array_column($productos, "id"));

$categorias = array_values(array_unique(array_map(fn($p) => $p["categoria"], $productos)));
sort($categorias);

$productos_filtrados = array_filter($productos, function ($producto) use ($categoria, $busqueda) {
    $matches_categoria = $categoria === "todos" || $producto["categoria"] === $categoria;

    $needle = clean_text($busqueda);
    $haystack = clean_text($producto["nombre"] . " " . $producto["linea_label"] . " " . $producto["categoria"] . " " . $producto["detalle"]);
    $matches_search = $needle === "" || strpos($haystack, $needle) !== false;

    return $matches_categoria && $matches_search;
});

usort($productos_filtrados, function ($a, $b) use ($orden) {
    if ($orden === "precio_asc") {
        $pa = !empty($a["consultar_whatsapp"]) ? PHP_INT_MAX : (int)$a["precio"];
        $pb = !empty($b["consultar_whatsapp"]) ? PHP_INT_MAX : (int)$b["precio"];
        return $pa <=> $pb;
    }
    if ($orden === "precio_desc") {
        $pa = !empty($a["consultar_whatsapp"]) ? -1 : (int)$a["precio"];
        $pb = !empty($b["consultar_whatsapp"]) ? -1 : (int)$b["precio"];
        return $pb <=> $pa;
    }
    if ($orden === "nombre") return strcmp($a["nombre"], $b["nombre"]);

    return 0;
});

$visibles_por_id = array_column($productos_filtrados, null, 'id');
$tarjetas_catalogo = $visibles_por_id + $productos_por_id;
$cart_state = build_cart_state($productos_por_id);
$total_carrito = $cart_state["total"];
$unidades_carrito = $cart_state["unidades"];
$carrito_items = $cart_state["items"];

$current_query = current_query_without(["added", "removed", "error"]);
$added_id = $_GET["added"] ?? "";
$added_product = $productos_por_id[$added_id]["nombre"] ?? "";
$cart_query_params = [];
parse_str($current_query, $cart_query_params);
$cart_query_params["carrito"] = "1";
$cart_query = http_build_query($cart_query_params);
$open_cart = $logueado && ($added_product !== "" || ($_GET["carrito"] ?? "") === "1" || ($_GET["removed"] ?? "") === "1");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos | Delicias Benditas</title>
    <link rel="icon" href="images/favicon.webp" type="image/webp">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Oswald:wght@400;500;600;700&family=Lato:wght@300;400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./style.css?v=temporada-1">
    <link rel="stylesheet" href="header-compact.css?v=sgs-wa-1">
    <link rel="stylesheet" href="hero.css">
    <script src="./java/header-compact.js?v=sgs-wa-1" defer></script>
</head>

<body
    class="store-page"
    data-logged-in="<?php echo $logueado ? "true" : "false"; ?>"
    data-added-product="<?php echo htmlspecialchars($added_product, ENT_QUOTES, "UTF-8"); ?>"
    data-cart-open="<?php echo $open_cart ? "true" : "false"; ?>"
>

<header id="navbar" class="site-header">
  <div class="logo-row">
    <a href="./" class="brand-center">
      <img src="images/delicias-benditas-logo-500.png" alt="Delicias Benditas">
    </a>
  </div>

  <nav class="main-menu" aria-label="Menú principal">
    <button class="hamburger" id="hamburgerBtn" aria-label="Abrir menú" aria-controls="mobileMenu" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>

    <ul class="main-menu-list">
      <li><a href="./">Inicio</a></li>
      <li><a href="nosotros">Nosotros</a></li>
      <li><a href="productos" class="active">Productos</a></li>
      <li><a href="consejos">Consejos</a></li>
      <li><a href="experiencias">Experiencias</a></li>
      <li><a href="contacto">Contacto</a></li>
    </ul>
    <button class="store-nav-cart" data-cart-toggle type="button" title="Mi carrito" aria-label="Abrir carrito" aria-controls="carrito" aria-expanded="<?php echo $open_cart ? "true" : "false"; ?>">
        <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24"><path fill="#FFE278" d="M5.588 21.413Q5 20.825 5 20t.588-1.412T7 18t1.413.588T9 20t-.587 1.413T7 22t-1.412-.587m10 0Q15 20.825 15 20t.588-1.412T17 18t1.413.588T19 20t-.587 1.413T17 22t-1.412-.587M5.2 4h14.75q.575 0 .875.513t.025 1.037l-3.55 6.4q-.275.5-.737.775T15.55 13H8.1L7 15h11q.425 0 .713.288T19 16t-.288.713T18 17H7q-1.125 0-1.7-.987t-.05-1.963L6.6 11.6L3 4H2q-.425 0-.712-.288T1 3t.288-.712T2 2h1.625q.275 0 .525.15t.375.425z"/></svg>
        <span>Carrito</span>
        <span class="cart-badge"><?php echo $unidades_carrito; ?></span>
    </button>
  </nav>
</header>

<div class="mobile-menu-backdrop" data-mobile-menu-backdrop></div>

<nav class="mobile-menu" id="mobileMenu" aria-label="Menú móvil">
  <div class="mobile-menu-inner">
    <a class="mobile-menu-link" href="./">
      <strong>Inicio</strong>
      <span>Volver al inicio</span>
    </a>

    <a class="mobile-menu-link" href="nosotros">
      <strong>Nosotros</strong>
      <span>Conoce nuestra historia</span>
    </a>

    <a class="mobile-menu-link" href="productos">
      <strong>Productos</strong>
      <span>Catálogo completo</span>
    </a>

    <a class="mobile-menu-link" href="consejos">
      <strong>Consejos</strong>
      <span>Consejos del cura</span>
    </a>

    <a class="mobile-menu-link" href="experiencias">
      <strong>Experiencias</strong>
      <span>Galería y redes</span>
    </a>

    <a class="mobile-menu-link" href="contacto">
      <strong>Contacto</strong>
      <span>WhatsApp y ubicación</span>
    </a>
  </div>
</nav>

<main>

    <section class="store-wrap">


    <?php $wompi_activo = wompi_config(); if ($wompi_activo && $wompi_activo["env"] === "test"): ?>
        <div class="store-alert">Modo de pruebas: los pagos son simulados y no se cobra dinero real.</div>
    <?php endif; ?>

    <?php if ($added_product && $logueado): ?>
        <div class="store-alert">
            Agregado al carrito: <?php echo htmlspecialchars($added_product); ?>
        </div>
    <?php endif; ?>

    <?php if (!$logueado): ?>
        <div class="store-alert">
            Elige un producto y pulsa Comprar para pagarlo con Wompi.
        </div>
    <?php endif; ?>

    <section class="store-rules">
        <article>
            <strong>Listos y hojaldrados</strong>
            <span>Pedido mínimo con 3 horas de anticipación.</span>
        </article>

        <article>
            <strong>Congelados</strong>
            <span>Pedido mínimo con un día de anticipación.</span>
        </article>

        <article>
            <strong>Cuenta cliente</strong>
            <span>Inicia sesión para guardar productos y finalizar pedidos.</span>
        </article>
    </section>

    <section class="store-layout">

        <aside class="store-sidebar" id="filtros" tabindex="-1" aria-label="Filtros del catálogo">
            <h2 class="mobile-filter-title">Filtros</h2>
            <form method="GET" class="store-filter-form">
                <div class="filter-block">
                    <label for="q">Buscar</label>
                    <input type="search" id="q" enterkeyhint="search" name="q" value="<?php echo htmlspecialchars($busqueda); ?>" placeholder="Empanada, pastel, arepa...">
                </div>

                <div class="filter-block">
                    <span class="filter-title">Ir a</span>

                    <div class="filter-options">
                        <?php foreach ($lineas as $key => $label): ?>
                            <label class="filter-option">
                                <input type="radio" name="linea" value="<?php echo htmlspecialchars($key); ?>" <?php echo $linea === $key ? "checked" : ""; ?>>
                                <span>
                                    <?php echo htmlspecialchars($label); ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="filter-block">
                    <label for="categoria">Categoría</label>
                    <select id="categoria" name="categoria">
                        <option value="todos">Todas</option>

                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $categoria === $cat ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-block">
                    <label for="orden">Ordenar</label>
                    <select id="orden" name="orden">
                        <option value="destacados" <?php echo $orden === "destacados" ? "selected" : ""; ?>>Destacados</option>
                        <option value="precio_asc" <?php echo $orden === "precio_asc" ? "selected" : ""; ?>>Precio menor</option>
                        <option value="precio_desc" <?php echo $orden === "precio_desc" ? "selected" : ""; ?>>Precio mayor</option>
                        <option value="nombre" <?php echo $orden === "nombre" ? "selected" : ""; ?>>Nombre</option>
                    </select>
                </div>

                <a href="productos" class="store-clear">Limpiar filtros</a>
            </form>
        </aside>

        <section class="store-products">
            <div class="store-products-head" id="resultados" tabindex="-1">
                <div>
                    <h2><?php echo count($productos_filtrados); ?> resultados</h2>
                </div>

                <p>Precios de referencia del catálogo vigente.</p>
            </div>

            <div class="live-empty-state" <?= $productos_filtrados ? 'hidden' : '' ?>>
                    <strong>No encontramos productos.</strong>
                    <span>Prueba con otra búsqueda o limpia los filtros.</span>
                </div>

                <?php foreach ($grupos as $grupo_key => $grupo_label): ?>
                <section class="store-group" id="grupo-<?= $grupo_key ?>" data-group="<?= $grupo_key ?>" tabindex="-1" aria-label="<?= $grupo_label ?>">
                <h2 class="store-group-title"><?= $grupo_label ?></h2>
                <div class="store-grid">
                    <?php foreach ($productos as $producto): if ($producto["linea"] !== $grupo_key) continue; ?>
                        <?php
                            $is_packaging_image = strpos($producto["imagen"] ?? "", "-empaque") !== false;
                            $is_seasonal_product = ($producto["linea"] ?? "") === "temporada";
                            $is_whatsapp_quote = !empty($producto["consultar_whatsapp"]) || (int)($producto["precio"] ?? 0) <= 0;
                            $is_mini_producto = is_mini_producto($producto);
                            $lineas_producto = $producto["linea"];
                            $whatsapp_text = $producto["whatsapp_texto"] ?? ("Hola Delicias Benditas, quiero consultar el precio de " . $producto["nombre"] . ".");
                            $whatsapp_url = "https://wa.me/573046180514?text=" . rawurlencode($whatsapp_text);
                        ?>
                        <article <?= isset($visibles_por_id[$producto['id']]) ? '' : 'hidden' ?>
                            class="store-product-card<?php echo $is_mini_producto ? " is-mini-product" : ""; ?><?php echo $is_seasonal_product ? " is-seasonal-product" : ""; ?>"
                            data-nombre="<?php echo htmlspecialchars(strtolower($producto["nombre"])); ?>"
                            data-linea="<?php echo htmlspecialchars($producto["linea"]); ?>"
                            data-lineas="<?php echo htmlspecialchars($lineas_producto); ?>"
                            data-categoria="<?php echo htmlspecialchars($producto["categoria"]); ?>"
                            data-precio="<?php echo htmlspecialchars($producto["precio"]); ?>"
                            data-cotizar="<?php echo $is_whatsapp_quote ? "true" : "false"; ?>"
                            data-detalle="<?php echo htmlspecialchars(strtolower($producto["detalle"])); ?>"
                            data-linea-label="<?php echo htmlspecialchars(strtolower($producto["linea_label"])); ?>"
                            data-mini="<?php echo $is_mini_producto ? "true" : "false"; ?>"
                            data-orden="<?= $orden_catalogo[$producto["id"]] ?>"
                            data-mini20="<?= ((($gramos($producto) > 0 && $gramos($producto) < 20) || stripos($producto["nombre"], "coctel") !== false) ? "true" : "false") ?>"
                        >
                            <div class="store-product-img tone-<?php echo htmlspecialchars($producto["tono"]); ?><?php echo $is_packaging_image ? " has-package-img" : ""; ?><?php echo $is_seasonal_product ? " has-seasonal-img" : ""; ?>">
                                <?php $g = $gramos($producto); if ($g > 0 && $g < 20): ?><span class="mini-tag">Mini</span><?php endif; ?>
                                <?php if ($is_seasonal_product): ?><span class="seasonal-tag">Temporada</span><?php endif; ?>
                                <?php if (!empty($producto["imagen"])): ?>
                                    <img src="<?php echo htmlspecialchars($producto["imagen"]); ?>" alt="<?php echo htmlspecialchars($producto["nombre"]); ?>">
                                <?php else: ?>
                                    <div class="store-product-no-image">Sin foto</div>
                                <?php endif; ?>
                            </div>

                            <div class="store-product-body">
                                <h3><?php echo htmlspecialchars($producto["nombre"]); ?></h3>
                                <?php if ($is_seasonal_product && !empty($producto["detalle"])): ?>
                                    <p class="store-product-desc"><?php echo htmlspecialchars($producto["detalle"]); ?></p>
                                <?php endif; ?>
                                <div class="store-product-price">
                                    <?php if ($is_whatsapp_quote): ?>
                                        <strong class="price-quote">Precio por WhatsApp</strong>
                                        <small>Arma y personaliza tu caja</small>
                                    <?php else: ?>
                                        <strong><?php echo !empty($producto["precio_desde"]) ? "Desde " : ""; ?><?php echo format_price($producto["precio"]); ?></strong>
                                        <?php if ($producto["unidades"] !== "1 unidad"): ?>
                                            <small>por <?php echo htmlspecialchars($producto["unidades"]); ?></small>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>

                                <?php if ($is_whatsapp_quote): ?>
                                    <div class="store-quote-row">
                                        <a href="<?php echo htmlspecialchars($whatsapp_url); ?>" target="_blank" rel="noopener noreferrer" class="store-btn compact store-btn-whatsapp">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .14 5.35.14 11.92c0 2.1.55 4.15 1.59 5.96L0 24l6.28-1.65a11.87 11.87 0 0 0 5.78 1.47h.01c6.57 0 11.92-5.35 11.92-11.92 0-3.18-1.24-6.17-3.47-8.42ZM12.06 21.8h-.01a9.87 9.87 0 0 1-5.04-1.38l-.36-.21-3.73.98.99-3.64-.24-.37a9.87 9.87 0 0 1-1.52-5.26c0-5.46 4.44-9.9 9.91-9.9 2.64 0 5.13 1.03 7 2.9a9.84 9.84 0 0 1 2.9 7c0 5.46-4.44 9.9-9.9 9.9Zm5.43-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.06 2.88 1.21 3.08.15.2 2.09 3.19 5.06 4.47.71.31 1.26.49 1.69.63.71.22 1.35.19 1.86.12.57-.08 1.76-.72 2.01-1.41.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/></svg>
                                            Consultar precio por WhatsApp
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <form method="POST" id="compra-<?= $producto['id'] ?>" class="store-buy-row" data-cart-form>
                                        <input type="hidden" name="auth_token" value="<?= auth_form_token() ?>">
                                        <input type="hidden" name="accion" value="agregar">
                                        <input type="hidden" name="producto_id" value="<?php echo htmlspecialchars($producto["id"]); ?>">
                                        <input type="hidden" name="return_query" value="<?php echo htmlspecialchars($current_query); ?>">

                                        <label>
                                            <span>Cantidad</span>
                                            <input type="number" name="cantidad" min="1" max="99" value="1">
                                        </label>

                                        <button type="submit" class="store-btn compact">Agregar al carrito</button>
                                        <button type="submit" class="store-btn compact buy-now" name="ir_checkout" value="1" formaction="productos" data-buy-now>Comprar ahora</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                </section>
                <?php endforeach; ?>


        </section>

        <?php if (true): ?>
            <div class="store-cart-backdrop <?php echo $open_cart ? "is-open" : ""; ?>" data-cart-backdrop></div>
            <aside class="store-cart <?php echo $open_cart ? "is-open" : ""; ?>" id="carrito" aria-label="Carrito de pedido">
                <div class="store-cart-head">
                    <div>
                        <span class="store-kicker">Pedido</span>
                        <strong data-cart-count><?php echo $unidades_carrito; ?> ítems</strong>
                    </div>
                    <button type="button" class="store-cart-close" data-cart-close aria-label="Cerrar carrito">&times;</button>
                </div>

                <div data-cart-content data-token="<?= auth_form_token() ?>">
                    <?php if (empty($carrito_items)): ?>
                        <p class="cart-empty">Tu carrito está listo para empezar.</p>
                    <?php else: ?>

                        <div class="cart-list">
                            <?php foreach ($carrito_items as $item): ?>
                                <div class="cart-item">
                                    <?php if (!empty($item["producto"]["imagen"])): ?>
                                        <img class="cart-item-img" src="<?php echo htmlspecialchars($item["producto"]["imagen"]); ?>" alt="<?php echo htmlspecialchars($item["producto"]["nombre"]); ?>">
                                    <?php else: ?>
                                        <div class="cart-item-img cart-item-img-empty" aria-hidden="true"></div>
                                    <?php endif; ?>

                                    <div class="cart-item-copy">
                                        <strong><?php echo htmlspecialchars($item["producto"]["nombre"]); ?></strong>
                                        <span><?php echo $item["cantidad"]; ?> x <?php echo format_price($item["producto"]["precio"]); ?></span>
                                    </div>

                                    <form method="POST" data-cart-form>
                                        <input type="hidden" name="auth_token" value="<?= auth_form_token() ?>">
                                        <input type="hidden" name="accion" value="quitar">
                                        <input type="hidden" name="producto_id" value="<?php echo htmlspecialchars($item["producto"]["id"]); ?>">
                                        <input type="hidden" name="return_query" value="<?php echo htmlspecialchars($cart_query); ?>">
                                        <button type="submit">×</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="cart-total">
                            <span>Total</span>
                            <strong><?php echo format_price($total_carrito); ?></strong>
                        </div>

                        <form method="POST" data-cart-form>
                            <input type="hidden" name="auth_token" value="<?= auth_form_token() ?>">
                            <input type="hidden" name="accion" value="vaciar">
                            <input type="hidden" name="return_query" value="<?php echo htmlspecialchars($cart_query); ?>">
                            <button type="submit" class="store-clear cart-clear">Vaciar carrito</button>
                        </form>

                    <?php endif; ?>
                </div>
                <a class="store-btn primary full" href="pagos/checkout" data-checkout-link <?= $unidades_carrito > 0 ? '' : 'hidden' ?>>Finalizar pedido</a>
                <?php if ($logueado): ?><a class="store-clear cart-clear" href="pagos/mis-pedidos" style="display:block;text-align:center;margin-top:10px">Mis pedidos</a><?php endif; ?>
            </aside>
        <?php endif; ?>

    </section>
    </section>
</main>

<footer id="footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-logo-main">Delicias Benditas</div>
        <div class="footer-logo-sub">Distribución & Sabor · Medellín</div>
        <p class="footer-desc">Fritos, congelados y hojaldrados artesanales para negocios y hogares. Tradición, calidad y frescura desde Medellín.</p>
        <div class="social-links">
          <a href="contacto" class="social-btn" title="Facebook" aria-label="Facebook"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a>
          <a href="contacto" class="social-btn" title="Instagram" aria-label="Instagram"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a>
          <a href="contacto" class="social-btn" title="TikTok" aria-label="TikTok"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-2.88 2.5 2.89 2.89 0 01-2.89-2.89 2.89 2.89 0 012.89-2.89c.28 0 .54.04.79.1V9.01a6.33 6.33 0 00-.79-.05 6.34 6.34 0 00-6.34 6.34 6.34 6.34 0 006.34 6.34 6.34 6.34 0 006.33-6.34V8.75a8.26 8.26 0 004.84 1.56V6.86a4.85 4.85 0 01-1.07-.17z"/></svg></a>
          <a href="https://wa.me/573046180514" class="social-btn" title="WhatsApp" aria-label="WhatsApp"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg></a>
        </div>
      </div>
      <div>
        <div class="footer-col-title">Navegación</div>
        <ul class="footer-links">
          <li><a href="./">Inicio</a></li>
          <li><a href="nosotros">Nosotros</a></li>
          <li><a href="consejos">Consejos del Cura</a></li>
          <li><a href="productos">Catálogo completo</a></li>
          <li><a href="login/">Ingresar / Registrarme</a></li>
        </ul>
      </div>
      <div>
        <div class="footer-col-title">Horarios</div>
        <div class="footer-hours-item"><span class="days">Lunes - Viernes</span><span class="time">7am - 5pm</span></div>
        <div class="footer-hours-item"><span class="days">Sábados</span><span class="time">7am - 12m</span></div>
        <div class="footer-hours-item" style="border:none"><span class="days">Domingos</span><span class="time" style="color:rgba(255,226,120,.28)">Cerrado</span></div>
      </div>
      <div>
        <div class="footer-col-title">Contacto</div>
        <div class="footer-contact-item"><div class="footer-contact-icon">Tel</div><div class="footer-contact-info"><div class="lbl">Teléfono fijo</div><div class="val">444-5046</div></div></div>
        <div class="footer-contact-item"><div class="footer-contact-icon">WA</div><div class="footer-contact-info"><div class="lbl">WhatsApp</div><div class="val">304 618 0514</div></div></div>
        <div class="footer-contact-item"><div class="footer-contact-icon">Dir</div><div class="footer-contact-info"><div class="lbl">Dirección</div><div class="val">Carrera 47 # 48 65 INT 803<br>Medellín, Antioquia</div></div></div>
        <a href="https://wa.me/573046180514?text=Hola,%20me%20interesa%20hacer%20un%20pedido" class="btn btn-amarillo" style="margin-top:10px;width:100%;justify-content:center;font-size:.9rem">Escribir por WhatsApp</a>
      </div>
    </div>
    <div class="footer-bottom">
      <div class="footer-copy"><strong>© 2026 Delicias Benditas.</strong> <span>Todos los derechos reservados.</span></div>
      <div class="footer-tagline">CON SABOR, CON BENDICIÓN</div>
    </div>
  </div>
</footer>



<button class="mobile-filter-return" type="button" hidden aria-label="Volver a los filtros" aria-controls="filtros">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h18l-7 8v5l-4 2v-7z"/></svg>
</button>
<a class="floating-sgs" href="https://www.sgs.com/certifiedclients" target="_blank" rel="noopener" aria-label="Certificación SGS GMP CO19/8656" title="Certificación SGS GMP · CO19/8656">
    <img src="images/certificado.png" alt="Certificación SGS GMP CO19/8656">
</a>
<a class="floating-whatsapp" href="https://wa.me/573046180514?text=Hola,%20quiero%20informaci%C3%B3n%20de%20Delicias%20Benditas" target="_blank" rel="noopener" aria-label="Escribir por WhatsApp">
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path fill="currentColor" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
    </svg>
    <span>WhatsApp</span>
</a>

<script src="./java/cart-sync.js"></script>
<script src="./java/productos.js?v=temporada-1"></script>

</body>
</html>
