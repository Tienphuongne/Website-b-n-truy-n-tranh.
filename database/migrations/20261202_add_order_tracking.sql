ALTER TABLE orders
    ADD COLUMN shipping_carrier VARCHAR(100) NULL AFTER shipping_method,
    ADD COLUMN tracking_code VARCHAR(120) NULL AFTER shipping_carrier;
