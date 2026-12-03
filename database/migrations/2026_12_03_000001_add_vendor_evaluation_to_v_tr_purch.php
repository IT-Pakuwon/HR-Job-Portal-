<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'pgsql';

    public function up(): void
    {
        $db = DB::connection('pgsql');
        $definition = $db->selectOne("SELECT pg_get_viewdef('public.v_tr_purch'::regclass, true) AS definition")->definition;
        if (preg_match('/\bFROM\s+(?:public\.)?tr_vendor_perfomance\b/i', $definition)) {
            return;
        }

        $db->statement('CREATE OR REPLACE VIEW public.v_tr_purch AS '.rtrim(trim($definition), ';')."\nUNION ALL\n".<<<'SQL'
SELECT tr_vendor_perfomance.id,
       tr_vendor_perfomance.vendor_perfomance_id AS docid,
       tr_vendor_perfomance.vendor_perfomance_date AS docdate,
       'VE'::text AS doctype,
       tr_vendor_perfomance.cpny_id AS cpnyid,
       tr_vendor_perfomance.department_id AS departementid,
       tr_vendor_perfomance.keperluan AS infohd,
       tr_vendor_perfomance.status,
       tr_vendor_perfomance.created_by AS created_user,
       '/showevaluasivendor'::text AS url
FROM public.tr_vendor_perfomance
WHERE tr_vendor_perfomance.deleted_at IS NULL
SQL);
    }

    public function down(): void
    {
        $db = DB::connection('pgsql');
        $definition = $db->selectOne("SELECT pg_get_viewdef('public.v_tr_purch'::regclass, true) AS definition")->definition;
        $pattern = '/\s+UNION ALL\s+SELECT tr_vendor_perfomance\.id,.*?FROM\s+(?:public\.)?tr_vendor_perfomance\s+WHERE tr_vendor_perfomance\.deleted_at IS NULL;?\s*$/is';
        $original = preg_replace($pattern, '', $definition, 1, $count);
        if ($count !== 1) {
            throw new RuntimeException('Bagian evaluasi vendor pada v_tr_purch berubah; rollback otomatis dibatalkan.');
        }
        $db->statement('CREATE OR REPLACE VIEW public.v_tr_purch AS '.$original);
    }
};
