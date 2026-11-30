-- TEST version of sp_process_budget (from db_purchasing_app_test2, 2026-11-30).
-- DO NOT run on live without review: this procedure handles budget for MANY documents.
-- Compare with the live copy first.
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

    -- PHASE 2 SPB / RB
    rec_spb        RECORD;
    rec_orig_issue RECORD;

    v_qty                    NUMERIC(18,3);
    v_remaining_qty          NUMERIC(18,3);
    v_alloc_qty              NUMERIC(18,3);
    v_original_issue_qty     NUMERIC(18,3);

    v_book_unit              NUMERIC(18,6);
    v_book_amt               NUMERIC(18,2);
    v_doc_amt                NUMERIC(18,2);
    v_selected_total         NUMERIC(18,2);

    v_available              NUMERIC(18,2);
    v_effective_available    NUMERIC(18,2);
    v_additional_need        NUMERIC(18,2);

    v_source_spbid           VARCHAR(20);
    v_source_spb_no          BIGINT;
    v_original_issueid       VARCHAR(20);
    v_imbudgetid             VARCHAR(20);

    v_same_budget_key        BOOLEAN;
    v_phase2                 BOOLEAN;

BEGIN
    ------------------------------------------------------------------
    -- NORMALISASI INPUT
    ------------------------------------------------------------------
    p_doctype  := upper(p_doctype);
    p_activity := initcap(lower(p_activity)); -- Submit, Reject, Revise, Cancel, Completed, Reuse

    -- Alias compatibility.
    IF p_doctype = 'SPB' THEN
        p_doctype := 'RB';
    ELSIF p_doctype = 'ISSUE' THEN
        p_doctype := 'IS';
    END IF;

    -- Return Issue disimpan sebagai doctype ISR di tr_budget.
    IF p_doctype = 'IS'
       AND EXISTS (
            SELECT 1
            FROM tr_issue h
            WHERE h.issueid = p_docid
              AND upper(COALESCE(h.issuetype,'')) = 'RI'
       )
    THEN
        p_doctype := 'ISR';
    END IF;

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
    -- 2) PROTEKSI "DUPLICATE RETRY" DALAM 1 MENIT
    -- Jika ada log tr_budget untuk (doctype, refnbr, activity) dalam 1 menit terakhir -> RETURN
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
        RAISE NOTICE 'sp_process_budget: duplicate call within 1 minute (doctype=%, docid=%, activity=%)',
            p_doctype, p_docid, p_activity;
        RETURN;
    END IF;


    ------------------------------------------------------------------
    -- RB / SPB PHASE 2
    -- Submit             : Book +
    -- Revise / Reject    : Book - (hanya Book yang masih outstanding)
    -- Completed / Cancel : Book - outstanding, qty masuk qty_budget_spb_completed
    --
    -- Book dicatat sebagai budget_flow='Book' di tr_budget,
    -- tetapi secara current balance tetap memakai ms_budget.total_reserve.
    ------------------------------------------------------------------
    IF p_doctype = 'RB' THEN

        IF p_activity NOT IN ('Submit','Reject','Revise','Completed','Cancel') THEN
            RAISE NOTICE 'RB activity % tidak diproses', p_activity;
            RETURN;
        END IF;

        v_year  := EXTRACT(YEAR  FROM CURRENT_DATE)::INT;
        v_month := EXTRACT(MONTH FROM CURRENT_DATE)::INT;

        ------------------------------------------------------------------
        -- RB REVISE: reset flag IM Budget pada header SPB
        -- Jika SPB direvise, pengecekan budget akan dilakukan ulang
        -- pada Submit berikutnya.
        ------------------------------------------------------------------
        IF p_activity = 'Revise' THEN
            UPDATE tr_spb
            SET flag_imbudget = FALSE,
                updated_by    = p_user,
                updated_at    = NOW()
            WHERE spbid = p_docid;
        END IF;

        SELECT h.imbudgetid
        INTO v_imbudgetid
        FROM tr_spb h
        WHERE h.spbid = p_docid
        LIMIT 1;

        FOR rec IN
            SELECT d.id
            FROM tr_spb_detail d
            WHERE d.spbid = p_docid
              AND d.budget_cpny_id = p_cpny_id
            ORDER BY d.spb_no, d.id
        LOOP
            -- Row lock: CS dan IS bisa bersamaan memakai pool qty SPB yang sama.
            SELECT d.*
            INTO rec_spb
            FROM tr_spb_detail d
            WHERE d.id = rec.id
            FOR UPDATE;

            v_qty := COALESCE(rec_spb.qty,0);

            v_book_unit :=
                CASE
                    WHEN COALESCE(rec_spb.qty,0) > 0
                     AND COALESCE(rec_spb.totalcost,0) <> 0
                        THEN COALESCE(rec_spb.totalcost,0) / rec_spb.qty
                    ELSE COALESCE(rec_spb.unitcost,0)
                END;

            ------------------------------------------------------------------
            -- RB SUBMIT
            ------------------------------------------------------------------
            IF p_activity = 'Submit' THEN

                -- qty_budget_spb NOT NULL adalah marker bahwa detail ini sudah
                -- masuk Phase 2. Jangan book dua kali pada duplicate/resubmit.
                IF rec_spb.qty_budget_spb IS NOT NULL THEN
                    CONTINUE;
                END IF;

                v_book_amt :=
                    CASE
                        WHEN COALESCE(rec_spb.totalcost,0) <> 0
                            THEN COALESCE(rec_spb.totalcost,0)
                        ELSE COALESCE(rec_spb.qty,0) * COALESCE(rec_spb.unitcost,0)
                    END;

                -- Cek availability hanya untuk flag IM Budget.
                -- Stored procedure TIDAK create transaksi IM Budget.
                SELECT
                    COALESCE(mb.totalbudget,0)
                    + COALESCE(mb.totalbudget_add,0)
                    - COALESCE(mb.total_reserve,0)
                    - COALESCE(mb.total_used,0)
                INTO v_available
                FROM ms_budget mb
                WHERE mb.perpost           IS NOT DISTINCT FROM rec_spb.budget_perpost
                  AND mb.cpny_id           IS NOT DISTINCT FROM rec_spb.budget_cpny_id
                  AND mb.business_unit_id  IS NOT DISTINCT FROM rec_spb.budget_business_unit_id
                  AND mb.department_fin_id IS NOT DISTINCT FROM rec_spb.budget_department_fin_id
                  AND mb.account_id        IS NOT DISTINCT FROM rec_spb.budget_account_id
                  AND mb.activity_id       IS NOT DISTINCT FROM rec_spb.budget_activity_id
                  AND mb.activity_descr    IS NOT DISTINCT FROM rec_spb.budget_activity_descr
                  AND mb.status = 'C'
                LIMIT 1;

                IF NOT FOUND THEN
                    v_available := 0;
                END IF;

                IF COALESCE(v_book_amt,0) > COALESCE(v_available,0) THEN
                    UPDATE tr_spb
                    SET flag_imbudget = TRUE,
                        updated_by    = p_user,
                        updated_at    = NOW()
                    WHERE spbid = p_docid
                      AND COALESCE(flag_imbudget,FALSE) = FALSE;

                    RAISE NOTICE
                        'RB Submit budget insufficient: RB=% line=% need=% remaining=%',
                        p_docid, rec_spb.spb_no, v_book_amt, v_available;
                END IF;

                -- Marker Phase 2 dan counter awal.
                UPDATE tr_spb_detail
                SET qty_budget_spb           = COALESCE(rec_spb.qty,0),
                    qty_budget_cs            = COALESCE(rec_spb.qty_budget_cs,0),
                    qty_budget_issue         = COALESCE(rec_spb.qty_budget_issue,0),
                    qty_budget_spb_completed = COALESCE(rec_spb.qty_budget_spb_completed,0),
                    updated_by               = p_user,
                    updated_at               = NOW()
                WHERE id = rec_spb.id;

                IF COALESCE(v_book_amt,0) <> 0 THEN
                    v_budget_amt := v_book_amt;
                    v_direction  := v_increase;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'RB', CURRENT_DATE,
                        p_docid, NULL, NULL, NULL, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec_spb.budget_cpny_id, rec_spb.budget_business_unit_id, rec_spb.budget_department_fin_id,
                        rec_spb.budget_account_id, rec_spb.budget_activity_id, rec_spb.budget_activity_descr,
                        'Book', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_reserve    = COALESCE(mb.total_reserve,0) + v_budget_amt,
                        period01_reserve = COALESCE(mb.period01_reserve,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_reserve = COALESCE(mb.period02_reserve,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_reserve = COALESCE(mb.period03_reserve,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_reserve = COALESCE(mb.period04_reserve,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_reserve = COALESCE(mb.period05_reserve,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_reserve = COALESCE(mb.period06_reserve,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_reserve = COALESCE(mb.period07_reserve,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_reserve = COALESCE(mb.period08_reserve,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_reserve = COALESCE(mb.period09_reserve,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_reserve = COALESCE(mb.period10_reserve,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_reserve = COALESCE(mb.period11_reserve,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_reserve = COALESCE(mb.period12_reserve,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by       = p_user,
                        updated_at       = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec_spb.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec_spb.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec_spb.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec_spb.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec_spb.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec_spb.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec_spb.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

            ------------------------------------------------------------------
            -- RB REVISE / REJECT
            ------------------------------------------------------------------
            ELSIF p_activity IN ('Revise','Reject') THEN

                -- Defensive only. Laravel tetap menjadi layer utama yang
                -- melarang Revise jika sudah ada CS / IS / Completed.
                IF p_activity = 'Revise'
                   AND (
                        COALESCE(rec_spb.qty_budget_cs,0) > 0
                     OR COALESCE(rec_spb.qty_budget_issue,0) > 0
                     OR COALESCE(rec_spb.qty_budget_spb_completed,0) > 0
                   )
                THEN
                    RAISE NOTICE
                        'RB Revise bypass: RB=% line=% sudah memiliki downstream budget qty',
                        p_docid, rec_spb.spb_no;
                    CONTINUE;
                END IF;

                IF rec_spb.qty_budget_spb IS NULL THEN
                    CONTINUE;
                END IF;

                v_remaining_qty :=
                    GREATEST(
                        COALESCE(rec_spb.qty_budget_spb,0)
                        - COALESCE(rec_spb.qty_budget_cs,0)
                        - COALESCE(rec_spb.qty_budget_issue,0)
                        - COALESCE(rec_spb.qty_budget_spb_completed,0),
                        0
                    );

                v_book_amt := v_remaining_qty * v_book_unit;

                IF COALESCE(v_book_amt,0) <> 0 THEN
                    v_budget_amt := -v_book_amt;
                    v_direction  := v_decrease;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'RB', CURRENT_DATE,
                        p_docid, NULL, NULL, NULL, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec_spb.budget_cpny_id, rec_spb.budget_business_unit_id, rec_spb.budget_department_fin_id,
                        rec_spb.budget_account_id, rec_spb.budget_activity_id, rec_spb.budget_activity_descr,
                        'Book', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_reserve    = COALESCE(mb.total_reserve,0) + v_budget_amt,
                        period01_reserve = COALESCE(mb.period01_reserve,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_reserve = COALESCE(mb.period02_reserve,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_reserve = COALESCE(mb.period03_reserve,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_reserve = COALESCE(mb.period04_reserve,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_reserve = COALESCE(mb.period05_reserve,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_reserve = COALESCE(mb.period06_reserve,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_reserve = COALESCE(mb.period07_reserve,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_reserve = COALESCE(mb.period08_reserve,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_reserve = COALESCE(mb.period09_reserve,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_reserve = COALESCE(mb.period10_reserve,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_reserve = COALESCE(mb.period11_reserve,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_reserve = COALESCE(mb.period12_reserve,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by       = p_user,
                        updated_at       = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec_spb.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec_spb.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec_spb.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec_spb.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec_spb.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec_spb.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec_spb.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                -- Untuk Revise/Reject yang belum punya downstream,
                -- marker dikosongkan agar Submit berikutnya membuat Book baru.
                IF COALESCE(rec_spb.qty_budget_cs,0) = 0
                   AND COALESCE(rec_spb.qty_budget_issue,0) = 0
                   AND COALESCE(rec_spb.qty_budget_spb_completed,0) = 0
                THEN
                    UPDATE tr_spb_detail
                    SET qty_budget_spb = NULL,
                        updated_by      = p_user,
                        updated_at      = NOW()
                    WHERE id = rec_spb.id;
                END IF;

            ------------------------------------------------------------------
            -- RB COMPLETED / CANCEL OUTSTANDING
            ------------------------------------------------------------------
            ELSE
                IF rec_spb.qty_budget_spb IS NULL THEN
                    CONTINUE;
                END IF;

                v_remaining_qty :=
                    GREATEST(
                        COALESCE(rec_spb.qty_budget_spb,0)
                        - COALESCE(rec_spb.qty_budget_cs,0)
                        - COALESCE(rec_spb.qty_budget_issue,0)
                        - COALESCE(rec_spb.qty_budget_spb_completed,0),
                        0
                    );

                IF v_remaining_qty <= 0 THEN
                    CONTINUE;
                END IF;

                v_book_amt := v_remaining_qty * v_book_unit;

                IF COALESCE(v_book_amt,0) <> 0 THEN
                    v_budget_amt := -v_book_amt;
                    v_direction  := v_decrease;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'RB', CURRENT_DATE,
                        p_docid, NULL, NULL, NULL, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec_spb.budget_cpny_id, rec_spb.budget_business_unit_id, rec_spb.budget_department_fin_id,
                        rec_spb.budget_account_id, rec_spb.budget_activity_id, rec_spb.budget_activity_descr,
                        'Book', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_reserve    = COALESCE(mb.total_reserve,0) + v_budget_amt,
                        period01_reserve = COALESCE(mb.period01_reserve,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_reserve = COALESCE(mb.period02_reserve,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_reserve = COALESCE(mb.period03_reserve,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_reserve = COALESCE(mb.period04_reserve,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_reserve = COALESCE(mb.period05_reserve,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_reserve = COALESCE(mb.period06_reserve,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_reserve = COALESCE(mb.period07_reserve,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_reserve = COALESCE(mb.period08_reserve,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_reserve = COALESCE(mb.period09_reserve,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_reserve = COALESCE(mb.period10_reserve,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_reserve = COALESCE(mb.period11_reserve,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_reserve = COALESCE(mb.period12_reserve,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by       = p_user,
                        updated_at       = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec_spb.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec_spb.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec_spb.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec_spb.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec_spb.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec_spb.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec_spb.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                UPDATE tr_spb_detail
                SET qty_budget_spb_completed =
                        COALESCE(qty_budget_spb_completed,0) + v_remaining_qty,
                    updated_by = p_user,
                    updated_at = NOW()
                WHERE id = rec_spb.id;

            END IF;
        END LOOP;

        ------------------------------------------------------------------
        -- GROUP tr_budget - PHASE 1 STYLE
        --
        -- Setelah seluruh detail/counter diproses per line, ledger untuk
        -- dokumen ini diringkas menjadi 1 row per:
        --   document references
        --   + exact budget key
        --   + budget_flow
        --   + transaction_source
        --   + budget_direction
        --
        -- Detail qty/counter TIDAK digabung dan tetap tersimpan per source line.
        ------------------------------------------------------------------
        WITH moved AS (
            DELETE FROM tr_budget
            WHERE doctype = 'RB'
              AND refnbr = p_docid
              AND transaction_source = p_activity
              AND created_at >= (NOW() - INTERVAL '1 minutes')
              AND COALESCE(status,'A') = 'A'
            RETURNING
                refnbr, doctype, submitdate,
                spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                perpost_year, perpost_month,
                cpny_id, business_unit_id, department_fin_id,
                account_id, activity_id, activity_descr,
                budget_flow, transaction_source, budget_direction,
                budget_amount,
                status, created_by, created_at
        ),
        grouped AS (
            SELECT
                refnbr,
                doctype,
                submitdate,
                spbid,
                issueid,
                sppbjktid,
                csid,
                ponbr,
                imbudgetid,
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
                SUM(COALESCE(budget_amount,0))::NUMERIC(18,2) AS budget_amount,
                status,
                created_by,
                MIN(created_at) AS created_at
            FROM moved
            GROUP BY
                refnbr,
                doctype,
                submitdate,
                spbid,
                issueid,
                sppbjktid,
                csid,
                ponbr,
                imbudgetid,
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
                status,
                created_by
        )
        INSERT INTO tr_budget (
            refnbr, doctype, submitdate,
            spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
            perpost_year, perpost_month,
            cpny_id, business_unit_id, department_fin_id,
            account_id, activity_id, activity_descr,
            budget_flow, transaction_source, budget_direction,
            budget_amount,
            status, created_by, created_at
        )
        SELECT
            refnbr, doctype, submitdate,
            spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
            perpost_year, perpost_month,
            cpny_id, business_unit_id, department_fin_id,
            account_id, activity_id, activity_descr,
            budget_flow, transaction_source, budget_direction,
            budget_amount,
            status, created_by, created_at
        FROM grouped
        WHERE COALESCE(budget_amount,0) <> 0;

        RETURN;
    END IF; -- RB

    ------------------------------------------------------------------
    -- CS
    -- Phase 1: tanpa SPB Phase 2 -> Reserve existing behavior.
    -- Phase 2: Book SPB -> Reserve CS.
    --
    -- Book selalu memakai nominal/harga SPB lama.
    -- Reserve selalu memakai nilai vendor terpilih di CS.
    ------------------------------------------------------------------
    IF p_doctype = 'CS' THEN

        IF p_activity NOT IN ('Submit','Reject','Revise') THEN
            RAISE NOTICE 'CS activity % tidak diproses', p_activity;
            RETURN;
        END IF;

        v_year  := EXTRACT(YEAR  FROM CURRENT_DATE)::INT;
        v_month := EXTRACT(MONTH FROM CURRENT_DATE)::INT;

        SELECT h.imbudgetid
        INTO v_imbudgetid
        FROM tr_cs h
        WHERE h.csid = p_docid
        LIMIT 1;

        FOR rec IN
            SELECT
                d.id,
                d.csid,
                d.sppbjktid,
                d.sppbjkt_no,
                d.cs_no,
                d.qty,

                d.budget_perpost,
                d.budget_cpny_id,
                d.budget_business_unit_id,
                d.budget_department_fin_id,
                d.budget_account_id,
                d.budget_activity_id,
                d.budget_activity_descr,

                CASE
                    WHEN d.vendor1selected IS TRUE THEN COALESCE(d.vendortotalprice1,0)
                    WHEN d.vendor2selected IS TRUE THEN COALESCE(d.vendortotalprice2,0)
                    WHEN d.vendor3selected IS TRUE THEN COALESCE(d.vendortotalprice3,0)
                    WHEN d.vendor4selected IS TRUE THEN COALESCE(d.vendortotalprice4,0)
                    WHEN d.vendor5selected IS TRUE THEN COALESCE(d.vendortotalprice5,0)
                    WHEN d.vendor6selected IS TRUE THEN COALESCE(d.vendortotalprice6,0)
                    ELSE 0
                END AS selected_total,

                sd.spbid AS source_spbid,
                sd.spb_no AS source_spb_no

            FROM tr_cs_detail d
            LEFT JOIN tr_sppb_detail sd
              ON sd.sppbid = d.sppbjktid
             AND sd.sppb_no = d.sppbjkt_no
            WHERE d.csid = p_docid
              AND d.budget_cpny_id = p_cpny_id
              AND (
                     d.vendor1selected IS TRUE
                  OR d.vendor2selected IS TRUE
                  OR d.vendor3selected IS TRUE
                  OR d.vendor4selected IS TRUE
                  OR d.vendor5selected IS TRUE
                  OR d.vendor6selected IS TRUE
              )
            ORDER BY d.cs_no, d.id
        LOOP

            v_selected_total := COALESCE(rec.selected_total,0);
            IF v_selected_total = 0 OR COALESCE(rec.qty,0) <= 0 THEN
                CONTINUE;
            END IF;

            v_source_spbid  := rec.source_spbid;
            v_source_spb_no := rec.source_spb_no;
            v_phase2 := FALSE;

            -- Phase 2 hanya jika CS benar-benar bisa ditelusuri sampai SPB
            -- dan qty_budget_spb pada source detail sudah NOT NULL.
            IF v_source_spbid IS NOT NULL AND v_source_spb_no IS NOT NULL THEN
                SELECT s.*
                INTO rec_spb
                FROM tr_spb_detail s
                WHERE s.spbid  = v_source_spbid
                  AND s.spb_no = v_source_spb_no
                FOR UPDATE;

                IF FOUND AND rec_spb.qty_budget_spb IS NOT NULL THEN
                    v_phase2 := TRUE;
                END IF;
            END IF;

            ------------------------------------------------------------------
            -- CS PHASE 1 / LEGACY
            ------------------------------------------------------------------
            IF NOT v_phase2 THEN

                v_doc_amt := v_selected_total;

                IF p_activity = 'Submit' THEN
                    SELECT
                        COALESCE(mb.totalbudget,0)
                        + COALESCE(mb.totalbudget_add,0)
                        - COALESCE(mb.total_reserve,0)
                        - COALESCE(mb.total_used,0)
                    INTO v_available
                    FROM ms_budget mb
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec.budget_activity_descr
                      AND mb.status = 'C'
                    LIMIT 1;

                    IF NOT FOUND THEN
                        v_available := 0;
                    END IF;

                    IF v_doc_amt > COALESCE(v_available,0) THEN
                        UPDATE tr_cs
                        SET flag_imbudget = TRUE,
                            updated_by    = p_user,
                            updated_at    = NOW()
                        WHERE csid = p_docid
                          AND COALESCE(flag_imbudget,FALSE) = FALSE;
                    END IF;

                    v_budget_amt := v_doc_amt;
                    v_direction  := v_increase;
                ELSE
                    v_budget_amt := -v_doc_amt;
                    v_direction  := v_decrease;
                END IF;

                INSERT INTO tr_budget (
                    refnbr, doctype, submitdate,
                    spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                    perpost_year, perpost_month,
                    cpny_id, business_unit_id, department_fin_id,
                    account_id, activity_id, activity_descr,
                    budget_flow, transaction_source, budget_direction,
                    budget_amount,
                    status, created_by, created_at
                ) VALUES (
                    p_docid, 'CS', CURRENT_DATE,
                    v_source_spbid, NULL, rec.sppbjktid, p_docid, NULL, v_imbudgetid,
                    v_year, v_month,
                    rec.budget_cpny_id, rec.budget_business_unit_id, rec.budget_department_fin_id,
                    rec.budget_account_id, rec.budget_activity_id, rec.budget_activity_descr,
                    'Reserve', p_activity, v_direction,
                    v_budget_amt,
                    'A', p_user, NOW()
                );

                UPDATE ms_budget mb
                SET
                    total_reserve    = COALESCE(mb.total_reserve,0) + v_budget_amt,
                    period01_reserve = COALESCE(mb.period01_reserve,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                    period02_reserve = COALESCE(mb.period02_reserve,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                    period03_reserve = COALESCE(mb.period03_reserve,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                    period04_reserve = COALESCE(mb.period04_reserve,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                    period05_reserve = COALESCE(mb.period05_reserve,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                    period06_reserve = COALESCE(mb.period06_reserve,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                    period07_reserve = COALESCE(mb.period07_reserve,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                    period08_reserve = COALESCE(mb.period08_reserve,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                    period09_reserve = COALESCE(mb.period09_reserve,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                    period10_reserve = COALESCE(mb.period10_reserve,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                    period11_reserve = COALESCE(mb.period11_reserve,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                    period12_reserve = COALESCE(mb.period12_reserve,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                    updated_by       = p_user,
                    updated_at       = NOW()
                WHERE mb.perpost           IS NOT DISTINCT FROM rec.budget_perpost
                  AND mb.cpny_id           IS NOT DISTINCT FROM rec.budget_cpny_id
                  AND mb.business_unit_id  IS NOT DISTINCT FROM rec.budget_business_unit_id
                  AND mb.department_fin_id IS NOT DISTINCT FROM rec.budget_department_fin_id
                  AND mb.account_id        IS NOT DISTINCT FROM rec.budget_account_id
                  AND mb.activity_id       IS NOT DISTINCT FROM rec.budget_activity_id
                  AND mb.activity_descr    IS NOT DISTINCT FROM rec.budget_activity_descr
                  AND mb.status = 'C';

                CONTINUE;
            END IF;

            ------------------------------------------------------------------
            -- CS PHASE 2
            ------------------------------------------------------------------
            v_book_unit :=
                CASE
                    WHEN COALESCE(rec_spb.qty,0) > 0
                     AND COALESCE(rec_spb.totalcost,0) <> 0
                        THEN COALESCE(rec_spb.totalcost,0) / rec_spb.qty
                    ELSE COALESCE(rec_spb.unitcost,0)
                END;

            IF p_activity = 'Submit' THEN
                v_remaining_qty :=
                    GREATEST(
                        COALESCE(rec_spb.qty_budget_spb,0)
                        - COALESCE(rec_spb.qty_budget_cs,0)
                        - COALESCE(rec_spb.qty_budget_issue,0)
                        - COALESCE(rec_spb.qty_budget_spb_completed,0),
                        0
                    );

                v_alloc_qty := LEAST(COALESCE(rec.qty,0), v_remaining_qty);

                -- Pool Book sudah habis -> CS tetap jalan secara operasional,
                -- tetapi stored procedure tidak melakukan movement budget Phase 2.
                IF v_alloc_qty <= 0 THEN
                    CONTINUE;
                END IF;

                v_book_amt := v_alloc_qty * v_book_unit;
                v_doc_amt  := v_selected_total * v_alloc_qty / NULLIF(rec.qty,0);

                -- Validasi IM Budget di budget key CS.
                SELECT
                    COALESCE(mb.totalbudget,0)
                    + COALESCE(mb.totalbudget_add,0)
                    - COALESCE(mb.total_reserve,0)
                    - COALESCE(mb.total_used,0)
                INTO v_available
                FROM ms_budget mb
                WHERE mb.perpost           IS NOT DISTINCT FROM rec.budget_perpost
                  AND mb.cpny_id           IS NOT DISTINCT FROM rec.budget_cpny_id
                  AND mb.business_unit_id  IS NOT DISTINCT FROM rec.budget_business_unit_id
                  AND mb.department_fin_id IS NOT DISTINCT FROM rec.budget_department_fin_id
                  AND mb.account_id        IS NOT DISTINCT FROM rec.budget_account_id
                  AND mb.activity_id       IS NOT DISTINCT FROM rec.budget_activity_id
                  AND mb.activity_descr    IS NOT DISTINCT FROM rec.budget_activity_descr
                  AND mb.status = 'C'
                LIMIT 1;

                IF NOT FOUND THEN
                    v_available := 0;
                END IF;

                v_same_budget_key :=
                       rec.budget_perpost           IS NOT DISTINCT FROM rec_spb.budget_perpost
                   AND rec.budget_cpny_id           IS NOT DISTINCT FROM rec_spb.budget_cpny_id
                   AND rec.budget_business_unit_id  IS NOT DISTINCT FROM rec_spb.budget_business_unit_id
                   AND rec.budget_department_fin_id IS NOT DISTINCT FROM rec_spb.budget_department_fin_id
                   AND rec.budget_account_id        IS NOT DISTINCT FROM rec_spb.budget_account_id
                   AND rec.budget_activity_id       IS NOT DISTINCT FROM rec_spb.budget_activity_id
                   AND rec.budget_activity_descr    IS NOT DISTINCT FROM rec_spb.budget_activity_descr;

                ------------------------------------------------------------------
                -- VALIDASI IM BUDGET CS PHASE 2
                --
                -- SAME BUDGET KEY:
                --   Reserve > Book : cek hanya selisih Reserve - Book.
                --   Reserve = Book : additional need = 0.
                --   Reserve < Book : additional need = 0.
                --
                -- DIFFERENT BUDGET KEY:
                --   Book dilepas pada budget key SPB.
                --   Reserve masuk pada budget key CS.
                --   Tidak boleh net silang, sehingga cek FULL nilai Reserve CS
                --   terhadap available pada budget key CS.
                ------------------------------------------------------------------
                IF v_same_budget_key THEN
                    v_additional_need :=
                        GREATEST(
                            COALESCE(v_doc_amt,0) - COALESCE(v_book_amt,0),
                            0
                        );
                ELSE
                    v_additional_need := COALESCE(v_doc_amt,0);
                END IF;

                IF COALESCE(v_additional_need,0) > 0
                   AND COALESCE(v_additional_need,0) > COALESCE(v_available,0)
                THEN
                    UPDATE tr_cs
                    SET flag_imbudget = TRUE,
                        updated_by    = p_user,
                        updated_at    = NOW()
                    WHERE csid = p_docid
                      AND COALESCE(flag_imbudget,FALSE) = FALSE;

                    RAISE NOTICE
                        'CS Phase2 budget insufficient: CS=% RB=% line=% same_key=% reserve=% released_book=% additional_need=% available=%',
                        p_docid,
                        rec_spb.spbid,
                        rec_spb.spb_no,
                        v_same_budget_key,
                        v_doc_amt,
                        v_book_amt,
                        v_additional_need,
                        v_available;
                END IF;

                -- 1) Release Book SPB memakai nominal SPB lama.
                IF COALESCE(v_book_amt,0) <> 0 THEN
                    v_budget_amt := -v_book_amt;
                    v_direction  := v_decrease;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'CS', CURRENT_DATE,
                        rec_spb.spbid, NULL, rec.sppbjktid, p_docid, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec_spb.budget_cpny_id, rec_spb.budget_business_unit_id, rec_spb.budget_department_fin_id,
                        rec_spb.budget_account_id, rec_spb.budget_activity_id, rec_spb.budget_activity_descr,
                        'Book', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_reserve    = COALESCE(mb.total_reserve,0) + v_budget_amt,
                        period01_reserve = COALESCE(mb.period01_reserve,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_reserve = COALESCE(mb.period02_reserve,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_reserve = COALESCE(mb.period03_reserve,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_reserve = COALESCE(mb.period04_reserve,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_reserve = COALESCE(mb.period05_reserve,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_reserve = COALESCE(mb.period06_reserve,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_reserve = COALESCE(mb.period07_reserve,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_reserve = COALESCE(mb.period08_reserve,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_reserve = COALESCE(mb.period09_reserve,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_reserve = COALESCE(mb.period10_reserve,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_reserve = COALESCE(mb.period11_reserve,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_reserve = COALESCE(mb.period12_reserve,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by       = p_user,
                        updated_at       = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec_spb.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec_spb.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec_spb.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec_spb.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec_spb.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec_spb.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec_spb.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                -- 2) Create Reserve CS memakai nilai/harga CS terbaru.
                IF COALESCE(v_doc_amt,0) <> 0 THEN
                    v_budget_amt := v_doc_amt;
                    v_direction  := v_increase;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'CS', CURRENT_DATE,
                        rec_spb.spbid, NULL, rec.sppbjktid, p_docid, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec.budget_cpny_id, rec.budget_business_unit_id, rec.budget_department_fin_id,
                        rec.budget_account_id, rec.budget_activity_id, rec.budget_activity_descr,
                        'Reserve', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_reserve    = COALESCE(mb.total_reserve,0) + v_budget_amt,
                        period01_reserve = COALESCE(mb.period01_reserve,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_reserve = COALESCE(mb.period02_reserve,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_reserve = COALESCE(mb.period03_reserve,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_reserve = COALESCE(mb.period04_reserve,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_reserve = COALESCE(mb.period05_reserve,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_reserve = COALESCE(mb.period06_reserve,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_reserve = COALESCE(mb.period07_reserve,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_reserve = COALESCE(mb.period08_reserve,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_reserve = COALESCE(mb.period09_reserve,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_reserve = COALESCE(mb.period10_reserve,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_reserve = COALESCE(mb.period11_reserve,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_reserve = COALESCE(mb.period12_reserve,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by       = p_user,
                        updated_at       = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                UPDATE tr_spb_detail
                SET qty_budget_cs = COALESCE(qty_budget_cs,0) + v_alloc_qty,
                    updated_by    = p_user,
                    updated_at    = NOW()
                WHERE id = rec_spb.id;

            ELSE
                -- Reject/Revise: kembalikan sebanyak qty CS yang masih tercatat
                -- pada cumulative qty_budget_cs.
                v_alloc_qty := LEAST(
                    COALESCE(rec.qty,0),
                    COALESCE(rec_spb.qty_budget_cs,0)
                );

                IF v_alloc_qty <= 0 THEN
                    CONTINUE;
                END IF;

                v_book_amt := v_alloc_qty * v_book_unit;
                v_doc_amt  := v_selected_total * v_alloc_qty / NULLIF(rec.qty,0);

                -- 1) Reverse Reserve CS.
                IF COALESCE(v_doc_amt,0) <> 0 THEN
                    v_budget_amt := -v_doc_amt;
                    v_direction  := v_decrease;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'CS', CURRENT_DATE,
                        rec_spb.spbid, NULL, rec.sppbjktid, p_docid, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec.budget_cpny_id, rec.budget_business_unit_id, rec.budget_department_fin_id,
                        rec.budget_account_id, rec.budget_activity_id, rec.budget_activity_descr,
                        'Reserve', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_reserve    = COALESCE(mb.total_reserve,0) + v_budget_amt,
                        period01_reserve = COALESCE(mb.period01_reserve,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_reserve = COALESCE(mb.period02_reserve,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_reserve = COALESCE(mb.period03_reserve,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_reserve = COALESCE(mb.period04_reserve,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_reserve = COALESCE(mb.period05_reserve,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_reserve = COALESCE(mb.period06_reserve,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_reserve = COALESCE(mb.period07_reserve,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_reserve = COALESCE(mb.period08_reserve,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_reserve = COALESCE(mb.period09_reserve,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_reserve = COALESCE(mb.period10_reserve,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_reserve = COALESCE(mb.period11_reserve,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_reserve = COALESCE(mb.period12_reserve,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by       = p_user,
                        updated_at       = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                -- 2) Restore Book SPB dengan nominal SPB lama.
                IF COALESCE(v_book_amt,0) <> 0 THEN
                    v_budget_amt := v_book_amt;
                    v_direction  := v_increase;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'CS', CURRENT_DATE,
                        rec_spb.spbid, NULL, rec.sppbjktid, p_docid, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec_spb.budget_cpny_id, rec_spb.budget_business_unit_id, rec_spb.budget_department_fin_id,
                        rec_spb.budget_account_id, rec_spb.budget_activity_id, rec_spb.budget_activity_descr,
                        'Book', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_reserve    = COALESCE(mb.total_reserve,0) + v_budget_amt,
                        period01_reserve = COALESCE(mb.period01_reserve,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_reserve = COALESCE(mb.period02_reserve,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_reserve = COALESCE(mb.period03_reserve,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_reserve = COALESCE(mb.period04_reserve,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_reserve = COALESCE(mb.period05_reserve,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_reserve = COALESCE(mb.period06_reserve,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_reserve = COALESCE(mb.period07_reserve,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_reserve = COALESCE(mb.period08_reserve,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_reserve = COALESCE(mb.period09_reserve,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_reserve = COALESCE(mb.period10_reserve,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_reserve = COALESCE(mb.period11_reserve,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_reserve = COALESCE(mb.period12_reserve,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by       = p_user,
                        updated_at       = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec_spb.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec_spb.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec_spb.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec_spb.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec_spb.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec_spb.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec_spb.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                UPDATE tr_spb_detail
                SET qty_budget_cs = GREATEST(COALESCE(qty_budget_cs,0) - v_alloc_qty,0),
                    updated_by    = p_user,
                    updated_at    = NOW()
                WHERE id = rec_spb.id;
            END IF;

        END LOOP;

        ------------------------------------------------------------------
        -- GROUP tr_budget - PHASE 1 STYLE
        --
        -- Setelah seluruh detail/counter diproses per line, ledger untuk
        -- dokumen ini diringkas menjadi 1 row per:
        --   document references
        --   + exact budget key
        --   + budget_flow
        --   + transaction_source
        --   + budget_direction
        --
        -- Detail qty/counter TIDAK digabung dan tetap tersimpan per source line.
        ------------------------------------------------------------------
        WITH moved AS (
            DELETE FROM tr_budget
            WHERE doctype = 'CS'
              AND refnbr = p_docid
              AND transaction_source = p_activity
              AND created_at >= (NOW() - INTERVAL '1 minutes')
              AND COALESCE(status,'A') = 'A'
            RETURNING
                refnbr, doctype, submitdate,
                spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                perpost_year, perpost_month,
                cpny_id, business_unit_id, department_fin_id,
                account_id, activity_id, activity_descr,
                budget_flow, transaction_source, budget_direction,
                budget_amount,
                status, created_by, created_at
        ),
        grouped AS (
            SELECT
                refnbr,
                doctype,
                submitdate,
                spbid,
                issueid,
                sppbjktid,
                csid,
                ponbr,
                imbudgetid,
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
                SUM(COALESCE(budget_amount,0))::NUMERIC(18,2) AS budget_amount,
                status,
                created_by,
                MIN(created_at) AS created_at
            FROM moved
            GROUP BY
                refnbr,
                doctype,
                submitdate,
                spbid,
                issueid,
                sppbjktid,
                csid,
                ponbr,
                imbudgetid,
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
                status,
                created_by
        )
        INSERT INTO tr_budget (
            refnbr, doctype, submitdate,
            spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
            perpost_year, perpost_month,
            cpny_id, business_unit_id, department_fin_id,
            account_id, activity_id, activity_descr,
            budget_flow, transaction_source, budget_direction,
            budget_amount,
            status, created_by, created_at
        )
        SELECT
            refnbr, doctype, submitdate,
            spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
            perpost_year, perpost_month,
            cpny_id, business_unit_id, department_fin_id,
            account_id, activity_id, activity_descr,
            budget_flow, transaction_source, budget_direction,
            budget_amount,
            status, created_by, created_at
        FROM grouped
        WHERE COALESCE(budget_amount,0) <> 0;

        RETURN;
    END IF; -- CS

    ------------------------------------------------------------------
    -- PO
    -- Submit:
    --   Reserve - ; Used +
    --
    -- Cancel / Reject / Reuse:
    --   Phase 1 : existing behavior, Used - remaining.
    --   Phase 2 : Used - eligible remaining, Book SPB + eligible,
    --             qty_budget_cs berkurang.
    --
    -- Completed tetap mengikuti behavior existing: Used - remaining,
    -- tanpa mengembalikan ke Book.
    ------------------------------------------------------------------
    IF p_doctype = 'PO' THEN

        IF p_activity NOT IN ('Submit','Cancel','Reject','Completed','Reuse') THEN
            RAISE NOTICE 'PO activity % tidak diproses', p_activity;
            RETURN;
        END IF;

        v_year  := EXTRACT(YEAR  FROM CURRENT_DATE)::INT;
        v_month := EXTRACT(MONTH FROM CURRENT_DATE)::INT;

        FOR rec IN
            SELECT
                d.id,
                d.ponbr,
                d.po_no,
                d.csid,
                d.cs_no,
                d.sppbjktid,
                d.sppbjktid_no,
                d.qty,
                d.qty_return,
                d.qty_received,
                d.qty_completed,
                d.totalcost,

                d.budget_perpost,
                d.budget_cpny_id,
                d.budget_business_unit_id,
                d.budget_department_fin_id,
                d.budget_account_id,
                d.budget_activity_id,
                d.budget_activity_descr,

                cd.sppbjkt_no AS cs_sppbjkt_no,
                sd.spbid      AS source_spbid,
                sd.spb_no     AS source_spb_no

            FROM tr_po_detail d
            LEFT JOIN tr_cs_detail cd
              ON cd.csid = d.csid
             AND cd.cs_no = d.cs_no
            LEFT JOIN tr_sppb_detail sd
              ON sd.sppbid = COALESCE(d.sppbjktid, cd.sppbjktid)
             AND sd.sppb_no = COALESCE(d.sppbjktid_no, cd.sppbjkt_no)
            WHERE d.ponbr = p_docid
              AND d.budget_cpny_id = p_cpny_id
            ORDER BY d.po_no, d.id
        LOOP

            IF COALESCE(rec.qty,0) <= 0 THEN
                CONTINUE;
            END IF;

            v_source_spbid  := rec.source_spbid;
            v_source_spb_no := rec.source_spb_no;
            v_phase2 := FALSE;

            IF v_source_spbid IS NOT NULL AND v_source_spb_no IS NOT NULL THEN
                SELECT s.*
                INTO rec_spb
                FROM tr_spb_detail s
                WHERE s.spbid  = v_source_spbid
                  AND s.spb_no = v_source_spb_no
                FOR UPDATE;

                IF FOUND AND rec_spb.qty_budget_spb IS NOT NULL THEN
                    v_phase2 := TRUE;
                END IF;
            END IF;

            IF v_phase2 THEN
                v_book_unit :=
                    CASE
                        WHEN COALESCE(rec_spb.qty,0) > 0
                         AND COALESCE(rec_spb.totalcost,0) <> 0
                            THEN COALESCE(rec_spb.totalcost,0) / rec_spb.qty
                        ELSE COALESCE(rec_spb.unitcost,0)
                    END;
            ELSE
                v_book_unit := 0;
            END IF;

            ------------------------------------------------------------------
            -- PO SUBMIT
            ------------------------------------------------------------------
            IF p_activity = 'Submit' THEN

                IF v_phase2 THEN
                    -- Hanya qty yang memang sudah tercatat sebagai qty_budget_cs
                    -- yang boleh dipindahkan dari Reserve ke Used.
                    v_alloc_qty := LEAST(
                        COALESCE(rec.qty,0),
                        COALESCE(rec_spb.qty_budget_cs,0)
                    );
                ELSE
                    v_alloc_qty := COALESCE(rec.qty,0);
                END IF;

                IF v_alloc_qty <= 0 THEN
                    CONTINUE;
                END IF;

                v_doc_amt := COALESCE(rec.totalcost,0)
                             * v_alloc_qty / NULLIF(rec.qty,0);

                -- Used +
                IF COALESCE(v_doc_amt,0) <> 0 THEN
                    v_budget_amt := v_doc_amt;
                    v_direction  := v_increase;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'PO', CURRENT_DATE,
                        CASE WHEN v_phase2 THEN rec_spb.spbid ELSE v_source_spbid END, NULL, rec.sppbjktid, rec.csid, p_docid, NULL,
                        v_year, v_month,
                        rec.budget_cpny_id, rec.budget_business_unit_id, rec.budget_department_fin_id,
                        rec.budget_account_id, rec.budget_activity_id, rec.budget_activity_descr,
                        'Used', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_used    = COALESCE(mb.total_used,0) + v_budget_amt,
                        period01_used = COALESCE(mb.period01_used,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_used = COALESCE(mb.period02_used,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_used = COALESCE(mb.period03_used,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_used = COALESCE(mb.period04_used,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_used = COALESCE(mb.period05_used,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_used = COALESCE(mb.period06_used,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_used = COALESCE(mb.period07_used,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_used = COALESCE(mb.period08_used,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_used = COALESCE(mb.period09_used,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_used = COALESCE(mb.period10_used,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_used = COALESCE(mb.period11_used,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_used = COALESCE(mb.period12_used,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by    = p_user,
                        updated_at    = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec.budget_activity_descr
                      AND mb.status = 'C';

                    -- Reserve -
                    v_budget_amt := -v_doc_amt;
                    v_direction  := v_decrease;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'PO', CURRENT_DATE,
                        CASE WHEN v_phase2 THEN rec_spb.spbid ELSE v_source_spbid END, NULL, rec.sppbjktid, rec.csid, p_docid, NULL,
                        v_year, v_month,
                        rec.budget_cpny_id, rec.budget_business_unit_id, rec.budget_department_fin_id,
                        rec.budget_account_id, rec.budget_activity_id, rec.budget_activity_descr,
                        'Reserve', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_reserve    = COALESCE(mb.total_reserve,0) + v_budget_amt,
                        period01_reserve = COALESCE(mb.period01_reserve,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_reserve = COALESCE(mb.period02_reserve,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_reserve = COALESCE(mb.period03_reserve,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_reserve = COALESCE(mb.period04_reserve,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_reserve = COALESCE(mb.period05_reserve,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_reserve = COALESCE(mb.period06_reserve,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_reserve = COALESCE(mb.period07_reserve,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_reserve = COALESCE(mb.period08_reserve,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_reserve = COALESCE(mb.period09_reserve,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_reserve = COALESCE(mb.period10_reserve,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_reserve = COALESCE(mb.period11_reserve,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_reserve = COALESCE(mb.period12_reserve,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by       = p_user,
                        updated_at       = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                CONTINUE;
            END IF;

            ------------------------------------------------------------------
            -- PO CANCEL / REJECT / REUSE / COMPLETED
            ------------------------------------------------------------------
            v_remaining_qty :=
                GREATEST(
                    COALESCE(rec.qty,0)
                    + COALESCE(rec.qty_return,0)
                    - COALESCE(rec.qty_received,0)
                    - COALESCE(rec.qty_completed,0),
                    0
                );

            IF v_remaining_qty <= 0 THEN
                CONTINUE;
            END IF;

            IF v_phase2 THEN
                -- Jangan reverse lebih banyak dari qty Phase 2 yang masih
                -- tercatat pada qty_budget_cs.
                v_alloc_qty := LEAST(
                    v_remaining_qty,
                    COALESCE(rec_spb.qty_budget_cs,0)
                );
            ELSE
                v_alloc_qty := v_remaining_qty;
            END IF;

            IF v_alloc_qty <= 0 THEN
                CONTINUE;
            END IF;

            v_doc_amt := COALESCE(rec.totalcost,0)
                         * v_alloc_qty / NULLIF(rec.qty,0);

            -- USED -
            IF COALESCE(v_doc_amt,0) <> 0 THEN
                v_budget_amt := -v_doc_amt;
                v_direction  := v_decrease;

                INSERT INTO tr_budget (
                    refnbr, doctype, submitdate,
                    spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                    perpost_year, perpost_month,
                    cpny_id, business_unit_id, department_fin_id,
                    account_id, activity_id, activity_descr,
                    budget_flow, transaction_source, budget_direction,
                    budget_amount,
                    status, created_by, created_at
                ) VALUES (
                    p_docid, 'PO', CURRENT_DATE,
                    CASE WHEN v_phase2 THEN rec_spb.spbid ELSE v_source_spbid END, NULL, rec.sppbjktid, rec.csid, p_docid, NULL,
                    v_year, v_month,
                    rec.budget_cpny_id, rec.budget_business_unit_id, rec.budget_department_fin_id,
                    rec.budget_account_id, rec.budget_activity_id, rec.budget_activity_descr,
                    'Used', p_activity, v_direction,
                    v_budget_amt,
                    'A', p_user, NOW()
                );

                UPDATE ms_budget mb
                SET
                    total_used    = COALESCE(mb.total_used,0) + v_budget_amt,
                    period01_used = COALESCE(mb.period01_used,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                    period02_used = COALESCE(mb.period02_used,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                    period03_used = COALESCE(mb.period03_used,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                    period04_used = COALESCE(mb.period04_used,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                    period05_used = COALESCE(mb.period05_used,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                    period06_used = COALESCE(mb.period06_used,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                    period07_used = COALESCE(mb.period07_used,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                    period08_used = COALESCE(mb.period08_used,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                    period09_used = COALESCE(mb.period09_used,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                    period10_used = COALESCE(mb.period10_used,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                    period11_used = COALESCE(mb.period11_used,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                    period12_used = COALESCE(mb.period12_used,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                    updated_by    = p_user,
                    updated_at    = NOW()
                WHERE mb.perpost           IS NOT DISTINCT FROM rec.budget_perpost
                  AND mb.cpny_id           IS NOT DISTINCT FROM rec.budget_cpny_id
                  AND mb.business_unit_id  IS NOT DISTINCT FROM rec.budget_business_unit_id
                  AND mb.department_fin_id IS NOT DISTINCT FROM rec.budget_department_fin_id
                  AND mb.account_id        IS NOT DISTINCT FROM rec.budget_account_id
                  AND mb.activity_id       IS NOT DISTINCT FROM rec.budget_activity_id
                  AND mb.activity_descr    IS NOT DISTINCT FROM rec.budget_activity_descr
                  AND mb.status = 'C';
            END IF;

            -- Phase 2 Cancel/Reject/Reuse: kembali ke SPB Book.
            IF v_phase2 AND p_activity IN ('Cancel','Reject','Reuse') THEN

                v_book_amt := v_alloc_qty * v_book_unit;

                IF COALESCE(v_book_amt,0) <> 0 THEN
                    v_budget_amt := v_book_amt;
                    v_direction  := v_increase;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'PO', CURRENT_DATE,
                        rec_spb.spbid, NULL, rec.sppbjktid, rec.csid, p_docid, NULL,
                        v_year, v_month,
                        rec_spb.budget_cpny_id, rec_spb.budget_business_unit_id, rec_spb.budget_department_fin_id,
                        rec_spb.budget_account_id, rec_spb.budget_activity_id, rec_spb.budget_activity_descr,
                        'Book', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_reserve    = COALESCE(mb.total_reserve,0) + v_budget_amt,
                        period01_reserve = COALESCE(mb.period01_reserve,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_reserve = COALESCE(mb.period02_reserve,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_reserve = COALESCE(mb.period03_reserve,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_reserve = COALESCE(mb.period04_reserve,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_reserve = COALESCE(mb.period05_reserve,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_reserve = COALESCE(mb.period06_reserve,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_reserve = COALESCE(mb.period07_reserve,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_reserve = COALESCE(mb.period08_reserve,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_reserve = COALESCE(mb.period09_reserve,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_reserve = COALESCE(mb.period10_reserve,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_reserve = COALESCE(mb.period11_reserve,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_reserve = COALESCE(mb.period12_reserve,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by       = p_user,
                        updated_at       = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec_spb.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec_spb.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec_spb.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec_spb.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec_spb.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec_spb.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec_spb.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                UPDATE tr_spb_detail
                SET qty_budget_cs = GREATEST(COALESCE(qty_budget_cs,0) - v_alloc_qty,0),
                    updated_by    = p_user,
                    updated_at    = NOW()
                WHERE id = rec_spb.id;
            END IF;

        END LOOP;

        ------------------------------------------------------------------
        -- GROUP tr_budget - PHASE 1 STYLE
        --
        -- Setelah seluruh detail/counter diproses per line, ledger untuk
        -- dokumen ini diringkas menjadi 1 row per:
        --   document references
        --   + exact budget key
        --   + budget_flow
        --   + transaction_source
        --   + budget_direction
        --
        -- Detail qty/counter TIDAK digabung dan tetap tersimpan per source line.
        ------------------------------------------------------------------
        WITH moved AS (
            DELETE FROM tr_budget
            WHERE doctype = 'PO'
              AND refnbr = p_docid
              AND transaction_source = p_activity
              AND created_at >= (NOW() - INTERVAL '1 minutes')
              AND COALESCE(status,'A') = 'A'
            RETURNING
                refnbr, doctype, submitdate,
                spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                perpost_year, perpost_month,
                cpny_id, business_unit_id, department_fin_id,
                account_id, activity_id, activity_descr,
                budget_flow, transaction_source, budget_direction,
                budget_amount,
                status, created_by, created_at
        ),
        grouped AS (
            SELECT
                refnbr,
                doctype,
                submitdate,
                spbid,
                issueid,
                sppbjktid,
                csid,
                ponbr,
                imbudgetid,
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
                SUM(COALESCE(budget_amount,0))::NUMERIC(18,2) AS budget_amount,
                status,
                created_by,
                MIN(created_at) AS created_at
            FROM moved
            GROUP BY
                refnbr,
                doctype,
                submitdate,
                spbid,
                issueid,
                sppbjktid,
                csid,
                ponbr,
                imbudgetid,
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
                status,
                created_by
        )
        INSERT INTO tr_budget (
            refnbr, doctype, submitdate,
            spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
            perpost_year, perpost_month,
            cpny_id, business_unit_id, department_fin_id,
            account_id, activity_id, activity_descr,
            budget_flow, transaction_source, budget_direction,
            budget_amount,
            status, created_by, created_at
        )
        SELECT
            refnbr, doctype, submitdate,
            spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
            perpost_year, perpost_month,
            cpny_id, business_unit_id, department_fin_id,
            account_id, activity_id, activity_descr,
            budget_flow, transaction_source, budget_direction,
            budget_amount,
            status, created_by, created_at
        FROM grouped
        WHERE COALESCE(budget_amount,0) <> 0;

        RETURN;
    END IF; -- PO

    ------------------------------------------------------------------
    -- IS / ISSUE NORMAL
    -- Phase 2 only jika source tr_spb_detail.qty_budget_spb NOT NULL.
    --
    -- Submit       : Book SPB - ; Used Issue + ; qty_budget_issue +
    -- Reject/Revise: Used Issue - ; Book SPB + ; qty_budget_issue -
    ------------------------------------------------------------------
    IF p_doctype = 'IS' THEN

        IF p_activity NOT IN ('Submit','Reject','Revise') THEN
            RAISE NOTICE 'IS activity % tidak diproses', p_activity;
            RETURN;
        END IF;

        v_year  := EXTRACT(YEAR  FROM CURRENT_DATE)::INT;
        v_month := EXTRACT(MONTH FROM CURRENT_DATE)::INT;

        SELECT h.imbudgetid
        INTO v_imbudgetid
        FROM tr_issue h
        WHERE h.issueid = p_docid
        LIMIT 1;

        FOR rec IN
            SELECT
                d.id,
                d.issueid,
                d.issue_no,
                d.spbid,
                d.spb_no,
                d.inventoryid,
                d.issue_qty,
                d.unitcost,

                d.budget_perpost,
                d.budget_cpny_id,
                d.budget_business_unit_id,
                d.budget_department_fin_id,
                d.budget_account_id,
                d.budget_activity_id,
                d.budget_activity_descr

            FROM tr_issue_detail d
            JOIN tr_issue h
              ON h.issueid = d.issueid
            WHERE d.issueid = p_docid
              AND d.budget_cpny_id = p_cpny_id
              AND upper(COALESCE(h.issuetype,'IS')) <> 'RI'
              AND COALESCE(d.issue_qty,0) > 0
            ORDER BY d.issue_no, d.id
        LOOP

            SELECT s.*
            INTO rec_spb
            FROM tr_spb_detail s
            WHERE s.spbid  = rec.spbid
              AND s.spb_no = rec.spb_no
            FOR UPDATE;

            -- Legacy / transaksi lama: tidak pernah membuat atau melepas Book.
            IF NOT FOUND OR rec_spb.qty_budget_spb IS NULL THEN
                CONTINUE;
            END IF;

            v_book_unit :=
                CASE
                    WHEN COALESCE(rec_spb.qty,0) > 0
                     AND COALESCE(rec_spb.totalcost,0) <> 0
                        THEN COALESCE(rec_spb.totalcost,0) / rec_spb.qty
                    ELSE COALESCE(rec_spb.unitcost,0)
                END;

            ------------------------------------------------------------------
            -- IS SUBMIT
            ------------------------------------------------------------------
            IF p_activity = 'Submit' THEN
                v_remaining_qty :=
                    GREATEST(
                        COALESCE(rec_spb.qty_budget_spb,0)
                        - COALESCE(rec_spb.qty_budget_cs,0)
                        - COALESCE(rec_spb.qty_budget_issue,0)
                        - COALESCE(rec_spb.qty_budget_spb_completed,0),
                        0
                    );

                v_alloc_qty := LEAST(
                    COALESCE(rec.issue_qty,0),
                    v_remaining_qty
                );

                -- Remaining sudah habis -> Issue tetap boleh berjalan operasional,
                -- namun budget Phase 2 dibypass.
                IF v_alloc_qty <= 0 THEN
                    CONTINUE;
                END IF;

                v_book_amt := v_alloc_qty * v_book_unit;
                v_doc_amt  := v_alloc_qty * COALESCE(rec.unitcost,0);

                ------------------------------------------------------------------
                -- VALIDASI IM BUDGET ISSUE PHASE 2
                --
                -- SAME BUDGET KEY:
                --   Issue > Book : cek hanya selisih Issue - Book.
                --   Issue = Book : additional need = 0, tidak perlu IM Budget.
                --   Issue < Book : additional need = 0, tidak perlu IM Budget.
                --
                -- DIFFERENT BUDGET KEY:
                --   Book dilepas pada budget key SPB.
                --   Used masuk pada budget key Issue.
                --   Tidak boleh net silang, sehingga cek FULL nilai Issue
                --   terhadap available budget pada budget key Issue.
                ------------------------------------------------------------------

                -- Available selalu dibaca dari budget key milik Issue.
                SELECT
                    COALESCE(mb.totalbudget,0)
                    + COALESCE(mb.totalbudget_add,0)
                    - COALESCE(mb.total_reserve,0)
                    - COALESCE(mb.total_used,0)
                INTO v_available
                FROM ms_budget mb
                WHERE mb.perpost           IS NOT DISTINCT FROM rec.budget_perpost
                  AND mb.cpny_id           IS NOT DISTINCT FROM rec.budget_cpny_id
                  AND mb.business_unit_id  IS NOT DISTINCT FROM rec.budget_business_unit_id
                  AND mb.department_fin_id IS NOT DISTINCT FROM rec.budget_department_fin_id
                  AND mb.account_id        IS NOT DISTINCT FROM rec.budget_account_id
                  AND mb.activity_id       IS NOT DISTINCT FROM rec.budget_activity_id
                  AND mb.activity_descr    IS NOT DISTINCT FROM rec.budget_activity_descr
                  AND mb.status = 'C'
                LIMIT 1;

                IF NOT FOUND THEN
                    v_available := 0;
                END IF;

                v_same_budget_key :=
                       rec.budget_perpost           IS NOT DISTINCT FROM rec_spb.budget_perpost
                   AND rec.budget_cpny_id           IS NOT DISTINCT FROM rec_spb.budget_cpny_id
                   AND rec.budget_business_unit_id  IS NOT DISTINCT FROM rec_spb.budget_business_unit_id
                   AND rec.budget_department_fin_id IS NOT DISTINCT FROM rec_spb.budget_department_fin_id
                   AND rec.budget_account_id        IS NOT DISTINCT FROM rec_spb.budget_account_id
                   AND rec.budget_activity_id       IS NOT DISTINCT FROM rec_spb.budget_activity_id
                   AND rec.budget_activity_descr    IS NOT DISTINCT FROM rec_spb.budget_activity_descr;

                IF v_same_budget_key THEN
                    -- Hanya tambahan di atas Book SPB lama yang perlu dicek.
                    v_additional_need :=
                        GREATEST(
                            COALESCE(v_doc_amt,0) - COALESCE(v_book_amt,0),
                            0
                        );
                ELSE
                    -- Budget key berbeda: Book SPB tidak boleh digunakan untuk
                    -- meng-offset Used Issue pada budget key yang berbeda.
                    v_additional_need := COALESCE(v_doc_amt,0);
                END IF;

                -- Hanya set IM Budget bila memang ada additional need
                -- dan available pada budget key Issue tidak mencukupi.
                IF COALESCE(v_additional_need,0) > 0
                   AND COALESCE(v_additional_need,0) > COALESCE(v_available,0)
                THEN
                    UPDATE tr_issue
                    SET flag_imbudget = TRUE,
                        updated_by    = p_user,
                        updated_at    = NOW()
                    WHERE issueid = p_docid
                      AND COALESCE(flag_imbudget,FALSE) = FALSE;

                    RAISE NOTICE
                        'IS Phase2 budget insufficient: IS=% RB=% line=% same_key=% used=% released_book=% additional_need=% available=%',
                        p_docid,
                        rec_spb.spbid,
                        rec_spb.spb_no,
                        v_same_budget_key,
                        v_doc_amt,
                        v_book_amt,
                        v_additional_need,
                        v_available;
                END IF;

                -- Book -
                IF COALESCE(v_book_amt,0) <> 0 THEN
                    v_budget_amt := -v_book_amt;
                    v_direction  := v_decrease;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'IS', CURRENT_DATE,
                        rec_spb.spbid, p_docid, NULL, NULL, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec_spb.budget_cpny_id, rec_spb.budget_business_unit_id, rec_spb.budget_department_fin_id,
                        rec_spb.budget_account_id, rec_spb.budget_activity_id, rec_spb.budget_activity_descr,
                        'Book', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_reserve    = COALESCE(mb.total_reserve,0) + v_budget_amt,
                        period01_reserve = COALESCE(mb.period01_reserve,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_reserve = COALESCE(mb.period02_reserve,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_reserve = COALESCE(mb.period03_reserve,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_reserve = COALESCE(mb.period04_reserve,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_reserve = COALESCE(mb.period05_reserve,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_reserve = COALESCE(mb.period06_reserve,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_reserve = COALESCE(mb.period07_reserve,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_reserve = COALESCE(mb.period08_reserve,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_reserve = COALESCE(mb.period09_reserve,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_reserve = COALESCE(mb.period10_reserve,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_reserve = COALESCE(mb.period11_reserve,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_reserve = COALESCE(mb.period12_reserve,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by       = p_user,
                        updated_at       = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec_spb.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec_spb.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec_spb.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec_spb.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec_spb.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec_spb.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec_spb.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                -- Used +
                IF COALESCE(v_doc_amt,0) <> 0 THEN
                    v_budget_amt := v_doc_amt;
                    v_direction  := v_increase;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'IS', CURRENT_DATE,
                        rec_spb.spbid, p_docid, NULL, NULL, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec.budget_cpny_id, rec.budget_business_unit_id, rec.budget_department_fin_id,
                        rec.budget_account_id, rec.budget_activity_id, rec.budget_activity_descr,
                        'Used', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_used    = COALESCE(mb.total_used,0) + v_budget_amt,
                        period01_used = COALESCE(mb.period01_used,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_used = COALESCE(mb.period02_used,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_used = COALESCE(mb.period03_used,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_used = COALESCE(mb.period04_used,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_used = COALESCE(mb.period05_used,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_used = COALESCE(mb.period06_used,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_used = COALESCE(mb.period07_used,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_used = COALESCE(mb.period08_used,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_used = COALESCE(mb.period09_used,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_used = COALESCE(mb.period10_used,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_used = COALESCE(mb.period11_used,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_used = COALESCE(mb.period12_used,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by    = p_user,
                        updated_at    = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                UPDATE tr_spb_detail
                SET qty_budget_issue = COALESCE(qty_budget_issue,0) + v_alloc_qty,
                    updated_by       = p_user,
                    updated_at       = NOW()
                WHERE id = rec_spb.id;

            ------------------------------------------------------------------
            -- IS REJECT / REVISE
            ------------------------------------------------------------------
            ELSE
                v_alloc_qty := LEAST(
                    COALESCE(rec.issue_qty,0),
                    COALESCE(rec_spb.qty_budget_issue,0)
                );

                IF v_alloc_qty <= 0 THEN
                    CONTINUE;
                END IF;

                v_book_amt := v_alloc_qty * v_book_unit;
                v_doc_amt  := v_alloc_qty * COALESCE(rec.unitcost,0);

                -- Used -
                IF COALESCE(v_doc_amt,0) <> 0 THEN
                    v_budget_amt := -v_doc_amt;
                    v_direction  := v_decrease;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'IS', CURRENT_DATE,
                        rec_spb.spbid, p_docid, NULL, NULL, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec.budget_cpny_id, rec.budget_business_unit_id, rec.budget_department_fin_id,
                        rec.budget_account_id, rec.budget_activity_id, rec.budget_activity_descr,
                        'Used', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_used    = COALESCE(mb.total_used,0) + v_budget_amt,
                        period01_used = COALESCE(mb.period01_used,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_used = COALESCE(mb.period02_used,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_used = COALESCE(mb.period03_used,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_used = COALESCE(mb.period04_used,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_used = COALESCE(mb.period05_used,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_used = COALESCE(mb.period06_used,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_used = COALESCE(mb.period07_used,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_used = COALESCE(mb.period08_used,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_used = COALESCE(mb.period09_used,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_used = COALESCE(mb.period10_used,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_used = COALESCE(mb.period11_used,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_used = COALESCE(mb.period12_used,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by    = p_user,
                        updated_at    = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                -- Book +
                IF COALESCE(v_book_amt,0) <> 0 THEN
                    v_budget_amt := v_book_amt;
                    v_direction  := v_increase;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'IS', CURRENT_DATE,
                        rec_spb.spbid, p_docid, NULL, NULL, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec_spb.budget_cpny_id, rec_spb.budget_business_unit_id, rec_spb.budget_department_fin_id,
                        rec_spb.budget_account_id, rec_spb.budget_activity_id, rec_spb.budget_activity_descr,
                        'Book', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_reserve    = COALESCE(mb.total_reserve,0) + v_budget_amt,
                        period01_reserve = COALESCE(mb.period01_reserve,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_reserve = COALESCE(mb.period02_reserve,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_reserve = COALESCE(mb.period03_reserve,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_reserve = COALESCE(mb.period04_reserve,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_reserve = COALESCE(mb.period05_reserve,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_reserve = COALESCE(mb.period06_reserve,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_reserve = COALESCE(mb.period07_reserve,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_reserve = COALESCE(mb.period08_reserve,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_reserve = COALESCE(mb.period09_reserve,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_reserve = COALESCE(mb.period10_reserve,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_reserve = COALESCE(mb.period11_reserve,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_reserve = COALESCE(mb.period12_reserve,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by       = p_user,
                        updated_at       = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec_spb.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec_spb.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec_spb.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec_spb.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec_spb.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec_spb.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec_spb.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                UPDATE tr_spb_detail
                SET qty_budget_issue = GREATEST(COALESCE(qty_budget_issue,0) - v_alloc_qty,0),
                    updated_by       = p_user,
                    updated_at       = NOW()
                WHERE id = rec_spb.id;
            END IF;

        END LOOP;

        ------------------------------------------------------------------
        -- GROUP tr_budget - PHASE 1 STYLE
        --
        -- Setelah seluruh detail/counter diproses per line, ledger untuk
        -- dokumen ini diringkas menjadi 1 row per:
        --   document references
        --   + exact budget key
        --   + budget_flow
        --   + transaction_source
        --   + budget_direction
        --
        -- Detail qty/counter TIDAK digabung dan tetap tersimpan per source line.
        ------------------------------------------------------------------
        WITH moved AS (
            DELETE FROM tr_budget
            WHERE doctype = 'IS'
              AND refnbr = p_docid
              AND transaction_source = p_activity
              AND created_at >= (NOW() - INTERVAL '1 minutes')
              AND COALESCE(status,'A') = 'A'
            RETURNING
                refnbr, doctype, submitdate,
                spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                perpost_year, perpost_month,
                cpny_id, business_unit_id, department_fin_id,
                account_id, activity_id, activity_descr,
                budget_flow, transaction_source, budget_direction,
                budget_amount,
                status, created_by, created_at
        ),
        grouped AS (
            SELECT
                refnbr,
                doctype,
                submitdate,
                spbid,
                issueid,
                sppbjktid,
                csid,
                ponbr,
                imbudgetid,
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
                SUM(COALESCE(budget_amount,0))::NUMERIC(18,2) AS budget_amount,
                status,
                created_by,
                MIN(created_at) AS created_at
            FROM moved
            GROUP BY
                refnbr,
                doctype,
                submitdate,
                spbid,
                issueid,
                sppbjktid,
                csid,
                ponbr,
                imbudgetid,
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
                status,
                created_by
        )
        INSERT INTO tr_budget (
            refnbr, doctype, submitdate,
            spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
            perpost_year, perpost_month,
            cpny_id, business_unit_id, department_fin_id,
            account_id, activity_id, activity_descr,
            budget_flow, transaction_source, budget_direction,
            budget_amount,
            status, created_by, created_at
        )
        SELECT
            refnbr, doctype, submitdate,
            spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
            perpost_year, perpost_month,
            cpny_id, business_unit_id, department_fin_id,
            account_id, activity_id, activity_descr,
            budget_flow, transaction_source, budget_direction,
            budget_amount,
            status, created_by, created_at
        FROM grouped
        WHERE COALESCE(budget_amount,0) <> 0;

        RETURN;
    END IF; -- IS

    ------------------------------------------------------------------
    -- ISR / ISSUE RETURN
    -- Source table tetap tr_issue dengan issuetype='RI'.
    -- Ledger memakai doctype='ISR', refnbr dan issueid = nomor IS Return.
    --
    -- Submit       : Book + ; Used original Issue - ; qty_budget_issue -
    -- Reject/Revise: Book - ; Used original Issue + ; qty_budget_issue +
    --
    -- ISR tidak membuat flag IM Budget baru karena sifatnya reversal.
    ------------------------------------------------------------------
    IF p_doctype = 'ISR' THEN

        IF p_activity NOT IN ('Submit','Reject','Revise') THEN
            RAISE NOTICE 'ISR activity % tidak diproses', p_activity;
            RETURN;
        END IF;

        v_year  := EXTRACT(YEAR  FROM CURRENT_DATE)::INT;
        v_month := EXTRACT(MONTH FROM CURRENT_DATE)::INT;

        SELECT h.ref_issueid, h.imbudgetid
        INTO v_original_issueid, v_imbudgetid
        FROM tr_issue h
        WHERE h.issueid = p_docid
          AND upper(COALESCE(h.issuetype,'')) = 'RI'
        LIMIT 1;

        IF v_original_issueid IS NULL THEN
            RAISE NOTICE 'ISR % tidak mempunyai ref_issueid original', p_docid;
            RETURN;
        END IF;

        FOR rec IN
            SELECT
                d.id,
                d.issueid,
                d.issue_no,
                d.spbid,
                d.spb_no,
                d.inventoryid,
                d.qty_return,

                d.budget_perpost,
                d.budget_cpny_id,
                d.budget_business_unit_id,
                d.budget_department_fin_id,
                d.budget_account_id,
                d.budget_activity_id,
                d.budget_activity_descr

            FROM tr_issue_detail d
            WHERE d.issueid = p_docid
              AND d.budget_cpny_id = p_cpny_id
              AND COALESCE(d.qty_return,0) > 0
            ORDER BY d.issue_no, d.id
        LOOP

            SELECT s.*
            INTO rec_spb
            FROM tr_spb_detail s
            WHERE s.spbid  = rec.spbid
              AND s.spb_no = rec.spb_no
            FOR UPDATE;

            -- Legacy / transaksi sebelum Phase 2 tidak melakukan reversal Book.
            IF NOT FOUND OR rec_spb.qty_budget_spb IS NULL THEN
                CONTINUE;
            END IF;

            -- Cari Issue original berdasarkan ref_issueid + SPB detail + inventory
            -- dan budget key. Harga Used reversal harus memakai harga Issue original.
            SELECT
                COALESCE(SUM(COALESCE(od.issue_qty,0)),0) AS original_issue_qty,
                CASE
                    WHEN COALESCE(SUM(COALESCE(od.issue_qty,0)),0) > 0
                    THEN
                        SUM(COALESCE(od.issue_qty,0) * COALESCE(od.unitcost,0))
                        / SUM(COALESCE(od.issue_qty,0))
                    ELSE 0
                END AS original_unitcost,

                od.budget_perpost,
                od.budget_cpny_id,
                od.budget_business_unit_id,
                od.budget_department_fin_id,
                od.budget_account_id,
                od.budget_activity_id,
                od.budget_activity_descr

            INTO rec_orig_issue
            FROM tr_issue_detail od
            WHERE od.issueid = v_original_issueid
              AND od.spbid   = rec.spbid
              AND od.spb_no  = rec.spb_no
              AND od.inventoryid IS NOT DISTINCT FROM rec.inventoryid
              AND od.budget_perpost           IS NOT DISTINCT FROM rec.budget_perpost
              AND od.budget_cpny_id           IS NOT DISTINCT FROM rec.budget_cpny_id
              AND od.budget_business_unit_id  IS NOT DISTINCT FROM rec.budget_business_unit_id
              AND od.budget_department_fin_id IS NOT DISTINCT FROM rec.budget_department_fin_id
              AND od.budget_account_id        IS NOT DISTINCT FROM rec.budget_account_id
              AND od.budget_activity_id       IS NOT DISTINCT FROM rec.budget_activity_id
              AND od.budget_activity_descr    IS NOT DISTINCT FROM rec.budget_activity_descr
            GROUP BY
                od.budget_perpost,
                od.budget_cpny_id,
                od.budget_business_unit_id,
                od.budget_department_fin_id,
                od.budget_account_id,
                od.budget_activity_id,
                od.budget_activity_descr
            LIMIT 1;

            IF NOT FOUND OR COALESCE(rec_orig_issue.original_issue_qty,0) <= 0 THEN
                RAISE NOTICE
                    'ISR original detail tidak ditemukan: ISR=% original=% RB=% line=% inventory=%',
                    p_docid, v_original_issueid, rec.spbid, rec.spb_no, rec.inventoryid;
                CONTINUE;
            END IF;

            v_original_issue_qty := COALESCE(rec_orig_issue.original_issue_qty,0);

            v_book_unit :=
                CASE
                    WHEN COALESCE(rec_spb.qty,0) > 0
                     AND COALESCE(rec_spb.totalcost,0) <> 0
                        THEN COALESCE(rec_spb.totalcost,0) / rec_spb.qty
                    ELSE COALESCE(rec_spb.unitcost,0)
                END;

            ------------------------------------------------------------------
            -- ISR SUBMIT
            ------------------------------------------------------------------
            IF p_activity = 'Submit' THEN

                -- qty_budget_issue adalah cumulative Phase 2 qty yang masih Used.
                -- Jangan pernah membuatnya negatif.
                v_alloc_qty := LEAST(
                    COALESCE(rec.qty_return,0),
                    COALESCE(rec_spb.qty_budget_issue,0),
                    v_original_issue_qty
                );

                IF v_alloc_qty <= 0 THEN
                    CONTINUE;
                END IF;

                v_book_amt := v_alloc_qty * v_book_unit;
                v_doc_amt  := v_alloc_qty * COALESCE(rec_orig_issue.original_unitcost,0);

                -- Book +
                IF COALESCE(v_book_amt,0) <> 0 THEN
                    v_budget_amt := v_book_amt;
                    v_direction  := v_increase;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'ISR', CURRENT_DATE,
                        rec_spb.spbid, p_docid, NULL, NULL, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec_spb.budget_cpny_id, rec_spb.budget_business_unit_id, rec_spb.budget_department_fin_id,
                        rec_spb.budget_account_id, rec_spb.budget_activity_id, rec_spb.budget_activity_descr,
                        'Book', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_reserve    = COALESCE(mb.total_reserve,0) + v_budget_amt,
                        period01_reserve = COALESCE(mb.period01_reserve,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_reserve = COALESCE(mb.period02_reserve,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_reserve = COALESCE(mb.period03_reserve,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_reserve = COALESCE(mb.period04_reserve,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_reserve = COALESCE(mb.period05_reserve,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_reserve = COALESCE(mb.period06_reserve,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_reserve = COALESCE(mb.period07_reserve,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_reserve = COALESCE(mb.period08_reserve,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_reserve = COALESCE(mb.period09_reserve,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_reserve = COALESCE(mb.period10_reserve,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_reserve = COALESCE(mb.period11_reserve,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_reserve = COALESCE(mb.period12_reserve,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by       = p_user,
                        updated_at       = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec_spb.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec_spb.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec_spb.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec_spb.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec_spb.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec_spb.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec_spb.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                -- Used original Issue -
                IF COALESCE(v_doc_amt,0) <> 0 THEN
                    v_budget_amt := -v_doc_amt;
                    v_direction  := v_decrease;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'ISR', CURRENT_DATE,
                        rec_spb.spbid, p_docid, NULL, NULL, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec_orig_issue.budget_cpny_id, rec_orig_issue.budget_business_unit_id, rec_orig_issue.budget_department_fin_id,
                        rec_orig_issue.budget_account_id, rec_orig_issue.budget_activity_id, rec_orig_issue.budget_activity_descr,
                        'Used', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_used    = COALESCE(mb.total_used,0) + v_budget_amt,
                        period01_used = COALESCE(mb.period01_used,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_used = COALESCE(mb.period02_used,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_used = COALESCE(mb.period03_used,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_used = COALESCE(mb.period04_used,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_used = COALESCE(mb.period05_used,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_used = COALESCE(mb.period06_used,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_used = COALESCE(mb.period07_used,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_used = COALESCE(mb.period08_used,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_used = COALESCE(mb.period09_used,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_used = COALESCE(mb.period10_used,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_used = COALESCE(mb.period11_used,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_used = COALESCE(mb.period12_used,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by    = p_user,
                        updated_at    = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec_orig_issue.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec_orig_issue.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec_orig_issue.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec_orig_issue.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec_orig_issue.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec_orig_issue.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec_orig_issue.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                UPDATE tr_spb_detail
                SET qty_budget_issue = GREATEST(COALESCE(qty_budget_issue,0) - v_alloc_qty,0),
                    updated_by       = p_user,
                    updated_at       = NOW()
                WHERE id = rec_spb.id;

            ------------------------------------------------------------------
            -- ISR REJECT / REVISE
            ------------------------------------------------------------------
            ELSE
                -- Saat ISR dibatalkan, Book yang pernah dikembalikan harus
                -- dikonsumsi kembali. Cap dengan remaining Book saat ini.
                v_remaining_qty :=
                    GREATEST(
                        COALESCE(rec_spb.qty_budget_spb,0)
                        - COALESCE(rec_spb.qty_budget_cs,0)
                        - COALESCE(rec_spb.qty_budget_issue,0)
                        - COALESCE(rec_spb.qty_budget_spb_completed,0),
                        0
                    );

                v_alloc_qty := LEAST(
                    COALESCE(rec.qty_return,0),
                    v_remaining_qty,
                    v_original_issue_qty
                );

                IF v_alloc_qty <= 0 THEN
                    CONTINUE;
                END IF;

                v_book_amt := v_alloc_qty * v_book_unit;
                v_doc_amt  := v_alloc_qty * COALESCE(rec_orig_issue.original_unitcost,0);

                -- Book -
                IF COALESCE(v_book_amt,0) <> 0 THEN
                    v_budget_amt := -v_book_amt;
                    v_direction  := v_decrease;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'ISR', CURRENT_DATE,
                        rec_spb.spbid, p_docid, NULL, NULL, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec_spb.budget_cpny_id, rec_spb.budget_business_unit_id, rec_spb.budget_department_fin_id,
                        rec_spb.budget_account_id, rec_spb.budget_activity_id, rec_spb.budget_activity_descr,
                        'Book', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_reserve    = COALESCE(mb.total_reserve,0) + v_budget_amt,
                        period01_reserve = COALESCE(mb.period01_reserve,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_reserve = COALESCE(mb.period02_reserve,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_reserve = COALESCE(mb.period03_reserve,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_reserve = COALESCE(mb.period04_reserve,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_reserve = COALESCE(mb.period05_reserve,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_reserve = COALESCE(mb.period06_reserve,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_reserve = COALESCE(mb.period07_reserve,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_reserve = COALESCE(mb.period08_reserve,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_reserve = COALESCE(mb.period09_reserve,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_reserve = COALESCE(mb.period10_reserve,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_reserve = COALESCE(mb.period11_reserve,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_reserve = COALESCE(mb.period12_reserve,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by       = p_user,
                        updated_at       = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec_spb.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec_spb.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec_spb.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec_spb.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec_spb.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec_spb.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec_spb.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                -- Used original Issue +
                IF COALESCE(v_doc_amt,0) <> 0 THEN
                    v_budget_amt := v_doc_amt;
                    v_direction  := v_increase;

                    INSERT INTO tr_budget (
                        refnbr, doctype, submitdate,
                        spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                        perpost_year, perpost_month,
                        cpny_id, business_unit_id, department_fin_id,
                        account_id, activity_id, activity_descr,
                        budget_flow, transaction_source, budget_direction,
                        budget_amount,
                        status, created_by, created_at
                    ) VALUES (
                        p_docid, 'ISR', CURRENT_DATE,
                        rec_spb.spbid, p_docid, NULL, NULL, NULL, v_imbudgetid,
                        v_year, v_month,
                        rec_orig_issue.budget_cpny_id, rec_orig_issue.budget_business_unit_id, rec_orig_issue.budget_department_fin_id,
                        rec_orig_issue.budget_account_id, rec_orig_issue.budget_activity_id, rec_orig_issue.budget_activity_descr,
                        'Used', p_activity, v_direction,
                        v_budget_amt,
                        'A', p_user, NOW()
                    );

                    UPDATE ms_budget mb
                    SET
                        total_used    = COALESCE(mb.total_used,0) + v_budget_amt,
                        period01_used = COALESCE(mb.period01_used,0) + CASE WHEN v_month = 1  THEN v_budget_amt ELSE 0 END,
                        period02_used = COALESCE(mb.period02_used,0) + CASE WHEN v_month = 2  THEN v_budget_amt ELSE 0 END,
                        period03_used = COALESCE(mb.period03_used,0) + CASE WHEN v_month = 3  THEN v_budget_amt ELSE 0 END,
                        period04_used = COALESCE(mb.period04_used,0) + CASE WHEN v_month = 4  THEN v_budget_amt ELSE 0 END,
                        period05_used = COALESCE(mb.period05_used,0) + CASE WHEN v_month = 5  THEN v_budget_amt ELSE 0 END,
                        period06_used = COALESCE(mb.period06_used,0) + CASE WHEN v_month = 6  THEN v_budget_amt ELSE 0 END,
                        period07_used = COALESCE(mb.period07_used,0) + CASE WHEN v_month = 7  THEN v_budget_amt ELSE 0 END,
                        period08_used = COALESCE(mb.period08_used,0) + CASE WHEN v_month = 8  THEN v_budget_amt ELSE 0 END,
                        period09_used = COALESCE(mb.period09_used,0) + CASE WHEN v_month = 9  THEN v_budget_amt ELSE 0 END,
                        period10_used = COALESCE(mb.period10_used,0) + CASE WHEN v_month = 10 THEN v_budget_amt ELSE 0 END,
                        period11_used = COALESCE(mb.period11_used,0) + CASE WHEN v_month = 11 THEN v_budget_amt ELSE 0 END,
                        period12_used = COALESCE(mb.period12_used,0) + CASE WHEN v_month = 12 THEN v_budget_amt ELSE 0 END,
                        updated_by    = p_user,
                        updated_at    = NOW()
                    WHERE mb.perpost           IS NOT DISTINCT FROM rec_orig_issue.budget_perpost
                      AND mb.cpny_id           IS NOT DISTINCT FROM rec_orig_issue.budget_cpny_id
                      AND mb.business_unit_id  IS NOT DISTINCT FROM rec_orig_issue.budget_business_unit_id
                      AND mb.department_fin_id IS NOT DISTINCT FROM rec_orig_issue.budget_department_fin_id
                      AND mb.account_id        IS NOT DISTINCT FROM rec_orig_issue.budget_account_id
                      AND mb.activity_id       IS NOT DISTINCT FROM rec_orig_issue.budget_activity_id
                      AND mb.activity_descr    IS NOT DISTINCT FROM rec_orig_issue.budget_activity_descr
                      AND mb.status = 'C';
                END IF;

                UPDATE tr_spb_detail
                SET qty_budget_issue = COALESCE(qty_budget_issue,0) + v_alloc_qty,
                    updated_by       = p_user,
                    updated_at       = NOW()
                WHERE id = rec_spb.id;

            END IF;

        END LOOP;

        ------------------------------------------------------------------
        -- GROUP tr_budget - PHASE 1 STYLE
        --
        -- Setelah seluruh detail/counter diproses per line, ledger untuk
        -- dokumen ini diringkas menjadi 1 row per:
        --   document references
        --   + exact budget key
        --   + budget_flow
        --   + transaction_source
        --   + budget_direction
        --
        -- Detail qty/counter TIDAK digabung dan tetap tersimpan per source line.
        ------------------------------------------------------------------
        WITH moved AS (
            DELETE FROM tr_budget
            WHERE doctype = 'ISR'
              AND refnbr = p_docid
              AND transaction_source = p_activity
              AND created_at >= (NOW() - INTERVAL '1 minutes')
              AND COALESCE(status,'A') = 'A'
            RETURNING
                refnbr, doctype, submitdate,
                spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
                perpost_year, perpost_month,
                cpny_id, business_unit_id, department_fin_id,
                account_id, activity_id, activity_descr,
                budget_flow, transaction_source, budget_direction,
                budget_amount,
                status, created_by, created_at
        ),
        grouped AS (
            SELECT
                refnbr,
                doctype,
                submitdate,
                spbid,
                issueid,
                sppbjktid,
                csid,
                ponbr,
                imbudgetid,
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
                SUM(COALESCE(budget_amount,0))::NUMERIC(18,2) AS budget_amount,
                status,
                created_by,
                MIN(created_at) AS created_at
            FROM moved
            GROUP BY
                refnbr,
                doctype,
                submitdate,
                spbid,
                issueid,
                sppbjktid,
                csid,
                ponbr,
                imbudgetid,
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
                status,
                created_by
        )
        INSERT INTO tr_budget (
            refnbr, doctype, submitdate,
            spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
            perpost_year, perpost_month,
            cpny_id, business_unit_id, department_fin_id,
            account_id, activity_id, activity_descr,
            budget_flow, transaction_source, budget_direction,
            budget_amount,
            status, created_by, created_at
        )
        SELECT
            refnbr, doctype, submitdate,
            spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
            perpost_year, perpost_month,
            cpny_id, business_unit_id, department_fin_id,
            account_id, activity_id, activity_descr,
            budget_flow, transaction_source, budget_direction,
            budget_amount,
            status, created_by, created_at
        FROM grouped
        WHERE COALESCE(budget_amount,0) <> 0;

        RETURN;
    END IF; -- ISR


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
								spbid, issueid, sppbjktid, csid, ponbr, imbudgetid,
								perpost_year, perpost_month,
								cpny_id, business_unit_id, department_fin_id, account_id, activity_id, activity_descr,
								budget_flow, transaction_source, budget_direction,
								budget_amount,
								status, created_by, created_at
						) VALUES (
								rec.imbudgetid, 'IM', CURRENT_DATE,
								NULL, NULL, rec.sppbjktid, rec.csid, NULL, rec.imbudgetid,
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
