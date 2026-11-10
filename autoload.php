<?php
function controllers_autoload($classname){
    $controllersPath = __DIR__ . '/controllers/';
    $exactFile = $controllersPath . $classname . '.php';

    if (is_file($exactFile)) {
        require_once $exactFile;
        return;
    }

    // Linux distingue mayúsculas y minúsculas; permite resolver, por ejemplo,
    // "codigopostalController" hacia "CodigoPostalController.php".
    foreach (glob($controllersPath . '*Controller.php') as $controllerFile) {
        if (strcasecmp(pathinfo($controllerFile, PATHINFO_FILENAME), $classname) === 0) {
            require_once $controllerFile;
            return;
        }
    }
}

spl_autoload_register('controllers_autoload');
