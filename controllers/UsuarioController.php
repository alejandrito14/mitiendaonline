<?php
require_once 'models/Usuario.php';
require_once 'helpers/mailer.php';

class UsuarioController {
    
    public function index(){
        echo "Controlador Usuarios, Acción index";
    }

    public function registro(){
        require_once 'views/usuario/registro.php';
    }

    public function save(){
        if(isset($_POST)){
            $nombre = isset($_POST['nombre']) ? $_POST['nombre'] : false;
            $apellidos = isset($_POST['apellidos']) ? $_POST['apellidos'] : false;
            $email = isset($_POST['email']) ? trim($_POST['email']) : false;
            $telefono = isset($_POST['telefono']) ? trim($_POST['telefono']) : false;
            $password = isset($_POST['password']) ? (string)$_POST['password'] : '';
            $digitos_telefono = $telefono ? preg_replace('/\D/', '', $telefono) : '';
            
            if(strlen($password) < 8){
                $_SESSION['register'] = "password_short";
            }elseif($nombre && $apellidos && $email && strlen($digitos_telefono) === 10 && preg_match('/^[0-9()\s-]+$/', $telefono) && $password){
                $usuario = new Usuario();
                $usuario->setEmail($email);

                if($usuario->emailExists()){
                    $_SESSION['register'] = "email_exists";
                    $_SESSION['register_email'] = $email;
                }else{
                $usuario->setNombre($nombre);
                $usuario->setApellidos($apellidos);
                $telefono_formateado = sprintf('(%s) %s-%s', substr($digitos_telefono, 0, 3), substr($digitos_telefono, 3, 3), substr($digitos_telefono, 6, 4));
                $usuario->setTelefono($telefono_formateado);
                
                $password_segura = password_hash($password, PASSWORD_BCRYPT, ['cost'=>4]);
                $usuario->setPassword($password_segura);

                $save = $usuario->save();
                
                if($save === 'email_exists'){
                    $_SESSION['register'] = "email_exists";
                    $_SESSION['register_email'] = $email;
                }elseif($save){
                    $_SESSION['register'] = "complete";
                }else{
                    $_SESSION['register'] = "failed";
                }
                }
            }else{
                $_SESSION['register'] = "failed";
            }
        }else{
            $_SESSION['register'] = "failed";
        }
        header("Location:".base_url.'usuario/registro');
    }

    public function login(){
        require_once 'views/usuario/login.php';
    }

    public function identificar(){
        if(isset($_POST)){
            $usuario = new Usuario();
            $identity = $usuario->login($_POST['email'], $_POST['password']);
            
            if($identity && is_object($identity)){
                $_SESSION['identity'] = $identity;
                
                if($identity->rol == 'admin'){
                    $_SESSION['admin'] = true;
                }
                header("Location:".base_url);
            }else{
                $_SESSION['error_login'] = 'Identificación fallida !!';
                header("Location:".base_url.'usuario/login');
            }
        } else {
            header("Location:".base_url);
        }
    }

    public function logout(){
        if(isset($_SESSION['identity'])){
            unset($_SESSION['identity']);
        }
        if(isset($_SESSION['admin'])){
            unset($_SESSION['admin']);
        }
        header("Location:".base_url);
    }

    public function mis_datos(){
        if(isset($_SESSION['identity'])){
            require_once 'views/usuario/mis_datos.php';
        } else {
            header("Location:".base_url);
        }
    }

    public function save_changes(){
        if(isset($_SESSION['identity'])){
            $usuario_id = $_SESSION['identity']->id;
            $nombre = isset($_POST['nombre']) ? $_POST['nombre'] : false;
            $apellidos = isset($_POST['apellidos']) ? $_POST['apellidos'] : false;
            $email = isset($_POST['email']) ? $_POST['email'] : false;
            $password = isset($_POST['password']) ? $_POST['password'] : false;

            if($nombre && $apellidos && $email){
                $usuario = new Usuario();
                $usuario->setId($usuario_id);
                $usuario->setNombre($nombre);
                $usuario->setApellidos($apellidos);
                $usuario->setEmail($email);

                if(!empty($password)){
                    $password_segura = password_hash($password, PASSWORD_BCRYPT, ['cost'=>4]);
                    $usuario->setPassword($password_segura);
                }

                if(isset($_FILES['imagen'])){
                    $file = $_FILES['imagen'];
                    $filename = $file['name'];
                    $mimetype = $file['type'];

                    if($mimetype == "image/jpg" || $mimetype == 'image/jpeg' || $mimetype == 'image/png' || $mimetype == 'image/gif'){
                        if(!is_dir('assets/img/users')){ mkdir('assets/img/users', 0777, true); }
                        move_uploaded_file($file['tmp_name'], 'assets/img/users/'.$filename);
                        $usuario->setImagen($filename);
                        $_SESSION['identity']->imagen = $filename;
                    }
                }

                $save = $usuario->update();

                if($save){
                    $_SESSION['user_update'] = "complete";
                    $_SESSION['identity']->nombre = $nombre;
                    $_SESSION['identity']->apellidos = $apellidos;
                    $_SESSION['identity']->email = $email;
                }else{
                    $_SESSION['user_update'] = "failed";
                }
            }else{
                $_SESSION['user_update'] = "failed";
            }
        }
        header("Location:".base_url.'usuario/mis_datos');
    }

    public function olvide(){
        if(!isset($_SESSION['reset_csrf'])){
            $_SESSION['reset_csrf'] = bin2hex(random_bytes(32));
        }
        require_once 'views/usuario/olvide.php';
    }

    public function send_reset(){
        $csrf = $_POST['csrf_token'] ?? '';
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $csrfValid = isset($_SESSION['reset_csrf']) && is_string($csrf)
            && hash_equals($_SESSION['reset_csrf'], $csrf);

        // Respuesta genérica para no revelar si el correo está registrado.
        if($csrfValid && $email){
            $usuario = new Usuario();
            $usuario->setEmail($email);
            $cuenta = $usuario->findByEmail($email);

            if($cuenta){
                $token = bin2hex(random_bytes(32));
                if($usuario->saveToken($token, RESET_TOKEN_TTL_MINUTES, $email)){
                    $link = rtrim(base_url, '/') . "/usuario/restablecer?token=" . urlencode($token);
                    if(!sendPasswordResetEmail($cuenta->email, $cuenta->nombre, $link)){
                        $usuario->clearResetToken($email);
                    }
                }
            }
        }

        $_SESSION['reset_status'] = "sent";
        header("Location:".base_url.'usuario/olvide');
    }

    public function restablecer(){
        $token = $_GET['token'] ?? '';
        if(preg_match('/^[a-f0-9]{64}$/', $token)){
            $usuarioModel = new Usuario();
            $usuario = $usuarioModel->getByToken($token);

            if($usuario){
                require_once 'views/usuario/restablecer.php';
            } else {
                echo "<h1 class='text-center mt-5 text-danger'>Token inválido.</h1>";
            }
        } else {
            header("Location:".base_url);
        }
    }

    public function save_new_password(){
        $token = $_POST['token'] ?? '';
        $password = (string)($_POST['password'] ?? '');

        if(!preg_match('/^[a-f0-9]{64}$/', $token) || strlen($password) < 8){
            $_SESSION['reset_error'] = 'password_short';
            header("Location:" . base_url . "usuario/restablecer?token=" . urlencode($token));
            return;
        }

        $usuario = new Usuario();
        $passwordSegura = password_hash($password, PASSWORD_DEFAULT);
        $update = $usuario->updatePasswordByToken($token, $passwordSegura);

        if($update){
            $_SESSION['reset_complete'] = true;
            header("Location:".base_url."usuario/login");
        } else {
            echo "<h1 class='text-center mt-5 text-danger'>El enlace es inválido o ya expiró.</h1>";
        }
    }

    // --- NUEVOS MÉTODOS PARA GESTIÓN DE USUARIOS (ADMIN) ---

    public function gestion(){
        Utils::isAdmin(); // Solo admin puede ver esto
        $usuario = new Usuario();
        $usuarios = $usuario->getAll();
        
        require_once 'views/usuario/gestion.php';
    }

    public function rol(){
        Utils::isAdmin();
        if(isset($_GET['id']) && isset($_GET['rol'])){
            $id = $_GET['id'];
            $rol = $_GET['rol'];
            
            // Validamos que el rol sea correcto
            if($rol == 'admin' || $rol == 'user'){
                $usuario = new Usuario();
                $usuario->setId($id);
                $usuario->setRol($rol);
                $usuario->updateRol();
            }
        }
        header("Location:".base_url."usuario/gestion");
    }
}
