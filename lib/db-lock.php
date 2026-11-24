<?php

/**
 * Menjalankan $callback dengan kunci MySQL bernama, supaya dua pengguna yang
 * menyimpan data yang sama pada saat bersamaan diproses satu per satu.
 * Jika hosting tidak mendukung GET_LOCK, $callback tetap dijalankan tanpa kunci
 * (aturan UNIQUE di database dan pengecekan duplikat tetap melindungi data).
 */
function withDbLock(PDO $pdo, string $name, callable $callback)
{
  try {
    $stmt = $pdo->prepare('SELECT GET_LOCK(?, 5)');
    $stmt->execute([$name]);
    $locked = $stmt->fetchColumn();
  } catch (PDOException $error) {
    return $callback();
  }
  if ($locked === null || $locked === false) {
    return $callback();
  }
  if ((int) $locked !== 1) {
    throw new RuntimeException('Server sedang sibuk menyimpan data lain. Coba lagi sebentar.');
  }
  try {
    return $callback();
  } finally {
    $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
    $release->execute([$name]);
    $release->fetchAll();
  }
}
