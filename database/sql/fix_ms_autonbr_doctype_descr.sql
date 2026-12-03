-- ms_autonbr (db_iamsystem): one doctype must carry one doctype_descr, and the names should read well.
-- Duplicates made the dashboard doctype dropdown list a doctype several times. Names only; counters untouched.

-- 1) conflicting names -> one name per doctype
UPDATE ms_autonbr SET doctype_descr = 'Canvassheet'    WHERE doctype = 'CS';
UPDATE ms_autonbr SET doctype_descr = 'Access Request' WHERE doctype = 'ACR';
UPDATE ms_autonbr SET doctype_descr = 'Work Order'     WHERE doctype = 'WO';
UPDATE ms_autonbr SET doctype_descr = 'Ticketing'      WHERE doctype = 'TIC';

-- 2) wording
UPDATE ms_autonbr SET doctype_descr = 'Receipt'                WHERE doctype = 'GR';
UPDATE ms_autonbr SET doctype_descr = 'Contract'               WHERE doctype = 'KO';
UPDATE ms_autonbr SET doctype_descr = 'SPP Barang'             WHERE doctype = 'PB';
UPDATE ms_autonbr SET doctype_descr = 'SPP Jasa'               WHERE doctype = 'PJ';
UPDATE ms_autonbr SET doctype_descr = 'SPP Kendaraan'          WHERE doctype = 'PK';
UPDATE ms_autonbr SET doctype_descr = 'SPP Tenant'             WHERE doctype = 'PT';
UPDATE ms_autonbr SET doctype_descr = 'Tiket Operation Teknik' WHERE doctype = 'TOK';
UPDATE ms_autonbr SET doctype_descr = 'Budget'                 WHERE doctype = 'BD';
