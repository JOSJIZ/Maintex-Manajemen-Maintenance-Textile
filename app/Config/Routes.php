<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'AuthController::index');
$routes->get('login.html', 'AuthController::index');
$routes->get('proses_login.php', 'AuthController::handleGet');
$routes->post('proses_login.php', 'AuthController::login');

$routes->get('index.html', 'AbsenController::index');
$routes->get('riwayat.html', 'AbsenController::riwayat');
$routes->get('proses_absen.php', 'AbsenController::api');
$routes->post('proses_absen.php', 'AbsenController::submit');

$routes->get('karyawan.php', 'KaryawanController::index');
$routes->get('proses_karyawan.php', 'KaryawanController::hapus');
$routes->post('proses_karyawan.php', 'KaryawanController::proses');