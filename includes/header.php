<?php
$app = require __DIR__ . '/../config/app.php';
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#176b3a">
  <meta name="description" content="SATESEHAT — sate buah segar pilihan dengan rasa praktis, higienis, dan terjangkau untuk mahasiswa Kota Malang.">
  <meta name="satesehat-whatsapp" content="<?= e($app['whatsapp']) ?>">
  <meta name="satesehat-base" content="<?= e(app_url()) ?>">
  <title>SATESEHAT — Segarnya Buah, Sekali Gigitan</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700;800&family=Fredoka:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(app_asset('/assets/css/satesehat.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_asset('/assets/css/mobile-polish.css')) ?>">
</head>
<body>
<!-- <a class="skip-link" href="#main-content">Lewati ke konten utama</a> -->
<header class="topbar">
  <div class="container nav">
    <a class="brand" href="#top" aria-label="SATESEHAT beranda">
      <img src="<?= e(app_url('/assets/img/logo.svg')) ?>" alt="Logo SATESEHAT">
      <span>SATESEHAT</span>
    </a>
    <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false">☰</button>
    <nav class="nav-links" aria-label="Navigasi utama">
      <a href="#tentang">Tentang Kami</a>
      <a href="#menu">Menu Produk</a>
      <a href="#keunggulan">Keunggulan</a>
      <a href="#cara">Cara Pesan</a>
      <a href="#kontak">Kontak</a>
    </nav>
    <a class="nav-order" href="#pesan">Pesan Sekarang <span aria-hidden="true">↗</span></a>
  </div>
</header>
