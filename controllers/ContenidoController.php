<?php
require_once 'models/PaginaContenido.php';
require_once 'models/Configuracion.php';

class ContenidoController {
    public function index(){
        $this->mostrar('centro-ayuda');
    }

    public function centro_ayuda(){
        $this->mostrar('centro-ayuda');
    }

    public function como_comprar(){
        $this->mostrar('como-comprar');
    }

    public function metodos_pago(){
        $this->mostrar('metodos-pago');
    }

    public function envios(){
        $this->mostrar('envios-y-entregas');
    }

    public function cobertura(){
        $this->mostrar('cobertura-entregas');
    }

    public function garantias(){
        $this->mostrar('garantias-devoluciones');
    }

    public function facturacion(){
        $this->mostrar('facturacion');
    }

    public function sucursales(){
        $this->mostrar('sucursales-horarios');
    }

    public function terminos(){
        $this->mostrar('terminos-condiciones');
    }

    public function privacidad(){
        $this->mostrar('aviso-privacidad');
    }

    private function mostrar($slug){
        $paginaModel = new PaginaContenido();
        $pagina = $paginaModel->getBySlug($slug);

        if(!$pagina){
            http_response_code(404);
            echo '<h1 class="text-center mt-5">La página que buscas no existe</h1>';
            return;
        }

        $configModel = new Configuracion();
        $config = $configModel->getAll();
        $pagina->contenido = str_replace('{{base_url}}', base_url, $pagina->contenido);
        require_once 'views/pagina/ver.php';
    }
}
