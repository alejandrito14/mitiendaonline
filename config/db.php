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
            die("Error real: " . $e->getMessage());
        }

        return $db;
    }
}
