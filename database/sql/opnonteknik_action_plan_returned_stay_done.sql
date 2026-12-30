-- db_opsys (pgsql7). One-time: dates reopened by the old Revise / Reject rule go back to Done.
UPDATE tr_action_plan_date d
SET status = 'D', done_date = x.done_date, done_remark = x.remark, doc_no = x.doc_no
FROM tr_action_plan_doc x
WHERE x.date_id = d.id AND d.status = 'O' AND x.status IN ('D', 'R')
  AND x.id = (SELECT max(id) FROM tr_action_plan_doc WHERE date_id = d.id);
