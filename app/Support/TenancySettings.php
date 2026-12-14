<?php

namespace App\Support;

/**
 * Definitions for the generic Tenancy Settings screen (legacy mysql5 master tables).
 * Every table has: id, <fields>, status (A/X) and the created_/lastupdate_ audit columns.
 *
 * Field types: text | textarea | number | integer | time | site | doctype | department | company (ms_company) | yesno
 * Options per table: conn (default mysql5), audit ('pg' = created_by/updated_* columns; default legacy created_user/lastupdate_*), unique (column or list of columns).
 * Options: required, max, list (show in table), suggest (datalist of existing values), placeholder, help.
 */
class TenancySettings
{
    private static function f(string $name, string $label, string $type = 'text', array $o = []): array
    {
        return ['name' => $name, 'label' => $label, 'type' => $type] + $o + ['required' => false, 'list' => true];
    }

    public static function all(): array
    {
        return [
            'doctype' => [
                'label' => 'Doc Type', 'group' => 'Documents', 'icon' => 'fa-file-alt', 'table' => 'msdoctype',
                'desc' => 'Document types handled by Tenancy (SIK, SIFO, SIMKB, SIKE, ALL).',
                'unique' => ['doctype'],
                'fields' => [
                    self::f('doctype', 'Doc Type', 'text', ['required' => true, 'max' => 5, 'placeholder' => 'e.g. SIK']),
                    self::f('documentname', 'Document Name', 'text', ['max' => 50, 'placeholder' => 'e.g. Izin Kerja']),
                ],
            ],
            'worktype' => [
                'label' => 'Work Type', 'group' => 'Documents', 'icon' => 'fa-hard-hat', 'table' => 'msworktype',
                'desc' => 'Types of work per document type and site.',
                'fields' => [
                    self::f('doctype', 'Doc Type', 'doctype', ['required' => true]),
                    self::f('siteid', 'Site', 'site', ['required' => true]),
                    self::f('worktype', 'Work Type', 'text', ['required' => true, 'max' => 50, 'placeholder' => 'e.g. RENOVASI']),
                    self::f('worktypedescr', 'Description', 'text', ['max' => 100]),
                ],
            ],
            'workhour' => [
                'label' => 'Work Hour', 'group' => 'Documents', 'icon' => 'fa-clock', 'table' => 'msworkhour',
                'desc' => 'Allowed working hours per document type and site.',
                'fields' => [
                    self::f('doctype', 'Doc Type', 'doctype', ['required' => true]),
                    self::f('siteid', 'Site', 'site', ['required' => true]),
                    self::f('workhour', 'Work Hour', 'text', ['required' => true, 'max' => 100, 'placeholder' => 'e.g. Weekday Day']),
                    self::f('startworkhour', 'Start', 'time'),
                    self::f('endworkhour', 'End', 'time'),
                    self::f('workhournote', 'Note', 'textarea', ['list' => false]),
                ],
            ],
            'simkbtype' => [
                'label' => 'SIMKB Type', 'group' => 'Documents', 'icon' => 'fa-boxes', 'table' => 'mssimkbtype',
                'desc' => 'Goods in/out types per document type and site.',
                'fields' => [
                    self::f('doctype', 'Doc Type', 'doctype', ['required' => true]),
                    self::f('siteid', 'Site', 'site', ['required' => true]),
                    self::f('simkbtypeid', 'Type ID', 'text', ['required' => true, 'max' => 50]),
                    self::f('simkbtype', 'Type Name', 'text', ['max' => 100]),
                ],
            ],
            'gate' => [
                'label' => 'Entrance / Exit Gate', 'group' => 'Documents', 'icon' => 'fa-door-open', 'table' => 'msentranceexitgate',
                'desc' => 'Gates goods and workers may use, per site.',
                'fields' => [
                    self::f('doctype', 'Doc Type', 'doctype', ['required' => true]),
                    self::f('siteid', 'Site', 'site', ['required' => true]),
                    self::f('entranceexitgateid', 'Gate ID', 'text', ['required' => true, 'max' => 50]),
                    self::f('entranceexitgate', 'Gate Name', 'text', ['max' => 100]),
                    self::f('entrancetype', 'Gate Type', 'text', ['max' => 10, 'suggest' => true, 'placeholder' => 'e.g. in / out']),
                ],
            ],
            'daterestrict' => [
                'label' => 'Date Restrict', 'group' => 'Documents', 'icon' => 'fa-calendar-times', 'table' => 'msdaterestrict',
                'desc' => 'Minimum lead time rules for document dates.',
                'fields' => [
                    self::f('doctype', 'Doc Type', 'doctype', ['required' => true]),
                    self::f('siteid', 'Site', 'site', ['required' => true]),
                    self::f('restricttype', 'Restrict Type', 'text', ['required' => true, 'max' => 50, 'suggest' => true]),
                    self::f('intervalday', 'Interval (days)', 'integer'),
                    self::f('intervalmessage', 'Message', 'text', ['max' => 100]),
                ],
            ],
            'printnote' => [
                'label' => 'Print Note', 'group' => 'Documents', 'icon' => 'fa-print', 'table' => 'msprintnote',
                'desc' => 'Numbered notes printed on documents.',
                'fields' => [
                    self::f('doctype', 'Doc Type', 'doctype', ['required' => true]),
                    self::f('siteid', 'Site', 'site', ['required' => true]),
                    self::f('departmentid', 'Department', 'department', ['required' => true]),
                    self::f('nomor', 'No.', 'integer'),
                    self::f('note', 'Note', 'textarea'),
                ],
            ],
            'safetyreg' => [
                'label' => 'Safety Regulation', 'group' => 'Documents', 'icon' => 'fa-hard-hat', 'table' => 'mssafetyreg',
                'desc' => 'SIK Safety Regulation per site: the department that triggers it and the reminder days. Falls back to defaults when a site has no row.',
                'unique' => ['siteid'],
                'fields' => [
                    self::f('siteid', 'Site', 'site', ['required' => true]),
                    self::f('departmentid', 'Safety Department', 'department', ['required' => true]),
                    self::f('remind_day1', '1st Reminder (days)', 'integer', ['required' => true, 'placeholder' => '3']),
                    self::f('remind_day2', '2nd Reminder (days)', 'integer', ['required' => true, 'placeholder' => '7']),
                    self::f('posko_name', 'Posko Name', 'text', ['max' => 50, 'placeholder' => 'e.g. Posko FCC']),
                    self::f('posko_number', 'Posko Number', 'text', ['max' => 100, 'placeholder' => 'e.g. 021-29052990, 021-29052888', 'help' => 'One or more numbers, separated by commas. Printed in the emergency line of the Safety Regulation.']),
                ],
            ],
            'menuaccess' => [
                'label' => 'Menu Access', 'group' => 'Access', 'icon' => 'fa-key', 'table' => 'msmenuaccess',
                'desc' => 'Which user type may see which menu.',
                'unique' => ['menu_key', 'usertype'],
                'fields' => [
                    self::f('menu_key', 'Menu Key', 'text', ['required' => true, 'max' => 50, 'suggest' => true]),
                    self::f('usertype', 'User Type', 'text', ['required' => true, 'max' => 50, 'suggest' => true]),
                ],
            ],
        ];
    }

    public static function get(string $key): array
    {
        $all = self::all();
        abort_unless(isset($all[$key]), 404);

        return $all[$key];
    }
}
