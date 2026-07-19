<?php
require_once 'models/Banner.php';

class BannerController {

    public function gestion(){
        Utils::isAdmin();
        $banner = new Banner();
        $banners = $banner->getAll();
        require_once 'views/banner/gestion.php';
    }

    public function crear(){
        Utils::isAdmin();
        require_once 'views/banner/crear.php';
    }

    public function editar(){
        Utils::isAdmin();
        if(isset($_GET['id'])){
            $banner = new Banner();
            $banner->setId($_GET['id']);
            $b = $banner->getOne();
            require_once 'views/banner/crear.php';
        } else {
            header("Location:".base_url."banner/gestion");
        }
    }

    public function save(){
        Utils::isAdmin();
        if(isset($_POST)){
            $titulo = $_POST['titulo'] ?? false;
            $subtitulo = $_POST['subtitulo'] ?? '';
            $enlace = $_POST['enlace'] ?? '#';
            $orden = $_POST['orden'] ?? 0;
            $activo = isset($_POST['activo']) ? 1 : 0;

            if($titulo){
                $banner = new Banner();
                $banner->setTitulo($titulo);
                $banner->setSubtitulo($subtitulo);
                $banner->setEnlace($enlace);
                $banner->setOrden($orden);
                $banner->setActivo($activo);

                if(isset($_FILES['imagen']) && !empty($_FILES['imagen']['name'])){
                    $file = $_FILES['imagen'];
                    $filename = $file['name'];
                    $mimetype = $file['type'];
                    if(in_array($mimetype, ['image/jpg','image/jpeg','image/png','image/gif'])){
                        if(!is_dir('assets/img/banners')){ mkdir('assets/img/banners', 0777, true); }
                        move_uploaded_file($file['tmp_name'], 'assets/img/banners/'.$filename);
                        $banner->setImagen($filename);
                    }
                }

                if(isset($_GET['id'])){
                    $banner->setId($_GET['id']);
                    $save = $banner->edit();
                } else {
                    $save = $banner->save();
                }

                $_SESSION['banner'] = $save ? 'complete' : 'failed';
            } else {
                $_SESSION['banner'] = 'failed';
            }
        }

        header("Location:".base_url."banner/gestion");
    }

    public function eliminar(){
        Utils::isAdmin();
        if(isset($_GET['id'])){
            $banner = new Banner();
            $banner->setId($_GET['id']);
            $banner->delete();
        }
        header("Location:".base_url."banner/gestion");
    }
}
