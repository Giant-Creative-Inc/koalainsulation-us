<?php
namespace {
class WP_Error { public function __construct(public $code, public $message) {} public function get_error_message() { return $this->message; } }
function is_wp_error($v) { return $v instanceof WP_Error; }
function sanitize_title($v) { return strtolower(trim($v)); }
function home_url($s=''){return 'https://koalainsulation.com'.$s;}
function get_permalink($id){return home_url('/bergen-county/'.$GLOBALS['post']->post_name);}
function clean_post_cache($id){}
function sanitize_text_field($v) { return strip_tags($v); }
function current_user_can(...$v) { return true; }
function get_posts($args) { return $args['name'] === 'bergen-county' ? [(object)['ID'=>77,'post_name'=>'bergen-county']] : ($args['name'] === 'ho-ho-kus-nj' ? [$GLOBALS['post']] : []); }
function get_post($id) { return $GLOBALS['post']; }
function has_term(...$args) { return true; }
function get_post_meta($id,$key,$single) { if(!$single)return []; return $key === 'rl_related_location' ? [77] : ($GLOBALS['meta'][$key] ?? ''); }
function metadata_exists($type,$id,$key) { return array_key_exists($key,$GLOBALS['meta']); }
function update_post_meta($id,$key,$value) { if ($key === ($GLOBALS['fail_key'] ?? null)) return false; $GLOBALS['meta'][$key]=stripslashes($value); }
function delete_post_meta($id,$key) { unset($GLOBALS['meta'][$key]); }
function wp_slash($v) { return addslashes($v); }
function check($v,$message) { if (!$v) throw new RuntimeException($message); }
$GLOBALS['post']=(object)['ID'=>101,'post_name'=>'ho-ho-kus-nj','post_type'=>'resources-landing-pa','post_status'=>'publish','post_content'=>'Existing custom body'];
$GLOBALS['meta']=['_yoast_wpseo_title'=>'Original','untouched'=>'Keep'];
}
namespace GiantCreative\BeanstalkContentEngine {
require __DIR__.'/../../wp-content/plugins/beanstalk-content-engine/src/CityPageCsv.php';
require __DIR__.'/../../wp-content/plugins/beanstalk-content-engine/src/CityPageUpdater.php';
require __DIR__.'/../../wp-content/plugins/beanstalk-content-engine/src/CityPageImportJob.php';
$path=tempnam(sys_get_temp_dir(),'seo');
file_put_contents($path,"action,microsite,city,state,slug,page_url (reference),meta_title,meta_description,canonical_url,notes\nUPDATE,bergen-county,Ho-Ho-Kus,NJ,ho-ho-kus-nj,https://koalainsulation.com/bergen-county/ho-ho-kus-nj,New title,New description,https://koalainsulation.com/bergen-county/services,SEO only\n");
$rows=CityPageCsv::read($path); unlink($path);
check(is_array($rows),'SEO sheet must be accepted');
$updater=(new \ReflectionClass(CityPageUpdater::class))->newInstanceWithoutConstructor();
$service=new CityPageImportJob($updater); $job=$service->create($rows); $before=$GLOBALS['meta'];
$service->preview($job); check($job['results'][0]['status']==='validated','SEO row must preview successfully');
check($GLOBALS['meta']===$before,'Preview must not write');
$service->apply($job,[0]); check($job['results'][0]['status']==='updated','SEO row must apply');
check($GLOBALS['meta']['_yoast_wpseo_title']==='New title','SEO title must change');
check($GLOBALS['meta']['untouched']==='Keep' && $GLOBALS['post']->post_content==='Existing custom body','Body and unrelated metadata must survive');
$stale=$job['prepared'][0]; $stale['post_id']=999; check(is_wp_error($updater->update_seo($stale,true)),'Changed target must fail');
$row=$rows[0]; $row['action']='CREATE'; check(is_wp_error(CityPageCsv::normalize($row)),'CREATE must be rejected');
$row=$rows[0]; $row['microsite']='other'; check(is_wp_error(CityPageCsv::normalize($row)),'Wrong franchise must be rejected');
$row=$rows[0]; $row['slug']='missing'; check(is_wp_error(CityPageCsv::normalize($row)),'Missing city must be rejected');
$row=CityPageCsv::normalize($rows[0]); $row['meta_title']=''; $row['meta_description']=''; $row['canonical_url']=''; $before=$GLOBALS['meta'];
check(!is_wp_error($updater->update_seo($row,true)) && $GLOBALS['meta']===$before,'Blank SEO cells preserve values');
$row['canonical_url']='javascript:bad'; check(is_wp_error($updater->update_seo($row,true)),'Bad canonical must fail');
$row=CityPageCsv::normalize($rows[0]); $row['meta_title']='Changed'; $GLOBALS['fail_key']='_yoast_wpseo_metadesc'; $row['meta_description']='Changed description';
check(is_wp_error($updater->update_seo($row,true)) && $GLOBALS['meta']===$before,'Failed SEO write must restore previous values');
$path=tempnam(sys_get_temp_dir(),'full'); file_put_contents($path,"title,slug,related_location_id,state_abbreviation,state_name\nExample,example,77,NJ,New Jersey\n");
$full=CityPageCsv::read($path); unlink($path); check(is_array($full) && empty($full[0]['_seo_only']),'Full content CSV must retain its existing mode');
echo "SEO-only import: PASS\n";
}
