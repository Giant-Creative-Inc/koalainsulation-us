<?php
/** Isolated import transaction and redirect integration regression. */
class WP_Error { function __construct(public $code,public $message){} function get_error_message(){return $this->message;} }
function is_wp_error($v){return $v instanceof WP_Error;}
function sanitize_title($s){return strtolower(preg_replace('/\s+/','-',trim($s)));}
function sanitize_text_field($s){return strip_tags($s);}
function current_user_can(...$a){return true;}
function get_posts($a){
 if($a['post_type']==='location')return $a['name']==='gateway' ? [(object)['ID'=>77,'post_name'=>'gateway']] : [];
 return array_values(array_filter($GLOBALS['posts'],fn($p)=>$p->post_name===($a['name']??'') && in_array($p->post_status,(array)$a['post_status'])));
}
function get_post($id){return $GLOBALS['posts'][$id]??null;}
function has_term($term,$tax,$id){return isset($GLOBALS['posts'][$id]);}
function get_post_meta($id,$key,$single=true){if(!$single)return [];return $key==='rl_related_location'?[77]:($GLOBALS['meta'][$id][$key]??'');}
function metadata_exists($type,$id,$key){return array_key_exists($key,$GLOBALS['meta'][$id]??[]);}
function update_post_meta($id,$key,$v){if($key===($GLOBALS['fail_meta']??null))return false;$GLOBALS['meta'][$id][$key]=stripslashes($v);return true;}
function delete_post_meta($id,$key){unset($GLOBALS['meta'][$id][$key]);}
function wp_slash($s){return addslashes($s);}
function home_url($s=''){return 'https://example.test'.$s;}
function get_permalink($id){return home_url('/gateway/'.$GLOBALS['posts'][$id]->post_name);}
function wp_update_post($args,$error=false){if(!empty($GLOBALS['fail_slug']))return new WP_Error('failed','Slug write failed');$GLOBALS['posts'][$args['ID']]->post_name=$args['post_name'];return $args['ID'];}
function wp_unique_post_slug($slug,...$a){return !empty($GLOBALS['collision'])?$slug.'-2':$slug;}
function get_option($key,$default=false){return $GLOBALS['options'][$key]??$default;}
function update_option($key,$value,$autoload=null){if(!empty($GLOBALS['fail_redirect']))return false;$GLOBALS['options'][$key]=$value;return true;}
function delete_option($key){unset($GLOBALS['options'][$key]);}
function wp_parse_url($url,$part=-1){return parse_url($url,$part);}
function add_post_meta($id,$key,$v){$GLOBALS['meta'][$id][$key]=stripslashes($v);}
function clean_post_cache($id){}
function check($v,$m){if(!$v)throw new RuntimeException($m);}
function fixture(){ $GLOBALS['posts']=[101=>(object)['ID'=>101,'post_name'=>'ballwin-mo','post_type'=>'resources-landing-pa','post_status'=>'publish','post_content'=>'Custom content']];$GLOBALS['meta']=[101=>['_yoast_wpseo_title'=>'Original','unrelated'=>'Keep']];$GLOBALS['options']=[];unset($GLOBALS['fail_meta'],$GLOBALS['fail_slug'],$GLOBALS['fail_redirect'],$GLOBALS['collision']); }
require __DIR__.'/../../wp-content/plugins/beanstalk-content-engine/src/CityPageCsv.php';
require_once __DIR__.'/../../wp-content/plugins/beanstalk-content-engine/src/CityPageRedirects.php';
require __DIR__.'/../../wp-content/plugins/beanstalk-content-engine/src/CityPageUpdater.php';
require __DIR__.'/../../wp-content/plugins/beanstalk-content-engine/src/CityPageImportJob.php';
use GiantCreative\BeanstalkContentEngine\CityPageCsv;
use GiantCreative\BeanstalkContentEngine\CityPageUpdater;
use GiantCreative\BeanstalkContentEngine\CityPageImportJob;
fixture();
$row=['_seo_only'=>true,'action'=>'UPDATE','microsite'=>'gateway','city'=>'Ballwin','state'=>'IL','slug'=>'ballwin-il','page_url (reference)'=>'https://example.test/gateway/ballwin-il','meta_title'=>'Ballwin, IL','meta_description'=>'Sheet description','canonical_url'=>'https://example.test/gateway/services'];
$updater=(new ReflectionClass(CityPageUpdater::class))->newInstanceWithoutConstructor();
$jobber=new CityPageImportJob($updater);$job=$jobber->create([$row]);$before=serialize([$GLOBALS['posts'],$GLOBALS['meta'],$GLOBALS['options']]);
$jobber->preview($job);
check($job['results'][0]['status']==='validated','Original sheet must resolve existing Missouri slug');
check(serialize([$GLOBALS['posts'],$GLOBALS['meta'],$GLOBALS['options']])===$before,'Preview must perform zero writes');
check(str_contains($job['results'][0]['detail'],'301') && str_contains($job['results'][0]['detail'],'ballwin-mo'),'Preview must show redirect and source');
$jobber->apply($job,[0]);
check($job['results'][0]['status']==='updated','Rename must succeed');
check($GLOBALS['posts'][101]->post_name==='ballwin-il','Use sheet slug');
check($GLOBALS['posts'][101]->post_content==='Custom content' && $GLOBALS['meta'][101]['unrelated']==='Keep','Preserve content and unrelated metadata');
check($GLOBALS['meta'][101]['_yoast_wpseo_title']==='Ballwin, IL' && $GLOBALS['meta'][101]['_yoast_wpseo_canonical']===$row['canonical_url'],'Use exact sheet SEO');
require_once __DIR__.'/../../wp-content/plugins/beanstalk-content-engine/src/CityPageRedirects.php';
use GiantCreative\BeanstalkContentEngine\CityPageRedirects;
check(CityPageRedirects::destination('/gateway/ballwin-mo')==='https://example.test/gateway/ballwin-il','Old path redirects directly to new permalink');
check(CityPageRedirects::destination('/gateway/ballwin-mo/?utm_source=test')==='https://example.test/gateway/ballwin-il','Trailing slash and query match old path');
check(CityPageRedirects::destination('/gateway/ballwin-il')===null,'New path must not redirect');
$GLOBALS['posts'][101]->post_name='ballwin-final';
check(CityPageRedirects::destination('/gateway/ballwin-mo')==='https://example.test/gateway/ballwin-final','Redirect follows current permalink without chains');
fixture();$r=CityPageCsv::normalize($row);$GLOBALS['collision']=true;check(is_wp_error($updater->update_seo($r,true)),'Slug collision blocks apply');
fixture();$r=CityPageCsv::normalize($row);$GLOBALS['posts'][101]->post_name='moved';check(is_wp_error($updater->update_seo($r,true)),'Stale preview blocks writes');
fixture();$GLOBALS['posts'][102]=(object)['ID'=>102,'post_name'=>'ballwin','post_type'=>'resources-landing-pa','post_status'=>'publish'];check(is_wp_error(CityPageCsv::normalize($row)),'Ambiguous source must fail');
foreach(['fail_meta','fail_redirect','fail_slug'] as $failure){fixture();$r=CityPageCsv::normalize($row);$GLOBALS[$failure]=$failure==='fail_meta'?'_yoast_wpseo_metadesc':true;$before=serialize([$GLOBALS['posts'],$GLOBALS['meta'],$GLOBALS['options']]);check(is_wp_error($updater->update_seo($r,true)),'Failed transaction must report error');check(serialize([$GLOBALS['posts'],$GLOBALS['meta'],$GLOBALS['options']])===$before,'Failed transaction must restore slug and SEO');}
fixture();$bad=$row;$bad['page_url (reference)']='https://evil.test/gateway/ballwin-il';check(is_wp_error(CityPageCsv::normalize($bad)),'External desired URL rejected');
$bad=$row;$bad['action']='CREATE';check(is_wp_error(CityPageCsv::normalize($bad)),'No creation');
$bad=$row;$bad['slug']='denham springs-la';$bad['page_url (reference)']='https://example.test/gateway/denham springs-la';check(is_wp_error(CityPageCsv::normalize($bad)),'Invalid slug is reported without silently altering sheet');
fixture();$bad=$row;$bad['current_slug']='ballwin-mo';$GLOBALS['posts'][102]=(object)['ID'=>102,'post_name'=>'ballwin-il','post_type'=>'resources-landing-pa','post_status'=>'publish'];check(is_wp_error(CityPageCsv::normalize($bad)),'Occupied destination blocks explicit source');
fixture();$GLOBALS['posts'][102]=(object)['ID'=>102,'post_name'=>'ballwin','post_type'=>'resources-landing-pa','post_status'=>'publish'];$explicit=$row;$explicit['current_slug']='ballwin-mo';check(CityPageCsv::normalize($explicit)['post_id']===101,'Explicit current_slug resolves ambiguous variants');
fixture();$r=CityPageCsv::normalize($row);$GLOBALS['options'][CityPageRedirects::OPTION]=['/gateway/ballwin-mo'=>999];check(is_wp_error($updater->update_seo($r,true)),'Existing redirect to another page blocks rename');
fixture();$second=$row;$second['slug']='ballwin-ga';$second['page_url (reference)']='https://example.test/gateway/ballwin-ga';$job=$jobber->create([$row,$second]);$jobber->preview($job);check($job['results'][1]['status']==='error','Same source cannot be renamed twice in one upload');
fixture();$r=CityPageCsv::normalize($row);unset($r['_current_slug'],$r['_current_url']);check(is_wp_error($updater->update_seo($r,true)),'Old SEO-only preview cannot gain rename behavior');
fixture();$job=$jobber->create([$row]);$jobber->preview($job);$jobber->apply($job,[0]);$r=CityPageCsv::normalize($row);$before=$GLOBALS['options'];check(!is_wp_error($updater->update_seo($r,true)) && $GLOBALS['options']===$before,'Reimport at destination does not add redirects');
$GLOBALS['posts'][101]->post_status='draft';check(CityPageRedirects::destination('/gateway/ballwin-mo')===null,'Redirect must not expose unpublished destination');
echo "Slug and redirect import: PASS\n";
