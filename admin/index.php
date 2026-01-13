<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
require_once '../includes/db.php';

$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pending_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_customers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$recent_orders = $pdo->query("SELECT o.*, c.name as customer_name FROM orders o LEFT JOIN customers c ON o.customer_id = c.id ORDER BY o.created_at DESC LIMIT 5")->fetchAll();

$stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'logo_path'");
$logo_path = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Admin Açaí</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root { --primary-color: #4b0082; }
        .sidebar { min-height: 100vh; background: var(--primary-color); color: white; }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 10px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: white; }
        .card-stat { border: none; border-radius: 15px; transition: transform 0.3s; }
        .card-stat:hover { transform: translateY(-5px); }
        .admin-logo { max-height: 180px; max-width: 100%; margin-bottom: 20px; padding: 10px; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3 text-center">
                    <?php if ($logo_path && file_exists('../' . $logo_path)): ?>
                        <img src="../<?php echo $logo_path; ?>" class="admin-logo" alt="Logo">
                    <?php else: ?>
                        <h4 class="px-3 mb-4 text-white">Açaí Admin</h4>
                    <?php endif; ?>
                    <ul class="nav flex-column text-start">
                        <li class="nav-item"><a href="index.php" class="nav-link active"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
                        <li class="nav-item"><a href="products.php" class="nav-link"><i class="bi bi-bag-heart me-2"></i> Produtos</a></li>
                        <li class="nav-item"><a href="categories.php" class="nav-link"><i class="bi bi-tags me-2"></i> Categorias</a></li>
                        <li class="nav-item"><a href="options.php" class="nav-link"><i class="bi bi-gear me-2"></i> Opções & Adicionais</a></li>
                        <li class="nav-item"><a href="settings.php" class="nav-link"><i class="bi bi-sliders me-2"></i> Configurações</a></li>
                        <li class="nav-item"><a href="orders.php" class="nav-link"><i class="bi bi-cart-check me-2"></i> Pedidos</a></li>
                        <li class="nav-item"><a href="customers.php" class="nav-link"><i class="bi bi-people me-2"></i> Clientes/Fidelidade</a></li>
                        <li class="nav-item mt-5"><a href="logout.php" class="nav-link text-danger"><i class="bi bi-box-arrow-right me-2"></i> Sair</a></li>
                    </ul>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Dashboard</h2>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <div class="card card-stat bg-primary text-white p-3 shadow-sm">
                            <h6>Total de Pedidos</h6>
                            <h2><?php echo $total_orders; ?></h2>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stat bg-warning text-dark p-3 shadow-sm">
                            <h6>Pedidos Pendentes</h6>
                            <h2><?php echo $pending_orders; ?></h2>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stat bg-success text-white p-3 shadow-sm">
                            <h6>Produtos Ativos</h6>
                            <h2><?php echo $total_products; ?></h2>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stat bg-info text-white p-3 shadow-sm">
                            <h6>Clientes Cadastrados</h6>
                            <h2><?php echo $total_customers; ?></h2>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-4 rounded shadow-sm">
                    <h5 class="mb-4 fw-bold">Pedidos Recentes</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Cliente</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Data</th>
                                    <th>Ação</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $o): ?>
                                <tr>
                                    <td>#<?php echo $o['id']; ?></td>
                                    <td><?php echo htmlspecialchars($o['customer_name'] ?? 'Visitante'); ?></td>
                                    <td>R$ <?php echo number_format($o['total_amount'], 2, ',', '.'); ?></td>
                                    <td><span class="badge bg-<?php echo $o['status'] == 'pending' ? 'warning' : ($o['status'] == 'completed' ? 'success' : 'danger'); ?>"><?php echo ucfirst($o['status']); ?></span></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($o['created_at'])); ?></td>
                                    <td><a href="order_details.php?id=<?php echo $o['id']; ?>" class="btn btn-sm btn-outline-primary">Ver</a></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
