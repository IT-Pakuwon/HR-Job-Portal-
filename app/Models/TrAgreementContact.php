<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

// A tenant contact (PIC) of an agreement; an agreement can have several, one of them primary.
class TrAgreementContact extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'tr_agreement_contact';

    protected $casts = ['is_primary' => 'boolean'];

    protected $fillable = [
        'agreement_id', 'cpny_id', 'contact_name', 'contact_phone', 'contact_email', 'is_primary', 'sort_order',
        'status', 'created_by', 'created_at', 'updated_by', 'updated_at', 'deleted_by', 'deleted_at',
    ];

    protected const EMAIL_RULE = ['nullable', 'email', 'max:255', 'regex:/^[^@\s]+@[^@\s]+\.[A-Za-z]{2,}$/'];

    /**
     * Reads the posted contact rows (contacts[<key>][name|phone|email] + primary_contact = <key>): blank rows
     * are dropped and the primary comes first. The primary is also copied into pic_penyewa,
     * pic_phonenumber_penyewa and pic_email_penyewa, so each form's own rules for those apply to it.
     * Call it before the form's validate(). Returns null when the request carries no contact rows.
     */
    public static function prepare(Request $request): ?array
    {
        if (! $request->has('contacts')) {
            return null;
        }

        $request->validate([
            'contacts' => 'array|max:20',
            'contacts.*.name' => 'nullable|string|max:150',
            'contacts.*.phone' => 'nullable|string|max:50',
            'contacts.*.email' => self::EMAIL_RULE,
        ], [
            'contacts.*.email.email' => 'Every tenant contact email must be a valid address.',
            'contacts.*.email.regex' => 'Every tenant contact email must be a valid address.',
        ]);

        $primaryKey = (string) $request->input('primary_contact');
        $clean = fn ($value) => trim((string) $value) ?: null;

        $rows = collect((array) $request->input('contacts'))
            ->map(fn ($row, $key) => [
                'name' => $clean($row['name'] ?? null),
                'phone' => $clean($row['phone'] ?? null),
                'email' => $clean($row['email'] ?? null),
                'primary' => (string) $key === $primaryKey,
            ])
            ->filter(fn ($row) => $row['name'] || $row['phone'] || $row['email'])
            ->sortByDesc('primary')
            ->values();

        if ($rows->slice(1)->contains(fn ($row) => ! $row['name'])) {
            throw ValidationException::withMessages(['contacts' => 'Every additional tenant contact needs a name.']);
        }

        $rows = $rows->map(fn ($row, $i) => array_merge($row, ['primary' => $i === 0]));
        $primary = $rows->first();

        $request->merge([
            'pic_penyewa' => $primary['name'] ?? null,
            'pic_phonenumber_penyewa' => $primary['phone'] ?? null,
            'pic_email_penyewa' => $primary['email'] ?? null,
        ]);

        return $rows->all();
    }
}
