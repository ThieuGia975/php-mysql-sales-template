<?php

require_once '/var/www/src/config/app.php';

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width,initial-scale=1"
    >

    <meta
        name="theme-color"
        content="#f5f5f7"
    >

    <title>
        <?= e($pageTitle ?? 'Sales Management') ?>
    </title>

    <link
        rel="preconnect"
        href="https://cdn.jsdelivr.net"
        crossorigin
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="/assets/css/main.css?v=2.0.0"
        rel="stylesheet"
    >

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        defer
    ></script>

    <script
        src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"
        defer
    ></script>

    <script
        src="/assets/js/main.js?v=2.0.0"
        defer
    ></script>

    <link
        rel="stylesheet"
        href="/assets/css/store-v3.css?v=3"
    >

    <link
        rel="stylesheet"
        href="/assets/css/admin-v41.css?v=41"
    >

</head>

<body class="ds-admin">
