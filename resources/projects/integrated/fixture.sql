BEGIN;
INSERT INTO roles VALUES(1,'administrator'),(2,'employee');
-- Accounts are disabled fixture rows. Implement login in your separate project.
INSERT INTO users VALUES(1,1,'demo-admin@example.invalid','!'),(2,2,'demo-clerk@example.invalid','!');
INSERT INTO customers VALUES(1,'D01','Fictional shop'),(2,'T02','Example cafe');
INSERT INTO categories VALUES(1,'Supplies');
INSERT INTO suppliers VALUES(1,'Sample supply',7);
INSERT INTO products VALUES(1,'A','Refill',1,1,6000,10000,5),(2,'B','Notebook',1,1,500,1500,2);
INSERT INTO inventory_transactions VALUES(1,1,1,10,'opening','A-start','2026-01-01'),(2,2,1,4,'opening','B-start','2026-01-01');
INSERT INTO orders VALUES(1,1,2,'2026-01-02','001');
INSERT INTO order_items(order_id,product_id,units,unit_cost,list_price,discount_bps) VALUES(1,1,3,6000,10000,1000);
INSERT INTO inventory_transactions VALUES(3,1,2,-3,'sale','001-A','2026-01-02');
INSERT INTO payments VALUES(1,1,27000,'P-1','2026-01-02');
INSERT INTO sales_returns VALUES(1,1,1,1,'2026-01-03','R-1');
INSERT INTO inventory_transactions VALUES(4,1,2,1,'return','R-1','2026-01-03');
INSERT INTO payments VALUES(2,1,-9000,'RP-1','2026-01-03');
COMMIT;
