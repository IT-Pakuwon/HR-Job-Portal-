<?php
namespace App\Services\Vms;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class VendorMasterSync
{
    public function enqueue(int $vendorId, string $actor): void
    {
        DB::connection('mysql7')->table('vms_vendor_sync_outbox')->insertOrIgnore([
            'vendor_id' => $vendorId, 'actor' => mb_substr($actor, 0, 100), 'status' => 'pending',
            'attempts' => 0, 'available_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function process(int $id): bool
    {
        $db = DB::connection('mysql7');
        $token = bin2hex(random_bytes(16));
        $claimed = $db->table('vms_vendor_sync_outbox')->where('id', $id)
            ->where(function ($q) { $q->where(function ($q) { $q->whereIn('status', ['pending', 'failed'])->where(function ($q) { $q->whereNull('available_at')->orWhere('available_at', '<=', now()); }); })->orWhere(function ($q) { $q->where('status', 'processing')->where('locked_at', '<', now()->subMinutes(10)); }); })
            ->update(['status'=>'processing','locked_at'=>now(),'lock_token'=>$token,'attempts'=>$db->raw('attempts + 1'),'updated_at'=>now()]);
        if (! $claimed) return false;
        try {
            $item = $db->table('vms_vendor_sync_outbox')->where('id', $id)->where('lock_token', $token)->first();
            $vendor = $db->table('vendor')->where('vendor_id', $item->vendor_id)->first();
            if (! $vendor || $vendor->data_status !== 'approved' || ! $vendor->second_vendor_id) throw new \RuntimeException('Vendor belum berstatus approved atau belum memiliki nomor vendor.');
            $basic = $db->table('vendor_basic_information')->where('vendor_id', $item->vendor_id)->orderByDesc('id')->first();
            $npwp = $db->table('vendor_npwp')->where('vendor_id', $item->vendor_id)->orderByDesc('id')->value('npwp_number');
            $email = trim(preg_split('/[,;]/', (string) ($basic->email ?? $vendor->email ?? ''))[0]);
            $phone1 = $basic->phone1 ?? null;
            $limit = fn ($v, $max) => $v === null || trim((string) $v) === '' ? null : mb_substr(trim((string) $v), 0, $max);
            $number = (string) $vendor->second_vendor_id;
            $payload = ['vendor_id'=>$number,'vendor_name'=>$limit(mb_strtoupper($vendor->vendor_nama),200),'vendor_addr1'=>$limit($basic->address1 ?? null,255),'vendor_addr2'=>$limit($basic->address2 ?? null,255),'email'=>$limit($email,150),'contact_person'=>$limit($basic->attention ?? null,150),'phone_number'=>$limit($phone1,50),'npwp'=>$limit($npwp ?: ($vendor->npwp ?? null),100),'contact_email'=>$limit($email,150),'contact_number1'=>$limit($phone1,50),'contact_number2'=>$limit($basic->phone2 ?? null,50),'fax_no'=>$limit($basic->fax ?? null,30),'post_cd'=>$limit($basic->postal_code ?? null,20),'status'=>'A','created_by'=>$item->actor,'created_at'=>now(),'updated_at'=>now()];
            $pg = DB::connection('pgsql');
            $pg->transaction(function () use ($pg, $number, $payload) {
                $pg->select('select pg_advisory_xact_lock(hashtext(?))', ['vms-vendor:'.$number]);
                if (! $pg->table('ms_vendor')->where('vendor_id', $number)->exists()) $pg->table('ms_vendor')->insert($payload);
            });
            $db->table('vms_vendor_sync_outbox')->where('id',$id)->where('lock_token',$token)->update(['status'=>'success','locked_at'=>null,'lock_token'=>null,'last_error'=>null,'updated_at'=>now()]);
            return true;
        } catch (\Throwable $e) {
            $db->table('vms_vendor_sync_outbox')->where('id',$id)->where('lock_token',$token)->update(['status'=>'failed','available_at'=>now()->addMinutes(5),'locked_at'=>null,'lock_token'=>null,'last_error'=>mb_substr(get_class($e),0,1000),'updated_at'=>now()]);
            Log::warning('VMS master vendor sync failed', ['outbox_id'=>$id,'exception_type'=>get_class($e)]);
            return false;
        }
    }

    public function processPending(int $limit = 100): int
    {
        $ids = DB::connection('mysql7')->table('vms_vendor_sync_outbox')->where(function ($q) { $q->where(function ($q) { $q->whereIn('status',['pending','failed'])->where(function ($q) { $q->whereNull('available_at')->orWhere('available_at','<=',now()); }); })->orWhere(function ($q) { $q->where('status','processing')->where('locked_at','<',now()->subMinutes(10)); }); })->orderBy('id')->limit($limit)->pluck('id');
        $count=0; foreach ($ids as $id) if ($this->process((int) $id)) $count++;
        return $count;
    }
}
