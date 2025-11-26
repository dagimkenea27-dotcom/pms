CREATE TABLE sales (
    id SERIAL PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    quantity INTEGER NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    customer_name VARCHAR(255),
    FOREIGN KEY (product_id) REFERENCES in_house_products(id)
);
