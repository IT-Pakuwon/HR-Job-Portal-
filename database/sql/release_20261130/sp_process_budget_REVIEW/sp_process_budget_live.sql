-- BACKUP of the LIVE sp_process_budget (from db_purchasing_app, 2026-11-30). Run it to restore the old version.
CREATE OR REPLACE PROCEDURE public.sp_process_budget(IN p_doctype character varying, IN p_docid character varying, IN p_cpny_id character varying, IN p_activity character varying, IN p_user character varying)
 LANGUAGE plpgsql
AS $procedure$
DECLARE
    rec            RECORD;
    v_year         INT;
    v_month        INT;
    v_budget_amt   NUMERIC(18,2);
		v_remaining    NUMERIC(18,2);
    v_sign_reserve INT;
    v_sign_used    INT;
		v_direction			VARCHAR;
		v_increase		 VARCHAR;
		v_decrease		VARCHAR;
    v_lock_key     BIGINT;
		
BEGIN
    ------------------------------------------------------------------
    -- NORMALISASI INPUT
    ------------------------------------------------------------------
    p_doctype  := upper(p_doctype);
    p_activity := initcap(lower(p_activity)); -- Submit, Reject, Revise, Cancel, Completed
		
		v_increase = 'Increase';
		v_decrease = 'Decrease';

    ------------------------------------------------------------------
    -- PROTEKSI RECORD
    ------------------------------------------------------------------
    ------------------------------------------------------------------
    -- 1) PROTEKSI CONCURRENT (DOUBLE CLICK REQUEST BARANGAN)
    -- lock scope: per (doctype|docid|activity) selama transaksi berjalan
    ------------------------------------------------------------------
    v_lock_key := hashtext(p_doctype || '|' || p_docid || '|' || p_activity);

    IF NOT pg_try_advisory_xact_lock(v_lock_key) THEN
        RAISE NOTICE 'sp_process_budget: proses lain sedang berjalan (doctype=%, docid=%, activity=%)',
            p_doctype, p_docid, p_activity;
        RETURN;
    END IF;

    ------------------------------------------------------------------
    -- 2) PROTEKSI "DUPLICATE RETRY" DALAM 10 MENIT
    -- Jika ada log tr_budget untuk (doctype, refnbr, activity) dalam 10 menit terakhir -> RETURN
    ------------------------------------------------------------------
    IF EXISTS (
        SELECT 1
        FROM tr_budget
        WHERE doctype = p_doctype
          AND refnbr  = p_docid
          AND transaction_source = p_activity
          AND created_at >= (NOW() - INTERVAL '1 minutes')
          AND COALESCE(status,'A') = 'A'
    ) THEN
        RAISE NOTICE 'sp_process_budget: duplicate call within 10 minutes (doctype=%, docid=%, activity=%)',
            p_doctype, p_docid, p_activity;
        RETURN;
    END IF;

    ------------------------------------------------------------------
    -- CS (Submit / Reject / Revise)
    ------------------------------------------------------------------
    IF p_doctype = 'CS' THEN

        IF p_activity = 'Submit' THEN
            v_sign_reserve := 1;          -- add reserve
						v_direction = 'Increase';
        ELSIF p_activity IN ('Reject','Revise') THEN
            v_sign_reserve := -1;         -- min reserve
						v_direction = 'Decrease';
				ELSE
            RAISE NOTICE 'CS activity % tidak diproses', p_activity;
            RETURN;
        END IF;
		
        ------------------------------------------------------------------
        -- LOOP CS DETAIL (GROUP BY BUDGET KEY + JOIN MASTER BUDGET)
        ------------------------------------------------------------------
        FOR rec IN
            SELECT
                d.csid,
                d.sppbjktid,
                d.budget_perpost,
                d.budget_cpny_id,
                d.budget_business_unit_id,
                d.budget_department_fin_id,
                d.budget_account_id,
                d.budget_activity_id,
                d.budget_activity_descr,
                SUM(
                    CASE
                        WHEN d.vendor1selected THEN d.vendortotalprice1
                        WHEN d.vendor2selected THEN d.vendortotalprice2
                        WHEN d.vendor3selected THEN d.vendortotalprice3
                        WHEN d.vendor4selected THEN d.vendortotalprice4
                        WHEN d.vendor5selected THEN d.vendortotalprice5
                        WHEN d.vendor6selected THEN d.vendortotalprice6
                        ELSE 0
                    END
                ) AS base_amount,
								
                COALESCE(mb.totalbudget,0)     AS totalbudget,
                COALESCE(mb.totalbudget_add,0) AS totalbudget_add,
                COALESCE(mb.total_reserve,0)   AS total_reserve,
                COALESCE(mb.total_used,0)      AS total_used
            FROM tr_cs_detail d
								LEFT JOIN ms_budget mb
                   ON  mb.perpost           = d.budget_perpost
                   AND mb.cpny_id           = d.budget_cpny_id
                   AND mb.business_unit_id  = d.budget_business_unit_id
                   AND mb.department_fin_id = d.budget_department_fin_id
                   AND mb.account_id        = d.budget_account_id
                   AND mb.activity_id       = d.budget_activity_id
                   AND mb.activity_descr       = d.budget_activity_descr
									 AND mb.status       = 'C'
            WHERE d.csid = p_docid and d.budget_cpny_id = p_cpny_id
              AND (
                     d.vendor1selected IS TRUE
                  OR d.vendor2selected IS TRUE
                  OR d.vendor3selected IS TRUE
                  OR d.vendor4selected IS TRUE
                  OR d.vendor5selected IS TRUE
                  OR d.vendor6selected IS TRUE
              )
            GROUP BY
                d.csid,
                d.sppbjktid,
                d.budget_perpost,
                d.budget_cpny_id,
                d.budget_business_unit_id,
                d.budget_department_fin_id,
                d.budget_account_id,
                d.budget_activity_id,
                d.budget_activity_descr,
								mb.totalbudget,
                mb.totalbudget_add,
                mb.total_reserve,
                mb.total_used
        LOOP
--             v_budget_amt := COALESCE(rec.base_amount,0) * v_sign_reserve;
--             IF v_budget_amt = 0 THEN
--                 CONTINUE;
--             END IF;
            -- base_amount dari SUM selalu positif
            IF COALESCE(rec.base_amount,0) = 0 THEN
                CONTINUE;
            END IF;
						
						------------------------------------------------------------------
            -- VALIDASI IM BUDGET (CONDITION CS SUBMIT)
            ------------------------------------------------------------------
            IF p_activity = 'Submit' THEN
                v_remaining :=
                    (rec.totalbudget + rec.totalbudget_add)
                    - rec.total_reserve
                    - rec.total_used;

                -- jika master budget tidak ketemu -> dianggap tidak cukup
                -- (karena LEFT JOIN => nilai 0 semua => remaining 0 => otomatis fail jika base_amount > 0)
                IF rec.base_amount > v_remaining THEN
                    UPDATE tr_cs
                    SET flag_imbudget = TRUE,
                        updated_by    = p_user,
                        updated_at    = NOW()
                    WHERE csid = p_docid
                      AND COALESCE(flag_imbudget, FALSE) = FALSE;

                    RAISE NOTICE
                        'CS Submit budget insufficient: CS=% perpost=% acc=% act=% need=% remaining=%',
                        p_docid,
                        rec.budget_perpost,
                        rec.budget_account_id,
                        rec.budget_activity_id,
                        rec.base_amount,
                        v_remaining;

                END IF;
            END IF;
						
						------------------------------------------------------------------
            -- PROSES RESERVE (Submit) / UNRESERVE (Revise / Reject)
            ------------------------------------------------------------------
						v_budget_amt := rec.base_amount * v_sign_reserve;
            IF v_budget_amt = 0 THEN
                CONTINUE;
            END IF;

						v_year  := EXTRACT(YEAR  FROM NOW())::INT;
						v_month := EXTRACT(MONTH FROM NOW())::INT;

            -- LOG ke tr_budget (1 row per budget code)
            INSERT INTO tr_budget (
                refnbr,
                doctype,
                submitdate,
                spbid,
                issueid,
                sppbjktid,
                csid,
                ponbr,
                perpost_year,
                perpost_month,
                cpny_id,
                business_unit_id,
                department_fin_id,
                account_id,
                activity_id,
                activity_descr,
								-- ------------------------------------------------
								budget_flow, 
								transaction_source,
								budget_direction,
								-- ------------------------------------------------
                budget_amount,
                status,
                created_by,
                created_at
            ) VALUES (
                rec.csid,
                'CS',
                CURRENT_DATE,
                NULL,
                NULL,
                rec.sppbjktid,
                rec.csid,
                NULL,
                v_year,
                v_month,
                rec.budget_cpny_id,
                rec.budget_business_unit_id,
                rec.budget_department_fin_id,
                rec.budget_account_id,
                rec.budget_activity_id,
                rec.budget_activity_descr,
								'Reserve',
                p_activity,      -- Submit / Reject / Revise
                v_direction,
								v_budget_amt,
                'A',
                p_user,
                NOW()
            );

            -- UPDATE ms_budget (reserve aggregated per budget)
            UPDATE ms_budget mb
            SET
                total_reserve     = COALESCE(mb.total_reserve, 0) + v_budget_amt,
                period01_reserve  = COALESCE(mb.period01_reserve, 0)
                                    + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                period02_reserve  = COALESCE(mb.period02_reserve, 0)
                                    + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                period03_reserve  = COALESCE(mb.period03_reserve, 0)
                                    + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                period04_reserve  = COALESCE(mb.period04_reserve, 0)
                                    + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                period05_reserve  = COALESCE(mb.period05_reserve, 0)
                                    + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                period06_reserve  = COALESCE(mb.period06_reserve, 0)
                                    + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                period07_reserve  = COALESCE(mb.period07_reserve, 0)
                                    + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                period08_reserve  = COALESCE(mb.period08_reserve, 0)
                                    + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                period09_reserve  = COALESCE(mb.period09_reserve, 0)
                                    + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                period10_reserve  = COALESCE(mb.period10_reserve, 0)
                                    + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                period11_reserve  = COALESCE(mb.period11_reserve, 0)
                                    + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                period12_reserve  = COALESCE(mb.period12_reserve, 0)
                                    + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                updated_by        = p_user,
                updated_at        = NOW()
            WHERE mb.perpost           = rec.budget_perpost
              AND mb.cpny_id           = rec.budget_cpny_id
              AND mb.business_unit_id  = rec.budget_business_unit_id
              AND mb.department_fin_id = rec.budget_department_fin_id
              AND mb.account_id        = rec.budget_account_id
              AND mb.activity_id       = rec.budget_activity_id
              AND mb.activity_descr       = rec.budget_activity_descr
							AND mb.status = 'C';

        END LOOP;

        RETURN;
    END IF; -- end CS

		------------------------------------------------------------------
		-- PO PO PO PO PO PO PO PO PO PO PO PO PO PO PO PO PO PO PO PO 
		------------------------------------------------------------------		
				------------------------------------------------------------------
		-- PO (Submit / Cancel / Reject / Completed / Reuse)
		-- CARA A: remaining_qty = qty - qty_received - qty_completed
		------------------------------------------------------------------
		IF p_doctype = 'PO' THEN
				IF p_activity NOT IN ('Submit','Cancel','Completed','Reuse') THEN
						RAISE NOTICE 'PO activity % tidak diproses', p_activity;
						RETURN;
				END IF;

				FOR rec IN
						SELECT
								d.ponbr,
								d.csid,
								d.sppbjktid,
								d.budget_perpost,
								d.budget_cpny_id,
								d.budget_business_unit_id,
								d.budget_department_fin_id,
								d.budget_account_id,
								d.budget_activity_id,
								d.budget_activity_descr,

								SUM(COALESCE(d.totalcost,0)) AS submit_amount,

								-- remaining_amount proporsional dari totalcost
								-- SUM(
								--     CASE
								--        WHEN COALESCE(d.qty,0) <= 0 THEN 0
								--        ELSE
								--            COALESCE(d.totalcost,0)
								--            * GREATEST(COALESCE(d.qty,0) - COALESCE(d.qty_received,0) - COALESCE(d.qty_completed,0), 0)
								--            / COALESCE(d.qty,1)
								--    END
								-- ) AS remaining_amount
										SUM(
												CASE
														WHEN COALESCE(d.qty,0) <= 0 THEN 0
														ELSE
																COALESCE(d.totalcost,0)
																* GREATEST(
																			COALESCE(d.qty,0) + COALESCE(d.qty_return,0) - COALESCE(d.qty_received,0) - COALESCE(d.qty_completed,0), 0)
																/ COALESCE(d.qty,1)
												END
										) AS remaining_amount
						FROM tr_po_detail d
						WHERE d.ponbr = p_docid and d.budget_cpny_id = p_cpny_id
						GROUP BY
								d.ponbr, d.csid, d.sppbjktid,
								d.budget_perpost,
								d.budget_cpny_id, d.budget_business_unit_id, d.budget_department_fin_id,
								d.budget_account_id, d.budget_activity_id, d.budget_activity_descr
				LOOP

						v_year  := EXTRACT(YEAR  FROM CURRENT_DATE)::INT;
						v_month := EXTRACT(MONTH FROM CURRENT_DATE)::INT;

						------------------------------------------------------------------
						-- 1) PO SUBMIT: USED +full, RESERVE -full
						------------------------------------------------------------------
						IF p_activity = 'Submit' THEN

								-- USED +
								v_budget_amt := COALESCE(rec.submit_amount,0);
								IF v_budget_amt <> 0 THEN
										INSERT INTO tr_budget (
												refnbr, doctype, submitdate,
												spbid, issueid, sppbjktid, csid, ponbr,
												perpost_year, perpost_month,
												cpny_id, business_unit_id, department_fin_id, account_id, activity_id, activity_descr,
												budget_flow, transaction_source, budget_direction,
												budget_amount,
												status, created_by, created_at
										) VALUES (
												rec.ponbr, 'PO', CURRENT_DATE,
												NULL, NULL, rec.sppbjktid, rec.csid, rec.ponbr,
												v_year, v_month,
												rec.budget_cpny_id, rec.budget_business_unit_id, rec.budget_department_fin_id,
												rec.budget_account_id, rec.budget_activity_id, rec.budget_activity_descr,
												'Used', 'Submit', v_increase,
												v_budget_amt,
												'A', p_user, NOW()
										);

										UPDATE ms_budget mb
										SET
												total_used     = COALESCE(mb.total_used, 0) + v_budget_amt,
												period01_used  = COALESCE(mb.period01_used, 0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
												period02_used  = COALESCE(mb.period02_used, 0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
												period03_used  = COALESCE(mb.period03_used, 0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
												period04_used  = COALESCE(mb.period04_used, 0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
												period05_used  = COALESCE(mb.period05_used, 0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
												period06_used  = COALESCE(mb.period06_used, 0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
												period07_used  = COALESCE(mb.period07_used, 0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
												period08_used  = COALESCE(mb.period08_used, 0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
												period09_used  = COALESCE(mb.period09_used, 0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
												period10_used  = COALESCE(mb.period10_used, 0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
												period11_used  = COALESCE(mb.period11_used, 0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
												period12_used  = COALESCE(mb.period12_used, 0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
												updated_by     = p_user,
												updated_at     = NOW()
										WHERE mb.perpost           = rec.budget_perpost
											AND mb.cpny_id           = rec.budget_cpny_id
											AND mb.business_unit_id  = rec.budget_business_unit_id
											AND mb.department_fin_id = rec.budget_department_fin_id
											AND mb.account_id        = rec.budget_account_id
											AND mb.activity_id       = rec.budget_activity_id
											AND mb.activity_descr    = rec.budget_activity_descr
											AND mb.status = 'C';
								END IF;

								-- RESERVE - (release)
								v_budget_amt := -COALESCE(rec.submit_amount,0);
								IF v_budget_amt <> 0 THEN
										INSERT INTO tr_budget (
												refnbr, doctype, submitdate,
												spbid, issueid, sppbjktid, csid, ponbr,
												perpost_year, perpost_month,
												cpny_id, business_unit_id, department_fin_id, account_id, activity_id, activity_descr,
												budget_flow, transaction_source, budget_direction,
												budget_amount,
												status, created_by, created_at
										) VALUES (
												rec.ponbr, 'PO', CURRENT_DATE,
												NULL, NULL, rec.sppbjktid, rec.csid, rec.ponbr,
												v_year, v_month,
												rec.budget_cpny_id, rec.budget_business_unit_id, rec.budget_department_fin_id,
												rec.budget_account_id, rec.budget_activity_id, rec.budget_activity_descr,
												'Reserve', 'Submit (release reserve)', v_decrease,
												v_budget_amt,
												'A', p_user, NOW()
										);

										UPDATE ms_budget mb
										SET
												total_reserve     = COALESCE(mb.total_reserve, 0) + v_budget_amt,
												period01_reserve  = COALESCE(mb.period01_reserve, 0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
												period02_reserve  = COALESCE(mb.period02_reserve, 0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
												period03_reserve  = COALESCE(mb.period03_reserve, 0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
												period04_reserve  = COALESCE(mb.period04_reserve, 0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
												period05_reserve  = COALESCE(mb.period05_reserve, 0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
												period06_reserve  = COALESCE(mb.period06_reserve, 0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
												period07_reserve  = COALESCE(mb.period07_reserve, 0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
												period08_reserve  = COALESCE(mb.period08_reserve, 0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
												period09_reserve  = COALESCE(mb.period09_reserve, 0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
												period10_reserve  = COALESCE(mb.period10_reserve, 0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
												period11_reserve  = COALESCE(mb.period11_reserve, 0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
												period12_reserve  = COALESCE(mb.period12_reserve, 0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
												updated_by        = p_user,
												updated_at        = NOW()
										WHERE mb.perpost           = rec.budget_perpost
											AND mb.cpny_id           = rec.budget_cpny_id
											AND mb.business_unit_id  = rec.budget_business_unit_id
											AND mb.department_fin_id = rec.budget_department_fin_id
											AND mb.account_id        = rec.budget_account_id
											AND mb.activity_id       = rec.budget_activity_id
											AND mb.activity_descr    = rec.budget_activity_descr
											AND mb.status = 'C';
								END IF;

						ELSE
								------------------------------------------------------------------
								-- 2) Cancel/Reject/Completed/Reuse: USED -remaining
								------------------------------------------------------------------
								v_budget_amt := -COALESCE(rec.remaining_amount,0);
								IF v_budget_amt <> 0 THEN

										-- arah budget untuk USED selalu decrease di blok ini (nilai negatif)
										INSERT INTO tr_budget (
												refnbr, doctype, submitdate,
												spbid, issueid, sppbjktid, csid, ponbr,
												perpost_year, perpost_month,
												cpny_id, business_unit_id, department_fin_id, account_id, activity_id, activity_descr,
												budget_flow, transaction_source, budget_direction,
												budget_amount,
												status, created_by, created_at
										) VALUES (
												rec.ponbr, 'PO', CURRENT_DATE,
												NULL, NULL, rec.sppbjktid, rec.csid, rec.ponbr,
												v_year, v_month,
												rec.budget_cpny_id, rec.budget_business_unit_id, rec.budget_department_fin_id,
												rec.budget_account_id, rec.budget_activity_id, rec.budget_activity_descr,
												'Used', p_activity, v_decrease,
												v_budget_amt,
												'A', p_user, NOW()
										);

										UPDATE ms_budget mb
										SET
												total_used     = COALESCE(mb.total_used, 0) + v_budget_amt,
												period01_used  = COALESCE(mb.period01_used, 0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
												period02_used  = COALESCE(mb.period02_used, 0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
												period03_used  = COALESCE(mb.period03_used, 0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
												period04_used  = COALESCE(mb.period04_used, 0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
												period05_used  = COALESCE(mb.period05_used, 0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
												period06_used  = COALESCE(mb.period06_used, 0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
												period07_used  = COALESCE(mb.period07_used, 0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
												period08_used  = COALESCE(mb.period08_used, 0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
												period09_used  = COALESCE(mb.period09_used, 0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
												period10_used  = COALESCE(mb.period10_used, 0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
												period11_used  = COALESCE(mb.period11_used, 0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
												period12_used  = COALESCE(mb.period12_used, 0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
												updated_by     = p_user,
												updated_at     = NOW()
										WHERE mb.perpost           = rec.budget_perpost
											AND mb.cpny_id           = rec.budget_cpny_id
											AND mb.business_unit_id  = rec.budget_business_unit_id
											AND mb.department_fin_id = rec.budget_department_fin_id
											AND mb.account_id        = rec.budget_account_id
											AND mb.activity_id       = rec.budget_activity_id
											AND mb.activity_descr    = rec.budget_activity_descr
											AND mb.status = 'C';
								END IF;

						END IF;

				END LOOP;

				RETURN;
		END IF; -- end PO

		------------------------------------------------------------------
		-- IM (Submit / Reject / Revise) - mirip CS
		-- BudgetFlow = IM
		-- update ms_budget => totalbudget_add & periodXX_budget_add
		------------------------------------------------------------------
		IF p_doctype = 'IM' THEN

				IF p_activity = 'Submit' THEN
						v_sign_reserve := 1;
						v_direction := 'Increase';
				ELSIF p_activity IN ('Reject','Revise') THEN
						v_sign_reserve := -1;
						v_direction := 'Decrease';
				ELSE
						RAISE NOTICE 'IM activity % tidak diproses', p_activity;
						RETURN;
				END IF;

				FOR rec IN
						SELECT
								d.imbudgetid,
								d.csid,
								d.sppbjktid,
								d.budget_perpost,
								d.budget_cpny_id,
								d.budget_business_unit_id,
								d.budget_department_fin_id,
								d.budget_account_id,
								d.budget_activity_id,
								d.budget_activity_descr,
								SUM(COALESCE(d.budget_requested,0)) AS base_amount
						FROM tr_imbudget_detail d
						WHERE d.imbudgetid = p_docid and d.budget_cpny_id = p_cpny_id
						GROUP BY
								d.imbudgetid,
								d.csid,
								d.sppbjktid,
								d.budget_perpost,
								d.budget_cpny_id,
								d.budget_business_unit_id,
								d.budget_department_fin_id,
								d.budget_account_id,
								d.budget_activity_id,
								d.budget_activity_descr
				LOOP
						IF COALESCE(rec.base_amount,0) = 0 THEN
								CONTINUE;
						END IF;

						v_budget_amt := rec.base_amount * v_sign_reserve;
						IF v_budget_amt = 0 THEN
								CONTINUE;
						END IF;

						v_year  := EXTRACT(YEAR  FROM NOW())::INT;
						v_month := EXTRACT(MONTH FROM NOW())::INT;

						-- log tr_budget
						INSERT INTO tr_budget (
								refnbr, doctype, submitdate,
								spbid, issueid, sppbjktid, csid, ponbr,
								perpost_year, perpost_month,
								cpny_id, business_unit_id, department_fin_id, account_id, activity_id, activity_descr,
								budget_flow, transaction_source, budget_direction,
								budget_amount,
								status, created_by, created_at
						) VALUES (
								rec.imbudgetid, 'IM', CURRENT_DATE,
								NULL, NULL, rec.sppbjktid, rec.csid, NULL,
								v_year, v_month,
								rec.budget_cpny_id, rec.budget_business_unit_id, rec.budget_department_fin_id,
								rec.budget_account_id, rec.budget_activity_id, rec.budget_activity_descr,
								'IM', p_activity, v_direction,
								v_budget_amt,
								'A', p_user, NOW()
						);

						-- update ms_budget (budget_add)
						UPDATE ms_budget mb
						SET
								totalbudget_add      = COALESCE(mb.totalbudget_add, 0) + v_budget_amt,
								period01_budget_add  = COALESCE(mb.period01_budget_add, 0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
								period02_budget_add  = COALESCE(mb.period02_budget_add, 0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
								period03_budget_add  = COALESCE(mb.period03_budget_add, 0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
								period04_budget_add  = COALESCE(mb.period04_budget_add, 0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
								period05_budget_add  = COALESCE(mb.period05_budget_add, 0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
								period06_budget_add  = COALESCE(mb.period06_budget_add, 0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
								period07_budget_add  = COALESCE(mb.period07_budget_add, 0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
								period08_budget_add  = COALESCE(mb.period08_budget_add, 0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
								period09_budget_add  = COALESCE(mb.period09_budget_add, 0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
								period10_budget_add  = COALESCE(mb.period10_budget_add, 0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
								period11_budget_add  = COALESCE(mb.period11_budget_add, 0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
								period12_budget_add  = COALESCE(mb.period12_budget_add, 0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
								updated_by           = p_user,
								updated_at           = NOW()
						WHERE mb.perpost           = rec.budget_perpost
							AND mb.cpny_id           = rec.budget_cpny_id
							AND mb.business_unit_id  = rec.budget_business_unit_id
							AND mb.department_fin_id = rec.budget_department_fin_id
							AND mb.account_id        = rec.budget_account_id
							AND mb.activity_id       = rec.budget_activity_id
							AND mb.activity_descr    = rec.budget_activity_descr
							AND mb.status = 'C';

				END LOOP;

				RETURN;
		END IF; -- end IM
		
		
		------------------------------------------------------------------
		-- RFP NON PURCHASE
		-- Submit                         : USED + amount_request_dpp
		-- Cancel / Reject / Revise /
		-- Completed / Reuse              : USED - amount_request_dpp
		------------------------------------------------------------------		
		IF p_doctype = 'RFP' THEN

				IF p_activity = 'Submit' THEN
						v_sign_used := 1;
						v_direction := v_increase; -- Increase
				ELSIF p_activity IN ('Reject','Revise') THEN
						v_sign_used := -1;
						v_direction := v_decrease; -- Decrease
				ELSE
						RAISE NOTICE 'RFP activity % tidak diproses', p_activity;
						RETURN;
				END IF;

				FOR rec IN
						SELECT
								d.rfpnonpurchaseid,
								d.budget_perpost,
								d.budget_cpny_id,
								d.budget_business_unit_id,
								d.budget_department_fin_id,
								d.budget_account_id,
								d.budget_activity_id,
								d.budget_activity_descr,

								SUM(COALESCE(d.amount_request_dpp,0)) AS base_amount,

								COALESCE(mb.totalbudget,0)     AS totalbudget,
								COALESCE(mb.totalbudget_add,0) AS totalbudget_add,
								COALESCE(mb.total_reserve,0)   AS total_reserve,
								COALESCE(mb.total_used,0)      AS total_used
						FROM tr_rfp_nonpurchase_detail d
								LEFT JOIN ms_budget mb
										ON  mb.perpost           = d.budget_perpost
										AND mb.cpny_id           = d.budget_cpny_id
										AND mb.business_unit_id  = d.budget_business_unit_id
										AND mb.department_fin_id = d.budget_department_fin_id
										AND mb.account_id        = d.budget_account_id
										AND mb.activity_id       = d.budget_activity_id
										AND mb.activity_descr    = d.budget_activity_descr
										AND mb.status            = 'C'
						WHERE d.rfpnonpurchaseid = p_docid
							AND d.budget_cpny_id = p_cpny_id
						GROUP BY
								d.rfpnonpurchaseid,
								d.budget_perpost,
								d.budget_cpny_id,
								d.budget_business_unit_id,
								d.budget_department_fin_id,
								d.budget_account_id,
								d.budget_activity_id,
								d.budget_activity_descr,
								mb.totalbudget,
								mb.totalbudget_add,
								mb.total_reserve,
								mb.total_used
				LOOP

						IF COALESCE(rec.base_amount,0) = 0 THEN
								CONTINUE;
						END IF;

						------------------------------------------------------------------
						-- VALIDASI IM BUDGET RFP NON PURCHASE
						-- CONDITION: RFP Submit
						------------------------------------------------------------------
						IF p_activity = 'Submit' THEN

								v_remaining :=
										(rec.totalbudget + rec.totalbudget_add)
										- rec.total_reserve
										- rec.total_used;

								-- Jika master budget tidak ketemu, nilai COALESCE semua 0,
								-- maka remaining = 0 dan otomatis dianggap tidak cukup
								-- jika base_amount > 0.
								IF rec.base_amount > v_remaining THEN

										UPDATE tr_rfp_nonpurchase
										SET flag_imbudget = TRUE,
												updated_by    = p_user,
												updated_at    = NOW()
										WHERE rfpnonpurchaseid = p_docid
											AND COALESCE(flag_imbudget, FALSE) = FALSE;

										RAISE NOTICE
												'RFP Non Purchase Submit budget insufficient: RFP=% perpost=% acc=% act=% need=% remaining=%',
												p_docid,
												rec.budget_perpost,
												rec.budget_account_id,
												rec.budget_activity_id,
												rec.base_amount,
												v_remaining;

								END IF;
						END IF;

						------------------------------------------------------------------
						-- PROSES USED
						-- Submit                     : Used Increase
						-- Cancel/Reject/Revise/etc.  : Used Decrease
						------------------------------------------------------------------
						v_budget_amt := COALESCE(rec.base_amount,0) * v_sign_used;

						IF v_budget_amt = 0 THEN
								CONTINUE;
						END IF;

						v_year  := EXTRACT(YEAR  FROM CURRENT_DATE)::INT;
						v_month := EXTRACT(MONTH FROM CURRENT_DATE)::INT;

						------------------------------------------------------------------
						-- INSERT LOG KE tr_budget
						------------------------------------------------------------------
						INSERT INTO tr_budget (
								refnbr,
								doctype,
								submitdate,
								spbid,
								issueid,
								sppbjktid,
								csid,
								ponbr,
								rfp_id,
								rfpnonpurchaseid,
								calrnonpurchaseid,
								perpost_year,
								perpost_month,
								cpny_id,
								business_unit_id,
								department_fin_id,
								account_id,
								activity_id,
								activity_descr,
								budget_flow,
								transaction_source,
								budget_direction,
								budget_amount,
								status,
								created_by,
								created_at
						) VALUES (
								rec.rfpnonpurchaseid, -- refnbr
								'RFP',                -- doctype
								CURRENT_DATE,         -- submitdate
								NULL,                 -- spbid
								NULL,                 -- issueid
								NULL,                 -- sppbjktid
								NULL,                 -- csid
								NULL,                 -- ponbr
								NULL,                 -- rfp_id
								rec.rfpnonpurchaseid, -- rfpnonpurchaseid
								NULL,                 -- calrnonpurchaseid
								v_year,
								v_month,
								rec.budget_cpny_id,
								rec.budget_business_unit_id,
								rec.budget_department_fin_id,
								rec.budget_account_id,
								rec.budget_activity_id,
								rec.budget_activity_descr,
								'Used',
								p_activity,
								v_direction,
								v_budget_amt,
								'A',
								p_user,
								NOW()
						);

						------------------------------------------------------------------
						-- UPDATE ms_budget USED
						------------------------------------------------------------------
						UPDATE ms_budget mb
						SET
								total_used     = COALESCE(mb.total_used, 0) + v_budget_amt,

								period01_used  = COALESCE(mb.period01_used, 0)
																 + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
								period02_used  = COALESCE(mb.period02_used, 0)
																 + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
								period03_used  = COALESCE(mb.period03_used, 0)
																 + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
								period04_used  = COALESCE(mb.period04_used, 0)
																 + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
								period05_used  = COALESCE(mb.period05_used, 0)
																 + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
								period06_used  = COALESCE(mb.period06_used, 0)
																 + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
								period07_used  = COALESCE(mb.period07_used, 0)
																 + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
								period08_used  = COALESCE(mb.period08_used, 0)
																 + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
								period09_used  = COALESCE(mb.period09_used, 0)
																 + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
								period10_used  = COALESCE(mb.period10_used, 0)
																 + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
								period11_used  = COALESCE(mb.period11_used, 0)
																 + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
								period12_used  = COALESCE(mb.period12_used, 0)
																 + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,

								updated_by     = p_user,
								updated_at     = NOW()
						WHERE mb.perpost           = rec.budget_perpost
							AND mb.cpny_id           = rec.budget_cpny_id
							AND mb.business_unit_id  = rec.budget_business_unit_id
							AND mb.department_fin_id = rec.budget_department_fin_id
							AND mb.account_id        = rec.budget_account_id
							AND mb.activity_id       = rec.budget_activity_id
							AND mb.activity_descr    = rec.budget_activity_descr
							AND mb.status = 'C';

				END LOOP;

				RETURN;
		END IF; -- end RFP
			
		------------------------------------------------------------------
		-- RCA / RFCA NON PURCHASE
		-- RFCA Submit / Submit           : USED + amount_request_penyelesaian
		-- Cancel / Reject / Revise /
		-- Completed / Reuse              : USED - amount_request_penyelesaian
		--
		-- NOTE:
		-- Header flag_imbudget tetap update ke tr_rfp_nonpurchase
		-- berdasarkan rfpnonpurchaseid = p_docid
		------------------------------------------------------------------
		IF p_doctype = 'RCA' THEN

				IF p_activity IN ('Submit') THEN
						v_sign_used := 1;
						v_direction := v_increase; -- Increase
				ELSIF p_activity IN ('Reject','Revise') THEN
						v_sign_used := -1;
						v_direction := v_decrease; -- Decrease
				ELSE
						RAISE NOTICE 'RCA activity % tidak diproses', p_activity;
						RETURN;
				END IF;

				FOR rec IN
						SELECT
								d.rfpnonpurchaseid,
								d.budget_perpost,
								d.budget_cpny_id,
								d.budget_business_unit_id,
								d.budget_department_fin_id,
								d.budget_account_id,
								d.budget_activity_id,
								d.budget_activity_descr,

								SUM(COALESCE(d.amount_request_dpp,0)) AS base_amount,

								COALESCE(mb.totalbudget,0)     AS totalbudget,
								COALESCE(mb.totalbudget_add,0) AS totalbudget_add,
								COALESCE(mb.total_reserve,0)   AS total_reserve,
								COALESCE(mb.total_used,0)      AS total_used
						FROM tr_rfp_nonpurchase_detail d
								LEFT JOIN ms_budget mb
										ON  mb.perpost           = d.budget_perpost
										AND mb.cpny_id           = d.budget_cpny_id
										AND mb.business_unit_id  = d.budget_business_unit_id
										AND mb.department_fin_id = d.budget_department_fin_id
										AND mb.account_id        = d.budget_account_id
										AND mb.activity_id       = d.budget_activity_id
										AND mb.activity_descr    = d.budget_activity_descr
										AND mb.status            = 'C'
						WHERE d.rfpnonpurchaseid = p_docid
							AND d.budget_cpny_id = p_cpny_id
						GROUP BY
								d.rfpnonpurchaseid,
								d.budget_perpost,
								d.budget_cpny_id,
								d.budget_business_unit_id,
								d.budget_department_fin_id,
								d.budget_account_id,
								d.budget_activity_id,
								d.budget_activity_descr,
								mb.totalbudget,
								mb.totalbudget_add,
								mb.total_reserve,
								mb.total_used
				LOOP

						IF COALESCE(rec.base_amount,0) = 0 THEN
								CONTINUE;
						END IF;

						------------------------------------------------------------------
						-- VALIDASI IM BUDGET RCA / RFCA NON PURCHASE
						-- CONDITION: RCA Submit / RFCA Submit
						------------------------------------------------------------------
						IF p_activity IN ('Submit') THEN

								v_remaining :=
										(rec.totalbudget + rec.totalbudget_add)
										- rec.total_reserve
										- rec.total_used;

								IF rec.base_amount > v_remaining THEN

										UPDATE tr_rfp_nonpurchase
										SET flag_imbudget = TRUE,
												updated_by    = p_user,
												updated_at    = NOW()
										WHERE rfpnonpurchaseid = p_docid
											AND COALESCE(flag_imbudget, FALSE) = FALSE;

										RAISE NOTICE
												'RCA / RFCA Non Purchase Submit budget insufficient: RCA=% perpost=% acc=% act=% need=% remaining=%',
												p_docid,
												rec.budget_perpost,
												rec.budget_account_id,
												rec.budget_activity_id,
												rec.base_amount,
												v_remaining;

								END IF;
						END IF;

						------------------------------------------------------------------
						-- PROSES USED
						-- Submit / RFCA Submit       : Used Increase
						-- Cancel/Reject/Revise/etc.  : Used Decrease
						------------------------------------------------------------------
						v_budget_amt := COALESCE(rec.base_amount,0) * v_sign_used;

						IF v_budget_amt = 0 THEN
								CONTINUE;
						END IF;

						v_year  := EXTRACT(YEAR  FROM CURRENT_DATE)::INT;
						v_month := EXTRACT(MONTH FROM CURRENT_DATE)::INT;

						------------------------------------------------------------------
						-- INSERT LOG KE tr_budget
						------------------------------------------------------------------
						INSERT INTO tr_budget (
								refnbr,
								doctype,
								submitdate,
								spbid,
								issueid,
								sppbjktid,
								csid,
								ponbr,
								rfp_id,
								rfpnonpurchaseid,
								calrnonpurchaseid,
								perpost_year,
								perpost_month,
								cpny_id,
								business_unit_id,
								department_fin_id,
								account_id,
								activity_id,
								activity_descr,
								budget_flow,
								transaction_source,
								budget_direction,
								budget_amount,
								status,
								created_by,
								created_at
						) VALUES (
								rec.rfpnonpurchaseid, -- refnbr
								'RCA',                -- doctype
								CURRENT_DATE,         -- submitdate
								NULL,                 -- spbid
								NULL,                 -- issueid
								NULL,                 -- sppbjktid
								NULL,                 -- csid
								NULL,                 -- ponbr
								NULL,                 -- rfp_id
								rec.rfpnonpurchaseid, -- rfpnonpurchaseid
								NULL,                 -- calrnonpurchaseid
								v_year,
								v_month,
								rec.budget_cpny_id,
								rec.budget_business_unit_id,
								rec.budget_department_fin_id,
								rec.budget_account_id,
								rec.budget_activity_id,
								rec.budget_activity_descr,
								'Used',
								CASE
										WHEN p_activity IN ('Submit')
												THEN 'Submit'
										ELSE p_activity
								END,
								v_direction,
								v_budget_amt,
								'A',
								p_user,
								NOW()
						);

						------------------------------------------------------------------
						-- UPDATE ms_budget USED
						------------------------------------------------------------------
						UPDATE ms_budget mb
						SET
								total_used     = COALESCE(mb.total_used, 0) + v_budget_amt,

								period01_used  = COALESCE(mb.period01_used, 0)
																 + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
								period02_used  = COALESCE(mb.period02_used, 0)
																 + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
								period03_used  = COALESCE(mb.period03_used, 0)
																 + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
								period04_used  = COALESCE(mb.period04_used, 0)
																 + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
								period05_used  = COALESCE(mb.period05_used, 0)
																 + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
								period06_used  = COALESCE(mb.period06_used, 0)
																 + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
								period07_used  = COALESCE(mb.period07_used, 0)
																 + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
								period08_used  = COALESCE(mb.period08_used, 0)
																 + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
								period09_used  = COALESCE(mb.period09_used, 0)
																 + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
								period10_used  = COALESCE(mb.period10_used, 0)
																 + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
								period11_used  = COALESCE(mb.period11_used, 0)
																 + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
								period12_used  = COALESCE(mb.period12_used, 0)
																 + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,

								updated_by     = p_user,
								updated_at     = NOW()
						WHERE mb.perpost           = rec.budget_perpost
							AND mb.cpny_id           = rec.budget_cpny_id
							AND mb.business_unit_id  = rec.budget_business_unit_id
							AND mb.department_fin_id = rec.budget_department_fin_id
							AND mb.account_id        = rec.budget_account_id
							AND mb.activity_id       = rec.budget_activity_id
							AND mb.activity_descr    = rec.budget_activity_descr
							AND mb.status = 'C';

				END LOOP;

				RETURN;
		END IF; -- end RCA
		
		
		
		------------------------------------------------------------------
		-- CAR / CALR NON PURCHASE
		--
		-- RFCA/RCA:
		--   amount_request sudah masuk Used saat RCA Submit
		--
		-- CALR/CAR:
		--   proses selisih antara settlement CALR dan request RCA/RFCA:
		--
		--   SUM(amount_request_penyelesaian BUDGET-CAR/CALR)
		--   -
		--   SUM(amount_request BUDGET-RCA/RFCA)
		--
		-- CASE OVER:
		--   RFCA request     = 400.000
		--   CALR settlement  = 500.000
		--   Selisih          = +100.000
		--
		--   CAR Submit       : Used +100.000
		--   CAR Reject/Revise: Used -100.000
		--
		-- CASE UNDER:
		--   RFCA request     = 400.000
		--   CALR settlement  = 350.000
		--   Selisih          = -50.000
		--
		--   CAR Submit       : Used -50.000
		--   CAR Reject/Revise: Used +50.000
		------------------------------------------------------------------
		IF p_doctype = 'CAR' THEN

				IF p_activity = 'Submit' THEN
						v_sign_used := 1;
				ELSIF p_activity IN ('Reject','Revise','Cancel','Completed','Reuse') THEN
						v_sign_used := -1;
				ELSE
						RAISE NOTICE 'CAR activity % tidak diproses', p_activity;
						RETURN;
				END IF;

				FOR rec IN
						WITH calr_sum AS (
								SELECT
										h.calrnonpurchaseid,
										h.rfpnonpurchaseid,

										d.budget_perpost,
										d.budget_cpny_id,
										d.budget_business_unit_id,
										d.budget_department_fin_id,
										d.budget_account_id,
										d.budget_activity_id,
										d.budget_activity_descr,

										SUM(COALESCE(d.amount_request_dpp,0)) AS calr_amount
								FROM tr_calr_nonpurchase h
										JOIN tr_rfp_nonpurchase_detail d
												ON d.rfpnonpurchaseid = h.rfpnonpurchaseid
											 AND d.refid = h.calrnonpurchaseid
								WHERE h.calrnonpurchaseid = p_docid
									AND d.budget_cpny_id = p_cpny_id
									AND COALESCE(d.rfpnonpurch_budget_type,'') IN ('BUDGET-CAR','BUDGET-CALR')
								GROUP BY
										h.calrnonpurchaseid,
										h.rfpnonpurchaseid,
										d.budget_perpost,
										d.budget_cpny_id,
										d.budget_business_unit_id,
										d.budget_department_fin_id,
										d.budget_account_id,
										d.budget_activity_id,
										d.budget_activity_descr
						),
						rfca_sum AS (
								SELECT
										h.calrnonpurchaseid,
										d.rfpnonpurchaseid,

										d.budget_perpost,
										d.budget_cpny_id,
										d.budget_business_unit_id,
										d.budget_department_fin_id,
										d.budget_account_id,
										d.budget_activity_id,
										d.budget_activity_descr,

										SUM(COALESCE(d.amount_request_dpp,0)) AS rfca_amount
								FROM tr_calr_nonpurchase h
										JOIN tr_rfp_nonpurchase_detail d
												ON d.rfpnonpurchaseid = h.rfpnonpurchaseid
								WHERE h.calrnonpurchaseid = p_docid
									AND d.budget_cpny_id = p_cpny_id
									AND COALESCE(d.rfpnonpurch_budget_type,'') IN ('BUDGET-RCA','BUDGET-RFCA')
								GROUP BY
										h.calrnonpurchaseid,
										d.rfpnonpurchaseid,
										d.budget_perpost,
										d.budget_cpny_id,
										d.budget_business_unit_id,
										d.budget_department_fin_id,
										d.budget_account_id,
										d.budget_activity_id,
										d.budget_activity_descr
						),
						diff_sum AS (
								SELECT
										COALESCE(c.calrnonpurchaseid, r.calrnonpurchaseid) AS calrnonpurchaseid,
										COALESCE(c.rfpnonpurchaseid, r.rfpnonpurchaseid) AS rfpnonpurchaseid,

										COALESCE(c.budget_perpost, r.budget_perpost) AS budget_perpost,
										COALESCE(c.budget_cpny_id, r.budget_cpny_id) AS budget_cpny_id,
										COALESCE(c.budget_business_unit_id, r.budget_business_unit_id) AS budget_business_unit_id,
										COALESCE(c.budget_department_fin_id, r.budget_department_fin_id) AS budget_department_fin_id,
										COALESCE(c.budget_account_id, r.budget_account_id) AS budget_account_id,
										COALESCE(c.budget_activity_id, r.budget_activity_id) AS budget_activity_id,
										COALESCE(c.budget_activity_descr, r.budget_activity_descr) AS budget_activity_descr,

										COALESCE(c.calr_amount,0) AS calr_amount,
										COALESCE(r.rfca_amount,0) AS rfca_amount,

										-- PENTING:
										-- tidak pakai GREATEST lagi.
										-- hasil bisa positif / over atau negatif / under.
										COALESCE(c.calr_amount,0) - COALESCE(r.rfca_amount,0) AS base_amount
								FROM calr_sum c
										FULL OUTER JOIN rfca_sum r
												ON  r.calrnonpurchaseid        = c.calrnonpurchaseid
												AND r.rfpnonpurchaseid         = c.rfpnonpurchaseid
												AND r.budget_perpost           = c.budget_perpost
												AND r.budget_cpny_id           = c.budget_cpny_id
												AND r.budget_business_unit_id  = c.budget_business_unit_id
												AND r.budget_department_fin_id = c.budget_department_fin_id
												AND r.budget_account_id        = c.budget_account_id
												AND r.budget_activity_id       = c.budget_activity_id
												AND r.budget_activity_descr    = c.budget_activity_descr
						)
						SELECT
								x.calrnonpurchaseid,
								x.rfpnonpurchaseid,

								x.budget_perpost,
								x.budget_cpny_id,
								x.budget_business_unit_id,
								x.budget_department_fin_id,
								x.budget_account_id,
								x.budget_activity_id,
								x.budget_activity_descr,

								x.calr_amount,
								x.rfca_amount,
								x.base_amount,

								COALESCE(mb.totalbudget,0)     AS totalbudget,
								COALESCE(mb.totalbudget_add,0) AS totalbudget_add,
								COALESCE(mb.total_reserve,0)   AS total_reserve,
								COALESCE(mb.total_used,0)      AS total_used
						FROM diff_sum x
								LEFT JOIN ms_budget mb
										ON  mb.perpost           = x.budget_perpost
										AND mb.cpny_id           = x.budget_cpny_id
										AND mb.business_unit_id  = x.budget_business_unit_id
										AND mb.department_fin_id = x.budget_department_fin_id
										AND mb.account_id        = x.budget_account_id
										AND mb.activity_id       = x.budget_activity_id
										AND mb.activity_descr    = x.budget_activity_descr
										AND mb.status            = 'C'
				LOOP

						IF COALESCE(rec.base_amount,0) = 0 THEN
								CONTINUE;
						END IF;

						------------------------------------------------------------------
						-- HITUNG BUDGET AMOUNT
						--
						-- Submit:
						--   over  = positif
						--   under = negatif
						--
						-- Reject/Revise/Cancel/Completed/Reuse:
						--   membalikkan transaksi Submit
						------------------------------------------------------------------
						v_budget_amt := COALESCE(rec.base_amount,0) * v_sign_used;

						IF v_budget_amt = 0 THEN
								CONTINUE;
						END IF;

						IF v_budget_amt > 0 THEN
								v_direction := v_increase; -- Increase
						ELSE
								v_direction := v_decrease; -- Decrease
						END IF;

						------------------------------------------------------------------
						-- VALIDASI IM BUDGET CAR / CALR NON PURCHASE
						-- CONDITION:
						-- hanya validasi jika CAR Submit menghasilkan tambahan Used.
						--
						-- Kalau under, v_budget_amt negatif, berarti mengurangi Used,
						-- jadi tidak perlu validasi sisa budget.
						------------------------------------------------------------------
						IF p_activity = 'Submit' AND v_budget_amt > 0 THEN

								v_remaining :=
										(rec.totalbudget + rec.totalbudget_add)
										- rec.total_reserve
										- rec.total_used;

								IF v_budget_amt > v_remaining THEN

										UPDATE tr_calr_nonpurchase
										SET flag_imbudget = TRUE,
												updated_by    = p_user,
												updated_at    = NOW()
										WHERE calrnonpurchaseid = p_docid
											AND COALESCE(flag_imbudget, FALSE) = FALSE;

										RAISE NOTICE
												'CAR / CALR Non Purchase Submit budget insufficient: CAR=% RCA=% perpost=% acc=% act=% amount=% remaining=% calr=% rfca=%',
												p_docid,
												rec.rfpnonpurchaseid,
												rec.budget_perpost,
												rec.budget_account_id,
												rec.budget_activity_id,
												v_budget_amt,
												v_remaining,
												rec.calr_amount,
												rec.rfca_amount;

								END IF;
						END IF;

						v_year  := EXTRACT(YEAR  FROM CURRENT_DATE)::INT;
						v_month := EXTRACT(MONTH FROM CURRENT_DATE)::INT;

						------------------------------------------------------------------
						-- INSERT LOG KE tr_budget
						------------------------------------------------------------------
						INSERT INTO tr_budget (
								refnbr,
								doctype,
								submitdate,
								spbid,
								issueid,
								sppbjktid,
								csid,
								ponbr,
								rfp_id,
								rfpnonpurchaseid,
								calrnonpurchaseid,
								perpost_year,
								perpost_month,
								cpny_id,
								business_unit_id,
								department_fin_id,
								account_id,
								activity_id,
								activity_descr,
								budget_flow,
								transaction_source,
								budget_direction,
								budget_amount,
								status,
								created_by,
								created_at
						) VALUES (
								rec.calrnonpurchaseid,
								'CAR',
								CURRENT_DATE,
								NULL,
								NULL,
								NULL,
								NULL,
								NULL,
								NULL,
								rec.rfpnonpurchaseid,
								rec.calrnonpurchaseid,
								v_year,
								v_month,
								rec.budget_cpny_id,
								rec.budget_business_unit_id,
								rec.budget_department_fin_id,
								rec.budget_account_id,
								rec.budget_activity_id,
								rec.budget_activity_descr,
								'Used',
								p_activity,
								v_direction,
								v_budget_amt,
								'A',
								p_user,
								NOW()
						);

						------------------------------------------------------------------
						-- UPDATE ms_budget USED
						------------------------------------------------------------------
						UPDATE ms_budget mb
						SET
								total_used     = COALESCE(mb.total_used, 0) + v_budget_amt,

								period01_used  = COALESCE(mb.period01_used, 0)
																 + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
								period02_used  = COALESCE(mb.period02_used, 0)
																 + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
								period03_used  = COALESCE(mb.period03_used, 0)
																 + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
								period04_used  = COALESCE(mb.period04_used, 0)
																 + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
								period05_used  = COALESCE(mb.period05_used, 0)
																 + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
								period06_used  = COALESCE(mb.period06_used, 0)
																 + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
								period07_used  = COALESCE(mb.period07_used, 0)
																 + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
								period08_used  = COALESCE(mb.period08_used, 0)
																 + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
								period09_used  = COALESCE(mb.period09_used, 0)
																 + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
								period10_used  = COALESCE(mb.period10_used, 0)
																 + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
								period11_used  = COALESCE(mb.period11_used, 0)
																 + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
								period12_used  = COALESCE(mb.period12_used, 0)
																 + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,

								updated_by     = p_user,
								updated_at     = NOW()
						WHERE mb.perpost           = rec.budget_perpost
							AND mb.cpny_id           = rec.budget_cpny_id
							AND mb.business_unit_id  = rec.budget_business_unit_id
							AND mb.department_fin_id = rec.budget_department_fin_id
							AND mb.account_id        = rec.budget_account_id
							AND mb.activity_id       = rec.budget_activity_id
							AND mb.activity_descr    = rec.budget_activity_descr
							AND mb.status = 'C';

				END LOOP;

				RETURN;
		END IF; -- end CAR
		
		
		------------------------------------------------------------------
		-- RFP KONTRAK
		-- Submit                         : USED + rfp_base_amount
		-- Cancel / Reject / Revise /
		-- Completed / Reuse              : USED - rfp_base_amount
		------------------------------------------------------------------
		IF p_doctype = 'RP' THEN

				IF p_activity = 'Submit' THEN
						v_sign_used := 1;
						v_direction := v_increase; -- Increase
				ELSIF p_activity IN ('Reject','Revise') THEN

						v_sign_used := -1;
						v_direction := v_decrease; -- Decrease
				ELSE
						RAISE NOTICE 'RP activity % tidak diproses', p_activity;
						RETURN;
				END IF;

				FOR rec IN
						SELECT
								d.rfp_id,
								d.budget_perpost,
								d.budget_cpny_id,
								d.budget_business_unit_id,
								d.budget_department_fin_id,
								d.budget_account_id,
								d.budget_activity_id,
								d.budget_activity_descr,

								SUM(COALESCE(d.rfp_base_amount,0)) AS base_amount,

								COALESCE(mb.totalbudget,0)     AS totalbudget,
								COALESCE(mb.totalbudget_add,0) AS totalbudget_add,
								COALESCE(mb.total_reserve,0)   AS total_reserve,
								COALESCE(mb.total_used,0)      AS total_used
						FROM tr_rfp_kontrak_budget d
								LEFT JOIN ms_budget mb
										ON  mb.perpost           = d.budget_perpost
										AND mb.cpny_id           = d.budget_cpny_id
										AND mb.business_unit_id  = d.budget_business_unit_id
										AND mb.department_fin_id = d.budget_department_fin_id
										AND mb.account_id        = d.budget_account_id
										AND mb.activity_id       = d.budget_activity_id
										AND mb.activity_descr    = d.budget_activity_descr
										AND mb.status            = 'C'
						WHERE d.rfp_id = p_docid
							AND d.budget_cpny_id = p_cpny_id
						GROUP BY
								d.rfp_id,
								d.budget_perpost,
								d.budget_cpny_id,
								d.budget_business_unit_id,
								d.budget_department_fin_id,
								d.budget_account_id,
								d.budget_activity_id,
								d.budget_activity_descr,
								mb.totalbudget,
								mb.totalbudget_add,
								mb.total_reserve,
								mb.total_used
				LOOP

						IF COALESCE(rec.base_amount,0) = 0 THEN
								CONTINUE;
						END IF;

						------------------------------------------------------------------
						-- VALIDASI IM BUDGET RFP KONTRAK
						-- CONDITION: RP Submit
						------------------------------------------------------------------
						IF p_activity = 'Submit' THEN

								v_remaining :=
										(rec.totalbudget + rec.totalbudget_add)
										- rec.total_reserve
										- rec.total_used;

								IF rec.base_amount > v_remaining THEN

										UPDATE tr_rfp
										SET flag_imbudget = TRUE,
												updated_by    = p_user,
												updated_at    = NOW()
										WHERE rfp_id = p_docid
											AND COALESCE(flag_imbudget, FALSE) = FALSE;

										RAISE NOTICE
												'RP / RFP Kontrak Submit budget insufficient: RP=% perpost=% acc=% act=% need=% remaining=%',
												p_docid,
												rec.budget_perpost,
												rec.budget_account_id,
												rec.budget_activity_id,
												rec.base_amount,
												v_remaining;

								END IF;
						END IF;

						------------------------------------------------------------------
						-- PROSES USED
						-- Submit                     : Used Increase
						-- Cancel/Reject/Revise/etc.  : Used Decrease
						------------------------------------------------------------------
						v_budget_amt := COALESCE(rec.base_amount,0) * v_sign_used;

						IF v_budget_amt = 0 THEN
								CONTINUE;
						END IF;

						v_year  := EXTRACT(YEAR  FROM CURRENT_DATE)::INT;
						v_month := EXTRACT(MONTH FROM CURRENT_DATE)::INT;

						------------------------------------------------------------------
						-- INSERT LOG KE tr_budget
						------------------------------------------------------------------
						INSERT INTO tr_budget (
								refnbr,
								doctype,
								submitdate,
								spbid,
								issueid,
								sppbjktid,
								csid,
								ponbr,
								rfp_id,
								rfpnonpurchaseid,
								calrnonpurchaseid,
								perpost_year,
								perpost_month,
								cpny_id,
								business_unit_id,
								department_fin_id,
								account_id,
								activity_id,
								activity_descr,
								budget_flow,
								transaction_source,
								budget_direction,
								budget_amount,
								status,
								created_by,
								created_at
						) VALUES (
								rec.rfp_id,      -- refnbr
								'RP',            -- doctype
								CURRENT_DATE,    -- submitdate
								NULL,            -- spbid
								NULL,            -- issueid
								NULL,            -- sppbjktid
								NULL,            -- csid
								NULL,            -- ponbr
								rec.rfp_id,      -- rfp_id
								NULL,            -- rfpnonpurchaseid
								NULL,            -- calrnonpurchaseid
								v_year,
								v_month,
								rec.budget_cpny_id,
								rec.budget_business_unit_id,
								rec.budget_department_fin_id,
								rec.budget_account_id,
								rec.budget_activity_id,
								rec.budget_activity_descr,
								'Used',
								p_activity,
								v_direction,
								v_budget_amt,
								'A',
								p_user,
								NOW()
						);

						------------------------------------------------------------------
						-- UPDATE ms_budget USED
						------------------------------------------------------------------
						UPDATE ms_budget mb
						SET
								total_used     = COALESCE(mb.total_used, 0) + v_budget_amt,

								period01_used  = COALESCE(mb.period01_used, 0)
																 + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
								period02_used  = COALESCE(mb.period02_used, 0)
																 + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
								period03_used  = COALESCE(mb.period03_used, 0)
																 + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
								period04_used  = COALESCE(mb.period04_used, 0)
																 + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
								period05_used  = COALESCE(mb.period05_used, 0)
																 + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
								period06_used  = COALESCE(mb.period06_used, 0)
																 + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
								period07_used  = COALESCE(mb.period07_used, 0)
																 + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
								period08_used  = COALESCE(mb.period08_used, 0)
																 + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
								period09_used  = COALESCE(mb.period09_used, 0)
																 + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
								period10_used  = COALESCE(mb.period10_used, 0)
																 + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
								period11_used  = COALESCE(mb.period11_used, 0)
																 + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
								period12_used  = COALESCE(mb.period12_used, 0)
																 + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,

								updated_by     = p_user,
								updated_at     = NOW()
						WHERE mb.perpost           = rec.budget_perpost
							AND mb.cpny_id           = rec.budget_cpny_id
							AND mb.business_unit_id  = rec.budget_business_unit_id
							AND mb.department_fin_id = rec.budget_department_fin_id
							AND mb.account_id        = rec.budget_account_id
							AND mb.activity_id       = rec.budget_activity_id
							AND mb.activity_descr    = rec.budget_activity_descr
							AND mb.status = 'C';

				END LOOP;

				RETURN;
		END IF; -- end RP
	
    RAISE NOTICE 'DocType % tidak dikenali', p_doctype;
END;
$procedure$;
