<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
require_once '../includes/db.php';

// Lógica para Sabores
if (isset($_POST['add_flavor'])) {
    $stmt = $pdo->prepare("INSERT INTO flavors (name) VALUES (?)");
    $stmt->execute([$_POST['flavor_name']]);
}
if (isset($_GET['del_flavor'])) {
    $pdo->prepare("DELETE FROM flavors WHERE id = ?")->execute([$_GET['del_flavor']]);
}

// Lógica para Tamanhos
if (isset($_POST['add_size'])) {
    $stmt = $pdo->prepare("INSERT INTO sizes (name, price_adjustment) VALUES (?, ?)");
    $stmt->execute([$_POST['size_name'], $_POST['size_price']]);
}
if (isset($_GET['del_size'])) {
    $pdo->prepare("DELETE FROM sizes WHERE id = ?")->execute([$_GET['del_size']]);
}

// Lógica para Adicionais
if (isset($_POST['add_addon'])) {
    $stmt = $pdo->prepare("INSERT INTO add_ons (name, price) VALUES (?, ?)");
    $stmt->execute([$_POST['addon_name'], $_POST['addon_price']]);
}
if (isset($_GET['del_addon'])) {
    $pdo->prepare("DELETE FROM add_ons WHERE id = ?")->execute([$_GET['del_addon']]);
}

$flavors = $pdo->query("SELECT * FROM flavors")->fetchAll();
$sizes = $pdo->query("SELECT * FROM sizes")->fetchAll();
$addons = $pdo->query("SELECT * FROM add_ons")->fetchAll();

$stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'logo_path'");
$logo_path = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Opções - Admin Açaí</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root { --primary-color: #4b0082; }
        .sidebar { min-height: 100vh; background: var(--primary-color); color: white; }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 10px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: white; }
        .admin-logo { max-height: 60px; max-width: 100%; margin-bottom: 20px; padding: 10px; }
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
                        <li class="nav-item"><a href="index.php" class="nav-link"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
                        <li class="nav-item"><a href="products.php" class="nav-link"><i class="bi bi-bag-heart me-2"></i> Produtos</a></li>
                        <li class="nav-item"><a href="categories.php" class="nav-link"><i class="bi bi-tags me-2"></i> Categorias</a></li>
                        <li class="nav-item"><a href="options.php" class="nav-link active"><i class="bi bi-gear me-2"></i> Opções & Adicionais</a></li>
                        <li class="nav-item"><a href="orders.php" class="nav-link"><i class="bi bi-cart-check me-2"></i> Pedidos</a></li>
                        <li class="nav-item"><a href="customers.php" class="nav-link"><i class="bi bi-people me-2"></i> Clientes/Fidelidade</a></li>
                        <li class="nav-item mt-5"><a href="logout.php" class="nav-link text-danger"><i class="bi bi-box-arrow-right me-2"></i> Sair</a></li>
                    </ul>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <h2>Gerenciar Opções</h2>
                
                <div class="row mt-4">
                    <!-- Sabores -->
                    <div class="col-md-4">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-primary text-white">Sabores</div>
                            <div class="card-body">
                                <form method="POST" class="mb-3">
                                    <div class="input-group">
                                        <input type="text" name="flavor_name" class="form-control" placeholder="Novo sabor" required>
                                        <button type="submit" name="add_flavor" class="btn btn-success">Add</button>
                                    </div>
                                </form>
                                <ul class="list-group">
                                    <?php foreach ($flavors as $f): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <?php echo htmlspecialchars($f['name']); ?>
                                        <a href="?del_flavor=<?php echo $f['id']; ?>" class="text-danger"><i class="bi bi-trash"></i></a>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Tamanhos -->
                    <div class="col-md-4">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-info text-white">Tamanhos</div>
                            <div class="card-body">
                                <form method="POST" class="mb-3">
                                    <input type="text" name="size_name" class="form-control mb-2" placeholder="Ex: 500ml" required>
                                    <input type="number" step="0.01" name="size_price" class="form-control mb-2" placeholder="Ajuste Preço (ex: 5.00)" required>
                                    <button type="submit" name="add_size" class="btn btn-success w-100">Adicionar Tamanho</button>
                                </form>
                                <ul class="list-group">
                                    <?php foreach ($sizes as $s): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <?php echo htmlspecialchars($s['name']); ?> (+R$ <?php echo $s['price_adjustment']; ?>)
                                        <a href="?del_size=<?php echo $s['id']; ?>" class="text-danger"><i class="bi bi-trash"></i></a>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Adicionais -->
                    <div class="col-md-4">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-warning text-dark">Adicionais</div>
                            <div class="card-body">
                                <form method="POST" class="mb-3">
                                    <input type="text" name="addon_name" class="form-control mb-2" placeholder="Ex: Nutella" required>
                                    <input type="number" step="0.01" name="addon_price" class="form-control mb-2" placeholder="Preço" required>
                                    <button type="submit" name="add_addon" class="btn btn-success w-100">Adicionar Adicional</button>
                                </form>
                                <ul class="list-group">
                                    <?php foreach ($addons as $a): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <?php echo htmlspecialchars($a['name']); ?> (R$ <?php echo $a['price']; ?>)
                                        <a href="?del_addon=<?php echo $a['id']; ?>" class="text-danger"><i class="bi bi-trash"></i></a>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
