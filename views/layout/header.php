<?php
    // CARGAR CONFIGURACIÓN GLOBAL DE LA EMPRESA
    // Esto nos permite usar el nombre y logo en el menú
    require_once 'models/Configuracion.php';
    $conf_header = new Configuracion();
    $empresa_data = $conf_header->getAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?=$empresa_data->nombre_empresa?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?=base_url?>assets/css/styles.css">
</head>
<body>
    
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container">
            
            <a class="navbar-brand text-uppercase fw-bold d-flex align-items-center" href="<?=base_url?>">
                
                <?php if(!empty($empresa_data->logo)): ?>
                    <img src="<?=base_url?>assets/img/logo/<?=$empresa_data->logo?>" alt="Logo" height="40" class="me-2 bg-white rounded p-1">
                <?php else: ?>
                    <i class="bi bi-shop me-2"></i>
                <?php endif; ?>

                <span><?=$empresa_data->nombre_empresa?></span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                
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
                ?>
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?=$is_home ? 'active' : ''?>" href="<?=base_url?>" <?=$is_home ? 'aria-current="page"' : ''?>>Inicio</a>
                    </li>
                    
                    <?php 
                        $categorias = Utils::showCategorias();
                        while($cat = $categorias->fetch_object()): 
                            $is_active_category = $active_category_id === (int)$cat->id;
                    ?>
                        <li class="nav-item">
                            <a class="nav-link <?=$is_active_category ? 'active' : ''?>" href="<?=base_url?>categoria/ver?id=<?=$cat->id?>" <?=$is_active_category ? 'aria-current="page"' : ''?>>
                                <?=$cat->nombre?>
                            </a>
                        </li>
                    <?php endwhile; ?>

                    <li class="nav-item">
                        <a class="nav-link <?=$is_contact_active ? 'active' : ''?>" href="<?=base_url?>contacto/index" <?=$is_contact_active ? 'aria-current="page"' : ''?>>Contacto</a>
                    </li>
                </ul>

                <form class="d-flex mx-auto" action="<?=base_url?>producto/buscar" method="POST" role="search">
                    <input class="form-control me-2" type="search" name="busqueda" placeholder="Buscar..." required>
                    <button class="btn btn-outline-light" type="submit"><i class="bi bi-search"></i></button>
                </form>

                <ul class="navbar-nav ms-auto align-items-center">
                    
                    <?php $stats = Utils::statsCarrito(); ?>
                    <li class="nav-item me-2">
                        <a class="nav-link d-flex align-items-center <?=$is_cart_active ? 'active' : ''?>" href="<?=base_url?>carrito/index" <?=$is_cart_active ? 'aria-current="page"' : ''?>>
                            <span class="position-relative d-inline-flex me-2">
                                <i class="bi bi-cart-fill"></i>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                                    <?=$stats['count']?>
                                </span>
                            </span>
                            Carrito
                        </a>
                    </li>
                    
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                            
                            <?php if(isset($_SESSION['identity']) && !empty($_SESSION['identity']->imagen)): ?>
                                <img src="<?=base_url?>assets/img/users/<?=$_SESSION['identity']->imagen?>" class="rounded-circle me-2" width="30" height="30" style="object-fit: cover;">
                            <?php else: ?>
                                <i class="bi bi-person-circle me-1"></i>
                            <?php endif; ?>
                            
                            Mi Cuenta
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
                                    <li><a class="dropdown-item" href="<?=base_url?>banner/gestion">Gestionar Banners</a></li>
                                    <li><a class="dropdown-item" href="<?=base_url?>codigopostal/gestion">Importar CP</a></li>
                                    <li><a class="dropdown-item" href="<?=base_url?>cupon/gestion">Gestionar Cupones</a></li>
                                    <li><a class="dropdown-item" href="<?=base_url?>pedido/gestion">Gestionar Pedidos</a></li>
                                    <li><a class="dropdown-item" href="<?=base_url?>usuario/gestion">Gestionar Usuarios</a></li>
                                    <li><a class="dropdown-item" href="<?=base_url?>contacto/admin">Bandeja de Mensajes</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php endif; ?>

                                <li><a class="dropdown-item" href="<?=base_url?>pedido/mis_pedidos">Mis Pedidos</a></li>
                                <li><a class="dropdown-item text-danger" href="<?=base_url?>favorito/index">Mis Favoritos <i class="bi bi-heart-fill small"></i></a></li>
                                <li><a class="dropdown-item" href="<?=base_url?>usuario/mis_datos">Mis Datos</a></li>
                                <li><a class="dropdown-item text-danger" href="<?=base_url?>usuario/logout">Cerrar sesión</a></li>

                            <?php else: ?>
                                <li><a class="dropdown-item" href="<?=base_url?>usuario/login">Iniciar Sesión</a></li>
                                <li><a class="dropdown-item" href="<?=base_url?>usuario/registro">Registrarse</a></li>
                            <?php endif; ?>

                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container main-content" style="min-height: 500px;">
        <div class="row">
