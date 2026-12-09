-- Operation Non Teknik > Daily Parking: one report per company + department + day (db_das_test / pgsql5). Idempotent.
-- Detail rows point at the Master Setup ids (ms_department_position / ms_department_shift / ms_parking_type / ms_pk_equipment).

CREATE TABLE IF NOT EXISTS tr_pkr_daily (
    id bigserial PRIMARY KEY,
    doc_no varchar(20),                         -- DPKR + YY + MM + 5 digit running number, e.g. DPKR261200001 (made on the first Save Draft)
    cpny_id varchar(20) NOT NULL,               -- ms_company.cpny_id (db_iamsystem)
    department_id varchar(50) NOT NULL,         -- ms_department.department_id (db_iamsystem), e.g. CARPARK
    report_date date NOT NULL,
    status varchar(1) NOT NULL DEFAULT 'D',     -- D Draft, P On Progress, C Completed, R Rejected, X Cancelled (see opnonteknik_daily_approval.sql)
    lot_weekday int,                            -- Total Lot Parkir Weekday
    lot_weekend int,                            -- Total Lot Parkir Weekend
    created_by varchar(50), created_at timestamp,
    updated_by varchar(50), updated_at timestamp,
    completed_by varchar(50), completed_at timestamp   -- Submit
);

-- one live report per company + department + day; a Rejected or Cancelled one frees the day for a new report
DROP INDEX IF EXISTS ux_tr_pkr_daily;
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_live ON tr_pkr_daily (cpny_id, department_id, report_date) WHERE status NOT IN ('X', 'R');
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_docno ON tr_pkr_daily (doc_no);

-- Man Power: head count per position and shift
CREATE TABLE IF NOT EXISTS tr_pkr_daily_manpower (
    id bigserial PRIMARY KEY,
    report_id bigint NOT NULL REFERENCES tr_pkr_daily (id) ON DELETE CASCADE,
    position_id bigint NOT NULL,                -- ms_department_position.id
    shift_id bigint NOT NULL,                   -- ms_department_shift.id
    qty int NOT NULL DEFAULT 0
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_manpower ON tr_pkr_daily_manpower (report_id, position_id, shift_id);

-- Man Power: comment per position
CREATE TABLE IF NOT EXISTS tr_pkr_daily_manpower_note (
    id bigserial PRIMARY KEY,
    report_id bigint NOT NULL REFERENCES tr_pkr_daily (id) ON DELETE CASCADE,
    position_id bigint NOT NULL,
    remark varchar(500),
    existing_total int                          -- Existing (standard) head count typed by the user for this day; Actual is compared with it
);
ALTER TABLE tr_pkr_daily_manpower_note ADD COLUMN IF NOT EXISTS existing_total int;
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_manpower_note ON tr_pkr_daily_manpower_note (report_id, position_id);

-- Quantity and Income: one value per Sub Type (ms_parking_type, section QTY or INC)
CREATE TABLE IF NOT EXISTS tr_pkr_daily_value (
    id bigserial PRIMARY KEY,
    report_id bigint NOT NULL REFERENCES tr_pkr_daily (id) ON DELETE CASCADE,
    type_id bigint NOT NULL,                    -- ms_parking_type.id (a Sub Type)
    value numeric(18,2) NOT NULL DEFAULT 0
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_value ON tr_pkr_daily_value (report_id, type_id);

-- Statistik Lama Parkir: count per duration bucket and vehicle Sub Type (Casual / Pass)
CREATE TABLE IF NOT EXISTS tr_pkr_daily_stat (
    id bigserial PRIMARY KEY,
    report_id bigint NOT NULL REFERENCES tr_pkr_daily (id) ON DELETE CASCADE,
    bucket varchar(10) NOT NULL,                -- 0-1, 1-2, 2-3, 3-4, 4-5, 5-10, 10+
    type_id bigint NOT NULL,                    -- ms_parking_type.id (Casual / Pass under CAR, Motorcycle, Box / Truck)
    qty int NOT NULL DEFAULT 0
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_stat ON tr_pkr_daily_stat (report_id, bucket, type_id);

-- Parking Equipment: working / broken count per item
CREATE TABLE IF NOT EXISTS tr_pkr_daily_equipment (
    id bigserial PRIMARY KEY,
    report_id bigint NOT NULL REFERENCES tr_pkr_daily (id) ON DELETE CASCADE,
    equipment_id bigint NOT NULL,               -- ms_pk_equipment.id
    baik int NOT NULL DEFAULT 0,
    rusak int NOT NULL DEFAULT 0,
    remark varchar(500)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_equipment ON tr_pkr_daily_equipment (report_id, equipment_id);

-- Total Lot Parkir per vehicle type (Total Lot = Car + Motorcycle + Box/Truck, saved into lot_weekday / lot_weekend by day type)
ALTER TABLE tr_pkr_daily ADD COLUMN IF NOT EXISTS lot_car int;
ALTER TABLE tr_pkr_daily ADD COLUMN IF NOT EXISTS lot_motorcycle int;
ALTER TABLE tr_pkr_daily ADD COLUMN IF NOT EXISTS lot_truck int;
