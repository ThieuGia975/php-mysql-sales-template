<?php

declare(strict_types=1);
require_once __DIR__ . '/session.php';

function e(mixed $v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); 
    }

function money(mixed $v): string { 
    return number_format((float)$v, 0, ',', '.') . '₫'; 
    }

function csrf_token(): string { 
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf']=bin2hex(random_bytes(32)); 
    return $_SESSION['_csrf']; 
}

function csrf_field(): string { 
    return '<input type="hidden" name="_csrf" value="'.e(csrf_token()).'">';
}

function verify_csrf(): void { 
    $s=(string)($_POST['_csrf']??''); 
    if ($s==='' || !hash_equals((string)($_SESSION['_csrf']??''),$s)) 
        { 
            http_response_code(419); 
            exit('Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.'); 
        } 
}

function redirect(string $url): never { 
    header('Location: '.$url); 
    exit; 
}

function is_customer_logged_in(): bool { 
    return !empty($_SESSION['customer_id']); 
}

function require_customer(): void { 
    if (!is_customer_logged_in()) 
        { 
            $_SESSION['redirect_after_login']=$_SERVER['REQUEST_URI']??'/'; 
            redirect('/login.php'); 
            } 
}

function flash(string $key, ?string $value=null): ?string { 
    if ($value!==null) 
        { 
            $_SESSION['_flash'][$key]=$value; 
            return null; 
        } 
    $m=$_SESSION['_flash'][$key]??null; 
    unset($_SESSION['_flash'][$key]); 
    return $m; 
}
