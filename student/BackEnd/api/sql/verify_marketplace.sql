-- SQL checks for ad purchases
SELECT id, item_id, duration_days, amount, marketing_share, school_share, marketing_account, school_account, buyer_id, paid, transaction_id, created_at FROM ad_purchases ORDER BY created_at DESC LIMIT 50;

-- Check items
SELECT id, title, price, description, created_at FROM market_items ORDER BY created_at DESC LIMIT 50;

-- Count unpaid
SELECT COUNT(*) AS unpaid_count FROM ad_purchases WHERE paid = 0;

-- Example: show purchases with buyer names
SELECT a.id, COALESCE(mi.title,'') as item_title, a.amount, a.marketing_share, a.school_share, a.paid, a.transaction_id, a.created_at, u.id as buyer_id, u.first_name, u.last_name
FROM ad_purchases a
LEFT JOIN market_items mi ON a.item_id = mi.id
LEFT JOIN users u ON a.buyer_id = u.id
ORDER BY a.created_at DESC LIMIT 100;
