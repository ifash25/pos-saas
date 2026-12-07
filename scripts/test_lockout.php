<?php
// Uji brute-force lockout: 6x password salah pada user test.
require __DIR__ . '/../app/bootstrap.php';

$email = 'kasir@kopisenja.test';
$db = App\Core\Database::getInstance();

// Reset state dulu
$db->execute("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE email = :e", [':e' => $email]);

for ($i = 1; $i <= 6; $i++) {
    // reset session agar tidak carry-over
    $_SESSION = [];
    $r = App\Core\Auth::attempt($email, 'password-salah', 5, 300);
    fwrite(STDOUT, "Percobaan {$i}: " . ($r['success'] ? 'SUKSES' : $r['error']) . "\n");
}

// Coba login benar saat terkunci
$_SESSION = [];
$r = App\Core\Auth::attempt($email, 'password', 5, 300);
fwrite(STDOUT, "Login password benar saat terkunci: " . ($r['success'] ? 'SUKSES (BUG!)' : $r['error']) . "\n");

// Cleanup
$db->execute("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE email = :e", [':e' => $email]);
fwrite(STDOUT, "State user di-reset.\n");
