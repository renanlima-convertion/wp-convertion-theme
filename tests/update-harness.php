<?php
// Somente laboratório isolado, nunca anexar este arquivo à distribuição.
require dirname(__DIR__) . '/wp-load.php';
if ( ! defined( 'CVTB_TEST_ONLY' ) || true !== CVTB_TEST_ONLY ) { http_response_code( 404 ); exit; }
$settings = json_decode( file_get_contents( __DIR__ . '/settings.json' ), true );
$baseline = $settings['baseline'];
$next = $settings['next'];
$base_zip = 'wp-convertion-theme-' . $baseline . '.zip';
$next_zip = 'wp-convertion-theme-' . $next . '.zip';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
wp_set_current_user(1);
$mode = $_GET['mode'] ?? '';
if ( ! defined( 'FS_METHOD' ) ) { define( 'FS_METHOD', 'direct' ); }
if ($mode === 'install') {
    $up = new Theme_Upgrader(new Automatic_Upgrader_Skin());
    $result = $up->install(__DIR__.'/'.$base_zip);
    if (is_wp_error($result) || !$result) { echo 'FAIL install '; var_dump($result); exit; }
    switch_theme('convertion-wp-tema-base');
    echo 'INSTALLED '.wp_get_theme()->get('Version');
    exit;
}
if ($mode === 'nokey') {
    echo json_encode(['wp'=>get_bloginfo('version'),'theme'=>wp_get_theme()->get('Version'),'php'=>PHP_VERSION,'sodium'=>function_exists('sodium_crypto_sign_verify_detached'),'zip'=>class_exists('ZipArchive'),'key'=>cvtb_update_key(),'blocked'=>is_wp_error(cvtb_update_manifest())]); exit;
}
define('CVTB_UPDATE_PUBLIC_KEY', trim(file_get_contents(__DIR__.'/pub.txt')));
$raw = file_get_contents(__DIR__.'/update.json');
$sig = file_get_contents(__DIR__.'/update.sig');
$key = cvtb_update_key();
$valid = function($body, $signature, $k = null) use($key,$baseline) { return cvtb_update_validate($body, $signature, $k ?: $key, $baseline, get_bloginfo('version'), PHP_VERSION); };
$tests = [];
$check = function($name,$ok) use (&$tests) { $tests[$name]=(bool)$ok; };
$contract=convertion_base_get_contract();
$check('stable theme integration identifiers', $contract['contract_id']==='convertion-wp-editor' && $contract['theme']['id']==='convertion-wp-tema-base' && $contract['contract_version']==='1.0.0');
ob_start();cvtb_notice();$notice=ob_get_clean();
$check('Convertion Visual notice preserves native fallback', !cvtb_ready() && false!==strpos($notice,'Convertion Visual ausente'));
$check('key configured', is_string($key)&&32===strlen($key));
$check('signature valid', is_array($valid($raw,$sig)));
$check('tampered manifest', is_wp_error($valid($raw.' ', $sig)));
$check('incorrect signature', is_wp_error($valid($raw, base64_encode(random_bytes(64)))));
$check('untrusted key', is_wp_error($valid($raw,$sig,random_bytes(32))));
foreach (['wrong-repo','same-version','new-php','new-wp','bad-url'] as $f) { $check($f,is_wp_error($valid(file_get_contents(__DIR__.'/'.$f.'.json'),file_get_contents(__DIR__.'/'.$f.'.sig')))); }
$check('allowed https repo',cvtb_update_safe_url(CVTB_UPDATE_BASE.'/releases/latest/download/update.json'));
$check('allowed github cdn',cvtb_update_safe_url('https://release-assets.githubusercontent.com/example?sig=fixture'));
foreach (['http://github.com/renanlima-convertion/wp-convertion-theme/releases/latest/download/update.json','https://github.com/another/project/releases/latest/download/update.json','https://github.com.evil.invalid/path','https://github.com@attacker.invalid/path','https://release-assets.githubusercontent.com:443/test'] as $url) { $check('rejected '.$url,!cvtb_update_safe_url($url)); }
$data=$valid($raw,$sig);
$check('canonical ZIP accepted', is_array($data)&&cvtb_update_check_zip(__DIR__.'/'.$next_zip,$data));
$check('cross-directory ZIP rejected',is_array($data)&&!cvtb_update_check_zip(__DIR__.'/traversal.zip',$data));
$check('symlink ZIP rejected',is_array($data)&&!cvtb_update_check_zip(__DIR__.'/symlink.zip',$data));
$check('older ZIP rejected', is_array($data)&&!cvtb_update_check_zip(__DIR__.'/'.$base_zip,$data));
$case = 'good';
add_filter('pre_http_request', function($reply,$args,$url) use (&$case,$next_zip) {
    if (strpos($url,'https://api.wordpress.org/themes/update-check/')===0) {
        return ['headers'=>[],'body'=>json_encode(['themes'=>[],'no_update'=>[],'translations'=>[]]),'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[],'filename'=>null];
    }
    if (strpos($url,CVTB_UPDATE_BASE.'/releases/')!==0 && strpos($url,'https://release-assets.githubusercontent.com/')!==0) { return new WP_Error('blocked-test'); }
    $path = parse_url($url,PHP_URL_PATH);
    $filename = basename($path);
    if ($case === 'redirect' && $filename === 'update.json') {
        return ['headers'=>['location'=>'https://attacker.invalid/test.json'],'body'=>'','response'=>['code'=>302,'message'=>'Redirect'],'cookies'=>[],'filename'=>null];
    }
    if ($case === 'bad_hash' && in_array($filename,['update.json','update.sig'])) { $filename='bad-hash.'.pathinfo($filename,PATHINFO_EXTENSION); }
    if (!in_array($filename,['update.json','update.sig','bad-hash.json','bad-hash.sig',$next_zip])) { return new WP_Error('unexpected-test-asset'); }
    $body = file_get_contents(__DIR__.'/'.$filename);
    if (!empty($args['stream'])) { file_put_contents($args['filename'],$body); $body=''; }
    return ['headers'=>[],'body'=>$body,'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[],'filename'=>$args['filename'] ?? null];
}, 10, 3);
$case='redirect'; $check('untrusted redirect rejected',is_wp_error(cvtb_update_get(CVTB_UPDATE_BASE.'/releases/latest/download/update.json',16384)));
$case='good';
delete_site_transient(CVTB_UPDATE_CACHE);
delete_site_transient('update_themes');
wp_update_themes();
$transient=get_site_transient('update_themes');
$item=$transient->response[CVTB_UPDATE_SLUG]??[];
$check('native update discovery',($item['new_version']??null)===$next&&($item['package']??null)===CVTB_UPDATE_MARKER.$next);
$check('native package marker',($item['package']??null)!==cvtb_update_package_url($next));
$hook=['theme'=>CVTB_UPDATE_SLUG,'type'=>'theme','action'=>'update'];
$check('other theme unaffected',false===cvtb_update_download(false,'https://other.invalid/package.zip',null,['theme'=>'other','type'=>'theme','action'=>'update']));
$check('other theme marker rejected',is_wp_error(cvtb_update_download(false,CVTB_UPDATE_MARKER.$next,null,['theme'=>'other','type'=>'theme','action'=>'update'])));
$check('raw GitHub package blocked',is_wp_error(cvtb_update_download(false,cvtb_update_package_url($next),null,$hook)));
$check('mismatched marker blocked',is_wp_error(cvtb_update_download(false,CVTB_UPDATE_MARKER.'999.0.0',null,$hook)));
$case='bad_hash';$check('hash mismatch blocked',is_wp_error(cvtb_update_download(false,CVTB_UPDATE_MARKER.$next,null,$hook)));
$case='good';
$result=cvtb_update_download(false,CVTB_UPDATE_MARKER.$next,null,$hook);
$check('authenticated ZIP returned',is_string($result)&&hash_file('sha256',$result)===$data['sha256']);
if (is_string($result)) { wp_delete_file($result); }
$check('automatic opt-in preserved',true===cvtb_update_auto_allowed(true,(object)$item));
$check('automatic opt-out preserved',false===cvtb_update_auto_allowed(false,(object)$item));
if ($mode==='upgrade') {
    $up=new Theme_Upgrader(new Automatic_Upgrader_Skin());
    $result=$up->upgrade(CVTB_UPDATE_SLUG);
    $check('native upgrade accepted',true===$result);
    if (is_wp_error($result)) {$tests['native upgrade error']=$result->get_error_code().':'.$result->get_error_message();}
    wp_clean_themes_cache();
    $check('native installed next version',wp_get_theme(CVTB_UPDATE_SLUG)->get('Version')===$next);
}
echo json_encode(['version'=>wp_get_theme(CVTB_UPDATE_SLUG)->get('Version'),'php'=>PHP_VERSION,'wp'=>get_bloginfo('version'),'tests'=>$tests]);
