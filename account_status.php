<?php
session_start();header('Content-Type: application/json; charset=utf-8');
echo json_encode(['logged_in'=>!empty($_SESSION['tb_user_id']),'name'=>$_SESSION['tb_user_name']??'']);
