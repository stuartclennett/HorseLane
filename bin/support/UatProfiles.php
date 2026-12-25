<?php
declare(strict_types=1);
/** Private, CLI-only registry shared by every milestone's owner-UAT preparation. */
final readonly class UatProfiles
{
    public array $profiles;
    public function __construct(\HorseLane\Core\Config $config)
    {require_once __DIR__.'/LegacyUatGuard.php';LegacyUatGuard::check($config->privateRoot);if(PHP_SAPI!=='cli'||$config->environment!=='local'){throw new RuntimeException('Private local UAT only');}$r=json_decode(file_get_contents($config->privateRoot.'/uat-profiles.private.json'),true,64,JSON_THROW_ON_ERROR);if($r['state']!=='complete'){throw new RuntimeException('Complete canonical UAT registry required');}$this->profiles=$r['profiles'];}
    public function account(string $role):array
    {$role=match($role){'yard'=>'owner','customer'=>'personal','manager'=>'staff',default=>$role};return $this->profiles[$role]??throw new RuntimeException('No canonical profile for this role');}
    public function header():string
    {
        $h=static fn($s)=>\HorseLane\Support\Html::escape($s);$html='<section id="profiles"><h2>All reusable demonstration profiles</h2><p>Use these same identities for every milestone. Earlier milestone logins are retired. Passwords are listed only in this private file. Each registered identity works across its permitted personal and organisation portals.</p><div style="overflow-x:auto"><table><thead><tr><th>Type</th><th>Name</th><th>Login email</th><th>Password</th><th>Start</th></tr></thead><tbody>';
        foreach(['owner'=>'Organisation owner','personal'=>'Personal horse owner / customer','staff'=>'Location-scoped staff','reader'=>'Read-only organisation user','borrower'=>'Borrower / shared-horse user'] as $role=>$label){$a=$this->account($role);$surface=in_array($role,['personal','borrower'],true)?'my':'app';$html.='<tr><td>'.$h($label).'</td><td>'.$h($a['name']).'</td><td><code>'.$h($a['email']).'</code></td><td><code>'.$h($a['password']).'</code></td><td><a href="https://'.$surface.'.horselane.test/index.php/account/login">Sign in</a></td></tr>';}
        $html.='<tr><td>Guest visitor</td><td>Maya Ellis</td><td>maya@m6-uat.example</td><td>No password — request a private one-time guest code</td><td><a href="https://book.horselane.test/index.php/hire?organisation=8&amp;view=guest">Guest access</a></td></tr><tr><td>New first-time visitor scenario</td><td>Nina Ward</td><td>nina@m6-uat.example</td><td>No account or password — guest code only</td><td>Optional fresh approval request</td></tr></tbody></table></div><p>Platform administration remains deliberately disabled; there is no privileged demonstration login.</p></section>';return $html;
    }
}
