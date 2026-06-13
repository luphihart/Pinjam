<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Kesalahan Internal Server</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/main.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f3f4f6;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            color: #1f2937;
        }
        .error-container {
            text-align: center;
            padding: 2.5rem;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
            max-width: 550px;
            width: 90%;
        }
        h1 {
            font-size: 6rem;
            margin: 0;
            color: #ef4444;
            line-height: 1;
        }
        h2 {
            font-size: 1.5rem;
            margin-top: 1rem;
            color: #111827;
        }
        p {
            color: #6b7280;
            margin-bottom: 2rem;
            line-height: 1.5;
        }
        .error-detail {
            text-align: left;
            background: #f9fafb;
            border: 1px dashed #e5e7eb;
            padding: 1rem;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.875rem;
            overflow-x: auto;
            margin-bottom: 2rem;
            color: #374151;
        }
        .btn {
            display: inline-block;
            background: #1e40af;
            color: #ffffff;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.2s;
        }
        .btn:hover {
            background: #1d4ed8;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <h1>500</h1>
        <h2>Terjadi Kesalahan Sistem</h2>
        <p>Maaf, terjadi kesalahan internal server. Tim kami sedang berusaha memperbaikinya.</p>
        <?php if (isset($errorMsg)): ?>
            <div class="error-detail">
                <strong>Detail Kesalahan:</strong><br>
                <?php echo htmlspecialchars($errorMsg); ?>
            </div>
        <?php endif; ?>
        <a href="<?php echo BASE_URL; ?>/dashboard" class="btn">Kembali ke Dashboard</a>
    </div>
</body>
</html>
