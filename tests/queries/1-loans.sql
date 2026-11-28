-- Made-up sample: books on loan this year
SELECT
    CONCAT(b.last_name, ', ', b.first_name) AS Borrower,
    GROUP_CONCAT(l.title SEPARATOR " --- ") AS "Titles #",
--  b.phone AS Phone,
    CASE WHEN l.code LIKE 'REF-%' THEN 'Reference' ELSE 'Lending' END AS Kind
FROM abc_borrowers AS b
    INNER JOIN abc_loans AS l ON l.borrower_id = b.id
WHERE l.code LIKE concat("LOAN-", right(year(curdate()), 2))
GROUP BY Borrower
ORDER BY Borrower
;
