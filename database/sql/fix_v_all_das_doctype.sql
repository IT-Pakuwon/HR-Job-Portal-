-- db_das / db_das_test: v_all_das returned the wrong doctype for Booking Car, Voucher Taxi,
-- Parking Registration and TOK tickets, so approval tracking found no approval line.
CREATE OR REPLACE VIEW v_all_das AS
SELECT tr_itrecommend.id,
    tr_itrecommend.docid,
    tr_itrecommend.itrecommend_date AS docdate,
    'ITR'::text AS doctype,
    tr_itrecommend.cpny_id AS cpnyid,
    tr_itrecommend.department_id AS departementid,
    tr_itrecommend.keperluan AS infohd,
    tr_itrecommend.status,
    tr_itrecommend.created_by AS created_user,
    '/showitrecommendation'::text AS url
   FROM tr_itrecommend
UNION ALL
 SELECT tr_access.id,
    tr_access.docid,
    tr_access.access_date AS docdate,
    'ACR'::text AS doctype,
    tr_access.cpny_id AS cpnyid,
    tr_access.department_id AS departementid,
    tr_access.keperluan AS infohd,
    tr_access.status,
    tr_access.created_by AS created_user,
    '/showaccessrequest'::text AS url
   FROM tr_access
UNION ALL
 SELECT tr_booking_car.id,
    tr_booking_car.docid,
    tr_booking_car.booking_date AS docdate,
    'BCR'::text AS doctype,
    tr_booking_car.cpny_id AS cpnyid,
    tr_booking_car.department_id AS departementid,
    tr_booking_car.purpose_descr AS infohd,
    tr_booking_car.status,
    tr_booking_car.created_by AS created_user,
    '/showbookingcar'::text AS url
   FROM tr_booking_car
UNION ALL
 SELECT tr_voucher_taxi.id,
    tr_voucher_taxi.docid,
    tr_voucher_taxi.voucher_date AS docdate,
    'VCR'::text AS doctype,
    tr_voucher_taxi.cpny_id AS cpnyid,
    tr_voucher_taxi.department_id AS departementid,
    tr_voucher_taxi.purpose_descr AS infohd,
    tr_voucher_taxi.status,
    tr_voucher_taxi.created_by AS created_user,
    '/showvouchertaxi'::text AS url
   FROM tr_voucher_taxi
UNION ALL
 SELECT tr_ticket.id,
    tr_ticket.ticketid AS docid,
    tr_ticket.ticketdate AS docdate,
    CASE WHEN tr_ticket.ticketid::text ~~ 'TOK%' THEN 'TOK'::text ELSE 'TIC'::text END AS doctype,
    tr_ticket.cpny_id AS cpnyid,
    tr_ticket.department_id AS departementid,
    tr_ticket.issue_descr AS infohd,
    tr_ticket.status,
    tr_ticket.created_by AS created_user,
    '/showticket'::text AS url
   FROM tr_ticket
UNION ALL
 SELECT tr_parking_registration.id,
    tr_parking_registration.docid,
    tr_parking_registration.parking_regist_date AS docdate,
    'PKR'::text AS doctype,
    tr_parking_registration.cpny_id AS cpnyid,
    tr_parking_registration.department_id AS departementid,
    tr_parking_registration.info AS infohd,
    tr_parking_registration.status,
    tr_parking_registration.created_by AS created_user,
    '/showparkingregistration'::text AS url
   FROM tr_parking_registration;
