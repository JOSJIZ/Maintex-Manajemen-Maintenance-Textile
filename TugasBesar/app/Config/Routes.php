<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Maintex::login');
$routes->get('login', 'Maintex::login');
$routes->get('dashboard', 'Maintex::dashboard');
$routes->get('keuangan', 'Maintex::keuangan');
$routes->get('statistik', 'Maintex::statistik');
$routes->get('laporan', 'Maintex::laporan');
$routes->get('akun', 'Maintex::akun');

// Endpoint API MaintEx (pengganti api.php)
$routes->match(['get', 'post', 'options'], 'api', 'Api::index');
$routes->match(['get', 'post', 'options'], 'api.php', 'Api::index');