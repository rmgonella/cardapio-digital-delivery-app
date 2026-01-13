-- Tabela de relacionamento entre Produtos e Tamanhos
CREATE TABLE IF NOT EXISTS product_sizes (
    product_id INT,
    size_id INT,
    PRIMARY KEY (product_id, size_id),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (size_id) REFERENCES sizes(id) ON DELETE CASCADE
);

-- Tabela de relacionamento entre Produtos e Sabores
CREATE TABLE IF NOT EXISTS product_flavors (
    product_id INT,
    flavor_id INT,
    PRIMARY KEY (product_id, flavor_id),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (flavor_id) REFERENCES flavors(id) ON DELETE CASCADE
);
