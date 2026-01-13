<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
require_once '../includes/db.php';

if (isset($_POST['add_category'])) {
    $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
    $stmt->execute([$_POST['cat_name']]);
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$_GET['delete']]);
    header('Location: categories.php');
    exit;
}

$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

$stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'logo_path'");
$logo_path = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Categorias - Admin Açaí</title>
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
                        <li class="nav-item"><a href="categories.php" class="nav-link active"><i class="bi bi-tags me-2"></i> Categorias</a></li>
                        <li class="nav-item"><a href="options.php" class="nav-link"><i class="bi bi-gear me-2"></i> Opções & Adicionais</a></li>
                        <li class="nav-item"><a href="orders.php" class="nav-link"><i class="bi bi-cart-check me-2"></i> Pedidos</a></li>
                        <li class="nav-item"><a href="customers.php" class="nav-link"><i class="bi bi-people me-2"></i> Clientes/Fidelidade</a></li>
                        <li class="nav-item mt-5"><a href="logout.php" class="nav-link text-danger"><i class="bi bi-box-arrow-right me-2"></i> Sair</a></li>
                    </ul>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <h2>Categorias do Cardápio</h2>
                
                <div class="card shadow-sm mt-4" style="max-width: 500px;">
                    <div class="card-body">
                        <form method="POST" class="input-group">
                            <input type="text" name="cat_name" class="form-control" placeholder="Nome da Categoria" required>
                            <button type="submit" name="add_category" class="btn btn-primary">Adicionar</button>
                        </form>
                    </div>
                </div>

                <div class="table-responsive bg-white p-3 rounded shadow-sm mt-4">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nome</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $c): ?>
                            <tr>
                                <td><?php echo $c['id']; ?></td>
                                <td><?php echo htmlspecialchars($c['name']); ?></td>
                                <td>
                                    <a href="?delete=<?php echo $c['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Excluir categoria também pode afetar produtos. Continuar?')">Excluir</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
