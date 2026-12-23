<?php
$experiencias = [];

try {
  if (is_file(__DIR__ . "/db_connection.php")) {
    require_once __DIR__ . "/db_connection.php";
  }
  if (function_exists("delicias_db_connect")) {
    $conn = delicias_db_connect();
    $result = $conn->query("SELECT * FROM experiencias WHERE estado = 'activo' ORDER BY destacado DESC, created_at DESC");
    if ($result) {
      while ($row = $result->fetch_assoc()) {
        $experiencias[] = $row;
      }
    }
  } else {
    error_log("Delicias Benditas: delicias_db_connect() no está definida. Verifica que db_connection.php esté actualizado.");
  }
} catch (Throwable $e) {
  error_log("Delicias Benditas: consulta de experiencias no disponible (" . $e->getMessage() . ").");
}

function db_lower($text) {
  $text = (string)$text;
  if (function_exists('mb_strtolower')) {
    return mb_strtolower($text, 'UTF-8');
  }

  return strtolower($text);
}

function db_contains($haystack, $needle) {
  return strpos((string)$haystack, (string)$needle) !== false;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Experiencias | Delicias Benditas</title>
<link rel="icon" href="images/favicon.webp" type="image/webp">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Oswald:wght@400;500;600;700&family=Lato:wght@300;400;700;900&display=swap" rel="stylesheet">

<style>
:root {
  --vino: #801D3A;
  --vino-dark: #801D3A;
  --vino-light: #801D3A;
  --crema: #fff;
  --crema-light: #fff;
  --amarillo: #FFE278;
  --amarillo-d: #FFE278;
  --texto: #801D3A;
  --texto-suave: #801D3A;
  --blanco: #fff;
  --font-display: 'Bebas Neue', 'Oswald', sans-serif;
  --font-body: 'Lato', sans-serif;
  --transition: .32s cubic-bezier(.4,0,.2,1);
  --sombra-sm: 0 2px 14px rgba(128,29,58,.10);
  --sombra-md: 0 6px 32px rgba(128,29,58,.16);
  --sombra-lg: 0 14px 60px rgba(128,29,58,.22);
}

*,
*::before,
*::after {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

html {
  scroll-behavior: smooth;
}

body {
  font-family: var(--font-body);
  background: var(--crema-light);
  color: var(--texto);
  overflow-x: hidden;
}

img,
video {
  display: block;
  max-width: 100%;
}

a {
  color: inherit;
  text-decoration: none;
}

ul {
  list-style: none;
}

.container {
  width: min(1200px, calc(100% - 48px));
  margin: 0 auto;
}

.section-label {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--vino);
  font-size: .72rem;
  font-weight: 900;
  letter-spacing: .22em;
  text-transform: uppercase;
  margin-bottom: 12px;
}

.section-label::before {
  content: '';
  width: 24px;
  height: 2px;
  background: currentColor;
  border-radius: 999px;
}

.section-title {
  font-family: var(--font-display);
  font-size: clamp(2.6rem, 6vw, 5rem);
  color: var(--vino);
  line-height: .95;
  letter-spacing: .045em;
}

.section-title span {
  color: var(--vino);
}

.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 9px;
  min-height: 50px;
  padding: 0 30px;
  border-radius: 6px;
  border: none;
  font-family: var(--font-display);
  font-size: 1.08rem;
  letter-spacing: .13em;
  text-transform: uppercase;
  cursor: pointer;
  transition: var(--transition);
}

.btn-vino {
  background: var(--vino);
  color: var(--crema);
  box-shadow: 0 12px 28px rgba(128,29,58,.22);
}

.btn-vino:hover {
  background: var(--vino-dark);
  transform: translateY(-2px);
}

.btn-outline {
  background: transparent;
  color: var(--vino);
  border: 2px solid rgba(128,29,58,.65);
}

.btn-outline:hover {
  background: var(--vino);
  color: var(--crema);
  transform: translateY(-2px);
}

/* ===========================
   HEADER
=========================== */

#navbar {
  position: fixed;
  inset: 0 0 auto;
  z-index: 3000;
  background: rgba(255,255,255,.98);
  box-shadow: 0 16px 34px rgba(128,29,58,.10);
}

.top-bar {
  position: relative;
  overflow: hidden;
  background:
    radial-gradient(circle at 14% 0%, rgba(255,226,120,.16), transparent 24%),
    radial-gradient(circle at 84% 50%, rgba(255,226,120,.12), transparent 22%),
    linear-gradient(90deg, var(--vino-dark) 0%, var(--vino) 45%, #801D3A 100%);
  color: var(--crema-light);
  min-height: 56px;
  display: flex;
  align-items: center;
}

.top-bar::before {
  content: '';
  position: absolute;
  inset: 0;
  opacity: .15;
  pointer-events: none;
  background-image: radial-gradient(circle, rgba(255,226,120,.42) 1px, transparent 1px);
  background-size: 18px 18px;
}

.top-bar-inner {
  position: relative;
  z-index: 1;
  width: min(1600px, calc(100% - 48px));
  margin: 0 auto;
  min-height: 56px;
  display: grid;
  grid-template-columns: minmax(0,1fr) auto minmax(0,1fr);
  align-items: center;
  gap: 28px;
}

.top-bar p {
  grid-column: 2;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 18px;
  text-align: center;
  font-size: 1rem;
  font-weight: 700;
  color: rgba(255,255,255,.94);
}

.top-bar p::before,
.top-bar p::after {
  content: '✣';
  color: var(--amarillo);
  font-size: 1rem;
}

.top-actions {
  grid-column: 3;
  justify-self: end;
  display: flex;
  align-items: center;
  gap: 12px;
}

.top-action-btn,
.top-cart-btn {
  border: none;
  min-height: 42px;
  padding: 0 18px;
  border-radius: 999px;
  font-family: var(--font-body);
  font-size: 1rem;
  font-weight: 900;
  cursor: pointer;
}

.top-action-btn {
  background: transparent;
  color: var(--crema-light);
}

.top-cart-btn {
  background: linear-gradient(180deg, #fff 0%, var(--amarillo) 100%);
  color: var(--texto);
  display: inline-flex;
  align-items: center;
  gap: 12px;
  text-transform: uppercase;
  box-shadow: 0 12px 24px rgba(128,29,58,.18);
}

.cart-badge {
  min-width: 28px;
  height: 28px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: var(--vino);
  color: var(--crema);
  border-radius: 999px;
  font-size: .86rem;
  font-weight: 900;
}

.logo-row {
  position: relative;
  min-height: 154px;
  display: flex;
  align-items: center;
  justify-content: center;
  background:
    radial-gradient(circle at 50% 22%, rgba(255,226,120,.22), transparent 26%),
    linear-gradient(180deg, #fff 0%, #fff 100%);
  border-bottom: 1px solid rgba(128,29,58,.10);
  overflow: hidden;
}

.logo-row::before {
  content: '';
  position: absolute;
  inset: 0;
  opacity: .18;
  pointer-events: none;
  background-image: radial-gradient(circle, rgba(128,29,58,.12) 1px, transparent 1px);
  background-size: 22px 22px;
}

.brand-center {
  position: relative;
  z-index: 1;
}

.brand-center img {
  width: auto;
  height: 148px;
  max-width: min(430px, 58vw);
  object-fit: contain;
  filter: none;
}

.main-menu {
  position: relative;
  z-index: 20;
  min-height: 70px;
  background: rgba(255,255,255,.98);
  display: flex;
  align-items: center;
  justify-content: center;
  border-bottom: 1px solid rgba(128,29,58,.12);
  box-shadow: 0 12px 28px rgba(128,29,58,.10);
}

.main-menu::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: -14px;
  height: 14px;
  pointer-events: none;
  background: radial-gradient(circle at 12px 0, rgba(255,255,255,.98) 0 12px, transparent 12.5px) 0 0 / 24px 14px repeat-x;
  filter: none;
}

.main-menu-list {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: clamp(22px, 4vw, 48px);
}

.main-menu-list a {
  position: relative;
  display: inline-flex;
  align-items: center;
  min-height: 70px;
  padding: 0 10px;
  color: #801D3A;
  font-size: 1.08rem;
  font-weight: 900;
  transition: var(--transition);
}

.main-menu-list a::after {
  content: '';
  position: absolute;
  left: 50%;
  bottom: 9px;
  width: 0;
  height: 4px;
  background: linear-gradient(90deg, var(--amarillo-d), var(--amarillo));
  border-radius: 999px;
  transform: translateX(-50%);
  transition: var(--transition);
}

.main-menu-list a:hover,
.main-menu-list a.active {
  color: var(--vino);
}

.main-menu-list a:hover::after,
.main-menu-list a.active::after {
  width: 62px;
}

.hamburger {
  display: none;
  position: absolute;
  right: 18px;
  width: 46px;
  height: 46px;
  cursor: pointer;
  padding: 0;
  background: rgba(128,29,58,.075);
  border: 1px solid rgba(128,29,58,.16);
  border-radius: 12px;
  z-index: 3100;
}

.hamburger span {
  position: absolute;
  left: 12px;
  width: 20px;
  height: 2px;
  background: var(--vino);
  border-radius: 2px;
  transition: .24s ease;
}

.hamburger span:nth-child(1) { top: 13px; }
.hamburger span:nth-child(2) { top: 21px; }
.hamburger span:nth-child(3) { top: 29px; }

.hamburger.is-open {
  background: var(--vino);
}

.hamburger.is-open span {
  background: var(--amarillo);
}

.hamburger.is-open span:nth-child(1) {
  top: 22px;
  transform: rotate(45deg);
}

.hamburger.is-open span:nth-child(2) {
  opacity: 0;
}

.hamburger.is-open span:nth-child(3) {
  top: 22px;
  transform: rotate(-45deg);
}

.mobile-menu-backdrop {
  position: fixed;
  inset: 0;
  z-index: 2500;
  background: rgba(128,29,58,.36);
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
  transition: .24s ease;
}

.mobile-menu-backdrop.open {
  opacity: 1;
  visibility: visible;
  pointer-events: auto;
}

.mobile-menu {
  position: fixed;
  top: 286px;
  right: 18px;
  z-index: 2600;
  width: min(420px, calc(100vw - 36px));
  max-height: calc(100vh - 310px);
  overflow-y: auto;
  padding: 24px;
  background: var(--blanco);
  border: 1px solid rgba(128,29,58,.14);
  border-radius: 14px;
  box-shadow: 0 26px 70px rgba(128,29,58,.22);
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
  transform: translateY(-10px) scale(.98);
  transform-origin: top right;
  transition: .24s ease;
}

.mobile-menu.open {
  opacity: 1;
  visibility: visible;
  pointer-events: auto;
  transform: translateY(0) scale(1);
}

.mobile-menu-inner {
  display: grid;
  gap: 18px;
}

.mobile-menu-link {
  display: grid;
  gap: 3px;
  padding: 4px 0;
}

.mobile-menu-link strong {
  font-size: 1rem;
  font-weight: 900;
}

.mobile-menu-link span {
  color: var(--texto-suave);
  font-size: .76rem;
  font-weight: 900;
  letter-spacing: .08em;
  text-transform: uppercase;
}

/* ===========================
   HERO
=========================== */

.experiencias-hero {
  position: relative;
  padding: 296px 0 56px;
  background:
    radial-gradient(circle at 18% 18%, rgba(255,226,120,.26), transparent 26%),
    radial-gradient(circle at 90% 0%, rgba(128,29,58,.12), transparent 30%),
    linear-gradient(135deg, var(--crema-light) 0%, #fff 48%, var(--crema) 100%);
  overflow: hidden;
}

.experiencias-hero::before {
  content: '';
  position: absolute;
  inset: 0;
  opacity: .14;
  background-image: radial-gradient(circle, rgba(128,29,58,.20) 1px, transparent 1px);
  background-size: 24px 24px;
}

.page-hero-banner {
  position: relative;
  z-index: 2;
  width: 100vw;
  height: min(47.92vw, 720px);
  min-height: 560px;
  max-height: 720px;
  margin: 0 0 76px calc(50% - 50vw);
  overflow: hidden;
  background: var(--crema);
  box-shadow: 0 20px 45px #801D3A;
}

.page-hero-banner picture,
.page-hero-banner img {
  display: block;
  width: 100%;
  height: 100%;
}

.page-hero-banner img {
  object-fit: cover;
  object-position: center;
}

.experiencias-grid {
  position: relative;
  z-index: 2;
  display: grid;
  grid-template-columns: 1fr .95fr;
  gap: 64px;
  align-items: center;
}

.breadcrumb {
  display: inline-flex;
  align-items: center;
  gap: 9px;
  color: var(--vino);
  font-size: .76rem;
  font-weight: 900;
  letter-spacing: .12em;
  text-transform: uppercase;
  margin-bottom: 18px;
}

.experiencias-title {
  font-family: var(--font-display);
  font-size: clamp(2.9rem, 5.8vw, 4.9rem);
  color: var(--vino);
  line-height: .92;
  letter-spacing: .035em;
  margin-bottom: 16px;
}

.experiencias-title span {
  display: block;
  color: var(--vino);
}

.experiencias-text {
  max-width: 650px;
  color: var(--texto-suave);
  font-size: 1.05rem;
  line-height: 1.9;
  font-weight: 300;
  margin-bottom: 30px;
}

.experiencias-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.hero-social-card {
  position: relative;
  border-radius: 32px;
  background: var(--blanco);
  border: 1px solid rgba(128,29,58,.12);
  padding: 18px;
  box-shadow: var(--sombra-lg);
  transform: rotate(2deg);
}

.hero-social-card::before {
  content: '';
  position: absolute;
  inset: 18px;
  border: 1px dashed rgba(128,29,58,.16);
  border-radius: 22px;
  pointer-events: none;
  z-index: 3;
}

.hero-social-card img {
  width: 100%;
  aspect-ratio: 4 / 3;
  object-fit: cover;
  border-radius: 24px;
}

.social-stamp {
  position: absolute;
  left: -20px;
  bottom: -20px;
  width: 132px;
  height: 132px;
  border-radius: 50%;
  background: var(--vino);
  color: var(--amarillo);
  display: grid;
  place-items: center;
  align-content: center;
  justify-items: center;
  gap: 0;
  padding-top: 8px; /* compensa el interlineado del número para centrarlo ópticamente */
  text-align: center;
  font-family: var(--font-display);
  font-size: 2.4rem;
  line-height: .8;
  border: 5px solid var(--crema);
  box-shadow: 0 20px 40px rgba(128,29,58,.25);
}

.social-stamp small {
  display: block;
  max-width: 82px;
  margin: 8px auto 0;
  color: var(--crema);
  font-family: var(--font-body);
  font-size: .5rem;
  font-weight: 900;
  line-height: 1.35;
  letter-spacing: .08em;
  text-transform: uppercase;
  text-wrap: balance;
}

/* ===========================
   GALERÍA
=========================== */

.filters-section {
  padding: 74px 0 34px;
  background: var(--blanco);
}

.gallery-top {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: end;
  gap: 28px;
  margin-bottom: 32px;
}

.gallery-intro {
  max-width: 650px;
  margin-top: 14px;
  color: var(--texto-suave);
  font-size: 1rem;
  line-height: 1.8;
  font-weight: 300;
}

.gallery-side-info {
  min-width: 150px;
  padding: 22px 26px;
  border-radius: 22px;
  background: var(--crema-light);
  border: 1px solid rgba(128,29,58,.12);
  box-shadow: var(--sombra-sm);
  text-align: center;
}

.gallery-side-info strong {
  display: block;
  font-family: var(--font-display);
  color: var(--vino);
  font-size: 3rem;
  line-height: 1;
  letter-spacing: .04em;
}

.gallery-side-info span {
  display: block;
  margin-top: 4px;
  color: var(--texto-suave);
  font-size: .7rem;
  font-weight: 900;
  letter-spacing: .14em;
  text-transform: uppercase;
}

.filter-buttons {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.filter-btn {
  min-height: 44px;
  border: 1px solid rgba(128,29,58,.16);
  background: var(--crema-light);
  color: var(--vino);
  border-radius: 999px;
  padding: 0 18px;
  font-size: .76rem;
  font-weight: 900;
  letter-spacing: .1em;
  text-transform: uppercase;
  cursor: pointer;
  transition: var(--transition);
}

.filter-btn.active,
.filter-btn:hover {
  background: var(--vino);
  color: var(--crema);
  border-color: var(--vino);
  transform: translateY(-2px);
}

.gallery-section {
  padding: 54px 0 110px;
  background:
    radial-gradient(circle at 90% 10%, rgba(255,226,120,.18), transparent 24%),
    radial-gradient(circle at 8% 60%, rgba(128,29,58,.06), transparent 24%),
    var(--blanco);
}

.social-gallery {
  column-count: 3;
  column-gap: 28px;
}

.social-card {
  display: inline-block;
  width: 100%;
  margin: 0 0 28px;
  overflow: hidden;
  border-radius: 28px;
  background: var(--blanco);
  border: 1px solid rgba(128,29,58,.11);
  box-shadow: 0 10px 28px rgba(128,29,58,.08);
  break-inside: avoid;
  page-break-inside: avoid;
  transition: transform .28s ease, box-shadow .28s ease, border-color .28s ease;
}

.social-card:hover {
  transform: translateY(-8px);
  border-color: rgba(128,29,58,.22);
  box-shadow: 0 24px 54px rgba(128,29,58,.18);
}

.social-media {
  position: relative;
  overflow: hidden;
  background: linear-gradient(145deg, #fff, var(--crema));
}



.social-media img,
.social-media video {
  display: block;
  width: 100%;
  height: auto;
  object-fit: contain;
}

.social-media video {
  background: #801D3A;
}

.social-media::after {
  content: '';
  position: absolute;
  inset: auto 0 0;
  height: 46%;
  pointer-events: none;
  background: linear-gradient(180deg, transparent, rgba(128,29,58,.35));
}

.social-pill {
  position: absolute;
  top: 14px;
  left: 14px;
  z-index: 3;
  padding: 7px 13px;
  border-radius: 999px;
  background: rgba(255,255,255,.94);
  color: var(--vino);
  font-size: .62rem;
  font-weight: 900;
  letter-spacing: .12em;
  text-transform: uppercase;
  box-shadow: 0 8px 18px rgba(128,29,58,.12);
}

.social-star {
  position: absolute;
  top: 14px;
  right: 14px;
  z-index: 3;
  width: 34px;
  height: 34px;
  display: grid;
  place-items: center;
  border-radius: 50%;
  background: var(--amarillo);
  color: var(--vino);
  font-size: .9rem;
  font-weight: 900;
  box-shadow: 0 8px 18px rgba(128,29,58,.14);
}

.social-content {
  padding: 22px 22px 20px;
}

.social-kicker {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 10px;
}

.social-kicker span {
  display: inline-flex;
  align-items: center;
  min-height: 26px;
  padding: 0 10px;
  border-radius: 999px;
  background: rgba(128,29,58,.08);
  color: var(--vino);
  font-size: .62rem;
  font-weight: 900;
  letter-spacing: .12em;
  text-transform: uppercase;
}

.social-content h3 {
  font-family: var(--font-display);
  color: var(--vino);
  font-size: 1.55rem;
  line-height: 1.04;
  letter-spacing: .05em;
  margin-bottom: 10px;
}

.social-content p {
  color: var(--texto-suave);
  font-size: .9rem;
  line-height: 1.7;
  font-weight: 300;
}

.social-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-top: 18px;
  padding-top: 14px;
  border-top: 1px solid rgba(128,29,58,.08);
}

.social-footer span {
  color: var(--vino);
  font-size: .68rem;
  font-weight: 900;
  letter-spacing: .12em;
  text-transform: uppercase;
}

.social-footer small {
  color: var(--texto-suave);
  font-size: .68rem;
  font-weight: 900;
  letter-spacing: .1em;
  text-transform: uppercase;
}

.empty-gallery {
  padding: 60px 30px;
  text-align: center;
  border-radius: 28px;
  background: var(--crema-light);
  border: 1px dashed rgba(128,29,58,.22);
}

.empty-gallery h2 {
  font-family: var(--font-display);
  color: var(--vino);
  font-size: 2.6rem;
  letter-spacing: .05em;
}

.empty-gallery p {
  margin: 10px auto 0;
  color: var(--texto-suave);
  max-width: 520px;
  line-height: 1.7;
}

/* ===========================
   CTA
=========================== */

.experiencias-cta {
  padding: 90px 0;
  background:
    radial-gradient(circle at 50% 0%, rgba(255,226,120,.30), transparent 30%),
    var(--crema);
  text-align: center;
  border-top: 3px solid var(--amarillo);
  border-bottom: 3px solid var(--amarillo);
}

.experiencias-cta h2 {
  max-width: 850px;
  margin: 0 auto 16px;
  font-family: var(--font-display);
  color: var(--vino);
  font-size: clamp(2.6rem, 6vw, 4.8rem);
  line-height: .95;
  letter-spacing: .05em;
}

.experiencias-cta p {
  max-width: 620px;
  margin: 0 auto 30px;
  color: var(--texto-suave);
  line-height: 1.8;
  font-weight: 300;
}

.cta-actions {
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  gap: 12px;
}

/* ===========================
   FOOTER
=========================== */

#footer {
  background: var(--vino-dark);
  color: rgba(255,226,120,.6);
  padding: 68px 0 0;
  border-top: 3px solid var(--amarillo);
}

.footer-grid {
  display: grid;
  grid-template-columns: 1.3fr 1fr 1fr 1fr;
  gap: 42px;
  padding-bottom: 48px;
  border-bottom: 1px solid rgba(255,226,120,.10);
}

.footer-logo-main {
  font-family: var(--font-display);
  color: var(--crema);
  font-size: 1.8rem;
  letter-spacing: .08em;
  margin-bottom: 4px;
}

.footer-logo-sub {
  color: rgba(255,226,120,.55);
  font-size: .62rem;
  font-weight: 900;
  letter-spacing: .2em;
  text-transform: uppercase;
  margin-bottom: 16px;
}

.footer-desc {
  max-width: 280px;
  color: rgba(255,226,120,.48);
  font-size: .88rem;
  line-height: 1.8;
  font-weight: 300;
}

.footer-col-title {
  font-family: var(--font-display);
  color: var(--crema);
  font-size: 1rem;
  letter-spacing: .1em;
  padding-bottom: 11px;
  margin-bottom: 18px;
  border-bottom: 1px solid rgba(255,226,120,.12);
}

.footer-links {
  display: grid;
  gap: 10px;
}

.footer-links a {
  color: rgba(255,226,120,.48);
  font-size: .86rem;
  font-weight: 300;
  transition: var(--transition);
}

.footer-links a:hover {
  color: var(--amarillo);
  padding-left: 4px;
}

.footer-contact-item {
  display: grid;
  gap: 3px;
  margin-bottom: 14px;
}

.footer-contact-item small {
  color: rgba(255,226,120,.55);
  font-size: .66rem;
  font-weight: 900;
  letter-spacing: .12em;
  text-transform: uppercase;
}

.footer-contact-item span {
  color: rgba(255,226,120,.68);
  font-size: .86rem;
  line-height: 1.55;
}

.footer-bottom {
  padding: 20px 0;
  display: flex;
  justify-content: space-between;
  gap: 14px;
  flex-wrap: wrap;
  color: rgba(255,226,120,.34);
  font-size: .8rem;
}

.reveal {
  opacity: 0;
  transform: translateY(28px);
  transition: opacity .7s ease, transform .7s ease;
}

.reveal.visible {
  opacity: 1;
  transform: translateY(0);
}

/* ===========================
   RESPONSIVE
=========================== */

@media(max-width: 1040px) {
  .experiencias-grid {
    grid-template-columns: 1fr;
  }

  .hero-social-card {
    transform: none;
  }

  .footer-grid {
    grid-template-columns: 1fr 1fr;
  }
}

@media(max-width: 920px) {
  .top-bar-inner {
    width: min(100% - 24px, 1200px);
    grid-template-columns: minmax(0,1fr) auto;
    gap: 16px;
  }

  .top-bar p {
    grid-column: 1;
    justify-content: flex-start;
    gap: 10px;
    font-size: .82rem;
    text-align: left;
  }

  .top-bar p::after {
    content: none;
  }

  .top-actions {
    grid-column: 2;
  }

  .top-action-btn {
    display: none;
  }

  .logo-row {
    min-height: 126px;
  }

  .brand-center img {
    height: 118px;
    max-width: min(330px, 62vw);
  }

  .main-menu {
    min-height: 60px;
    justify-content: flex-end;
    padding: 0 18px;
  }

  .main-menu-list {
    display: none;
  }

  .hamburger {
    display: inline-flex;
  }

  .experiencias-hero {
    padding: 256px 0 48px;
  }
}

@media(max-width: 780px) {
  .gallery-top {
    grid-template-columns: 1fr;
  }

  .gallery-side-info {
    width: 100%;
  }

  .social-gallery {
    column-count: 2;
    column-gap: 18px;
  }
}


@media(max-width: 640px) {
  .container {
    width: min(100% - 32px, 1200px);
  }

  .top-bar-inner {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 0;
  }

  .top-bar p {
    width: 100%;
    justify-content: center;
    text-align: center;
    padding: 9px 14px;
    line-height: 1.35;
  }

  .top-bar p::before {
    content: none;
  }

  .top-actions {
    width: 100%;
    justify-content: center;
    padding: 0 14px 8px;
  }

  .top-cart-btn {
    min-width: 164px;
    justify-content: center;
    min-height: 40px;
  }

  .logo-row {
    min-height: 108px;
  }

  .brand-center img {
    height: 102px;
    max-width: min(285px, 72vw);
  }

  .mobile-menu {
    top: 286px;
    right: 10px;
    left: 10px;
    width: auto;
    max-height: calc(100vh - 306px);
  }

  .experiencias-hero {
    padding: 236px 0 44px;
  }

  .page-hero-banner {
    height: 560px;
    min-height: 560px;
    max-height: none;
    margin-bottom: 48px;
  }

  .experiencias-actions,
  .cta-actions {
    display: grid;
  }

  .btn {
    width: 100%;
  }

  .footer-grid {
    grid-template-columns: 1fr;
  }

  .social-stamp {
    width: 110px;
    height: 110px;
    font-size: 2.1rem;
    left: 12px;
    bottom: -28px;
  }
}

@media(max-width: 560px) {
  .social-gallery {
    column-count: 1;
  }

  .social-card,
  .social-card:hover {
    transform: none;
  }

  .filter-buttons {
    display: grid;
    grid-template-columns: 1fr 1fr;
  }

  .filter-btn {
    width: 100%;
  }
}
</style>
<link rel="stylesheet" href="header-compact.css?v=sgs-wa-1">
<link rel="stylesheet" href="hero.css">
<script src="./java/header-compact.js?v=sgs-wa-1" defer></script>
</head>

<body>

<header id="navbar">
  <div class="logo-row">
    <a href="./" class="brand-center">
      <img src="images/delicias-benditas-logo-500.png" alt="Delicias Benditas">
    </a>
  </div>

  <nav class="main-menu" aria-label="Menú principal">
    <button class="hamburger" id="hamburgerBtn" aria-label="Abrir menú" aria-controls="mobileMenu" aria-expanded="false">
      <span></span>
      <span></span>
      <span></span>
    </button>

    <ul class="main-menu-list">
      <li><a href="./">Inicio</a></li>
      <li><a href="nosotros">Nosotros</a></li>
      <li><a href="productos">Productos</a></li>
      <li><a href="consejos">Consejos</a></li>
      <li><a href="experiencias" class="active">Experiencias</a></li>
      <li><a href="contacto">Contacto</a></li>
    </ul>
  </nav>
</header>

<div class="mobile-menu-backdrop" data-mobile-menu-backdrop></div>

<nav class="mobile-menu" id="mobileMenu" aria-label="Menú móvil">
  <div class="mobile-menu-inner">
    <a class="mobile-menu-link" href="./"><strong>Inicio</strong><span>Volver al inicio</span></a>
    <a class="mobile-menu-link" href="nosotros"><strong>Nosotros</strong><span>Conoce nuestra historia</span></a>
    <a class="mobile-menu-link" href="productos"><strong>Productos</strong><span>Catálogo completo</span></a>
    <a class="mobile-menu-link" href="consejos"><strong>Consejos</strong><span>Consejos del cura</span></a>
    <a class="mobile-menu-link" href="experiencias"><strong>Experiencias</strong><span>Galería y redes</span></a>
    <a class="mobile-menu-link" href="contacto"><strong>Contacto</strong><span>WhatsApp y ubicación</span></a>
  </div>
</nav>

<main>

  <section class="experiencias-hero">
    <div class="container">
      <div class="experiencias-grid">
        <div class="reveal">
          <a href="./" class="breadcrumb">Inicio / Experiencias</a>

          <h1 class="experiencias-title">
            Experiencias
            <span>Benditas</span>
          </h1>

          <p class="experiencias-text">
            Una galería viva para reunir videos, imágenes, publicaciones de redes, momentos de clientes, eventos, reuniones y contenido creado alrededor de Delicias Benditas.
          </p>

          <div class="experiencias-actions">
            <a href="#galeria" class="btn btn-vino">Ver galería</a>
            <a href="productos" class="btn btn-outline">Ver productos</a>
          </div>
        </div>

        <div class="hero-social-card reveal">
          <img src="images/consumir.jpg" alt="Experiencias Delicias Benditas">

          <div class="social-stamp">
            Social
            <small>Galería</small>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="filters-section" id="galeria">
    <div class="container">
      <div class="gallery-top">
        <div>
          <span class="section-label">Contenido social</span>
          <h2 class="section-title">Galería <span>Bendita</span></h2>

          <p class="gallery-intro">
            Fotos, videos, posts, contenido del community manager, publicaciones de clientes y momentos reales con nuestros productos.
          </p>
        </div>

        <div class="gallery-side-info">
          <strong><?php echo count($experiencias); ?></strong>
          <span>publicaciones</span>
        </div>
      </div>

      <div class="filter-buttons">
        <button class="filter-btn active" data-filter="all">Todo</button>
        <button class="filter-btn" data-filter="foto">Imágenes</button>
        <button class="filter-btn" data-filter="video">Videos</button>
        <button class="filter-btn" data-filter="post">Posts</button>
        <button class="filter-btn" data-filter="destacado">Destacados</button>
      </div>
    </div>
  </section>

  <section class="gallery-section">
    <div class="container">

      <?php if (count($experiencias) > 0): ?>

        <div class="social-gallery">

          <?php foreach ($experiencias as $index => $item): ?>
            <?php
              $tipoRaw = (string)($item['tipo'] ?? 'foto');
              $tipo = htmlspecialchars($tipoRaw, ENT_QUOTES, 'UTF-8');
              $archivo = htmlspecialchars((string)($item['archivo'] ?? ''), ENT_QUOTES, 'UTF-8');
              $titulo = htmlspecialchars((string)($item['titulo'] ?? ''), ENT_QUOTES, 'UTF-8');
              $descripcion = htmlspecialchars((string)($item['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8');
              $categoriaRaw = (string)($item['categoria'] ?? 'Galería');
              $categoria = htmlspecialchars($categoriaRaw, ENT_QUOTES, 'UTF-8');
              $destacado = (int)($item['destacado'] ?? 0) === 1;

              $categoriaLower = db_lower($categoriaRaw);

              $esPost = (
                db_contains($categoriaLower, 'redes') ||
                db_contains($categoriaLower, 'post') ||
                db_contains($categoriaLower, 'instagram') ||
                db_contains($categoriaLower, 'facebook') ||
                db_contains($categoriaLower, 'tiktok')
              );

              $formato = $esPost ? 'post' : $tipo;
              $labelPrincipal = $esPost ? 'Post' : ($tipoRaw === 'video' ? 'Video' : 'Imagen');

            ?>

            <article 
              class="social-card reveal"
              data-format="<?php echo $formato; ?>"
              data-featured="<?php echo $destacado ? 'destacado' : 'normal'; ?>"
            >
              <div class="social-media">
                <span class="social-pill">
                  <?php echo $labelPrincipal; ?>
                </span>

                <?php if ($destacado): ?>
                  <span class="social-star">★</span>
                <?php endif; ?>

                <?php if ($tipo === 'video'): ?>
                  <video controls preload="metadata">
                    <source src="<?php echo $archivo; ?>">
                    Tu navegador no soporta video.
                  </video>
                <?php else: ?>
                  <img src="<?php echo $archivo; ?>" alt="<?php echo $titulo; ?>" loading="lazy">
                <?php endif; ?>
              </div>

              <div class="social-content">
                <div class="social-kicker">
                  <span><?php echo $categoria; ?></span>
                </div>

                <h3><?php echo $titulo; ?></h3>

                <?php if ($descripcion): ?>
                  <p><?php echo $descripcion; ?></p>
                <?php else: ?>
                  <p>Contenido de la comunidad Delicias Benditas: momentos, sabores, publicaciones y experiencias reales.</p>
                <?php endif; ?>

                <div class="social-footer">
                  <span>Galería</span>
                  <small><?php echo $labelPrincipal; ?></small>
                </div>
              </div>
            </article>

          <?php endforeach; ?>

        </div>

      <?php else: ?>

        <div class="empty-gallery">
          <h2>Aún no hay experiencias publicadas</h2>
          <p>
            Muy pronto encontrarás aquí fotos, videos, posts de redes, momentos de clientes y contenido creado por el equipo de Delicias Benditas.
          </p>
        </div>

      <?php endif; ?>

    </div>
  </section>

  <section class="experiencias-cta">
    <div class="container">
      <h2>Momentos que saben a tradición</h2>

      <p>
        Cada foto, video y publicación cuenta una historia: productos en puntos de venta, clientes disfrutando, eventos, preparaciones y contenido creado alrededor de nuestra marca.
      </p>

      <div class="cta-actions">
        <a href="productos" class="btn btn-vino">Ver productos</a>
        <a href="contacto" class="btn btn-outline">Contactarnos</a>
      </div>
    </div>
  </section>

</main>

<footer id="footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-logo-main">Delicias Benditas</div>
        <div class="footer-logo-sub">La mejor línea amarilla</div>

        <p class="footer-desc">
          Fritos, congelados y hojaldrados con sabor tradicional. Distribución para negocios, eventos y hogares.
        </p>
      </div>

      <div>
        <h3 class="footer-col-title">Navegación</h3>

        <ul class="footer-links">
          <li><a href="./">Inicio</a></li>
          <li><a href="nosotros">Nosotros</a></li>
          <li><a href="productos">Productos</a></li>
          <li><a href="consejos">Consejos</a></li>
        </ul>
      </div>

      <div>
        <h3 class="footer-col-title">Experiencias</h3>

        <ul class="footer-links">
          <li><a href="experiencias">Galería</a></li>
          <li><a href="experiencias">Imágenes</a></li>
          <li><a href="experiencias">Videos</a></li>
          <li><a href="experiencias">Posts</a></li>
        </ul>
      </div>

      <div>
        <h3 class="footer-col-title">Contacto</h3>

        <div class="footer-contact-item">
          <small>WhatsApp</small>
          <span>Escríbenos para cotizar tu pedido</span>
        </div>

        <div class="footer-contact-item">
          <small>Ubicación</small>
          <span>Medellín, Antioquia</span>
        </div>

        <div class="footer-contact-item">
          <small>Horario</small>
          <span>Lunes a sábado</span>
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <span>© 2026 Delicias Benditas. Todos los derechos reservados.</span>
      <span>Contenido social, comunidad y experiencias.</span>
    </div>
  </div>
</footer>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const hamburger = document.getElementById('hamburgerBtn');
  const mobileMenu = document.getElementById('mobileMenu');
  const backdrop = document.querySelector('[data-mobile-menu-backdrop]');

  function closeMenu() {
    hamburger?.classList.remove('is-open');
    mobileMenu?.classList.remove('open');
    backdrop?.classList.remove('open');
    document.body.classList.remove('menu-open');
    hamburger?.setAttribute('aria-expanded', 'false');
  }

  function openMenu() {
    hamburger?.classList.add('is-open');
    mobileMenu?.classList.add('open');
    backdrop?.classList.add('open');
    document.body.classList.add('menu-open');
    hamburger?.setAttribute('aria-expanded', 'true');
  }

  hamburger?.addEventListener('click', () => {
    if (mobileMenu.classList.contains('open')) {
      closeMenu();
    } else {
      openMenu();
    }
  });

  backdrop?.addEventListener('click', closeMenu);

  document.querySelectorAll('.mobile-menu-link').forEach(link => {
    link.addEventListener('click', closeMenu);
  });

  const revealItems = document.querySelectorAll('.reveal');

  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.14 });

  revealItems.forEach(item => observer.observe(item));

  const buttons = document.querySelectorAll('.filter-btn');
  const cards = document.querySelectorAll('.social-card');

  buttons.forEach(button => {
    button.addEventListener('click', () => {
      buttons.forEach(btn => btn.classList.remove('active'));
      button.classList.add('active');

      const filter = button.dataset.filter;

      cards.forEach(card => {
        const format = card.dataset.format;
        const featured = card.dataset.featured;

        const show =
          filter === 'all' ||
          filter === format ||
          filter === featured;

        card.style.display = show ? 'inline-block' : 'none';
      });
    });
  });
});
</script>

</body>
</html>
