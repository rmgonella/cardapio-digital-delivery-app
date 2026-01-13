<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once 'includes/db.php';

$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$products = $pdo->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id")->fetchAll();

// Agrupar produtos por categoria
$menu = [];
foreach ($products as $p) {
    // Buscar tamanhos específicos deste produto
    $stmt_sizes = $pdo->prepare("SELECT s.* FROM sizes s JOIN product_sizes ps ON s.id = ps.size_id WHERE ps.product_id = ?");
    $stmt_sizes->execute([$p['id']]);
    $p['available_sizes'] = $stmt_sizes->fetchAll();

    // Buscar sabores específicos deste produto
    $stmt_flavors = $pdo->prepare("SELECT f.* FROM flavors f JOIN product_flavors pf ON f.id = pf.flavor_id WHERE pf.product_id = ?");
    $stmt_flavors->execute([$p['id']]);
    $p['available_flavors'] = $stmt_flavors->fetchAll();

    $menu[$p['category_name']][] = $p;
}

$addons = $pdo->query("SELECT * FROM add_ons")->fetchAll();

// Buscar todas as configurações
$stmt = $pdo->query("SELECT * FROM settings");
$settings = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$logo_path = $settings['logo_path'] ?? '';
$site_phone = $settings['site_phone'] ?? '(11) 99999-9999';
$site_whatsapp = $settings['site_whatsapp'] ?? '5511999999999';
$site_address = $settings['site_address'] ?? 'Rua do Açaí, 123 - Centro';
$site_instagram = $settings['site_instagram'] ?? '#';
$site_facebook = $settings['site_facebook'] ?? '#';
$opening_hours = $settings['opening_hours'] ?? 'Segunda a Sábado: 14h às 22h';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Açaí Delivery - Peça Agora</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root { --primary: #4b0082; --secondary: #ffcc00; }
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; display: flex; flex-direction: column; min-height: 100vh; }
        .navbar { background-color: var(--primary); box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .navbar-brand img { max-height: 120px; }
        .hero { background: linear-gradient(rgba(75,0,130,0.85), rgba(75,0,130,0.85)), url('topo-acai.png'); background-size: cover; color: white; padding: 100px 0; text-align: center; background-position: center; }
        .category-title { color: var(--primary); border-bottom: 3px solid var(--secondary); display: inline-block; padding-bottom: 5px; margin-top: 40px; margin-bottom: 25px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; }
        .product-card { border: none; border-radius: 20px; transition: all 0.3s ease; box-shadow: 0 10px 30px rgba(0,0,0,0.08); overflow: hidden; background: white; }
        .product-card:hover { transform: translateY(-10px); box-shadow: 0 15px 40px rgba(0,0,0,0.15); }
        .product-img-container { height: 220px; overflow: hidden; background: #f0f0f0; position: relative; }
        .product-img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s; }
        .product-card:hover .product-img { transform: scale(1.1); }
        .btn-add { background: linear-gradient(45deg, var(--primary), #6a0dad); color: white; border: none; border-radius: 25px; font-weight: 600; padding: 8px 20px; transition: all 0.3s; }
        .btn-add:hover { background: linear-gradient(45deg, #3a0066, var(--primary)); color: white; transform: scale(1.05); }
        .cart-badge { position: absolute; top: -5px; right: -5px; background: var(--secondary); color: #000; border-radius: 50%; padding: 2px 8px; font-size: 12px; font-weight: bold; border: 2px solid var(--primary); }
        footer { background-color: var(--primary); color: white; padding: 60px 0 30px; margin-top: auto; }
        .footer-logo { max-height: 120px; margin-bottom: 25px; }
        .contact-info i { color: var(--secondary); margin-right: 10px; }
        .social-links a { display: inline-block; width: 45px; height: 45px; background: rgba(255,255,255,0.1); border-radius: 50%; line-height: 45px; text-align: center; transition: all 0.3s; color: white; margin: 0 8px; }
        .social-links a:hover { background: var(--secondary); color: var(--primary); transform: translateY(-3px); }
        .modal-content { border-radius: 25px; border: none; overflow: hidden; }
        .modal-header { background: var(--primary); color: white; border: none; }
        .modal-header .btn-close { filter: invert(1); }
        .form-check-input:checked { background-color: var(--primary); border-color: var(--primary); }
        .floating-cart { position: fixed; bottom: 30px; right: 30px; z-index: 1000; }
        .btn-floating { width: 70px; height: 70px; border-radius: 50%; background: var(--secondary); color: var(--primary); box-shadow: 0 5px 20px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; font-size: 28px; border: none; transition: all 0.3s; }
        .btn-floating:hover { transform: scale(1.1) rotate(10deg); background: #ffdb4d; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="#">
                <?php if ($logo_path && file_exists($logo_path)): ?>
                    <img src="<?php echo $logo_path; ?>" alt="Logo" class="me-2">
                <?php else: ?>
                    <span class="fs-3">AÇAÍ <span style="color: var(--secondary)">DELIVERY</span></span>
                <?php endif; ?>
            </a>
            <div class="d-flex align-items-center">
                <a href="admin/login.php" class="btn btn-link text-light text-decoration-none me-3">
                    <i class="bi bi-person-lock"></i> <span class="d-none d-md-inline">Login Admin</span>
                </a>
                <button class="btn btn-outline-light position-relative btn-cart-desktop" data-bs-toggle="modal" data-bs-target="#cartModal">
                    <i class="bi bi-cart3"></i> Carrinho
                    <span class="cart-badge" id="cart-count-desktop">0</span>
                </button>
            </div>
        </div>
    </nav>

    <header class="hero">
        <div class="container">
            <h1 class="display-3 fw-black mb-3">O Melhor Açaí da Região</h1>
            <p class="lead fs-4 mb-4">Qualidade premium, entrega rápida e o sabor que você ama!</p>
            <div class="d-flex justify-content-center gap-3">
                <span class="badge bg-success px-3 py-2 rounded-pill"><i class="bi bi-clock me-1"></i> Aberto Agora</span>
                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill"><i class="bi bi-truck me-1"></i> Entrega Grátis* Acima de R$50,00</span>
            </div>
        </div>
    </header>

    <main class="container mb-5">
        <?php if (empty($menu)): ?>
            <div class="alert alert-info mt-5 text-center py-5 rounded-4 shadow-sm">
                <i class="bi bi-info-circle fs-1 d-block mb-3"></i>
                <h4>Nenhum produto cadastrado no momento.</h4>
                <p>Estamos preparando novidades deliciosas para você!</p>
            </div>
        <?php endif; ?>
        
        <?php foreach ($menu as $category => $prods): ?>
            <div class="text-center">
                <h2 class="category-title"><?php echo htmlspecialchars($category); ?></h2>
            </div>
            <div class="row g-4">
                <?php foreach ($prods as $p): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 product-card">
                            <div class="product-img-container">
                                <?php if ($p['image']): ?>
                                    <img src="<?php echo $p['image']; ?>" class="product-img" alt="<?php echo htmlspecialchars($p['name']); ?>">
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center h-100 text-muted bg-light">
                                        <i class="bi bi-image fs-1 opacity-25"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="position-absolute top-0 end-0 p-3">
                                    <span class="badge bg-white text-primary shadow-sm rounded-pill px-3 py-2 fw-bold">R$ <?php echo number_format($p['base_price'], 2, ',', '.'); ?></span>
                                </div>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title fw-bold mb-2"><?php echo htmlspecialchars($p['name']); ?></h5>
                                <p class="card-text text-muted small flex-grow-1"><?php echo htmlspecialchars($p['description']); ?></p>
                                <div class="mt-3">
                                    <button class="btn btn-add w-100 py-2" onclick='openProductModal(<?php echo json_encode($p); ?>)'>
                                        Personalizar <i class="bi bi-magic ms-2"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </main>

    <div class="floating-cart d-md-none">
        <button class="btn-floating" data-bs-toggle="modal" data-bs-target="#cartModal">
            <i class="bi bi-cart3"></i>
            <span class="cart-badge" id="cart-count-float">0</span>
        </button>
    </div>

    <footer>
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4 text-center text-lg-start">
                    <?php if ($logo_path && file_exists($logo_path)): ?>
                        <img src="<?php echo $logo_path; ?>" class="footer-logo" alt="Logo">
                    <?php else: ?>
                        <h3 class="fw-bold mb-3">AÇAÍ <span class="text-warning">DELIVERY</span></h3>
                    <?php endif; ?>
                    <p class="opacity-75">Levando o melhor sabor da fruta diretamente para sua casa com rapidez e qualidade premium.</p>
                    <div class="social-links mt-4">
                        <a href="<?php echo $site_facebook; ?>" target="_blank"><i class="bi bi-facebook"></i></a>
                        <a href="<?php echo $site_instagram; ?>" target="_blank"><i class="bi bi-instagram"></i></a>
                        <a href="https://wa.me/<?php echo $site_whatsapp; ?>" target="_blank"><i class="bi bi-whatsapp"></i></a>
                    </div>
                </div>
                <div class="col-lg-4 text-center">
                    <h5 class="fw-bold mb-4">Horário de Funcionamento</h5>
                    <p class="mb-2"><i class="bi bi-clock text-warning me-2"></i> <?php echo htmlspecialchars($opening_hours); ?></p>
                    <p class="small text-warning mt-3">*Consulte taxa de entrega para outras regiões</p>
                </div>
                <div class="col-lg-4 text-center text-lg-end">
                    <h5 class="fw-bold mb-4">Fale Conosco</h5>
                    <div class="contact-info">
                        <p class="mb-2"><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($site_address); ?></p>
                        <p class="mb-2"><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($site_phone); ?></p>
                        <p class="mb-2"><i class="bi bi-whatsapp"></i> <?php echo htmlspecialchars($site_phone); ?></p>
                    </div>
                </div>
            </div>
            <hr class="my-5 opacity-25">
            <div class="text-center small opacity-50">
                &copy; <?php echo date('Y'); ?> Açaí Delivery. Todos os direitos reservados. Desenvolvido por Rodrigo Marchi Gonella
            </div>
        </div>
    </footer>

    <!-- Modal de Customização do Produto -->
    <div class="modal fade" id="productCustomModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow-lg">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalProductName"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="productForm">
                        <input type="hidden" id="modalProductId">
                        <input type="hidden" id="modalBasePrice">
                        
                        <div class="mb-4 text-center" id="modalProductImgContainer" style="display:none;">
                            <img id="modalProductImg" src="" class="img-fluid rounded-4 shadow-sm" style="max-height: 200px; width: 100%; object-fit: cover;">
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-primary"><i class="bi bi-rulers me-2"></i>Escolha o Tamanho:</label>
                            <div id="sizesContainer" class="mt-2">
                                <!-- Preenchido via JS -->
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-primary"><i class="bi bi-droplet me-2"></i>Escolha o Sabor:</label>
                            <select class="form-select rounded-pill" name="flavor" id="flavorSelect" required>
                                <option value="">Selecione um sabor...</option>
                                <!-- Preenchido via JS -->
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-primary"><i class="bi bi-plus-circle me-2"></i>Adicionais (Opcional):</label>
                            <div class="row g-2 mt-1">
                                <?php foreach ($addons as $a): ?>
                                    <div class="col-6">
                                        <div class="form-check p-2 border rounded-3 h-100 transition-all addon-check">
                                            <input class="form-check-input ms-1" type="checkbox" name="addons[]" value="<?php echo $a['id']; ?>" 
                                                   data-name="<?php echo htmlspecialchars($a['name']); ?>" data-price="<?php echo $a['price']; ?>" id="addon-<?php echo $a['id']; ?>">
                                            <label class="form-check-label ms-4 small fw-medium" for="addon-<?php echo $a['id']; ?>">
                                                <?php echo htmlspecialchars($a['name']); ?><br>
                                                <span class="text-primary">+ R$ <?php echo number_format($a['price'], 2, ',', '.'); ?></span>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-primary w-100 py-3 rounded-pill fw-bold shadow" onclick="addToCart()">
                        ADICIONAR AO CARRINHO <i class="bi bi-cart-plus ms-2"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal do Carrinho -->
    <div class="modal fade" id="cartModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content shadow-lg">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-cart3 me-2"></i>Seu Carrinho</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="cart-items" class="mb-4"></div>
                    
                    <div class="bg-light p-4 rounded-4 mt-4">
                        <h6 class="fw-bold mb-3 text-primary"><i class="bi bi-truck me-2"></i>Dados para Entrega</h6>
                        <form id="checkoutForm">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Seu Nome</label>
                                    <input type="text" id="cust_name" class="form-control rounded-pill" placeholder="Como podemos te chamar?" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Seu WhatsApp</label>
                                    <input type="tel" id="cust_phone" class="form-control rounded-pill" placeholder="(00) 00000-0000" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Endereço Completo</label>
                                    <textarea id="cust_address" class="form-control rounded-4" rows="2" placeholder="Rua, número, bairro e ponto de referência" required></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Forma de Pagamento</label>
                                    <select id="payment_method" class="form-select rounded-pill" required>
                                        <option value="Dinheiro">Dinheiro (Levar troco?)</option>
                                        <option value="Cartão (Maquininha)">Cartão (Maquininha)</option>
                                        <option value="Pix">Pix (Pagamento na entrega)</option>
                                    </select>
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <div class="bg-white p-3 rounded-pill border w-100 text-center">
                                        <span class="text-muted small d-block">Total do Pedido</span>
                                        <span class="h4 mb-0 text-primary fw-bold">R$ <span id="cart-total">0,00</span></span>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-success w-100 py-3 rounded-pill fw-bold shadow-sm" onclick="finishOrder()">
                        <i class="bi bi-whatsapp me-2"></i> FINALIZAR PEDIDO NO WHATSAPP
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let cart = [];
        const productCustomModal = new bootstrap.Modal(document.getElementById('productCustomModal'));
        const cartModal = new bootstrap.Modal(document.getElementById('cartModal'));
        const whatsappNumber = "<?php echo $site_whatsapp; ?>";

        function openProductModal(product) {
            document.getElementById('modalProductName').innerText = product.name;
            document.getElementById('modalProductId').value = product.id;
            document.getElementById('modalBasePrice').value = product.base_price;
            document.getElementById('productForm').reset();

            const imgContainer = document.getElementById('modalProductImgContainer');
            const img = document.getElementById('modalProductImg');
            if (product.image) {
                img.src = product.image;
                imgContainer.style.display = 'block';
            } else {
                imgContainer.style.display = 'none';
            }

            const sizesContainer = document.getElementById('sizesContainer');
            sizesContainer.innerHTML = '';
            if (product.available_sizes.length > 0) {
                product.available_sizes.forEach(s => {
                    sizesContainer.innerHTML += `
                        <div class="form-check border p-3 rounded-3 mb-2 transition-all size-option">
                            <input class="form-check-input ms-1" type="radio" name="size" value="${s.id}" 
                                   data-name="${s.name}" data-price="${s.price_adjustment}" id="size-${s.id}" required>
                            <label class="form-check-label ms-4 fw-medium w-100" for="size-${s.id}">
                                ${s.name} <span class="float-end text-primary">+ R$ ${parseFloat(s.price_adjustment).toLocaleString('pt-BR', {minimumFractionDigits: 2})}</span>
                            </label>
                        </div>
                    `;
                });
            } else {
                sizesContainer.innerHTML = '<p class="text-muted small">Nenhum tamanho disponível para este produto.</p>';
            }

            const flavorSelect = document.getElementById('flavorSelect');
            flavorSelect.innerHTML = '<option value="">Selecione um sabor...</option>';
            if (product.available_flavors.length > 0) {
                product.available_flavors.forEach(f => {
                    flavorSelect.innerHTML += `<option value="${f.id}">${f.name}</option>`;
                });
            } else {
                flavorSelect.innerHTML = '<option value="">Nenhum sabor disponível</option>';
            }

            productCustomModal.show();
        }

        function addToCart() {
            const form = document.getElementById('productForm');
            const sizeInput = form.querySelector('input[name="size"]:checked');
            const flavorInput = form.querySelector('select[name="flavor"]');
            
            if (!sizeInput || !flavorInput.value) {
                alert('Por favor, selecione o tamanho e o sabor.');
                return;
            }

            const addons = [];
            let addonsPrice = 0;
            form.querySelectorAll('input[name="addons[]"]:checked').forEach(cb => {
                addons.push(cb.dataset.name);
                addonsPrice += parseFloat(cb.dataset.price);
            });

            const item = {
                id: document.getElementById('modalProductId').value,
                name: document.getElementById('modalProductName').innerText,
                sizeId: sizeInput.value,
                sizeName: sizeInput.dataset.name,
                flavorId: flavorInput.value,
                flavorName: flavorInput.options[flavorInput.selectedIndex].text,
                addons: addons,
                price: parseFloat(document.getElementById('modalBasePrice').value) + parseFloat(sizeInput.dataset.price) + addonsPrice
            };

            cart.push(item);
            updateCartUI();
            productCustomModal.hide();
            
            // Feedback visual
            const toast = document.createElement('div');
            toast.className = 'position-fixed bottom-0 start-50 translate-middle-x mb-4 bg-dark text-white px-4 py-2 rounded-pill shadow-lg';
            toast.style.zIndex = '2000';
            toast.innerHTML = '<i class="bi bi-check-circle-fill text-success me-2"></i> Adicionado ao carrinho!';
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 2000);
        }

        function updateCartUI() {
            const countNav = document.getElementById('cart-count-nav');
            const countFloat = document.getElementById('cart-count-float');
            if(countNav) countNav.innerText = cart.length;
            if(countFloat) countFloat.innerText = cart.length;

            const container = document.getElementById('cart-items');
            let html = '';
            let total = 0;

            cart.forEach((item, index) => {
                total += item.price;
                html += `
                    <div class="d-flex justify-content-between align-items-center mb-3 p-3 bg-white border rounded-4 shadow-sm">
                        <div class="flex-grow-1">
                            <h6 class="mb-1 fw-bold text-dark">${item.name} <span class="badge bg-light text-primary border ms-1">${item.sizeName}</span></h6>
                            <div class="small text-muted">
                                <span class="d-block"><i class="bi bi-droplet me-1"></i> Sabor: ${item.flavorName}</span>
                                ${item.addons.length ? '<span class="d-block"><i class="bi bi-plus-circle me-1"></i> Adicionais: ' + item.addons.join(', ') + '</span>' : ''}
                            </div>
                        </div>
                        <div class="text-end ms-3">
                            <div class="fw-bold text-primary mb-1">R$ ${item.price.toFixed(2).replace('.', ',')}</div>
                            <button class="btn btn-sm btn-light text-danger rounded-pill px-3" onclick="removeFromCart(${index})">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
            });

            if (cart.length === 0) {
                html = `
                    <div class="text-center py-5">
                        <i class="bi bi-cart-x fs-1 text-muted opacity-25"></i>
                        <p class="text-muted mt-2">Seu carrinho está vazio.</p>
                    </div>
                `;
            }
            
            container.innerHTML = html;
            document.getElementById('cart-total').innerText = total.toFixed(2).replace('.', ',');
        }

        function removeFromCart(index) {
            cart.splice(index, 1);
            updateCartUI();
        }

        function finishOrder() {
            if (cart.length === 0) { alert('Seu carrinho está vazio!'); return; }
            
            const name = document.getElementById('cust_name').value;
            const phone = document.getElementById('cust_phone').value;
            const address = document.getElementById('cust_address').value;
            const payment = document.getElementById('payment_method').value;

            if (!name || !phone || !address) { alert('Preencha todos os dados de entrega!'); return; }

            const orderData = {
                customer_name: name,
                customer_phone: phone,
                address: address,
                payment_method: payment,
                items: cart,
                total: cart.reduce((sum, item) => sum + item.price, 0)
            };

            fetch('process_order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(orderData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    let msg = `*🥤 NOVO PEDIDO - AÇAÍ DELIVERY*\n`;
                    msg += `------------------------------------------\n`;
                    msg += `*👤 Cliente:* ${name}\n`;
                    msg += `*📱 WhatsApp:* ${phone}\n`;
                    msg += `*📍 Endereço:* ${address}\n`;
                    msg += `*💳 Pagamento:* ${payment}\n`;
                    msg += `------------------------------------------\n\n`;
                    msg += `*🛒 ITENS DO PEDIDO:*\n`;
                    
                    cart.forEach(item => {
                        msg += `✅ *${item.name}* (${item.sizeName})\n`;
                        msg += `   • Sabor: ${item.flavorName}\n`;
                        if (item.addons.length) msg += `   • Adicionais: ${item.addons.join(', ')}\n`;
                        msg += `   • Valor: R$ ${item.price.toFixed(2).replace('.', ',')}\n\n`;
                    });
                    
                    msg += `------------------------------------------\n`;
                    msg += `*💰 TOTAL: R$ ${orderData.total.toFixed(2).replace('.', ',')}*`;
                    
                    const whatsappUrl = `https://api.whatsapp.com/send?phone=${whatsappNumber}&text=${encodeURIComponent(msg)}`;
                    window.open(whatsappUrl, '_blank');
                    
                    cart = [];
                    updateCartUI();
                    cartModal.hide();
                    alert('Pedido enviado com sucesso! Você será redirecionado para o WhatsApp.');
                } else {
                    alert('Erro ao processar pedido: ' + data.message);
                }
            });
        }
    </script>
</body>
</html>
