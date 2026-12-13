<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HűtőMágnes - Receptgyűjtemény</title>
    <link rel="stylesheet" href="style.css">
    <style>
        main.container {
            flex: 1;
            min-width: 0;
        }
        .about-card {
            background: #fff;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            max-width: 700px;
            margin: 40px auto;
            text-align: center;
        }
        .about-card h1 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 2rem;
        }
        .about-card p {
            color: #555;
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 25px;
        }
        .creators-box {
            background: #f8f9fa;
            border-left: 4px solid #27ae60;
            padding: 20px;
            margin: 20px 0;
            text-align: left;
            border-radius: 0 8px 8px 0;
        }
        .creators-box h3 {
            margin-bottom: 10px;
            color: #2c3e50;
        }
        .creators-list {
            list-style: none;
            padding: 0;
        }
        .creators-list li {
            padding: 5px 0;
            font-size: 1.05rem;
            color: #333;
            font-weight: 500;
        }
        .project-meta {
            font-size: 0.95rem;
            color: #777;
            margin-top: 20px;
            border-top: 1px solid #eee;
            padding-top: 15px;
        }

        @media (max-width: 768px) {
            body {
                flex-direction: column;
                overflow-x: hidden;
            }
            .sidebar {
                width: 100%;
            }
            .nav-links {
                display: flex;
                flex-direction: column;
                gap: 12px;
            }
            .nav-links li:last-child,
            .menu-kilepes {
                margin-top: 8px;
            }
            .nav-links li a:hover {
                transform: none;
            }
            main.container {
                padding: 18px 14px;
            }
            .about-card {
                padding: 22px 18px;
                margin: 12px auto;
            }
            .about-card h1 {
                font-size: 1.55rem;
            }
            .about-card p {
                font-size: 1rem;
            }
            .creators-box {
                padding: 16px;
            }
        }
    </style>
</head>
<body>
    <?php include 'nav.php'; ?>
    <main class="container">
        <div class="about-card">
            <h1>HűtőMágnes Alkalmazás</h1>
            <p>Ez a webes alkalmazás egy komplex receptkezelő és külső keresőrendszer, amely segít az otthoni alapanyagok felhasználásában és a főzésben.</p>
            
            <div class="creators-box">
                <h3>A program készítői:</h3>
                <ul class="creators-list">
                    <li>👨‍💻 Ábel Tamás</li>
                    <li>👩‍💻 Ábel-Antal Ágnes</li>
                    <li>👩‍💻 Visnyánszki Dalma</li>
                </ul>
            </div>

            <div class="project-meta">
                <p>Készült a <strong>Szoftverfejlesztő és tesztelő</strong> tanfolyam vizsgaremek munkájaként.</p>
                <p>Technológiák: PHP, MySQL, HTML5, CSS3</p>
            </div>
        </div>
    </main>
</body>
</html>