<?php

$password_mentah = '2728'; 

$hash = password_hash($password_mentah, PASSWORD_DEFAULT);

echo "Password Mentah: " . htmlspecialchars($password_mentah) . "<br><br>";
echo "PASSWORD HASH (Salin ini ke database):<br>";
echo "<strong>" . $hash . "</strong>";
?>