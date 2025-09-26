<?php
namespace App\Traits;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait SitesProcessing {
    public function getKeyData(){
        $nowTime = time();
        $data = [
            'request_token'	=>	md5($nowTime . md5(env('AAPANEL_SECRET'))),
            'request_time'	=>	$nowTime
        ];

        return $data;
    }

    public function getData($url, $data, $timeout = 60)
    {
        $cookie_file = 'cookies/' . md5(env('AAPANEL_URL')) . '.cookie';

        if(!Storage::disk('aapanel')->exists($cookie_file)) {
            Storage::disk('aapanel')->put($cookie_file, '', 'private');
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie_file);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie_file);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        curl_close($ch);
        $output = curl_exec($ch);

        return $output;
    }

    public function getZoneInfo($domain)
    {
        $p_data = $this->GetKeyData();

        $url = env('AAPANEL_URL') . '/plugin?action=a&name=cloud_dns&s=list_hosting_domains';

        $resData = [];

        if (Str::contains($domain, env('ROOT_DOMAIN'))) {
            $resData['dns_hosting'] = 'cloudflare';

            $resData = array_merge($p_data, $resData);

            $result = $this->getData($url, $resData);
            $data = json_decode($result,true);

            if (isset($data) && is_array($data) && array_key_exists('status', $data) && $data['status']) {
                foreach ($data['msg']['resp'] as $datum) {
                    if (Str::contains($domain, $datum['domain'])) {
                        return [
                            'domain' => $datum['domain'],
                            'zoneId' => $datum['zone_id'],
                        ];
                    }
                }
            }

            return [];
        }
    }
}
