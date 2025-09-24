<?php

$dns = "mysql:host=localhost;dbname=";
$user = "root";
$password = "";
$option = array(
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8"
);

try{
    $connect = new PDO($dns,$user,$password,$option);
    $connect->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);

}catch(PDOException $error){
    echo "Faild To Connect With db" . $error->getMessage();
}
?>
