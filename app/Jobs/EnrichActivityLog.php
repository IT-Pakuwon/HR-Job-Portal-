<?php

namespace App\Jobs;

use App\Models\ActivityLog;
use GeoIp2\Database\Reader;
use GeoIp2\Exception\AddressNotFoundException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class EnrichActivityLog implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $activityId;

    public function __construct($activityId)
    {
        $this->activityId = $activityId;
    }

    public function handle(): void
    {
        $activity = ActivityLog::find($this->activityId);
        if (! $activity || ! filter_var($activity->ip_address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return;
        }

        $data = [];
        $cityPath = config('security_activity.geolite_city');
        if ($cityPath && is_file($cityPath)) {
            try {
                $reader = new Reader($cityPath);
                $city = $reader->city($activity->ip_address);
                $data = [
                    'country_code' => $city->country->isoCode,
                    'country' => $city->country->name,
                    'region' => $city->mostSpecificSubdivision->name,
                    'city' => $city->city->name,
                    'latitude' => $city->location->latitude,
                    'longitude' => $city->location->longitude,
                    'accuracy_radius_km' => $city->location->accuracyRadius,
                    'timezone' => $city->location->timeZone,
                ];
            } catch (AddressNotFoundException $e) {
                // The database has no entry for this IP.
            }
        }
        $asnPath = config('security_activity.geolite_asn');
        if ($asnPath && is_file($asnPath)) {
            try {
                $reader = new Reader($asnPath);
                $asn = $reader->asn($activity->ip_address);
                $data['asn'] = $asn->autonomousSystemNumber;
                $data['network_organization'] = $asn->autonomousSystemOrganization;
            } catch (AddressNotFoundException $e) {
                // The database has no entry for this IP.
            }
        }
        if ($data) {
            $activity->update($data);
        }
    }
}
