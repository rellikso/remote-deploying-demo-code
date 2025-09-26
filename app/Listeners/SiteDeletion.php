<?php

namespace App\Listeners;

use App\Classes\ShellCommand;
use App\Events\SiteDeletionRequested;
use App\Models\Sites;
use App\Traits\SitesProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiteDeletion
{
    use SitesProcessing;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        if (!getenv('HOME')) {
            putenv('HOME=/home/www'); // или другой актуальный путь
        }
    }

    /**
     * Handle the event.
     */
    public function handle(SiteDeletionRequested $event): void
    {
        set_time_limit(0);

        $domain = $event->domain;

        $site = Sites::where([
            'domain' => $domain,
        ])
            ->firstOrFail();

        $panelId = $site->panel_id;

        $site->delete();

        if (Str::contains($domain, env('ROOT_DOMAIN'))) {
            $zoneData = $this->getZoneInfo($domain);

            $p_data = $this->GetKeyData();

            $url = env('AAPANEL_URL') . '/plugin?action=a&name=cloud_dns&s=list_zone_records';

            $resData = [];

            $resData['dns_hosting'] = 'cloudflare';
            $resData['zone_id'] = $zoneData['zoneId'];

            $resData = array_merge($p_data, $resData);

            $result = $this->getData($url, $resData);
            $data = json_decode($result,true);

            if ($data['status'] && array_key_exists('msg', $data)) {
                foreach ($data['msg'] as $item) {
                    if (Str::contains($item['records'], $domain)) {
                        $p_data = $this->GetKeyData();

                        $url = env('AAPANEL_URL') . '/plugin?action=a&name=cloud_dns&s=remove_record';

                        $resData['record_id'] = $item['id'];

                        $resData = array_merge($p_data, $resData);

                        $this->getData($url, $resData);
                    }
                }
            }
        }

        $domainPath = Storage::disk('node')
            ->path($domain);

        ShellCommand::execute('git -C ' . $domainPath . ' checkout -b deleting');
        ShellCommand::execute('git -C ' . $domainPath . ' push origin :' . str_replace('.', '_', $domain));

        $p_data = $this->GetKeyData();

        $url = env('AAPANEL_URL') . '/v2/site?action=DeleteSite';

        $resData = [];

        $resData['id'] = $panelId;
        $resData['webname'] = $domain;
        $resData['ftp'] = 1;
        $resData['database'] = 1;
        $resData['path'] = 1;

        $resData = array_merge($p_data, $resData);

        $this->getData($url, $resData);
    }
}
