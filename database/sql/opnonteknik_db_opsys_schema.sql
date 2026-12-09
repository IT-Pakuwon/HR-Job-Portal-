-- Operation Non Teknik tables (Master Setup + Daily Parking), generated from db_opsys_test.
-- Structure only. Safe to re-run: every statement is IF NOT EXISTS / guarded.

-- ms_department_position
CREATE SEQUENCE IF NOT EXISTS ms_department_position_id_seq;
CREATE TABLE IF NOT EXISTS ms_department_position (
    id bigint DEFAULT nextval('ms_department_position_id_seq'::regclass) NOT NULL,
    cpny_id character varying(20) NOT NULL,
    department_id character varying(50) NOT NULL,
    emp_type character varying(20) NOT NULL,
    position_name character varying(100) NOT NULL,
    sort_no integer DEFAULT 0 NOT NULL,
    status character varying(1) DEFAULT 'A'::character varying NOT NULL,
    created_by character varying(50),
    created_at timestamp without time zone,
    updated_by character varying(50),
    updated_at timestamp without time zone,
    CONSTRAINT ms_pk_position_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_department_position ON public.ms_department_position USING btree (cpny_id, department_id, emp_type, position_name);

-- ms_department_shift
CREATE SEQUENCE IF NOT EXISTS ms_department_shift_id_seq;
CREATE TABLE IF NOT EXISTS ms_department_shift (
    id bigint DEFAULT nextval('ms_department_shift_id_seq'::regclass) NOT NULL,
    cpny_id character varying(20) NOT NULL,
    department_id character varying(50) NOT NULL,
    emp_type character varying(20) NOT NULL,
    shift_name character varying(100) NOT NULL,
    time_from time without time zone,
    time_to time without time zone,
    is_off boolean DEFAULT false NOT NULL,
    sort_no integer DEFAULT 0 NOT NULL,
    status character varying(1) DEFAULT 'A'::character varying NOT NULL,
    created_by character varying(50),
    created_at timestamp without time zone,
    updated_by character varying(50),
    updated_at timestamp without time zone,
    CONSTRAINT ms_pk_shift_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_department_shift ON public.ms_department_shift USING btree (cpny_id, department_id, emp_type, shift_name);

-- ms_parking_type
CREATE SEQUENCE IF NOT EXISTS ms_parking_type_id_seq;
CREATE TABLE IF NOT EXISTS ms_parking_type (
    id bigint DEFAULT nextval('ms_parking_type_id_seq'::regclass) NOT NULL,
    cpny_id character varying(20) NOT NULL,
    section character varying(3) NOT NULL,
    parent_id bigint,
    type_name character varying(100) NOT NULL,
    is_auto boolean DEFAULT false NOT NULL,
    sort_no integer DEFAULT 0 NOT NULL,
    status character varying(1) DEFAULT 'A'::character varying NOT NULL,
    created_by character varying(50),
    created_at timestamp without time zone,
    updated_by character varying(50),
    updated_at timestamp without time zone,
    auto_source character varying(20),
    CONSTRAINT ms_parking_type_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_parking_type ON public.ms_parking_type USING btree (cpny_id, section, COALESCE(parent_id, (0)::bigint), type_name);

-- ms_pk_equipment
CREATE SEQUENCE IF NOT EXISTS ms_pk_equipment_id_seq;
CREATE TABLE IF NOT EXISTS ms_pk_equipment (
    id bigint DEFAULT nextval('ms_pk_equipment_id_seq'::regclass) NOT NULL,
    cpny_id character varying(20) NOT NULL,
    equipment_name character varying(150) NOT NULL,
    category character varying(100),
    sort_no integer DEFAULT 0 NOT NULL,
    status character varying(1) DEFAULT 'A'::character varying NOT NULL,
    created_by character varying(50),
    created_at timestamp without time zone,
    updated_by character varying(50),
    updated_at timestamp without time zone,
    department_id character varying(50) NOT NULL,
    CONSTRAINT ms_pk_equipment_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_pk_equipment ON public.ms_pk_equipment USING btree (cpny_id, department_id, equipment_name);

-- tr_pkr_daily
CREATE SEQUENCE IF NOT EXISTS tr_pkr_daily_id_seq;
CREATE TABLE IF NOT EXISTS tr_pkr_daily (
    id bigint DEFAULT nextval('tr_pkr_daily_id_seq'::regclass) NOT NULL,
    doc_no character varying(20),
    cpny_id character varying(20) NOT NULL,
    department_id character varying(50) NOT NULL,
    report_date date NOT NULL,
    status character varying(1) DEFAULT 'D'::character varying NOT NULL,
    lot_weekday integer,
    lot_weekend integer,
    created_by character varying(50),
    created_at timestamp without time zone,
    updated_by character varying(50),
    updated_at timestamp without time zone,
    completed_by character varying(50),
    completed_at timestamp without time zone,
    lot_car integer,
    lot_motorcycle integer,
    lot_truck integer,
    CONSTRAINT tr_pkr_daily_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_docno ON public.tr_pkr_daily USING btree (doc_no);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_live ON public.tr_pkr_daily USING btree (cpny_id, department_id, report_date) WHERE ((status)::text <> ALL (ARRAY[('X'::character varying)::text, ('R'::character varying)::text]));

-- tr_pkr_daily_manpower
CREATE SEQUENCE IF NOT EXISTS tr_pkr_daily_manpower_id_seq;
CREATE TABLE IF NOT EXISTS tr_pkr_daily_manpower (
    id bigint DEFAULT nextval('tr_pkr_daily_manpower_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    position_id bigint NOT NULL,
    shift_id bigint NOT NULL,
    qty integer DEFAULT 0 NOT NULL,
    CONSTRAINT tr_pkr_daily_manpower_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_manpower ON public.tr_pkr_daily_manpower USING btree (report_id, position_id, shift_id);

-- tr_pkr_daily_manpower_note
CREATE SEQUENCE IF NOT EXISTS tr_pkr_daily_manpower_note_id_seq;
CREATE TABLE IF NOT EXISTS tr_pkr_daily_manpower_note (
    id bigint DEFAULT nextval('tr_pkr_daily_manpower_note_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    position_id bigint NOT NULL,
    remark character varying(500),
    existing_total integer,
    CONSTRAINT tr_pkr_daily_manpower_note_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_manpower_note ON public.tr_pkr_daily_manpower_note USING btree (report_id, position_id);

-- tr_pkr_daily_value
CREATE SEQUENCE IF NOT EXISTS tr_pkr_daily_value_id_seq;
CREATE TABLE IF NOT EXISTS tr_pkr_daily_value (
    id bigint DEFAULT nextval('tr_pkr_daily_value_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    type_id bigint NOT NULL,
    value numeric(18,2) DEFAULT 0 NOT NULL,
    CONSTRAINT tr_pkr_daily_value_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_value ON public.tr_pkr_daily_value USING btree (report_id, type_id);

-- tr_pkr_daily_stat
CREATE SEQUENCE IF NOT EXISTS tr_pkr_daily_stat_id_seq;
CREATE TABLE IF NOT EXISTS tr_pkr_daily_stat (
    id bigint DEFAULT nextval('tr_pkr_daily_stat_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    bucket character varying(10) NOT NULL,
    type_id bigint NOT NULL,
    qty integer DEFAULT 0 NOT NULL,
    CONSTRAINT tr_pkr_daily_stat_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_stat ON public.tr_pkr_daily_stat USING btree (report_id, bucket, type_id);

-- tr_pkr_daily_equipment
CREATE SEQUENCE IF NOT EXISTS tr_pkr_daily_equipment_id_seq;
CREATE TABLE IF NOT EXISTS tr_pkr_daily_equipment (
    id bigint DEFAULT nextval('tr_pkr_daily_equipment_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    equipment_id bigint NOT NULL,
    baik integer DEFAULT 0 NOT NULL,
    rusak integer DEFAULT 0 NOT NULL,
    remark character varying(500),
    CONSTRAINT tr_pkr_daily_equipment_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_equipment ON public.tr_pkr_daily_equipment USING btree (report_id, equipment_id);

