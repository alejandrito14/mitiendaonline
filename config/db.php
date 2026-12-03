<?php

class Database {
    public static function connect(){


        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        ini_set('display_errors', 1);
        error_reporting(E_ALL);

        $host = '127.0.0.1';
        $user = 'root';
        $pass = 'root'; 
        $database = 'tienda_master';
       
         try {
            $db = new mysqli($host, $user, $pass, $database,8889);
            $db->set_charset("utf8mb4");
            return $db;
        } catch (mysqli_sql_exception $e) {
            error_log('No se pudo conectar a la base de datos; código: ' . (int)$e->getCode());
            http_response_code(503);
            throw new RuntimeException('No se pudo conectar a la base de datos.');
        }

        return $db;
    }
}
