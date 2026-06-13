<?php
// Load settings dynamically
$settingModel = new \App\Models\Setting();
$schoolSettings = $settingModel->getAll();
$schoolName = !empty($schoolSettings['school_name']) ? $schoolSettings['school_name'] : 'SDN 01 Pinjam';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Sistem Peminjaman &amp; Inventaris - <?php echo htmlspecialchars($schoolName); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo BASE_URL; ?>/favicon.svg">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --bg-grad-start: #0f172a;
            --bg-grad-end: #1e293b;
            --card-bg: rgba(255, 255, 255, 0.95);
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --radius: 12px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--bg-grad-start), var(--bg-grad-end));
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            overflow-x: hidden;
        }

        /* Split Screen Container */
        .login-wrapper {
            display: flex;
            width: 100%;
            max-width: 950px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Left Side: Brand Visual Panel */
        .brand-panel {
            flex: 1;
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.9), rgba(30, 58, 138, 0.95));
            padding: 3.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: #ffffff;
            position: relative;
            overflow: hidden;
        }

        /* Decorative Background Circles */
        .brand-panel::before {
            content: '';
            position: absolute;
            top: -20%;
            right: -20%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            filter: blur(50px);
        }

        .brand-info {
            z-index: 2;
        }

        .brand-logo {
            font-size: 3rem;
            margin-bottom: 1.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.15);
            width: 70px;
            height: 70px;
            border-radius: 18px;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }

        .brand-title {
            font-size: 2.25rem;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -0.025em;
            margin-bottom: 1rem;
        }

        .brand-desc {
            font-size: 0.95rem;
            color: rgba(255, 255, 255, 0.85);
            line-height: 1.6;
        }

        .brand-footer {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.6);
            z-index: 2;
        }

        /* Right Side: Login Card */
        .login-card {
            flex: 1.1;
            background-color: var(--card-bg);
            padding: 3.5rem 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .card-header {
            margin-bottom: 2rem;
        }

        .card-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-dark);
            letter-spacing: -0.02em;
        }

        .card-subtitle {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-top: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 1rem;
            color: var(--text-muted);
            font-size: 1.1rem;
            transition: var(--transition);
        }

        .form-control {
            width: 100%;
            padding: 0.875rem 1rem 0.875rem 2.75rem;
            font-size: 0.95rem;
            font-family: inherit;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            outline: none;
            background-color: #f8fafc;
            color: var(--text-dark);
            transition: var(--transition);
        }

        .form-control:focus {
            background-color: #ffffff;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.15);
        }

        .form-control:focus + .input-icon {
            color: var(--primary);
        }

        .btn-login {
            width: 100%;
            background: linear-gradient(135deg, var(--primary), #1d4ed8);
            color: #ffffff;
            border: none;
            padding: 0.95rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4);
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        /* Error Alert Styling */
        .alert-error {
            background-color: #fef2f2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            padding: 0.875rem 1.25rem;
            border-radius: var(--radius);
            font-size: 0.875rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-5px); }
            40%, 80% { transform: translateX(5px); }
        }

        /* Mobile Optimization */
        @media (max-width: 768px) {
            .login-wrapper {
                flex-direction: column;
                max-width: 450px;
                border-radius: 20px;
            }

            .brand-panel {
                padding: 2.5rem;
                text-align: center;
                align-items: center;
            }

            .brand-logo {
                width: 60px;
                height: 60px;
                font-size: 2.25rem;
                margin-bottom: 1rem;
            }

            .brand-title {
                font-size: 1.75rem;
            }

            .brand-desc {
                font-size: 0.875rem;
            }

            .brand-footer {
                display: none;
            }

            .login-card {
                padding: 2.5rem 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <!-- Left Side: Brand Visual Panel -->
        <div class="brand-panel">
            <div class="brand-info">
                <div class="brand-logo">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
                <h1 class="brand-title">Sistem Peminjaman &amp; Inventaris</h1>
                <p style="font-size: 1.1rem; color: rgba(255, 255, 255, 0.85); margin-top: -0.5rem; margin-bottom: 1.5rem; font-weight: 500; letter-spacing: 0.05em; text-transform: uppercase; border-bottom: 1px dashed rgba(255,255,255,0.2); padding-bottom: 0.75rem;"><?php echo htmlspecialchars($schoolName); ?></p>
                <p class="brand-desc">Sistem Informasi Peminjaman Barang dan Inventaris Sekolah. Mengelola aset sekolah dengan mudah, transparan, dan akurat secara real-time.</p>
            </div>
            <div class="brand-footer">
                &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($schoolName); ?>. Hak Cipta Dilindungi.
            </div>
        </div>

        <!-- Right Side: Login Form -->
        <div class="login-card">
            <div class="card-header">
                <h2 class="card-title">Selamat Datang</h2>
                <p class="card-subtitle">Silakan masukkan username dan password Anda untuk masuk ke sistem.</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert-error">
                    <i class="fa-solid fa-circle-exclamation fa-lg"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form action="<?php echo BASE_URL; ?>/login" method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-group">
                        <input type="text" id="username" name="username" class="form-control" placeholder="Masukkan username Anda" required autofocus autocomplete="username">
                        <i class="fa-solid fa-user input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-group">
                        <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password Anda" required autocomplete="current-password">
                        <i class="fa-solid fa-lock input-icon"></i>
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <span>Masuk</span>
                    <i class="fa-solid fa-right-to-bracket"></i>
                </button>
            </form>
        </div>
    </div>
</body>
</html>
