<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
require_once '../includes/db.php';

// Lógica de exclusão
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header('Location: products.php');
    exit;
}

// Lógica de cadastro/edição
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $category_id = $_POST['category_id'];
    $base_price = $_POST['base_price'];
    $description = $_POST['description'];
    $selected_sizes = isset($_POST['sizes']) ? $_POST['sizes'] : [];
    $selected_flavors = isset($_POST['flavors']) ? $_POST['flavors'] : [];
    
    $image_path = $_POST['current_image'] ?? '';

    // Lógica de Upload de Imagem
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../assets/img/products/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $file_extension = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
        $new_filename = uniqid() . "." . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image_path = "assets/img/products/" . $new_filename;
        }
    }
    
    if (isset($_POST['id']) && !empty($_POST['id'])) {
        $product_id = $_POST['id'];
        $stmt = $pdo->prepare("UPDATE products SET name=?, category_id=?, base_price=?, description=?, image=? WHERE id=?");
        $stmt->execute([$name, $category_id, $base_price, $description, $image_path, $product_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO products (name, category_id, base_price, description, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $category_id, $base_price, $description, $image_path]);
        $product_id = $pdo->lastInsertId();
    }

    // Atualizar tamanhos
    $pdo->prepare("DELETE FROM product_sizes WHERE product_id = ?")->execute([$product_id]);
    foreach ($selected_sizes as $size_id) {
        $pdo->prepare("INSERT INTO product_sizes (product_id, size_id) VALUES (?, ?)")->execute([$product_id, $size_id]);
    }

    // Atualizar sabores
    $pdo->prepare("DELETE FROM product_flavors WHERE product_id = ?")->execute([$product_id]);
    foreach ($selected_flavors as $flavor_id) {
        $pdo->prepare("INSERT INTO product_flavors (product_id, flavor_id) VALUES (?, ?)")->execute([$product_id, $flavor_id]);
    }

    header('Location: products.php');
    exit;
}

$products = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$all_sizes = $pdo->query("SELECT * FROM sizes")->fetchAll();
$all_flavors = $pdo->query("SELECT * FROM flavors")->fetchAll();

// Buscar relacionamentos para o JavaScript
$product_relations = [];
foreach ($products as $p) {
    $sizes = $pdo->prepare("SELECT size_id FROM product_sizes WHERE product_id = ?");
    $sizes->execute([$p['id']]);
    $flavors = $pdo->prepare("SELECT flavor_id FROM product_flavors WHERE product_id = ?");
    $flavors->execute([$p['id']]);
    
    $product_relations[$p['id']] = [
        'sizes' => $sizes->fetchAll(PDO::FETCH_COLUMN),
        'flavors' => $flavors->fetchAll(PDO::FETCH_COLUMN)
    ];
}

$stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'logo_path'");
$logo_path = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Produtos - Admin Açaí</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root { --primary-color: #4b0082; }
        .sidebar { min-height: 100vh; background: var(--primary-color); color: white; }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 10px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: white; }
        .checkbox-group { max-height: 150px; overflow-y: auto; border: 1px solid #dee2e6; padding: 10px; border-radius: 5px; }
        .admin-logo { max-height: 60px; max-width: 100%; margin-bottom: 20px; padding: 10px; }
        .prod-img-preview { width: 50px; height: 50px; object-fit: cover; border-radius: 5px; }
        .modal-img-preview { max-width: 100%; height: 150px; object-fit: contain; margin-bottom: 10px; display: none; border: 1px solid #ddd; padding: 5px; }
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
                        <li class="nav-item"><a href="products.php" class="nav-link active"><i class="bi bi-bag-heart me-2"></i> Produtos</a></li>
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
                    <h2>Gerenciar Produtos</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productModal">Novo Produto</button>
                </div>

                <div class="table-responsive bg-white p-3 rounded shadow-sm">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Imagem</th>
                                <th>Nome</th>
                                <th>Categoria</th>
                                <th>Preço Base</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $p): ?>
                            <tr>
                                <td>
                                    <?php if ($p['image']): ?>
                                        <img src="../<?php echo $p['image']; ?>" class="prod-img-preview" alt="Produto">
                                    <?php else: ?>
                                        <div class="bg-light text-muted text-center p-2 rounded" style="width:50px; height:50px; font-size:10px">Sem foto</div>
                                    <?php ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($p['name']); ?></td>
                                <td><?php echo htmlspecialchars($p['category_name']); ?></td>
                                <td>R$ <?php echo number_format($p['base_price'], 2, ',', '.'); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning edit-btn" 
                                            data-id="<?php echo $p['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($p['name']); ?>"
                                            data-category="<?php echo $p['category_id']; ?>"
                                            data-price="<?php echo $p['base_price']; ?>"
                                            data-desc="<?php echo htmlspecialchars($p['description']); ?>"
                                            data-image="<?php echo $p['image']; ?>"
                                            data-bs-toggle="modal" data-bs-target="#productModal">Editar</button>
                                    <a href="?delete=<?php echo $p['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Tem certeza?')">Excluir</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal Produto -->
    <div class="modal fade" id="productModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form method="POST" enctype="multipart/form-data" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Produto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="prod_id">
                    <input type="hidden" name="current_image" id="current_image">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Nome</label>
                                <input type="text" name="name" id="prod_name" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Categoria</label>
                                <select name="category_id" id="prod_category" class="form-select" required>
                                    <?php foreach ($categories as $c): ?>
                                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Preço Base</label>
                                <input type="number" step="0.01" name="base_price" id="prod_price" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Descrição</label>
                                <textarea name="description" id="prod_desc" class="form-control" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Imagem do Produto</label>
                                <img id="img_preview" class="modal-img-preview" alt="Preview">
                                <input type="file" name="image" class="form-control" accept="image/*">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Tamanhos Disponíveis</label>
                                <div class="checkbox-group">
                                    <?php foreach ($all_sizes as $s): ?>
                                        <div class="form-check">
                                            <input class="form-check-input size-checkbox" type="checkbox" name="sizes[]" value="<?php echo $s['id']; ?>" id="size_<?php echo $s['id']; ?>">
                                            <label class="form-check-label" for="size_<?php echo $s['id']; ?>">
                                                <?php echo htmlspecialchars($s['name']); ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Sabores Disponíveis</label>
                                <div class="checkbox-group">
                                    <?php foreach ($all_flavors as $f): ?>
                                        <div class="form-check">
                                            <input class="form-check-input flavor-checkbox" type="checkbox" name="flavors[]" value="<?php echo $f['id']; ?>" id="flavor_<?php echo $f['id']; ?>">
                                            <label class="form-check-label" for="flavor_<?php echo $f['id']; ?>">
                                                <?php echo htmlspecialchars($f['name']); ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const productRelations = <?php echo json_encode($product_relations); ?>;

        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.dataset.id;
                document.getElementById('prod_id').value = id;
                document.getElementById('prod_name').value = btn.dataset.name;
                document.getElementById('prod_category').value = btn.dataset.category;
                document.getElementById('prod_price').value = btn.dataset.price;
                document.getElementById('prod_desc').value = btn.dataset.desc;
                document.getElementById('current_image').value = btn.dataset.image;

                const preview = document.getElementById('img_preview');
                if (btn.dataset.image) {
                    preview.src = '../' + btn.dataset.image;
                    preview.style.display = 'block';
                } else {
                    preview.style.display = 'none';
                }

                // Reset checkboxes
                document.querySelectorAll('.size-checkbox, .flavor-checkbox').forEach(cb => cb.checked = false);

                // Check related sizes and flavors
                if (productRelations[id]) {
                    productRelations[id].sizes.forEach(sizeId => {
                        const cb = document.getElementById('size_' + sizeId);
                        if (cb) cb.checked = true;
                    });
                    productRelations[id].flavors.forEach(flavorId => {
                        const cb = document.getElementById('flavor_' + flavorId);
                        if (cb) cb.checked = true;
                    });
                }
            });
        });

        document.getElementById('productModal').addEventListener('hidden.bs.modal', () => {
            document.getElementById('prod_id').value = '';
            document.getElementById('prod_name').value = '';
            document.getElementById('prod_price').value = '';
            document.getElementById('prod_desc').value = '';
            document.getElementById('current_image').value = '';
            document.getElementById('img_preview').style.display = 'none';
            document.querySelectorAll('.size-checkbox, .flavor-checkbox').forEach(cb => cb.checked = false);
        });
    </script>
</body>
</html>
