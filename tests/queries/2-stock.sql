/* Made-up sample: stock on hand */
SELECT i.name AS `Item name`, SUM(i.quantity) AS Qty, FORMAT(SUM(i.price), 2) AS Amount
FROM abc_items AS i -- one row per delivery
GROUP BY i.name;
