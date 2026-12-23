# 🍟 TIENDA ECOMMERCE - DELICIAS BENDITAS

## 📱 Características Implementadas

### ✅ Página Productos (productos.php)

#### 1. **Diseño Responsive Profesional**
- **Desktop**: Layout de 3 columnas (Filtros | Productos | Carrito)
- **Tablet (860px)**: 2 columnas (Filtros | Productos + Carrito)
- **Mobile (560px)**: 1 columna, productos en vista compacta

#### 2. **Sistema de Filtros Avanzado**
- 🔍 Búsqueda por nombre de producto
- 📂 Filtro por categoría (Papas, Maíz, Mezclas, Salsas)
- 💰 Rango de precio ajustable con slider
- 📦 Filtro por disponibilidad (En stock / Para reserva)
- Aplicar filtros y limpiar en un click

#### 3. **Carrito Flotante**
- Carrito sticky en la derecha (permanece visible al scroll)
- Mostrar cantidad de productos
- Incrementar/Decrementar cantidad
- Eliminar productos
- Total dinámico
- Notificaciones al agregar/eliminar

#### 4. **Sistema de Reservas**
- Modal elegante para generar reserva
- Datos del cliente: Nombre, Email, Teléfono
- Seleccionar fecha y hora de retiro
- Notas adicionales (opcionales)
- Resumen de productos en la reserva
- Envío de email de confirmación

#### 5. **Carrito de Compras**
- Agregar productos con animación
- Ver resumen en checkout.php
- Guardar carrito en localStorage

#### 6. **Notificaciones**
- Toast notifications que aparecen al agregar/eliminar
- Estilos profesionales (success/error)
- Auto-desaparecen después de 3 segundos

---

## 📂 Archivos Creados

### 1. **productos.php**
Página principal de tienda con:
- Topbar sticky con navegación
- Hero banner promocional
- Sidebar con filtros
- Grid de productos
- Carrito flotante

### 2. **java/productos.css**
CSS completo y responsive:
- Estilos de tienda (1500+ líneas)
- Variables CSS del proyecto
- Media queries para mobile, tablet, desktop
- Animaciones suaves

### 3. **java/productos.js**
Lógica JavaScript:
- 12 productos de ejemplo precargados
- Sistema de filtrado en tiempo real
- Gestión del carrito (add, remove, increment)
- LocalStorage para persistencia
- Modal de reservas
- Notificaciones

### 4. **checkout.php**
Página de pago con:
- Formulario de datos personales
- Dirección de entrega
- Selección de método de pago
- Resumen de pedido
- Botón confirmar

### 5. **procesar_reserva.php**
Backend para reservas:
- Recibe datos JSON del modal
- Valida información
- Genera número de reserva único
- Guarda en JSON (opcional: BD)
- Envía email al cliente
- Envía copia al admin

---

## 🚀 Cómo Usar

### Ver Productos
```
http://localhost/delicias-benditas/productos.php
```

### Agregar Productos
- Click en botón "Agregar" en cada tarjeta
- Se agregará al carrito (parte derecha)
- Ver notificación de confirmación

### Filtrar Productos
1. En el sidebar izquierdo, selecciona:
   - Categoría (papas, maíz, etc.)
   - Rango de precio
   - Disponibilidad
2. Click en "Aplicar Filtros"
3. La búsqueda es en tiempo real

### Generar Reserva
1. Agrega productos al carrito
2. Click en botón "Generar Reserva" (botón vinotinto)
3. Completa el modal con:
   - Nombre completo
   - Email
   - Teléfono
   - Fecha de retiro
   - Hora preferida
4. Click en "Confirmar Reserva"
5. Recibirás email de confirmación

### Checkout
1. Click en "Proceder" en el carrito
2. Rellena los datos de envío
3. Selecciona método de pago
4. Confirma tu pedido

---

## 🎨 Diseño

### Paleta de Colores
- **Vino**: #801D3A (principal)
- **Amarillo**: #FFE278 (accents)
- **Vinotinto**: #801D3A (secundario)
- **Blanco**: #fff (fondo)

### Tipografía
- **Display**: Bebas Neue (títulos)
- **Body**: Lato (texto)
- **Oswald**: Títulos alternos

### Componentes
- Tarjetas de producto con hover animation
- Botones con transiciones suaves
- Notificaciones toast
- Modal con backdrop blur
- Carrito sticky

---

## 📧 Envío de Emails

### Configuración Requerida

Para que funcione el envío de emails, asegúrate de:

1. **PHP mail() configurado** en php.ini:
```ini
[mail]
SMTP = smtp.tu-servidor.com
smtp_port = 25
```

2. **Crear config.php** (opcional):
```php
<?php
define('ADMIN_EMAIL', 'admin@delicilasbenditas.com');
define('STORE_NAME', 'Delicias Benditas');
?>
```

3. **Email de cliente**:
- Número de reserva
- Datos de retiro
- Productos reservados
- Total
- Instrucciones de retiro

4. **Email de admin**:
- Notificación de nueva reserva
- Datos del cliente
- Productos para preparar

---

## 💾 Persistencia de Datos

### LocalStorage (Cliente)
```javascript
localStorage.getItem('carrito') // Lee carrito
localStorage.setItem('carrito', JSON.stringify(carrito)) // Guarda
```

### Reservas (Servidor)
Se guardan en `reservas.json` o BD:
```
{
  "numero_reserva": "RES-20260428-ABCDEF",
  "cliente": { ... },
  "productos": [ ... ],
  "total": 199.99,
  "estado": "Pendiente"
}
```

---

## 📊 Productos de Ejemplo

| Nombre | Categoría | Precio | Descuento |
|--------|-----------|--------|-----------|
| Papas Clásicas Saladas | Papas | $45.99 | $54.99 |
| Maíz Horneado Picante | Maíz | $38.50 | $45.00 |
| Mezcla Premium | Mezclas | $89.99 | $99.99 |
| Salsa BBQ | Salsas | $28.00 | - |
| Papas Cheddar | Papas | $52.00 | $62.00 |
| Maíz Dulce | Maíz | $35.00 | $42.00 |

---

## 🔧 Personalización

### Cambiar Productos
Edita el array `productosData` en `java/productos.js`:
```javascript
{
  id: 1,
  nombre: 'Tu Producto',
  categoria: 'papas', // o maiz, mezclas, salsas
  precio: 45.99,
  precioOriginal: 54.99,
  desc: 'Descripción',
  emoji: '🥔',
  stock: true,
  badge: 'Popular'
}
```

### Cambiar Colores
Edita las variables CSS en `java/productos.css`:
```css
:root {
  --vino: #801D3A;
  --amarillo: #FFE278;
  /* ... */
}
```

### Cambiar Horarios Retiro
En `productos.php`, modifica el select:
```html
<option value="09:00">09:00 AM</option>
```

---

## ⚠️ Notas Importantes

1. **localStorage**: Los datos se guardan en el navegador (no sincroniza entre dispositivos)
2. **Email**: Requiere servidor SMTP configurado
3. **Reservas.json**: Crear manualmente la primera vez o dar permisos de escritura
4. **Responsive**: Testeado en Chrome, Firefox, Safari, Edge

---

## 🐛 Troubleshooting

### El carrito no persiste
- Verificar que localStorage esté habilitado
- Borrar cookies y cache

### No se envían emails
- Verificar configuración de mail en php.ini
- Revisar logs de error de PHP
- Probar con un servidor SMTP real

### Los productos no aparecen
- Revisar consola (F12) para errores JavaScript
- Verificar que productos.css se carga correctamente

### Modal de reserva no funciona
- Verificar que jQuery/JavaScript no tenga conflictos
- Revisar permisos del servidor

---

## 📱 Breakpoints Responsive

- **Desktop**: > 1200px (3 columnas)
- **Tablet**: 860px - 1200px (2 columnas)
- **Mobile**: < 560px (1 columna compacta)

---

## 🎯 Próximas Mejoras Sugeridas

- [ ] Integrar con base de datos real
- [ ] Sistema de login/registro
- [ ] Carrito en BD asociado a usuario
- [ ] Pasarela de pago (Stripe, PayPal)
- [ ] Historial de órdenes
- [ ] Panel de admin
- [ ] Reseñas de productos
- [ ] Wishlist
- [ ] Chat en vivo

---

**Creado para Delicias Benditas 🍟**
Abril 2026

## Acceso de clientes en el hosting

Configura en el entorno de PHP las variables `DELICIAS_DB_HOST`, `DELICIAS_DB_NAME`, `DELICIAS_DB_USER` y `DELICIAS_DB_PASSWORD` con los valores del hosting para la base que contiene las cuentas existentes. Para un puerto o socket específico usa `DELICIAS_DB_PORT` o `DELICIAS_DB_SOCKET`. Guarda la contraseña fuera de la carpeta pública y sirve el formulario por HTTPS.

En una instalación nueva, importa `login/clientes.sql` una vez con la cuenta de instalación. Para registrar y autenticar clientes la cuenta de la aplicación necesita SELECT e INSERT en la tabla clientes. El inicio de sesión usa el hash de contraseña guardado durante el registro.

## Activar Wompi Colombia

Comprar abre Web Checkout en COP desde la portada y el catálogo, también para invitados. Cada compra directa cobra la presentación elegida y usa un pedido independiente del carrito. Los clientes con sesión pueden además pagar varias referencias juntas desde su carrito. El cliente introduce sus datos de pago en Wompi. La tienda guarda el pedido, las cantidades, los precios y el estado en MySQL.

1. Publica los archivos PHP y JavaScript con HTTPS. Habilita las extensiones PHP mysqli y curl y el acceso HTTPS saliente a Wompi.
2. Importa [pagos/pedidos.sql](pagos/pedidos.sql) una vez en la base del sitio. La cuenta del sitio necesita SELECT, INSERT y UPDATE sobre wompi_pedidos.
3. Entra en `/admin/`, abre **Ajustes de Wompi** y selecciona **Pruebas**. Introduce la URL HTTPS de la tienda y las cuatro credenciales de Sandbox. **Validar conexión** comprueba el formato, la tabla de pedidos y la llave pública con Wompi. Introduce tu contraseña de administrador y pulsa **Guardar y activar Pruebas**.
4. Copia la URL de eventos que muestra el formulario y regístrala en el panel de comercios de Wompi para ese ambiente. Completa una compra Sandbox y verifica la referencia, el importe y el estado aprobado en ambos sistemas.
5. Para cobrar, abre **Producción**, introduce sus cuatro credenciales, registra su URL de eventos y confirma los cobros reales al guardar. Puedes volver a **Pruebas** y activar el perfil guardado. El cambio afecta a los nuevos cobros. Cada pedido anterior conserva su ambiente para las consultas y notificaciones.

Los ajustes previos del entorno o de `delicias-env.php` siguen disponibles al instalar la sección. El primer guardado crea una carpeta privada `.delicias-wompi-…` junto a la raíz pública; PHP necesita permiso para crearla y escribir en ella. Incluye esa carpeta en la copia privada de seguridad. Las credenciales se almacenan con permisos de lectura y escritura para el propietario y el panel nunca devuelve sus valores al navegador. Con la tabla de pedidos ya instalada, esta sección no requiere una migración SQL.

Para preparar y entregar pedidos consulta los registros APPROVED del ambiente prod. La columna productos contiene las líneas del pedido y cliente_id identifica al cliente registrado. Para invitados vale 0 y la referencia permite localizar los datos del pagador en Wompi. El invitado consulta su recibo desde la misma sesión del navegador. El importe está en centavos. Si una notificación falla, la tienda responde con un error temporal para que Wompi reintente. Si el pedido sigue pendiente, contrasta la referencia en el panel del comercio y revisa la entrega de eventos antes de pedir otro pago.

Documentación oficial de [Web Checkout](https://docs.wompi.co/docs/colombia/widget-checkout-web/), [eventos](https://docs.wompi.co/docs/colombia/eventos/) y [consulta de transacciones](https://docs.wompi.co/docs/colombia/seguimiento-de-transacciones/).
