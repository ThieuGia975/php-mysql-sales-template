<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host=getenv('MYSQL_HOST')?:'db';
$database=getenv('MYSQL_DATABASE')?:'ql_banhang';
$username=getenv('MYSQL_USER')?:'appuser';
$password=getenv('MYSQL_PASSWORD')?:'';

try 
{ 
    $conn=new mysqli($host,$username,$password,$database); 
    $conn->set_charset('utf8mb4'); 
}

catch (mysqli_sql_exception $ex) 
{
    error_log('Database connection failed: '.$ex->getMessage()); 
    http_response_code(503); 
    exit('Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra cấu hình và thử lại.'); 
}
