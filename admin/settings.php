<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
require_once '../includes/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $target_dir = "../assets/img/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES["logo"]["name"], PATHINFO_EXTENSION));
        $target_file = $target_dir . "logo." . $file_extension;
        $db_path = "assets/img/logo." . $file_extension;

        $check = getimagesize($_FILES["logo"]["tmp_name"]);
        if($check !== false) {
            if (move_uploaded_file($_FILES["logo"]["tmp_name"], $target_file)) {
                $stmt = $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES ('logo_path', ?)");
                $stmt->execute([$db_path]);
                $message = '<div class="alert alert-success">Logo atualizada com sucesso!</div>';
            }
        }
    }

    // Salvar outras configurações
    $settings_to_save = [
        'site_phone', 'site_whatsapp', 'site_address', 
        'site_instagram', 'site_facebook', 'opening_hours'
    ];

    foreach ($settings_to_save as $key) {
        if (isset($_POST[$key])) {
            $stmt = $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)");
            $stmt->execute([$key, $_POST[$key]]);
        }
    }
    if (empty($message)) {
        $message = '<div class="alert alert-success">Configurações atualizadas com sucesso!</div>';
    }
}

// Buscar todas as configurações
$stmt = $pdo->query("SELECT * FROM settings");
$settings = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$logo_path = $settings['logo_path'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Configurações - Admin Açaí</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root { --primary-color: #4b0082; }
        .sidebar { min-height: 100vh; background: var(--primary-color); color: white; }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 10px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: white; }
        .logo-preview { max-width: 200px; max-height: 200px; border: 1px solid #ddd; padding: 10px; margin-bottom: 20px; }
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
                        <li class="nav-item"><a href="options.php" class="nav-link"><i class="bi bi-gear me-2"></i> Opções & Adicionais</a></li>
                        <li class="nav-item"><a href="settings.php" class="nav-link active"><i class="bi bi-sliders me-2"></i> Configurações</a></li>
                        <li class="nav-item"><a href="orders.php" class="nav-link"><i class="bi bi-cart-check me-2"></i> Pedidos</a></li>
                        <li class="nav-item"><a href="customers.php" class="nav-link"><i class="bi bi-people me-2"></i> Clientes/Fidelidade</a></li>
                        <li class="nav-item mt-5"><a href="logout.php" class="nav-link text-danger"><i class="bi bi-box-arrow-right me-2"></i> Sair</a></li>
                    </ul>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <h2>Configurações do Sistema</h2>
                <?php echo $message; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card shadow-sm mt-4">
                                <div class="card-header bg-white fw-bold">Identidade Visual</div>
                                <div class="card-body">
                                    <div class="mb-4">
                                        <label class="form-label">Logo Atual:</label><br>
                                        <?php if ($logo_path): ?>
                                            <img src="../<?php echo $logo_path; ?>" class="logo-preview" alt="Logo Atual">
                                        <?php else: ?>
                                            <div class="p-3 bg-light text-muted border mb-3">Nenhuma logo enviada.</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Selecionar Nova Logo (PNG, JPG, JPEG)</label>
                                        <input type="file" name="logo" class="form-control" accept="image/*">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card shadow-sm mt-4">
                                <div class="card-header bg-white fw-bold">Informações de Contato</div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Telefone de Exibição</label>
                                        <input type="text" name="site_phone" class="form-control" value="<?php echo htmlspecialchars($settings['site_phone'] ?? ''); ?>" placeholder="(11) 99999-9999">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">WhatsApp (Apenas números com DDD)</label>
                                        <input type="text" name="site_whatsapp" class="form-control" value="<?php echo htmlspecialchars($settings['site_whatsapp'] ?? ''); ?>" placeholder="5511999999999">
                                        <small class="text-muted">Usado para receber os pedidos.</small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Endereço</label>
                                        <input type="text" name="site_address" class="form-control" value="<?php echo htmlspecialchars($settings['site_address'] ?? ''); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Horário de Funcionamento</label>
                                        <input type="text" name="opening_hours" class="form-control" value="<?php echo htmlspecialchars($settings['opening_hours'] ?? ''); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Instagram (URL)</label>
                                        <input type="text" name="site_instagram" class="form-control" value="<?php echo htmlspecialchars($settings['site_instagram'] ?? ''); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Facebook (URL)</label>
                                        <input type="text" name="site_facebook" class="form-control" value="<?php echo htmlspecialchars($settings['site_facebook'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary btn-lg px-5">Salvar Todas as Alterações</button>
                    </div>
                </form>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
