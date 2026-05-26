<?php
session_start();

// Logika ini masih sama: jika sudah login, lempar ke dashboard
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'admin') {
        header('Location: admin_dashboard.php');
    } else {
        // Sesuaikan ini ke user_dashboard.php jika itu halaman user
        header('Location: user_dashboard.php'); 
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <style>
        /* ===================================== */
        /* BLOK STYLE YANG DIMODIFIKASI (DENGAN ANIMASI) */
        /* ===================================== */

        /* 1. Animasi Latar Belakang Gradien */
       body {
            font-family: 'Inter', Arial, sans-serif;
            margin: 0;
            background: linear-gradient(-45deg, #0f172a, #1e293b, #334155, #475569);
            background-size: 400% 400%;
            /* Animasi diperlambat dari 15s menjadi 20s */
            animation: gradientBG 20s ease-in-out infinite; /* DIUBAH */
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* 2. Animasi Fade-in untuk Kotak Login */
        .login-container {
            background-color: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 3rem 2.5rem;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            width: 350px;
            text-align: center;
            
            opacity: 0;
            transform: translateY(20px);
            /* Durasi diperpanjang, easing diubah, delay ditambah */
            animation: fadeInSlideUp 1.2s ease-in-out forwards; /* DIUBAH */
            animation-delay: 0.4s; /* DIUBAH */
        }

        @keyframes fadeInSlideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Ikon user */
        .user-icon {
            width: 70px;
            height: 70px;
            background-color: #2c3e50;
            border-radius: 50%;
            margin: 0 auto 15px auto;
            position: relative;
            overflow: hidden;
            transition: transform 0.4s ease-in-out; /* DIUBAH */
        }
        .user-icon:hover {
            transform: scale(1.1);
        }
        .user-icon::after {
            content: '';
            position: absolute;
            top: 20%;
            left: 50%;
            transform: translateX(-50%);
            width: 25px;
            height: 25px;
            background-color: white;
            border-radius: 50%;
        }
        .user-icon::before {
            content: '';
            position: absolute;
            bottom: -10%;
            left: 50%;
            transform: translateX(-50%);
            width: 45px;
            height: 40px;
            background-color: white;
            border-radius: 50% 50% 0 0;
        }

        .login-container h2 {
            color: #333;
            margin-bottom: 25px;
        }

        /* 3. Animasi Input field (Focus) */
        .input-group input {
            width: 100%;
            padding: 15px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 30px; 
            box-sizing: border-box;
            /* Transisi diperhalus dan diperpanjang */
            transition: border-color 0.4s ease-in-out, box-shadow 0.4s ease-in-out; /* DIUBAH */
        }

        .input-group input:focus {
            outline: none;
            border-color: #23a6d5;
            box-shadow: 0 0 8px rgba(35, 166, 213, 0.4);
        }

        /* 4. Animasi Tombol login (Hover) */
        .login-button {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 30px;
            background-color: #2c3e50;
            color: white;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            /* Transisi disamakan dan diperhalus */
            transition: background-color 0.4s ease-in-out, transform 0.4s ease-in-out; /* DIUBAH */
        }
        .login-button:hover {
            background-color: #34495e;
            transform: translateY(-3px);
        }

        /* Tautan "Login Tamu" (Sama) */
        .guest-link {
            display: block;
            margin-top: 20px;
            color: #555;
            text-decoration: none;
            font-size: 0.9rem;
        }
        .guest-link:hover {
            text-decoration: underline;
        }
        
        /* Pesan error (Sama) */
        .error {
            color: #D8000C;
            background-color: #FFD2D2;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

    <div class="login-container">
        <div class="user-icon"></div>
        <h2>Login</h2>

        <?php
        // Menampilkan pesan error jika login gagal
        if (isset($_GET['error'])) {
            echo '<p class="error">Username atau Password salah!</p>';
        }
        ?>

        <form action="includes/proses_login.php" method="post" class="input-group">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" class="login-button">Login</button>
        </form>

        <a href="guest_dashboard.php" class="guest-link">Login Tamu</a>
    </div>

</body>
</html>