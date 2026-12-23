<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Consejos del Cura | Delicias Benditas</title>
<link rel="icon" href="images/favicon.webp" type="image/webp">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Oswald:wght@400;500;600;700&family=Lato:wght@300;400;700;900&display=swap" rel="stylesheet">

<style>
:root {
  --vino: #801D3A;
  --vino-dark: #801D3A;
  --vino-light: #801D3A;
  --crema: #fff;
  --crema-dark: #fff;
  --crema-light: #fff;
  --amarillo: #FFE278;
  --amarillo-d: #FFE278;
  --texto: #801D3A;
  --texto-mid: #801D3A;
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
  color: var(--texto);
  background: var(--crema-light);
  overflow-x: hidden;
}

img {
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

.section-subtitle {
  max-width: 620px;
  color: var(--texto-suave);
  font-size: 1rem;
  font-weight: 300;
  line-height: 1.85;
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
  top: 0;
  left: 0;
  right: 0;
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
  transition: var(--transition);
}

.top-action-btn {
  background: transparent;
  color: var(--crema-light);
}

.top-action-btn:hover {
  background: rgba(255,255,255,.10);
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
  overflow: hidden;
  background:
    radial-gradient(circle at 50% 22%, rgba(255,226,120,.22), transparent 26%),
    linear-gradient(180deg, #fff 0%, #fff 100%);
  border-bottom: 1px solid rgba(128,29,58,.10);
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
  display: inline-flex;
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
  color: var(--texto);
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
   PAGE HERO
=========================== */
.tips-hero {
  position: relative;
  padding: 296px 0 56px;
  overflow: hidden;
  background:
    radial-gradient(circle at 18% 18%, rgba(255,226,120,.28), transparent 26%),
    radial-gradient(circle at 90% 0%, rgba(128,29,58,.12), transparent 30%),
    linear-gradient(135deg, var(--vino-dark) 0%, var(--vino) 48%, var(--vino) 100%);
  color: var(--crema);
}

.tips-hero::before {
  content: '';
  position: absolute;
  inset: 0;
  opacity: .09;
  background-image: radial-gradient(circle, var(--crema) 1px, transparent 1px);
  background-size: 24px 24px;
}

.tips-hero::after {
  content: '';
  position: absolute;
  right: -120px;
  bottom: -140px;
  width: 420px;
  height: 420px;
  border-radius: 50%;
  background: rgba(255,226,120,.08);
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

.tips-hero-grid {
  position: relative;
  z-index: 2;
  display: grid;
  grid-template-columns: 1fr 1.02fr;
  gap: clamp(32px, 5vw, 56px);
  align-items: center;
}

.breadcrumb {
  display: inline-flex;
  align-items: center;
  gap: 9px;
  color: var(--amarillo);
  font-size: .76rem;
  font-weight: 900;
  letter-spacing: .12em;
  text-transform: uppercase;
  margin-bottom: 12px;
}

.tips-hero-title {
  font-family: var(--font-display);
  font-size: clamp(2.9rem, 5.8vw, 4.9rem);
  color: var(--crema);
  line-height: .92;
  letter-spacing: .035em;
  margin-bottom: 14px;
}

.tips-hero-title span {
  display: block;
  color: var(--amarillo);
}

.tips-hero-text {
  max-width: 600px;
  color: rgba(255,251,242,.88);
  font-size: 1.02rem;
  line-height: 1.7;
  font-weight: 400;
  margin-bottom: 18px;
}

.tips-quick-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-bottom: 22px;
}

.tips-quick-pill {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 8px 14px;
  border-radius: 999px;
  background: rgba(255,251,242,.12);
  border: 1px solid rgba(255,226,120,.38);
  color: var(--crema);
  font-size: .86rem;
  font-weight: 700;
  transition: var(--transition);
}

.tips-quick-pill:hover {
  background: rgba(255,226,120,.22);
  border-color: var(--amarillo);
  transform: translateY(-2px);
}

/* Botones legibles sobre el fondo vino del hero */
.tips-hero .btn-vino {
  background: var(--amarillo);
  color: var(--vino);
  box-shadow: 0 12px 28px rgba(0,0,0,.22);
}
.tips-hero .btn-vino:hover { background: #ffd84f; }
.tips-hero .btn-outline {
  color: var(--crema);
  border-color: rgba(255,251,242,.75);
}
.tips-hero .btn-outline:hover { background: rgba(255,251,242,.12); }

.tips-hero-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.tips-hero-card {
  position: relative;
  padding: 14px;
  border-radius: 26px;
  background: rgba(255,255,255,.12);
  border: 1px solid rgba(255,226,120,.28);
  box-shadow: 0 24px 60px rgba(38,6,17,.32);
  backdrop-filter: none;
  transform: rotate(1deg);
}

.tips-hero-card::before {
  content: '';
  position: absolute;
  inset: 14px;
  border: 1px dashed rgba(255,226,120,.26);
  border-radius: 18px;
  pointer-events: none;
  z-index: 3;
}

.tips-hero-card img {
  width: 100%;
  aspect-ratio: 3 / 2;
  object-fit: cover;
  border-radius: 18px;
}

.tip-stamp {
  position: absolute;
  left: -18px;
  bottom: -18px;
  width: 132px;
  height: 132px;
  border-radius: 50%;
  background: var(--amarillo);
  color: var(--vino);
  display: grid;
  place-items: center;
  align-content: center;
  justify-items: center;
  gap: 0;
  padding-top: 8px; /* compensa el interlineado del número para centrarlo ópticamente */
  text-align: center;
  font-family: var(--font-display);
  font-size: 2.6rem;
  line-height: .82;
  letter-spacing: .04em;
  border: 5px solid var(--vino);
  box-shadow: 0 20px 40px rgba(128,29,58,.22);
}

.tip-stamp small {
  display: block;
  max-width: 82px;
  margin: 8px auto 0;
  color: var(--vino);
  font-family: var(--font-body);
  font-size: .5rem;
  font-weight: 900;
  line-height: 1.35;
  letter-spacing: .08em;
  text-transform: uppercase;
  text-wrap: balance;
}

/* ===========================
   FEATURED TIP
=========================== */
.featured-section {
  padding: 100px 0;
  background:
    radial-gradient(circle at 16% 22%, rgba(255,226,120,.24), transparent 24%),
    var(--crema-light);
}

.featured-card {
  display: grid;
  grid-template-columns: .9fr 1.1fr;
  gap: 0;
  overflow: hidden;
  border-radius: 32px;
  background: var(--blanco);
  border: 1px solid rgba(128,29,58,.12);
  box-shadow: var(--sombra-lg);
}

.featured-img {
  position: relative;
  min-height: 420px;
  background: var(--crema);
}

.featured-img img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.featured-img::after {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, transparent 48%, rgba(128,29,58,.38));
}

.featured-content {
  padding: clamp(30px, 5vw, 58px);
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.featured-tag {
  width: fit-content;
  padding: 7px 14px;
  border-radius: 999px;
  background: rgba(255,226,120,.55);
  color: var(--vino);
  font-size: .68rem;
  font-weight: 900;
  letter-spacing: .13em;
  text-transform: uppercase;
  margin-bottom: 18px;
}

.featured-content h2 {
  font-family: var(--font-display);
  color: var(--vino);
  font-size: clamp(2.4rem, 5vw, 4rem);
  line-height: .95;
  letter-spacing: .04em;
  margin-bottom: 18px;
}

.featured-content p {
  color: var(--texto-suave);
  line-height: 1.85;
  font-weight: 300;
  margin-bottom: 28px;
}

.tip-list {
  display: grid;
  gap: 12px;
  margin-bottom: 30px;
}

.tip-list li {
  display: flex;
  gap: 12px;
  align-items: flex-start;
  color: var(--texto-mid);
  font-size: .92rem;
  line-height: 1.55;
}

.tip-list li span {
  flex: 0 0 28px;
  width: 28px;
  height: 28px;
  display: grid;
  place-items: center;
  border-radius: 50%;
  background: var(--vino);
  color: var(--amarillo);
  font-size: .78rem;
  font-weight: 900;
}

/* ===========================
   CATEGORY STRIP
=========================== */
.category-section {
  padding: 80px 0;
  background: var(--blanco);
}

.category-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 18px;
}

.category-card {
  min-height: 190px;
  padding: 26px;
  border-radius: 24px;
  background: var(--crema-light);
  border: 1px solid rgba(128,29,58,.10);
  box-shadow: var(--sombra-sm);
  transition: var(--transition);
  cursor: pointer;
}

.category-card:hover {
  transform: translateY(-8px);
  background: var(--crema);
  box-shadow: var(--sombra-md);
}

.category-icon {
  width: 58px;
  height: 58px;
  display: grid;
  place-items: center;
  margin-bottom: 20px;
  border-radius: 18px;
  background: rgba(255,226,120,.68);
  font-size: 1.75rem;
}

.category-card h3 {
  font-family: var(--font-display);
  color: var(--vino);
  font-size: 1.45rem;
  letter-spacing: .06em;
  margin-bottom: 8px;
}

.category-card p {
  color: var(--texto-suave);
  line-height: 1.65;
  font-size: .88rem;
  font-weight: 300;
}

/* ===========================
   TIPS GRID
=========================== */
.tips-section {
  padding: 100px 0;
  background:
    radial-gradient(circle at 90% 10%, rgba(255,226,120,.22), transparent 24%),
    var(--crema-light);
}

.section-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 30px;
  margin-bottom: 44px;
}

.tips-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 22px;
}

.tip-card {
  overflow: hidden;
  border-radius: 26px;
  background: var(--blanco);
  border: 1px solid rgba(128,29,58,.10);
  box-shadow: var(--sombra-sm);
  transition: var(--transition);
}

.tip-card:hover {
  transform: translateY(-8px);
  box-shadow: var(--sombra-lg);
}

.tip-card-img {
  position: relative;
  height: 230px;
  overflow: hidden;
  background: var(--crema);
}

.tip-card-img img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform .5s ease;
}

.tip-card:hover .tip-card-img img {
  transform: scale(1.06);
}

.tip-card-img::after {
  content: '';
  position: absolute;
  inset: auto 0 0;
  height: 46%;
  background: linear-gradient(180deg, transparent, rgba(128,29,58,.36));
}

.tip-badge {
  position: absolute;
  top: 14px;
  left: 14px;
  z-index: 2;
  padding: 7px 13px;
  border-radius: 999px;
  background: rgba(255,255,255,.92);
  color: var(--vino);
  font-size: .62rem;
  font-weight: 900;
  letter-spacing: .12em;
  text-transform: uppercase;
}

.tip-card-body {
  padding: 26px;
}

.tip-meta {
  color: var(--texto-suave);
  font-size: .68rem;
  font-weight: 900;
  letter-spacing: .14em;
  text-transform: uppercase;
  margin-bottom: 10px;
}

.tip-card h3 {
  min-height: 64px;
  font-family: var(--font-display);
  color: var(--vino);
  font-size: 1.55rem;
  line-height: 1.06;
  letter-spacing: .05em;
  margin-bottom: 12px;
}

.tip-card p {
  min-height: 78px;
  color: var(--texto-suave);
  font-size: .9rem;
  line-height: 1.75;
  font-weight: 300;
  margin-bottom: 20px;
}

.tip-link {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--vino);
  font-size: .78rem;
  font-weight: 900;
  letter-spacing: .12em;
  text-transform: uppercase;
  transition: var(--transition);
}

.tip-link:hover {
  color: var(--vino);
  gap: 14px;
}

/* ===========================
   GUIDE SECTION
=========================== */
.guide-section {
  position: relative;
  padding: 100px 0;
  background: var(--vino);
  overflow: hidden;
}

.guide-section::before {
  content: '';
  position: absolute;
  inset: 0;
  opacity: .08;
  background-image: radial-gradient(circle, var(--crema) 1px, transparent 1px);
  background-size: 28px 28px;
}

.guide-grid {
  position: relative;
  z-index: 2;
  display: grid;
  grid-template-columns: .95fr 1.05fr;
  gap: 64px;
  align-items: center;
}

.guide-copy .section-label {
  color: var(--amarillo);
}

.guide-copy .section-title {
  color: var(--crema);
}

.guide-copy .section-title span {
  color: var(--amarillo);
}

.guide-copy .section-subtitle {
  color: rgba(255,226,120,.68);
  margin-top: 18px;
}

.guide-steps {
  display: grid;
  gap: 18px;
}

.guide-step {
  display: grid;
  grid-template-columns: 68px 1fr;
  gap: 18px;
  padding: 24px;
  border-radius: 24px;
  background: rgba(255,226,120,.07);
  border: 1px solid rgba(255,226,120,.13);
  box-shadow: 0 18px 44px rgba(128,29,58,.12);
}

.guide-number {
  width: 68px;
  height: 68px;
  display: grid;
  place-items: center;
  border-radius: 18px;
  background: var(--amarillo);
  color: var(--vino);
  font-family: var(--font-display);
  font-size: 2rem;
}

.guide-step h3 {
  font-family: var(--font-display);
  color: var(--crema);
  font-size: 1.35rem;
  letter-spacing: .06em;
  margin-bottom: 8px;
}

.guide-step p {
  color: rgba(255,226,120,.66);
  line-height: 1.7;
  font-weight: 300;
  font-size: .92rem;
}

/* ===========================
   FAQ
=========================== */
.faq-section {
  padding: 100px 0;
  background: var(--blanco);
}

.faq-wrap {
  display: grid;
  grid-template-columns: .9fr 1.1fr;
  gap: 64px;
  align-items: start;
}

.faq-list {
  display: grid;
  gap: 16px;
}

.faq-item {
  border-radius: 22px;
  background: var(--crema-light);
  border: 1px solid rgba(128,29,58,.10);
  box-shadow: var(--sombra-sm);
  overflow: hidden;
}

.faq-question {
  width: 100%;
  min-height: 70px;
  padding: 20px 24px;
  border: none;
  background: transparent;
  display: flex;
  justify-content: space-between;
  gap: 20px;
  align-items: center;
  color: var(--vino);
  font-family: var(--font-display);
  font-size: 1.25rem;
  letter-spacing: .05em;
  text-align: left;
  cursor: pointer;
}

.faq-question span {
  width: 32px;
  height: 32px;
  flex: 0 0 32px;
  display: grid;
  place-items: center;
  border-radius: 50%;
  background: var(--vino);
  color: var(--amarillo);
  font-family: var(--font-body);
  font-size: 1rem;
  transition: var(--transition);
}

.faq-answer {
  max-height: 0;
  overflow: hidden;
  transition: max-height .32s ease;
}

.faq-answer p {
  padding: 0 24px 22px;
  color: var(--texto-suave);
  line-height: 1.75;
  font-weight: 300;
}

.faq-item.open .faq-question span {
  transform: rotate(45deg);
  background: var(--vino);
}

/* ===========================
   CTA
=========================== */
.tips-cta {
  padding: 90px 0;
  background:
    radial-gradient(circle at 50% 0%, rgba(255,226,120,.30), transparent 30%),
    var(--crema);
  text-align: center;
  border-top: 3px solid var(--amarillo);
  border-bottom: 3px solid var(--amarillo);
}

.tips-cta h2 {
  max-width: 850px;
  margin: 0 auto 16px;
  font-family: var(--font-display);
  color: var(--vino);
  font-size: clamp(2.6rem, 6vw, 4.8rem);
  line-height: .95;
  letter-spacing: .05em;
}

.tips-cta p {
  max-width: 620px;
  margin: 0 auto 30px;
  color: var(--texto-suave);
  line-height: 1.8;
  font-weight: 300;
}

.tips-cta-actions {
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

/* ===========================
   REVEAL
=========================== */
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
  .tips-hero-grid,
  .featured-card,
  .guide-grid,
  .faq-wrap {
    grid-template-columns: 1fr;
  }

  .tips-hero-card {
    transform: none;
  }

  .featured-img {
    min-height: 360px;
  }

  .category-grid,
  .tips-grid {
    grid-template-columns: repeat(2, 1fr);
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

  .tips-hero {
    padding: 256px 0 48px;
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

  .tips-hero {
    padding: 236px 0 44px;
  }

  .page-hero-banner {
    height: 560px;
    min-height: 560px;
    max-height: none;
    margin-bottom: 48px;
  }

  .tips-hero-actions,
  .tips-cta-actions {
    display: grid;
  }

  .btn {
    width: 100%;
  }

  .category-grid,
  .tips-grid,
  .footer-grid {
    grid-template-columns: 1fr;
  }

  .section-head {
    display: grid;
  }

  .guide-step {
    grid-template-columns: 1fr;
  }

  .tip-card h3,
  .tip-card p {
    min-height: auto;
  }

  .tip-stamp {
    width: 110px;
    height: 110px;
    font-size: 2.2rem;
    left: 12px;
    bottom: -28px;
  }
}

@media(max-width: 390px) {
  .mobile-menu {
    top: 278px;
  }

  .tips-hero {
    padding-top: 230px;
  }

  .page-hero-banner {
    height: 480px;
    min-height: 480px;
  }

  .tips-hero-title {
    font-size: 3.1rem;
  }
}

/* ===== Lightbox de imágenes (modal) ===== */
.zoomable { cursor: zoom-in; }
.zoomable-wrap { position: relative; }
.img-modal {
  position: fixed; inset: 0; z-index: 9000; display: grid; place-items: center; padding: 24px;
  background: rgba(30, 8, 16, .88); backdrop-filter: blur(4px);
  opacity: 0; visibility: hidden; transition: opacity .25s ease, visibility .25s ease;
}
.img-modal.is-open { opacity: 1; visibility: visible; }
.img-modal figure { margin: 0; max-width: min(1100px, 100%); max-height: 100%; display: grid; gap: 12px; justify-items: center; transform: scale(.94); transition: transform .28s ease; }
.img-modal.is-open figure { transform: scale(1); }
.img-modal img { max-width: 100%; max-height: calc(100vh - 120px); object-fit: contain; border-radius: 14px; box-shadow: 0 30px 80px rgba(0,0,0,.5); background: #fff; }
.img-modal figcaption { color: #FFFBF2; font-weight: 700; font-size: .95rem; text-align: center; }
.img-modal-close {
  position: absolute; top: 18px; right: 18px; width: 46px; height: 46px; border-radius: 50%;
  border: 0; background: #FFE278; color: #801D3A; font-size: 1.7rem; line-height: 1; cursor: pointer;
  box-shadow: 0 8px 20px rgba(0,0,0,.3);
}
.img-modal-close:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }
body.img-modal-open { overflow: hidden; }
.tip-card.is-clickable { cursor: pointer; }
.tip-card.is-clickable:focus-visible { outline: 3px solid #801D3A; outline-offset: 4px; }
.tip-modal-box { position: relative; width: min(440px, 100%); max-height: calc(100vh - 48px); overflow: auto; background: #fff; border-radius: 22px; box-shadow: 0 30px 80px rgba(0,0,0,.5); transform: scale(.94); transition: transform .28s ease; }
.tip-modal.is-open .tip-modal-box { transform: scale(1); }
.tip-modal-img { position: relative; aspect-ratio: 16 / 10; background: #f3e9d2; }
.tip-modal-img img { width: 100%; height: 100%; max-height: none; object-fit: cover; border-radius: 22px 22px 0 0; box-shadow: none; }
.tip-modal-img .tip-badge { position: absolute; left: 14px; top: 14px; }
.tip-modal-body { padding: 20px 24px 26px; }
.tip-modal-body h3 { margin: 6px 0 10px; font-family: var(--font-display, 'Bebas Neue', sans-serif); font-size: 1.7rem; color: #801D3A; letter-spacing: .02em; }
.tip-modal-body p { margin: 0; line-height: 1.6; color: var(--texto, #3a2a2f); }
.tip-modal .img-modal-close { top: 12px; right: 12px; width: 40px; height: 40px; font-size: 1.5rem; z-index: 3; }

</style>
<link rel="stylesheet" href="header-compact.css?v=sgs-wa-1">
<link rel="stylesheet" href="hero.css">
<script src="./java/header-compact.js?v=sgs-wa-1" defer></script>
</head>

<body>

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
      <li><a href="productos">Productos</a></li>
      <li><a href="consejos" class="active">Consejos</a></li>
      <li><a href="experiencias">Experiencias</a></li>
      <li><a href="contacto">Contacto</a></li>
    </ul>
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
      <span>Momentos Delicias Benditas</span>
    </a>

    <a class="mobile-menu-link" href="contacto">
      <strong>Contacto</strong>
      <span>WhatsApp y ubicación</span>
    </a>
  </div>
</nav>

<main>

  <section class="tips-hero">
    <div class="container">
      <div class="tips-hero-grid">
        <div class="reveal">
          <a href="./" class="breadcrumb">Inicio / Consejos</a>

          <h1 class="tips-hero-title">
            Consejos
            <span>del Cura</span>
          </h1>

          <p class="tips-hero-text">
            Aprende a preparar, conservar y disfrutar mejor nuestros productos en casa, reuniones o tu negocio. Recomendaciones prácticas para que cada empanada, pastel, papa rellena u hojaldrado quede siempre crujiente y delicioso.
          </p>

          <div class="tips-quick-pills" aria-label="Accesos rápidos a consejos">
            <a href="#preparacion" class="tips-quick-pill">Aceite a punto</a>
            <a href="#conservacion" class="tips-quick-pill">Fríe sin descongelar</a>
            <a href="#hojaldrados" class="tips-quick-pill">Horneo dorado</a>
          </div>

          <div class="tips-hero-actions">
            <a href="#tips" class="btn btn-vino">Ver consejos</a>
            <a href="productos" class="btn btn-outline">Ver productos</a>
          </div>
        </div>

        <div class="tips-hero-card reveal">
          <img src="images/consejos-cura-hero.webp" width="1200" height="800" alt="El Cura de Delicias Benditas compartiendo consejos para preparar empanadas doradas" loading="eager" fetchpriority="high">
          <div class="tip-stamp">
            Tips
            <small>Del Cura</small>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="featured-section">
    <div class="container">
      <article class="featured-card reveal">
        <div class="featured-img">
          <img src="images/productos/pastel-de-pollo-40gr.jpg" alt="Producto frito Delicias Benditas">
        </div>

        <div class="featured-content">
          <span class="featured-tag">Consejo destacado</span>

          <h2>El secreto está en la temperatura del aceite</h2>

          <p>
            Para lograr productos dorados, crujientes y bien cocidos por dentro, el aceite debe estar caliente antes de freír. Si el aceite está frío, el producto absorbe grasa; si está demasiado caliente, se quema por fuera y queda frío por dentro.
          </p>

          <ul class="tip-list">
            <li><span>1</span>Calienta el aceite antes de poner el producto.</li>
            <li><span>2</span>Evita llenar demasiado la freidora o sartén.</li>
            <li><span>3</span>No descongeles el producto antes de freír, salvo que la referencia lo indique.</li>
          </ul>

          <a href="#tips" class="btn btn-vino">Leer recomendaciones</a>
        </div>
      </article>
    </div>
  </section>

  <section class="category-section">
    <div class="container">
      <div class="category-grid">
        <a href="consejos" class="category-card reveal">
          <div class="category-icon">🔥</div>
          <h3>Preparación</h3>
          <p>Temperatura, tiempos y buenas prácticas para freír u hornear.</p>
        </a>

        <a href="consejos" class="category-card reveal">
          <div class="category-icon">❄️</div>
          <h3>Conservación</h3>
          <p>Cómo mantener los productos en buen estado y evitar pérdidas.</p>
        </a>

        <a href="consejos" class="category-card reveal">
          <div class="category-icon">📦</div>
          <h3>Negocio</h3>
          <p>Ideas para rotación, inventario, pedidos y exhibición.</p>
        </a>

        <a href="consejos" class="category-card reveal">
          <div class="category-icon">🥐</div>
          <h3>Hojaldrados</h3>
          <p>Recomendaciones para lograr una textura dorada y crujiente.</p>
        </a>
      </div>
    </div>
  </section>

  <section class="tips-section" id="tips">
    <div class="container">
      <div class="section-head reveal">
        <div>
          <span class="section-label">Blog & Tips</span>
          <h2 class="section-title">Consejos <span>prácticos</span></h2>
        </div>
        <p class="section-subtitle">
          Guías simples para preparar mejor, conservar mejor y disfrutar o vender siempre crocante.
        </p>
      </div>

      <div class="tips-grid">

        <article class="tip-card reveal" id="preparacion">
          <div class="tip-card-img">
            <img src="images/productos/empanada-de-papa-y-carne-30-gr.jpg" alt="Consejo de preparación">
            <span class="tip-badge">Preparación</span>
          </div>
          <div class="tip-card-body">
            <div class="tip-meta">Tiempo de lectura · 2 min</div>
            <h3>Cómo lograr fritos crujientes y dorados</h3>
            <p>
              Mantén el aceite caliente, fríe por tandas pequeñas y evita mover demasiado el producto durante los primeros segundos.
            </p>
            <a href="consejos" class="tip-link">Leer más →</a>
          </div>
        </article>

        <article class="tip-card reveal" id="conservacion">
          <div class="tip-card-img">
            <img src="images/productos/papa-rellena.jpg" alt="Consejo de conservación">
            <span class="tip-badge">Conservación</span>
          </div>
          <div class="tip-card-body">
            <div class="tip-meta">Tiempo de lectura · 3 min</div>
            <h3>Cómo conservar congelados sin perder calidad</h3>
            <p>
              Mantén una cadena de frío estable, evita abrir constantemente el congelador y organiza los productos por fecha.
            </p>
            <a href="consejos" class="tip-link">Leer más →</a>
          </div>
        </article>

        <article class="tip-card reveal" id="negocio">
          <div class="tip-card-img">
            <img src="images/consumir.jpg" alt="Consejo para negocio">
            <span class="tip-badge">Negocio</span>
          </div>
          <div class="tip-card-body">
            <div class="tip-meta">Tiempo de lectura · 4 min</div>
            <h3>Rotación de inventario para puntos de venta</h3>
            <p>
              Aplica el método primero en entrar, primero en salir. Así evitas vencimientos y mantienes producto fresco.
            </p>
            <a href="consejos" class="tip-link">Leer más →</a>
          </div>
        </article>

        <article class="tip-card reveal" id="hojaldrados">
          <div class="tip-card-img">
            <img src="images/palito-de-queso-mediano.jpg" alt="Consejo de hojaldrados">
            <span class="tip-badge">Hojaldrados</span>
          </div>
          <div class="tip-card-body">
            <div class="tip-meta">Tiempo de lectura · 2 min</div>
            <h3>El acabado ideal para productos horneados</h3>
            <p>
              Usa una brocha con huevo batido para dar brillo y color. Hornea con temperatura constante hasta dorar.
            </p>
            <a href="consejos" class="tip-link">Leer más →</a>
          </div>
        </article>

        <article class="tip-card reveal">
          <div class="tip-card-img">
            <img src="images/productos/pastel-de-pollo-60gr.jpg" alt="Consejo de exhibición">
            <span class="tip-badge">Venta</span>
          </div>
          <div class="tip-card-body">
            <div class="tip-meta">Tiempo de lectura · 3 min</div>
            <h3>Cómo exhibir productos listos para vender más</h3>
            <p>
              Usa buena iluminación, bandejas limpias y organiza por referencia. Lo visual también vende.
            </p>
            <a href="consejos" class="tip-link">Leer más →</a>
          </div>
        </article>

        <article class="tip-card reveal">
          <div class="tip-card-img">
            <img src="images/empanada-argentina.jpg" alt="Consejo de pedidos">
            <span class="tip-badge">Pedidos</span>
          </div>
          <div class="tip-card-body">
            <div class="tip-meta">Tiempo de lectura · 2 min</div>
            <h3>Cómo calcular pedidos para eventos</h3>
            <p>
              Ten en cuenta cantidad de personas, tipo de evento, duración y si el producto será entrada o plato principal.
            </p>
            <a href="consejos" class="tip-link">Leer más →</a>
          </div>
        </article>

      </div>
    </div>
  </section>

  <section class="guide-section" id="guia">
    <div class="container">
      <div class="guide-grid">
        <div class="guide-copy reveal">
          <span class="section-label">Guía rápida</span>
          <h2 class="section-title">3 reglas para <span>mejor resultado</span></h2>
          <p class="section-subtitle">
            Con estos pasos mantienes calidad, sabor y textura en cada preparación. Son simples, pero hacen una gran diferencia.
          </p>
        </div>

        <div class="guide-steps">
          <article class="guide-step reveal">
            <div class="guide-number">01</div>
            <div>
              <h3>No rompas la cadena de frío</h3>
              <p>
                Guarda los productos congelados apenas los recibas. Evita dejarlos por largos periodos a temperatura ambiente.
              </p>
            </div>
          </article>

          <article class="guide-step reveal">
            <div class="guide-number">02</div>
            <div>
              <h3>Prepara por tandas pequeñas</h3>
              <p>
                Si agregas muchos productos al aceite al mismo tiempo, la temperatura baja y el resultado pierde crocancia.
              </p>
            </div>
          </article>

          <article class="guide-step reveal">
            <div class="guide-number">03</div>
            <div>
              <h3>Sirve o exhibe con buena presentación</h3>
              <p>
                Bandejas limpias, buena luz y organización por producto ayudan a mejorar la percepción y la venta.
              </p>
            </div>
          </article>
        </div>
      </div>
    </div>
  </section>

  <section class="faq-section" id="faq">
    <div class="container">
      <div class="faq-wrap">
        <div class="reveal">
          <span class="section-label">Preguntas frecuentes</span>
          <h2 class="section-title">Dudas <span>comunes</span></h2>
          <p class="section-subtitle">
            Respuestas rápidas para preparar y conservar mejor nuestros productos.
          </p>
        </div>

        <div class="faq-list">
          <article class="faq-item reveal open">
            <button class="faq-question">
              ¿Debo descongelar antes de freír?
              <span>+</span>
            </button>
            <div class="faq-answer">
              <p>
                En la mayoría de productos congelados lo ideal es freír directamente desde congelado, para conservar forma, textura y crocancia. Si una referencia requiere otro manejo, debe indicarse al momento de la compra.
              </p>
            </div>
          </article>

          <article class="faq-item reveal">
            <button class="faq-question">
              ¿Cómo sé si el aceite está listo?
              <span>+</span>
            </button>
            <div class="faq-answer">
              <p>
                Puedes probar con un pequeño pedazo de masa: si burbujea de inmediato y sube con movimiento constante, el aceite está listo. Evita usar aceite demasiado oscuro o reutilizado en exceso.
              </p>
            </div>
          </article>

          <article class="faq-item reveal">
            <button class="faq-question">
              ¿Cómo organizo el inventario?
              <span>+</span>
            </button>
            <div class="faq-answer">
              <p>
                Usa el método PEPS: primero en entrar, primero en salir. Marca fechas, separa referencias y revisa inventario antes de hacer un nuevo pedido.
              </p>
            </div>
          </article>

          <article class="faq-item reveal">
            <button class="faq-question">
              ¿Qué hago para vender más?
              <span>+</span>
            </button>
            <div class="faq-answer">
              <p>
                Ofrece variedad, conserva buena presentación, comunica los sabores disponibles y mantén producto fresco durante las horas de mayor tráfico.
              </p>
            </div>
          </article>
        </div>
      </div>
    </div>
  </section>

  <section class="tips-cta">
    <div class="container">
      <h2>¿Quieres productos prácticos para tu negocio?</h2>
      <p>
        Revisa nuestro catálogo y encuentra referencias ideales para tu hogar, reuniones, eventos o negocio.
      </p>

      <div class="tips-cta-actions">
        <a href="productos" class="btn btn-vino">Ver catálogo</a>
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
        <h3 class="footer-col-title">Consejos</h3>
        <ul class="footer-links">
          <li><a href="consejos">Preparación</a></li>
          <li><a href="consejos">Conservación</a></li>
          <li><a href="consejos">Negocio</a></li>
          <li><a href="consejos">Hojaldrados</a></li>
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
      <span>Consejos para preparar, conservar y vender mejor.</span>
    </div>
  </div>
</footer>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const hamburger = document.getElementById('hamburgerBtn');
  const mobileMenu = document.getElementById('mobileMenu');
  const backdrop = document.querySelector('[data-mobile-menu-backdrop]');
  const body = document.body;

  function closeMenu() {
    hamburger?.classList.remove('is-open');
    mobileMenu?.classList.remove('open');
    backdrop?.classList.remove('open');
    body.classList.remove('menu-open');
    hamburger?.setAttribute('aria-expanded', 'false');
  }

  function openMenu() {
    hamburger?.classList.add('is-open');
    mobileMenu?.classList.add('open');
    backdrop?.classList.add('open');
    body.classList.add('menu-open');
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
  const revealObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        revealObserver.unobserve(entry.target);
      }
    });
  }, {
    threshold: 0.16
  });

  revealItems.forEach(item => revealObserver.observe(item));

  const faqItems = document.querySelectorAll('.faq-item');

  faqItems.forEach(item => {
    const button = item.querySelector('.faq-question');
    const answer = item.querySelector('.faq-answer');

    if (item.classList.contains('open')) {
      answer.style.maxHeight = answer.scrollHeight + 'px';
    }

    button?.addEventListener('click', () => {
      const isOpen = item.classList.contains('open');

      faqItems.forEach(otherItem => {
        const otherAnswer = otherItem.querySelector('.faq-answer');
        otherItem.classList.remove('open');
        if (otherAnswer) otherAnswer.style.maxHeight = null;
      });

      if (!isOpen) {
        item.classList.add('open');
        answer.style.maxHeight = answer.scrollHeight + 'px';
      }
    });
  });
});
</script>

<script>
(() => {
  const cards = document.querySelectorAll('.tip-card');
  if (!cards.length) return;
  const modal = document.createElement('div');
  modal.className = 'img-modal tip-modal';
  modal.setAttribute('role', 'dialog');
  modal.setAttribute('aria-modal', 'true');
  modal.innerHTML = '<div class="tip-modal-box"><button type="button" class="img-modal-close" aria-label="Cerrar">&times;</button><div class="tip-modal-img"><img alt=""><span class="tip-badge"></span></div><div class="tip-modal-body"><div class="tip-meta"></div><h3></h3><p></p></div></div>';
  document.body.appendChild(modal);
  const $ = (q) => modal.querySelector(q);
  const closeBtn = $('.img-modal-close');
  let last = null;
  const open = (card) => {
    last = card;
    const img = card.querySelector('.tip-card-img img');
    $('.tip-modal-img img').src = img.currentSrc || img.src;
    $('.tip-modal-img img').alt = img.alt;
    $('.tip-modal-img .tip-badge').textContent = card.querySelector('.tip-badge')?.textContent || '';
    $('.tip-meta').textContent = card.querySelector('.tip-meta')?.textContent || '';
    $('h3').textContent = card.querySelector('h3')?.textContent || '';
    $('p').textContent = card.querySelector('.tip-card-body p')?.textContent || '';
    modal.classList.add('is-open'); document.body.classList.add('img-modal-open'); closeBtn.focus();
  };
  const close = () => { modal.classList.remove('is-open'); document.body.classList.remove('img-modal-open'); last && last.focus(); };
  cards.forEach(card => {
    card.classList.add('is-clickable'); card.tabIndex = 0; card.setAttribute('role', 'button');
    card.addEventListener('click', e => { e.preventDefault(); open(card); });
    card.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(card); } });
  });
  modal.addEventListener('click', e => { if (e.target === modal) close(); });
  closeBtn.addEventListener('click', close);
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && modal.classList.contains('is-open')) close(); });
})();
</script>
</body>
</html>
