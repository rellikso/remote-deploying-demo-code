<?php

namespace App\Listeners;

use App\Classes\ShellCommand;
use App\Events\SiteCreationRequested;
use App\Traits\SitesProcessing;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiteCreation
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
    public function handle(SiteCreationRequested $event)
    {
        set_time_limit(0);

        $site = $event->site;
        $siteIsNew = $event->siteIsNew;
        $gitRepo = $event->gitRepo;
        $gitBranch = $event->gitBranch;
        $data = [];

        if ($siteIsNew) {
            $domain = $zoneId = null;

            if (Str::contains($site->domain, env('ROOT_DOMAIN'))) {
                $zoneData = $this->getZoneInfo($site->domain);

                if (array_key_exists('domain', $zoneData)) {
                    $domain = $zoneData['domain'];
                }

                if (array_key_exists('zoneId', $zoneData)) {
                    $zoneId = $zoneData['zoneId'];
                }

                $p_data = $this->GetKeyData();

                $url = env('AAPANEL_URL') . '/plugin?action=a&name=cloud_dns&s=add_record';

                $resData = [];
                $resData = array_merge($p_data, $resData);

                $resData['zone_id'] = $zoneId;
                $resData['zone'] = $domain;
                $resData['dns_hosting'] = 'cloudflare';
                $resData['type'] = 'A';
                $resData['record_name'] = $site->domain;
                $resData['content'] = env('AAPANEL_IP');
                $resData['priority'] = '';
                $resData['ttl'] = 1;
                $resData['proxied'] = 'true';

                $result = $this->getData($url, $resData);
                $data['A_record'] = json_decode($result,true);

                $resData['record_name'] = 'www.' . $site->domain;

                $result = $this->getData($url, $resData);
                $data['A_record_WWW'] = json_decode($result,true);

                $resData['proxied'] = 'false';
                /*$resData['record_name'] = 'webmail-' . $site->domain;

                $result = $this->getData($url, $resData);
                $data['A_record_webmail'] = json_decode($result,true);

                $resData['record_name'] = 'mail-' . $site->domain;

                $result = $this->getData($url, $resData);
                $data['A_record_MAIL'] = json_decode($result,true);

                $resData['proxied'] = 'false';
                $resData['record_name'] = $site->domain;
                $resData['content'] = 'mail-' . $site->domain;
                $resData['type'] = 'MX';
                $result = $this->getData($url, $resData);
                $data['MX_record'] = json_decode($result,true);

                $resData['type'] = 'TXT';
                $resData['content'] = 'For Antispam Gateway';
                $result = $this->getData($url, $resData);
                $data['TXT_record'] = json_decode($result,true);*/

                $resData['type'] = 'TXT';
                $resData['content'] = 'v=spf1 ip4:' . env('AAPANEL_IP') . ' include:' . $site->domain . ' +all';
                $result = $this->getData($url, $resData);
                $data['SPF_record'] = json_decode($result,true);
            }

            $url = env('AAPANEL_URL') . '/v2/ssl_domain?action=check_domain_automatic';

            $p_data = $this->GetKeyData();

            $resData = [];
            $resData = array_merge($p_data, $resData);

            $resData['domain'] = $site->domain;

            $result = $this->getData($url, $resData);
            $result = json_decode($result, true);

            $keyToUnset = array_search('auto', $result['message']['support']);
            unset($result['message']['support'][$keyToUnset]);

            $hash = $result['message']['hash'];

            $url = env('AAPANEL_URL') . '/v2/site?action=AddSite';

            $p_data = $this->GetKeyData();

            $resData = [];
            $resData = array_merge($p_data, $resData);

            $resData['webname'] = '{"domain":"' . $site->domain . '","domainlist":[],"count":0}';
            $resData['parse_list'] = json_encode([$result['message']]);
            $resData['path'] = '/www/wwwroot/' . $site->domain;
            $resData['type_id'] = 0;
            $resData['set_ssl'] = 0;
            $resData['type'] = 'PHP';
            $resData['version'] = 74;
            $resData['port'] = 80;
            $resData['ps'] = $site->domain;
            $resData['ftp'] = 'true';
            $resData['ftp_username'] = 'ftp_' . preg_replace('#[-.]#', '_', $site->domain);
            $resData['ftp_password'] = str_replace(["\\", '/'], ['#', '^'], Str::password(14));
            $resData['sql'] = 'true';
            $resData['codeing'] = 'utf8mb4';
            $resData['datauser'] = substr('sql_' . str_replace('.', '_', $site->domain), 0, 16);
            $resData['datapassword'] = str_replace(["\\", '/'], ['#', '^'], Str::password(13));

            $result = $this->getData($url, $resData);
            $result = json_decode($result, true);
            $result = $result['message'];

            $data['siteId'] = $result['siteId'];
            $data['ftp_login'] = $result['ftpUser'];
            $data['ftp_password'] = $result['ftpPass'];
            $data['db_login'] = $result['databaseUser'];
            $data['db_password'] = $result['databasePass'];

            $site->panel_id = $result['siteId'];
            $site->ftp_login = $result['ftpUser'];
            $site->ftp_password = $result['ftpPass'];
            $site->db_login = $result['databaseUser'];
            $site->db_password = $result['databasePass'];
            $site->save();

            if (!Storage::disk('node')->exists($site->domain)) {
                Storage::disk('node')
                    ->makeDirectory($site->domain);
            }

            $stockFiles = Storage::disk('node')->files($site->domain);

            foreach ($stockFiles as $file) {
                if ($file != '.user_ini') {
                    Storage::disk('node')->delete($file);
                }
            }

            $stockDirs = Storage::disk('node')->directories($site->domain);

            foreach ($stockDirs as $dir) {
                Storage::disk('node')->delete($dir);
            }

            $domainPath = Storage::disk('node')
                ->path($site->domain);

            if (Storage::disk('node')
                ->exists($site->domain)) {
                if (preg_match('%(?<=/)[^/]+(?=\.git)%iu', $gitRepo, $dirToRemove)) {
                    $dirToRemove = $dirToRemove[0];
                }

                ShellCommand::execute('git -C ' . $domainPath . ' clone ' . $gitRepo);
                ShellCommand::execute('shopt -s dotglob;mv -v ' . $domainPath . DIRECTORY_SEPARATOR . $dirToRemove . DIRECTORY_SEPARATOR . '* ' . $domainPath);
                ShellCommand::execute('rm -rf ' . $domainPath . DIRECTORY_SEPARATOR . $dirToRemove);
                ShellCommand::execute('git config --global --add safe.directory ' . $domainPath);
                ShellCommand::execute('git -C ' . $domainPath . ' checkout ' . $gitBranch);
                ShellCommand::execute('git -C ' . $domainPath . ' checkout -b ' . str_replace('.', '_', $site->domain));

                $yml = Storage::disk('node')->get($site->domain . DIRECTORY_SEPARATOR . '.github' . DIRECTORY_SEPARATOR . 'workflows' . DIRECTORY_SEPARATOR . 'ssh.yml');
                $yml = str_replace($gitBranch, str_replace('.', '_', $site->domain), $yml);
                Storage::disk('node')->put($site->domain . DIRECTORY_SEPARATOR . '.github' . DIRECTORY_SEPARATOR . 'workflows' . DIRECTORY_SEPARATOR . 'ssh.yml', $yml, 'public');

                ShellCommand::execute('git -C ' . $domainPath . ' add .github/workflows/ssh.yml');
                ShellCommand::execute('git -C ' . $domainPath . ' config user.name "' . env('GIT_CONFIG_USERNAME') . '"');
                ShellCommand::execute('git -C ' . $domainPath . ' config user.email "' . env('GIT_CONFIG_EMAIL') . '"');
                ShellCommand::execute('git -C ' . $domainPath . ' commit -m "Setting auto-deploy branch to \"' . str_replace('.', '_', $site->domain) . '\" branch."');
                ShellCommand::execute('git -C ' . $domainPath . ' push --set-upstream origin ' .  str_replace('.', '_', $site->domain));

                $data['admin_password'] = str_replace(["\\", '/'], ['#', '^'], Str::password(8));
                $data['client_password'] = str_replace(["\\", '/'], ['#', '^'], Str::password(8));
                $output = ShellCommand::execute(base_path() . DIRECTORY_SEPARATOR . 'installers' . DIRECTORY_SEPARATOR . 'oc_install ' . $domainPath . ' localhost ' . $site->db_login . ' \'' . $site->db_password . '\' ' . $site->db_login . ' mysqli 3306 oc_ admin \'' . $data['admin_password'] . '\' admin@' . $site->domain . ' client \'' . $data['client_password'] . '\' client@' . $site->domain . ' https://' . $site->domain . '/', true);

                if (Str::contains($output, 'SUCCESS! Opencart successfully installed on your server')) {
                    $url = env('AAPANEL_URL') . '/v2/site?action=SetSiteRunPath';

                    $p_data = $this->GetKeyData();

                    $resData = [];
                    $resData = array_merge($p_data, $resData);

                    $resData['id'] = $data['siteId'];
                    $resData['runPath'] = '/site';

                    $result = $this->getData($url, $resData);
                    $result = json_decode($result, true);

                    $url = env('AAPANEL_URL') . '/v2/site?action=SetDirUserINI';

                    $p_data = $this->GetKeyData();

                    $resData = [];
                    $resData = array_merge($p_data, $resData);

                    $resData['id'] = $data['siteId'];
                    $resData['path'] = $domainPath;

                    $result = $this->getData($url, $resData);
                    $result = json_decode($result, true);

                    $url = env('AAPANEL_URL') . '/v2/files?action=exec_composer';

                    $p_data = $this->GetKeyData();

                    $resData = [];
                    $resData = array_merge($p_data, $resData);

                    $resData['php_version'] = '74';
                    $resData['composer_args'] = 'install';
                    $resData['composer_cmd'] = '';
                    $resData['repo'] = 'repos.packagist';
                    $resData['path'] = $domainPath . '/site/';
                    $resData['user'] = 'www';

                    $result = $this->getData($url, $resData);
                    $result = json_decode($result, true);

                    if (Str::contains($site->domain, env('ROOT_DOMAIN'))) {
                        $site->enabled = $data['enabled'] = 1;
                        $site->save();
                    }
                }
            }

            /*if (Str::contains($site->domain, env('ROOT_DOMAIN'))) {
                $url = env('AAPANEL_URL') . '/plugin?action=a&name=mail_sys&s=add_domain';

                $p_data = $this->GetKeyData();

                $resData = [];
                $resData = array_merge($p_data, $resData);

                $resData['domain'] = 'mail-' . $site->domain;
                $resData['a_record'] = 'mail-' . $site->domain;
                $resData['ips'] = request()->server('HTTP_CF_CONNECTING_IP') ?: request()->server('REMOTE_ADDR');

                $result = $this->getData($url, $resData);
                $result = json_decode($result, true);
                $data['mail_domain_status'] = (int)$result['status'];

                if ($data['mail_domain_status']) {
                    $url = env('AAPANEL_URL') . '/v2/plugin?action=a&name=mail_sys&s=auto_deploy_cert';

                    $p_data = $this->GetKeyData();

                    $resData = [];
                    $resData = array_merge($p_data, $resData);

                    $resData['domain'] = 'mail-' . $site->domain;
                    $resData['hash'] = $hash;

                    $result = $this->getData($url, $resData);
                    $result = json_decode($result, true);

                    /*if ($result) {
                        $data['mail_ssl_appliance'] = (int)$result['status'];

                        $url = env('AAPANEL_URL') . '/plugin?action=a&name=mail_sys&s=set_mail_certificate_multiple';

                        $p_data = $this->GetKeyData();
                        $p_data['act'] = 'add';
                        $p_data['domain'] = $site->domain;
                        $p_data['key'] = str_replace('\n', "\n", $data['private_key']);
                        $p_data['csr'] = str_replace('\n', "\n", $data['cert']) . str_replace('\n', "\n", $data['root']);

                        $result = $this->getData($url, $p_data);
                        $result = json_decode($result, true);

                        $data['mail_ssl_saved'] = (int)$result['status'];
                    }* /

                    $url = env('AAPANEL_URL') . '/plugin?action=a&name=mail_sys&s=add_mailbox';

                    $p_data = $this->GetKeyData();
                    $p_data['quota'] = '5 GB';
                    $p_data['username'] = 'admin@mail-' . $site->domain;
                    $p_data['password'] = str_replace(["\\", '/'], ['#', '^'], Str::password(8));
                    $p_data['full_name'] = $site->domain . ' admin';
                    $p_data['is_admin'] = 1;
                    $p_data['active'] = 1;
                    $p_data['quota_active'] = 1;

                    $result = $this->getData($url, $p_data);
                    $result = json_decode($result, true);

                    if ($result) {
                        $data['admin_email'] = $p_data['username'];
                        $data['admin_email_password'] = $p_data['password'];
                    }

                    $url = env('AAPANEL_URL') . '/v2/plugin?action=a&name=mail_sys&s=deploy_roundcube';

                    $p_data = $this->GetKeyData();

                    $p_data['webmail_domain'] = 'webmail-' . $site->domain;
                    $p_data['domain'] = $site->domain;
                    $p_data['php-version'] = '74';

                    $result = $this->getData($url, $p_data);
                    $result = json_decode($result, true);

                    if ($result['status'] == 0 && Str::contains($result['message']['result'], 'Installation successful')) {
                        $data['webmail_url'] = 'https://' . $p_data['webmail_domain'];
                    }
                }
            }*/
        }

        $url = env('AAPANEL_URL') . '/site?action=SetEdate';

        $p_data = $this->GetKeyData();

        $resData = [];
        $resData = array_merge($p_data, $resData);

        $resData['id'] = $site->panel_id;
        $resData['edate'] = $site->expires_at;

        $result = $this->getData($url, $resData);
        $result = json_decode($result, true);
        $data = array_merge($data, $result);

        return $data;
    }
}
