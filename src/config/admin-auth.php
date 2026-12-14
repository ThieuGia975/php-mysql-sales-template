<?php

require_once __DIR__.'/app.php'; 
require_once __DIR__.'/database.php'; 
require_once __DIR__.'/roles.php';
$role='';

if (!empty($_SESSION['admin_id'])) {
 $s=$conn->prepare('SELECT FullName FROM admins WHERE AdminID=? AND IsActive=1'); 
 $s->bind_param('i',$_SESSION['admin_id']); 
 $s->execute(); 
 $a=$s->get_result()->fetch_assoc(); 
 if($a){
    $role='admin'; 
    $_SESSION['admin_name']=$a['FullName'];
 }
} 
elseif (!empty($_SESSION['staff_id'])) {
 $s=$conn->prepare('SELECT FullName,Role FROM staff_accounts WHERE StaffID=? AND IsActive=1'); 
 $s->bind_param('i',$_SESSION['staff_id']); 
 $s->execute(); 
 $a=$s->get_result()->fetch_assoc(); 
 if($a){
    $role=$a['Role']; 
    $_SESSION['admin_name']=$a['FullName'];
 }
}

if (!$role) { 
    unset($_SESSION['admin_id'],$_SESSION['staff_id']); 
    redirect('/admin/login.php'); 
}

if (!role_allows($role, $_SERVER['SCRIPT_NAME']??'')) { 
    http_response_code(403); 
    exit('Bạn không có quyền truy cập chức năng này.'); 
}
