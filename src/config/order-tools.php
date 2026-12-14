<?php

require_once __DIR__.'/app.php';

function order_label($s){return ['Pending'=>'Chờ xác nhận','Confirmed'=>'Đã xác nhận','Shipping'=>'Đang giao hàng','Completed'=>'Hoàn thành','Cancelled'=>'Đã hủy'][$s]??$s;}

function owned_order($conn,$id){
    $s=$conn->prepare('SELECT * FROM orders WHERE OrderID=? AND CustomerID=?');
    $s->bind_param('ii',$id,$_SESSION['customer_id']);
    $s->execute();
    return $s->get_result()->fetch_assoc();
}

function order_items($conn,$id){
    $s=$conn->prepare('SELECT d.*,p.ProductName,p.IsActive,p.StockQuantity,(SELECT ImageFile FROM product_images WHERE ProductID=p.ProductID ORDER BY IsPrimary DESC LIMIT 1) ImageFile FROM orderdetail d LEFT JOIN products p ON p.ProductID=d.ProductID WHERE d.OrderID=?');
    $s->bind_param('i',$id);
    $s->execute();
    return $s->get_result()->fetch_all(MYSQLI_ASSOC);
}
