<?php
// includes/header.php
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../models/connect.php';
require_once __DIR__ . '/../models/functions.php';

$page_title = $page_title ?? 'Quản Lý Tài Chính Cá Nhân & Nhóm';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Personal Finance</title>
    
    <!-- Bootstrap 5 CSS (CDN & local fallback) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-color: #2563eb;
            --primary-hover: #1d4ed8;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #06b6d4;
            --bg-body: #f8fafc;
            --card-border: #e2e8f0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg-body);
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .main-content {
            flex: 1 0 auto;
        }

        .navbar-custom {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.15);
        }

        .navbar-brand {
            font-weight: 700;
            letter-spacing: -0.5px;
            font-size: 1.25rem;
        }

        .nav-link {
            font-weight: 500;
            padding: 0.5rem 0.85rem !important;
            border-radius: 6px;
            transition: all 0.2s ease;
        }

        .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.15);
        }

        .nav-link.active {
            background-color: rgba(255, 255, 255, 0.25) !important;
            font-weight: 600;
        }

        .card-custom {
            border: 1px solid var(--card-border);
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            background: #ffffff;
        }

        .card-custom:hover {
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
        }

        .stat-card {
            border-left: 4px solid var(--primary-color);
        }

        .stat-card.stat-green {
            border-left-color: var(--success-color);
        }

        .stat-card.stat-red {
            border-left-color: var(--danger-color);
        }

        .stat-card.stat-yellow {
            border-left-color: var(--warning-color);
        }

        .btn-custom-primary {
            background-color: var(--primary-color);
            color: #ffffff;
            font-weight: 500;
            border-radius: 8px;
            padding: 0.5rem 1.2rem;
            border: none;
            transition: all 0.2s;
        }

        .btn-custom-primary:hover {
            background-color: var(--primary-hover);
            color: #ffffff;
        }

        .badge-custom {
            font-weight: 600;
            padding: 0.35em 0.65em;
            border-radius: 6px;
        }

        .footer-custom {
            background-color: #0f172a;
            color: #94a3b8;
            font-size: 0.9rem;
            flex-shrink: 0;
            margin-top: 3rem;
        }

        .footer-custom a {
            color: #cbd5e1;
            text-decoration: none;
        }

        .footer-custom a:hover {
            color: #ffffff;
        }

        .alert-card {
            border-radius: 10px;
            border-width: 1px;
        }

        .avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.2);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: #ffffff;
        }
    </style>
</head>
<body>
