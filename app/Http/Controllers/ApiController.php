<?php

namespace App\Http\Controllers;

use App\Events\SiteCreationRequested;
use App\Events\SiteDeletionRequested;
use App\Models\Sites;
use App\Traits\SitesProcessing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ApiController extends Controller
{
    use SitesProcessing;

    public function addSite(Request $request)
    {
        $site = Sites::where([
            'domain' => $request->domain
        ])
            ->first();

        $siteData = $request->except(['git_repo', 'git_brancn']);
        $gitRepo = $request->git_repo;
        $gitBranch = $request->git_branch;

        if ($site) {
            $site->fill($siteData);
            $siteIsNew = false;
        } else {
            $site = new Sites($siteData);
            $siteIsNew = true;
        }

        $site->save();

        $data = event(new SiteCreationRequested($site, $siteIsNew, $gitRepo, $gitBranch));

        if (is_array($data)) {
            $data = $data[0];
        }

        $data['success'] = true;

        return response()->json($data);
    }

    public function deleteSite(Request $request) {
        event(new SiteDeletionRequested($request->domain));
    }

    public function addCron(Request $request)
    {
        $url = env('AAPANEL_URL') . '/v2/crontab?action=AddCrontab';

        $p_data = $this->GetKeyData();

        $resData = $request->all();
        $resData = array_merge($p_data, $resData);

        $result = $this->getData($url, $resData);
        $result = json_decode($result, true);
        dump($result);
    }

    public function getLogs()
    {
        $url = env('AAPANEL_URL') . '/data?action=getData';

        $p_data = $this->GetKeyData();
        $p_data['table'] = 'logs';
        $p_data['limit'] = 10;
        $p_data['tojs'] = 'test';

        $result = $this->getData($url, $p_data);
        $data = json_decode($result,true);

        return $data;
    }

    public function getSites()
    {
        $url = env('AAPANEL_URL') . '/data?action=getData';

        $p_data = $this->GetKeyData();
        $p_data['table'] = 'sites';
        $p_data['limit'] = 15;
        $p_data['tojs'] = 'get_site_list';

        $result = $this->getData($url, $p_data);
        $data = json_decode($result,true);

        return $data;
    }

    public function getDiskSpaceInfo ()
    {
        $url = env('AAPANEL_URL') . '/v2/system?action=GetDiskInfo';

        $p_data = $this->GetKeyData();

        $result = $this->getData($url, $p_data);
        $data = json_decode($result,true);

        return $data;
    }
}
