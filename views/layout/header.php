<?php
    // CARGAR CONFIGURACIÓN GLOBAL DE LA EMPRESA
    // Esto nos permite usar el nombre y logo en el menú
    require_once 'models/Configuracion.php';
    require_once 'helpers/theme.php';
    $conf_header = new Configuracion();
    $empresa_data = $conf_header->getAll();
    $tema_css = TemaColores::css(TemaColores::fromConfig($empresa_data));
    $meta_nombre_empresa = (string)($empresa_data->nombre_empresa ?? 'Tienda en línea');
    $meta_descripcion = (string)($empresa_data->footer_descripcion ?? 'Productos y soluciones para tus proyectos.');
    $meta_logo_archivo = basename((string)($empresa_data->logo ?? ''));
    $meta_logo_url = base_url . 'assets/img/logo/' . rawurlencode($meta_logo_archivo !== '' ? $meta_logo_archivo : 'logo_empresa.png');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?=htmlspecialchars($meta_nombre_empresa, ENT_QUOTES, 'UTF-8')?></title>
    <meta name="description" content="<?=htmlspecialchars($meta_descripcion, ENT_QUOTES, 'UTF-8')?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?=htmlspecialchars($meta_nombre_empresa, ENT_QUOTES, 'UTF-8')?>">
    <meta property="og:description" content="<?=htmlspecialchars($meta_descripcion, ENT_QUOTES, 'UTF-8')?>">
    <meta property="og:url" content="<?=htmlspecialchars(base_url, ENT_QUOTES, 'UTF-8')?>">
    <meta property="og:image" content="<?=htmlspecialchars($meta_logo_url, ENT_QUOTES, 'UTF-8')?>">
    <meta property="og:image:alt" content="Logo de <?=htmlspecialchars($meta_nombre_empresa, ENT_QUOTES, 'UTF-8')?>">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="800">
    <meta property="og:image:height" content="600">
    <link rel="icon" type="image/png" href="<?=htmlspecialchars($meta_logo_url, ENT_QUOTES, 'UTF-8')?>">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?=base_url?>assets/css/styles.css">
    <style><?= $tema_css ?></style>
</head>
<body>
    <?php
        $is_home = !isset($_GET['controller']) && !isset($_GET['action']);
        $current_controller = $_GET['controller'] ?? '';
        $current_action = $_GET['action'] ?? '';
        $active_category_id = isset($_GET['controller'], $_GET['action'], $_GET['id'])
            && $_GET['controller'] === 'categoria'
            && $_GET['action'] === 'ver'
            ? (int)$_GET['id']
            : 0;
        $is_contact_active = $current_controller === 'contacto' && $current_action === 'index';
        $is_cart_active = $current_controller === 'carrito' && $current_action === 'index';
        $search_category_id = isset($_POST['categoria_id']) ? (int)$_POST['categoria_id'] : 0;
        $categorias_menu = [];
        $categorias_resultado = Utils::showCategoriasActivas();
        while($categoria_menu = $categorias_resultado->fetch_object()){
            $categorias_menu[] = $categoria_menu;
        }
        $stats = Utils::statsCarrito();
        $favoritos_count = 0;
        if(isset($_SESSION['identity'])){
            require_once 'models/Favorito.php';
            $favoritos_header = new Favorito();
            $favoritos_header->setUsuario_id($_SESSION['identity']->id);
            $favoritos_count = count($favoritos_header->getIdsByUser());
        }
    ?>

    <header class="store-header">
        <div class="container">
            <div class="store-header-main">
                <a class="store-brand text-uppercase text-decoration-none" href="<?=base_url?>">
                    <?php if(!empty($empresa_data->logo)): ?>
                        <img src="<?=base_url?>assets/img/logo/<?=$empresa_data->logo?>" alt="Logo" height="48">
                    <?php else: ?>
                        <i class="bi bi-shop-window"></i>
                    <?php endif; ?>
                    <span><?=$empresa_data->nombre_empresa?></span>
                </a>

                <form class="store-search" action="<?=base_url?>producto/buscar" method="POST" role="search">
                    <div class="store-search-category">
                        <i class="bi bi-grid-3x3-gap me-2"></i>
                        <label for="header_categoria" class="visually-hidden">Categoría</label>
                        <select name="categoria_id" id="header_categoria" aria-label="Categoría">
                            <option value="">Categoría</option>
                            <?php foreach($categorias_menu as $categoria_menu): ?>
                                <option value="<?=$categoria_menu->id?>" <?=$search_category_id === (int)$categoria_menu->id ? 'selected' : ''?>>
                                    <?=htmlspecialchars($categoria_menu->nombre, ENT_QUOTES, 'UTF-8')?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <label for="header_busqueda" class="visually-hidden">Buscar por producto</label>
                    <input type="search" name="busqueda" id="header_busqueda" placeholder="Busca por producto..." aria-label="Buscar por producto">
                    <button type="submit" aria-label="Buscar"><i class="bi bi-search"></i></button>
                </form>

                <div class="store-header-actions">
                    <a class="store-support d-none d-xl-flex" href="<?=base_url?>contacto/index">
                        <span class="store-action-icon"><i class="bi bi-headset"></i></span>
                        <span><small>¿Dudas? Te asesoramos</small><strong>Asesoría técnica</strong></span>
                    </a>

                    <a class="store-action" href="<?=base_url?>favorito/index" title="Favoritos">
                        <span class="store-action-icon"><i class="bi bi-heart"></i></span>
                        <span class="d-none d-lg-block"><small>Favoritos</small><strong><?=$favoritos_count?></strong></span>
                    </a>

                    <div class="dropdown">
                        <a class="store-action dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <?php if(isset($_SESSION['identity']) && !empty($_SESSION['identity']->imagen)): ?>
                                <img src="<?=base_url?>assets/img/users/<?=$_SESSION['identity']->imagen?>" class="rounded-circle store-user-avatar" width="40" height="40" alt="Cuenta" style="object-fit: cover;">
                            <?php else: ?>
                                <span class="store-action-icon"><i class="bi bi-person"></i></span>
                            <?php endif; ?>
                            <span class="d-none d-lg-block"><small>Cuenta</small><strong><?=isset($_SESSION['identity']) ? 'Mi cuenta' : 'Ingresar'?></strong></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <?php if(isset($_SESSION['identity'])): ?>
                                <li><h6 class="dropdown-header">Hola, <?=$_SESSION['identity']->nombre?></h6></li>
                                <?php if(isset($_SESSION['admin'])): ?>
                                    <li><a class="dropdown-item fw-bold text-primary" href="<?=base_url?>admin/dashboard"><i class="bi bi-speedometer2"></i> Panel de Control</a></li>
                                    <li><a class="dropdown-item fw-bold" href="<?=base_url?>configuracion/index"><i class="bi bi-gear-fill"></i> Configuración</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="<?=base_url?>categoria/index">Gestionar Categorías</a></li>
                                    <li><a class="dropdown-item" href="<?=base_url?>producto/gestion">Gestionar Productos</a></li>
                                    <li><a class="dropdown-item" href="<?=base_url?>inventario/index">Movimientos de inventario</a></li>
                                    <li><a class="dropdown-item" href="<?=base_url?>banner/gestion">Gestionar Banners</a></li>
                                    <li><a class="dropdown-item" href="<?=base_url?>codigopostal/gestion">Importar CP</a></li>
                                    <li><a class="dropdown-item" href="<?=base_url?>cupon/gestion">Gestionar Cupones</a></li>
                                    <li><a class="dropdown-item" href="<?=base_url?>pedido/gestion">Gestionar Pedidos</a></li>
                                    <li><a class="dropdown-item" href="<?=base_url?>usuario/gestion">Gestionar Usuarios</a></li>
                                    <li><a class="dropdown-item" href="<?=base_url?>contacto/admin">Bandeja de Mensajes</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="<?=base_url?>pedido/mis_pedidos">Mis Pedidos</a></li>
                                <li><a class="dropdown-item" href="<?=base_url?>pedido/mis_facturas">Mis Facturas</a></li>
                                <li><a class="dropdown-item" href="<?=base_url?>favorito/index">Mis Favoritos</a></li>
                                <li><a class="dropdown-item" href="<?=base_url?>usuario/mis_datos">Mis Datos</a></li>
                                <li><a class="dropdown-item text-danger" href="<?=base_url?>usuario/logout">Cerrar sesión</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="<?=base_url?>usuario/login">Iniciar Sesión</a></li>
                                <li><a class="dropdown-item" href="<?=base_url?>usuario/registro">Registrarse</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <a class="store-cart" href="<?=base_url?>carrito/index" <?=$is_cart_active ? 'aria-current="page"' : ''?>>
                        <i class="bi bi-cart3"></i>
                        <span class="store-cart-total d-none d-sm-inline"><?=Utils::formatPrice($stats['total'])?></span>
                        <span class="store-cart-count"><?=$stats['count']?></span>
                    </a>
                </div>
            </div>
        </div>

        <nav class="store-category-nav" aria-label="Navegación principal">
            <div class="container d-flex align-items-center gap-3 flex-nowrap">
                <div class="dropdown">
                    <button class="store-all-categories dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-list me-2"></i> Todas las categorías
                    </button>
                    <ul class="dropdown-menu shadow">
                        <?php foreach($categorias_menu as $categoria_menu): ?>
                            <li><a class="dropdown-item" href="<?=base_url?>categoria/ver?id=<?=$categoria_menu->id?>"><i class="bi bi-chevron-right me-2"></i><?=htmlspecialchars($categoria_menu->nombre, ENT_QUOTES, 'UTF-8')?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="store-nav-links">
                    <a class="store-nav-link <?=$is_home ? 'active' : ''?>" href="<?=base_url?>">Inicio</a>
                    <a class="store-nav-link" href="<?=base_url?>#carouselOfertas">Ofertas</a>
                    <div class="store-category-links d-none d-lg-flex align-items-center gap-2">
                        <?php foreach(array_slice($categorias_menu, 0, 4) as $categoria_menu): ?>
                            <?php $is_active_category = $active_category_id === (int)$categoria_menu->id; ?>
                            <a class="store-category-chip <?=$is_active_category ? 'active' : ''?>" href="<?=base_url?>categoria/ver?id=<?=$categoria_menu->id?>" <?=$is_active_category ? 'aria-current="page"' : ''?>><?=htmlspecialchars($categoria_menu->nombre, ENT_QUOTES, 'UTF-8')?></a>
                        <?php endforeach; ?>
                    </div>
                    <a class="store-nav-link ms-lg-auto <?=$is_contact_active ? 'active' : ''?>" href="<?=base_url?>contacto/index" <?=$is_contact_active ? 'aria-current="page"' : ''?>>Contacto</a>
                </div>
            </div>
        </nav>
    </header>

    <div class="container main-content" style="min-height: 500px;">
        <div class="row">
