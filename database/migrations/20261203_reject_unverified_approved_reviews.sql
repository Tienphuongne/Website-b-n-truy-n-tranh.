UPDATE reviews r
INNER JOIN users u ON u.id = r.user_id
SET r.status = 'rejected'
WHERE r.status = 'approved'
  AND NOT EXISTS (
      SELECT 1
      FROM orders o
      INNER JOIN order_details od ON od.order_id = o.id
      WHERE od.product_id = r.product_id
        AND o.status = 'completed'
        AND (o.user_id = r.user_id
             OR (o.user_id IS NULL AND LOWER(o.email) = LOWER(u.email)))
  );
