<header class="adm-top"><div class="adm-top-in">
    <a class="adm-brand" href="admin-dashboard">Delicias Benditas <span>Admin</span></a>
    <nav aria-label="Navegación de administración">
        <a href="admin-dashboard" class="<?= ($nav ?? '') === 'inicio' ? 'on' : '' ?>">Inicio</a>
        <a href="admin-pedidos" class="<?= ($nav ?? '') === 'pedidos' ? 'on' : '' ?>">Pedidos</a>
        <a href="admin-clientes" class="<?= ($nav ?? '') === 'clientes' ? 'on' : '' ?>">Clientes</a>
        <a href="admin-datos-pago" class="<?= ($nav ?? '') === 'pago' ? 'on' : '' ?>">Datos de pago</a>
        <a href="ajustes-wompi" class="<?= ($nav ?? '') === 'wompi' ? 'on' : '' ?>">Wompi</a>
        <a href="admin-experiencias" class="<?= ($nav ?? '') === 'experiencias' ? 'on' : '' ?>">Experiencias</a>
        <a href="../" class="adm-site-link" target="_blank" rel="noopener">Ver sitio ↗</a>
        <a href="admin-logout" class="adm-logout-link">Salir</a>
    </nav>
</div></header>
