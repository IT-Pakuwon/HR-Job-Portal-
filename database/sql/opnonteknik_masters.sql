-- Operation Non Teknik > Master Setup: parking daily report masters (db_das_test / pgsql5). Idempotent.
-- Every master belongs to a company (ms_company.cpny_id in db_iamsystem: AW, EP, PSA, GPS). Sub Type follows its Type's company.
-- The seed is created once per company.
-- status: 'A' active, 'I' inactive (masters are switched off, never deleted, so old reports keep their labels).

CREATE TABLE IF NOT EXISTS ms_department_position (
    id bigserial PRIMARY KEY,
    cpny_id varchar(20) NOT NULL,               -- ms_company.cpny_id (db_iamsystem)
    department_id varchar(50) NOT NULL,         -- ms_department.department_id (db_iamsystem)
    emp_type varchar(20) NOT NULL,              -- Inhouse / Outsource
    position_name varchar(100) NOT NULL,
    sort_no int NOT NULL DEFAULT 0,
    status varchar(1) NOT NULL DEFAULT 'A',
    created_by varchar(50), created_at timestamp, updated_by varchar(50), updated_at timestamp
);
ALTER TABLE ms_department_position DROP COLUMN IF EXISTS existing_total;
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_department_position ON ms_department_position (cpny_id, department_id, emp_type, position_name);

CREATE TABLE IF NOT EXISTS ms_department_shift (
    id bigserial PRIMARY KEY,
    cpny_id varchar(20) NOT NULL,               -- ms_company.cpny_id (db_iamsystem)
    department_id varchar(50) NOT NULL,         -- ms_department.department_id (db_iamsystem)
    emp_type varchar(20) NOT NULL,              -- Inhouse / Outsource
    shift_name varchar(100) NOT NULL,
    time_from time, time_to time,
    is_off boolean NOT NULL DEFAULT false,
    sort_no int NOT NULL DEFAULT 0,
    status varchar(1) NOT NULL DEFAULT 'A',
    created_by varchar(50), created_at timestamp, updated_by varchar(50), updated_at timestamp
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_department_shift ON ms_department_shift (cpny_id, department_id, emp_type, shift_name);

CREATE TABLE IF NOT EXISTS ms_parking_type (
    id bigserial PRIMARY KEY,
    cpny_id varchar(20) NOT NULL,               -- ms_company.cpny_id (db_iamsystem)
    section varchar(3) NOT NULL,                -- QTY (Quantity) / INC (Income)
    parent_id bigint REFERENCES ms_parking_type (id), -- NULL = Type (header row); set = Sub Type under that header
    type_name varchar(100) NOT NULL,
    auto_source varchar(20),                    -- where an Auto value comes from: VPS_VALET = valet transactions in BigQuery (count for Quantity, paid amount for Income)
    is_auto boolean NOT NULL DEFAULT false,     -- Sub Type only: value pulled from another system (e.g. VPS), user may edit
    sort_no int NOT NULL DEFAULT 0,
    status varchar(1) NOT NULL DEFAULT 'A',
    created_by varchar(50), created_at timestamp, updated_by varchar(50), updated_at timestamp
);
ALTER TABLE ms_parking_type ADD COLUMN IF NOT EXISTS auto_source varchar(20);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_parking_type ON ms_parking_type (cpny_id, section, COALESCE(parent_id, 0), type_name);

CREATE TABLE IF NOT EXISTS ms_pk_equipment (
    id bigserial PRIMARY KEY,
    cpny_id varchar(20) NOT NULL,               -- ms_company.cpny_id (db_iamsystem)
    department_id varchar(50) NOT NULL,         -- ms_department.department_id (db_iamsystem)
    equipment_name varchar(150) NOT NULL,
    category varchar(100),
    sort_no int NOT NULL DEFAULT 0,
    status varchar(1) NOT NULL DEFAULT 'A',
    created_by varchar(50), created_at timestamp, updated_by varchar(50), updated_at timestamp
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_pk_equipment ON ms_pk_equipment (cpny_id, department_id, equipment_name);

-- ---- Seed data (only rows that are missing) ----
INSERT INTO ms_department_position (cpny_id, department_id, emp_type, position_name, sort_no, created_by, created_at)
SELECT c.cpny, 'CARPARK', v.e, v.p, v.s, 'system', now() FROM (VALUES ('AW'),('EP'),('PSA'),('GPS')) c(cpny) CROSS JOIN (VALUES
  ('Inhouse','Chief',1),('Inhouse','Supervisor',2),('Inhouse','Staff',3),
  ('Outsource','Carpark Manager',1),('Outsource','IT',2),('Outsource','Admin',3),('Outsource','Supervisor',4),('Outsource','Staff',5)) v(e, p, s)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_position x WHERE x.cpny_id = c.cpny AND x.department_id = 'CARPARK' AND x.emp_type = v.e AND x.position_name = v.p);
-- Valet positions (Supervisor, Leader, Driver, Part time) are added from the screen once a Valet department exists in ms_department.

INSERT INTO ms_department_shift (cpny_id, department_id, emp_type, shift_name, time_from, time_to, is_off, sort_no, created_by, created_at)
SELECT c.cpny, 'CARPARK', v.e, v.n, v.f::time, v.t::time, v.o, v.s, 'system', now() FROM (VALUES ('AW'),('EP'),('PSA'),('GPS')) c(cpny) CROSS JOIN (VALUES
  ('Inhouse','Shift 1',NULL,NULL,false,1),('Inhouse','Shift 2',NULL,NULL,false,2),('Inhouse','Shift 3',NULL,NULL,false,3),
  ('Inhouse','MD',NULL,NULL,false,4),('Inhouse','Off',NULL,NULL,true,5),
  ('Outsource','SHIFT 1','07:00','15:00',false,1),('Outsource','SHIFT 2','15:00','23:00',false,2),
  ('Outsource','SHIFT 3','23:00','07:00',false,3),('Outsource','SHIFT MD 1','12:00','20:00',false,4),
  ('Outsource','SHIFT MD 2','10:00','18:00',false,5),('Outsource','Off',NULL,NULL,true,6)) v(e, n, f, t, o, s)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_shift x WHERE x.cpny_id = c.cpny AND x.department_id = 'CARPARK' AND x.emp_type = v.e AND x.shift_name = v.n);

INSERT INTO ms_parking_type (cpny_id, section, parent_id, type_name, sort_no, created_by, created_at)
SELECT c.cpny, v.sec, NULL, v.n, v.s, 'system', now() FROM (VALUES ('AW'),('EP'),('PSA'),('GPS')) c(cpny) CROSS JOIN (VALUES
  ('QTY','CAR',1),('QTY','Motorcycle',2),('QTY','Box / Truck',3),('QTY','Valet',4),('QTY','Misc',5),
  ('INC','Parkir',1),('INC','Valet',2)) v(sec, n, s)
WHERE NOT EXISTS (SELECT 1 FROM ms_parking_type x WHERE x.cpny_id = c.cpny AND x.section = v.sec AND x.parent_id IS NULL AND x.type_name = v.n);

INSERT INTO ms_parking_type (cpny_id, section, parent_id, type_name, is_auto, sort_no, created_by, created_at)
SELECT h.cpny_id, h.section, h.id, v.n, v.a, v.s, 'system', now()
FROM (VALUES
  ('QTY','CAR','Casual',false,1),('QTY','CAR','Pass',false,2),
  ('QTY','Motorcycle','Casual',false,1),('QTY','Motorcycle','Pass',false,2),
  ('QTY','Box / Truck','Casual',false,1),('QTY','Box / Truck','Pass',false,2),
  ('QTY','Valet','Reguler',true,1),('QTY','Valet','Selfvalet',false,2),('QTY','Valet','VIP/Premium',false,3),
  ('QTY','Misc','Taxi',false,1),('QTY','Misc','Drop Off',false,2),('QTY','Misc','Head Count',false,3),
  ('QTY','Misc','Cititrans - Bandara',false,4),('QTY','Misc','Cititrans - Bandung',false,5),
  ('INC','Parkir','Car',true,1),('INC','Parkir','Motorcycle',true,2),('INC','Parkir','Box / Truck',true,3),
  ('INC','Parkir','Membership',true,4),('INC','Parkir','Smartcard',true,5),('INC','Parkir','Ganti Nopol',true,6),
  ('INC','Valet','Reguler',true,1),('INC','Valet','Selfvalet',true,2),('INC','Valet','VIP/Premium',true,3)) v(sec, tn, n, a, s)
JOIN ms_parking_type h ON h.section = v.sec AND h.type_name = v.tn AND h.parent_id IS NULL
WHERE NOT EXISTS (SELECT 1 FROM ms_parking_type x WHERE x.parent_id = h.id AND x.type_name = v.n)
  -- company specific: Selfvalet / VIP/Premium exist only for AW; Cititrans only for GPS and PSA
  AND NOT (v.n IN ('Selfvalet', 'VIP/Premium') AND h.cpny_id <> 'AW')
  AND NOT (v.n LIKE 'Cititrans%' AND h.cpny_id NOT IN ('GPS', 'PSA'));


INSERT INTO ms_pk_equipment (cpny_id, department_id, equipment_name, sort_no, created_by, created_at)
SELECT c.cpny, 'CARPARK', v.n, v.s, 'system', now() FROM (VALUES ('AW'),('EP'),('PSA'),('GPS')) c(cpny) CROSS JOIN (VALUES
  ('Menless IN',1),('Menless Out',2),('Server',3),('LED DDS',4),('Emergency button',5),('Handy talkie',6),('Motor Patroli',7),
  ('Mobile Cashier',8),('Carcounting',9),('Taxi Counting',10),('Motorcycle Counting',11),('Hanging Signage',12),
  ('Pylon/Totem Signage',13),('Standing Signage',14),('Wall Signage',15),('Cone',16),('Water Barrier',17),
  ('Waterflood Barrier',18),('Barrier',19),('Traffic Cone',20),('Stick Cone',21),('PGS',22),('Safety mirror',23),
  ('Rubber Spead Bump',24)) v(n, s)
WHERE NOT EXISTS (SELECT 1 FROM ms_pk_equipment x WHERE x.cpny_id = c.cpny AND x.department_id = 'CARPARK' AND x.equipment_name = v.n);

-- Valet > Reguler (Quantity and Income) of AW (Gandaria City), EP (Kota Kasablanka) and GPS (Pakuwon Mall Bekasi) is pulled from VPS.
UPDATE ms_parking_type c SET auto_source = 'VPS_VALET', is_auto = true
FROM ms_parking_type h
WHERE c.parent_id = h.id AND h.parent_id IS NULL AND h.type_name = 'Valet' AND c.type_name = 'Reguler'
  AND c.cpny_id IN ('AW', 'EP', 'GPS') AND c.auto_source IS DISTINCT FROM 'VPS_VALET';
