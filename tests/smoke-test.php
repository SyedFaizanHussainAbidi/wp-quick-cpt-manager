<?php
/**
 * Dependency-free smoke tests. WordPress functions are replaced with small stubs,
 * so this checks the plugin logic, not a full WordPress install.
 *
 * Run: php tests/smoke-test.php
 */
declare(strict_types=1);
define('ABSPATH','/'); define('MINUTE_IN_SECONDS',60); define('WP_UNINSTALL_PLUGIN',1);
$GLOBALS['opt']=[]; $GLOBALS['can']=true; $GLOBALS['nonce_ok']=true; $GLOBALS['reg_pt']=[]; $GLOBALS['reg_tax']=[]; $GLOBALS['flushed']=0; $GLOBALS['tr']=[];
class Halt extends Exception {}
function add_action(...$a){} function add_filter(...$a){} function register_activation_hook(...$a){} function register_deactivation_hook(...$a){}
function is_admin(){ return true; }
function get_option($k,$d=false){ return $GLOBALS['opt'][$k] ?? $d; }
function update_option($k,$v,$a=null){ $GLOBALS['opt'][$k]=$v; return true; }
function delete_option($k){ unset($GLOBALS['opt'][$k]); return true; }
function __($s){return $s;} function esc_html__($s){return htmlspecialchars($s);} function esc_html_e($s){echo htmlspecialchars($s);} function esc_attr_e($s){echo htmlspecialchars($s,ENT_QUOTES);}
function esc_html($s){return htmlspecialchars((string)$s,ENT_QUOTES);} function esc_attr($s){return htmlspecialchars((string)$s,ENT_QUOTES);} function esc_url($s){return htmlspecialchars((string)$s,ENT_QUOTES);} function esc_textarea($s){return htmlspecialchars((string)$s,ENT_QUOTES);}
function sanitize_key($k){ return preg_replace('/[^a-z0-9_\-]/','',strtolower((string)$k)); }
function sanitize_text_field($s){ return trim(preg_replace('/[\r\n\t ]+/',' ',strip_tags((string)$s))); }
function sanitize_title($s){ $s=strtolower(strip_tags((string)$s)); $s=preg_replace('/[^a-z0-9\s_-]/','',$s); return trim(preg_replace('/[\s-]+/','-',$s),'-'); }
function sanitize_html_class($s){ return preg_replace('/[^A-Za-z0-9_-]/','',(string)$s); }
function wp_unslash($v){ return $v; }
function post_type_exists($k){ return in_array($k,['product'],true) || isset($GLOBALS['reg_pt'][$k]); }
function taxonomy_exists($k){ return in_array($k,['product_cat'],true); }
function register_post_type($k,$a){ $GLOBALS['reg_pt'][$k]=$a; } function register_taxonomy($k,$t,$a){ $GLOBALS['reg_tax'][$k]=[$t,$a]; }
function flush_rewrite_rules($h=true){ $GLOBALS['flushed']++; }
function current_user_can($c){ return $GLOBALS['can']; }
function check_admin_referer($a){ if(!$GLOBALS['nonce_ok']) throw new Halt('nonce'); $GLOBALS['last_nonce']=$a; return 1; }
function wp_die($m){ throw new Halt('die:'.$m); }
function set_transient($k,$v,$e){ $GLOBALS['tr'][$k]=$v; } function get_transient($k){ return $GLOBALS['tr'][$k] ?? false; } function delete_transient($k){ unset($GLOBALS['tr'][$k]); }
function get_current_user_id(){ return 1; }
function add_query_arg($a,$u){ return $u.'?'.http_build_query($a); } function admin_url($p=''){ return 'https://ex.test/wp-admin/'.$p; }
function wp_safe_redirect($u){ $GLOBALS['redir']=$u; throw new Halt('redirect'); }
function wp_nonce_url($u,$a){ return $u.'&_wpnonce=x'; } function wp_nonce_field($a){ echo '<input name="_wpnonce">'; }
function checked($a,$b=true,$e=true){ $r=$a==$b?' checked="checked"':''; if($e) echo $r; return $r; }
function submit_button($t){ echo '<button>'.htmlspecialchars($t).'</button>'; }
function plugins_url($p,$f){ return $p; } function wp_enqueue_style(...$a){}
require dirname( __DIR__ ) . '/quick-cpt-manager.php';
use QuickCptManager\{Admin_Page,Store,Registrar,Exporter};
$ok=true; $t=function($n,$c) use(&$ok){ echo ($c?'PASS':'FAIL')." $n\n"; $ok=$ok&&$c; };
$page=new Admin_Page();
$run=function(string $m) use($page){ try{ $page->$m(); }catch(Halt $h){ return $h->getMessage(); } return 'none'; };
$notice=function(){ return $GLOBALS['tr']['qcm_notice_1'] ?? null; };

$_POST=['singular'=>'Project','plural'=>'Projects','key'=>'project','slug'=>'Our Work','menu_icon'=>'dashicons-portfolio','supports'=>['title','editor','evil'],'public'=>'1','has_archive'=>'1'];
$t('add post type redirects', $run('handle_save_post_type')==='redirect' && $notice()[0]==='success');
$pt=Store::all()['post_types']['project'] ?? [];
$t('slug sanitized to our-work', ($pt['slug']??'')==='our-work');
$t('unknown supports dropped', $pt['supports']===['title','editor']);
$t('flush requested', !empty($GLOBALS['opt']['qcm_flush_rewrites']));

$_POST=['singular'=>'X','key'=>'post']; $run('handle_save_post_type'); $t('reserved key rejected', $notice()[0]==='error');
$_POST=['singular'=>'X','key'=>'product']; $run('handle_save_post_type'); $t('key from other plugin rejected', $notice()[0]==='error' && str_contains($notice()[1],'Another'));
$_POST=['singular'=>'X','key'=>'project']; $run('handle_save_post_type'); $t('duplicate key rejected', $notice()[0]==='error');
$_POST=['singular'=>'X','key'=>str_repeat('a',21)]; $run('handle_save_post_type'); $t('21-char post type key rejected', $notice()[0]==='error');
$_POST=['singular'=>'','key'=>'thing']; $run('handle_save_post_type'); $t('missing label rejected', $notice()[0]==='error');

$_POST=['editing'=>'project','singular'=>'Project','plural'=>'Projects','slug'=>'portfolio/items','public'=>'1'];
$run('handle_save_post_type'); $pt=Store::all()['post_types']['project'];
$t('edit changes slug, keeps key', $pt['slug']==='portfolio/items' && count(Store::all()['post_types'])===1);
$t('unchecked archive saved as false', $pt['has_archive']===false);

$_POST=['singular'=>'Type','plural'=>'Types','key'=>'project_type','slug'=>'','object_types'=>['project','post','ghost'],'hierarchical'=>'1','public'=>'1'];
$run('handle_save_taxonomy'); $tx=Store::all()['taxonomies']['project_type'] ?? [];
$t('taxonomy saved, slug falls back to key', ($tx['slug']??'')==='project_type' || ($tx['slug']??'')==='project-type');
$t('unknown object types dropped', $tx['object_types']===['project','post']);

$GLOBALS['can']=false; $_POST=['singular'=>'Hack','key'=>'hack'];
$t('no capability -> wp_die', str_starts_with($run('handle_save_post_type'),'die:') && !isset(Store::all()['post_types']['hack'])); $GLOBALS['can']=true;
$GLOBALS['nonce_ok']=false; $t('bad nonce -> stopped', $run('handle_save_post_type')==='nonce' && !isset(Store::all()['post_types']['hack'])); $GLOBALS['nonce_ok']=true;

Registrar::register_all(); $GLOBALS['opt']['qcm_flush_rewrites']=1; Registrar::maybe_flush_rewrites(); Registrar::maybe_flush_rewrites();
$t('registered with WP', isset($GLOBALS['reg_pt']['project']) && $GLOBALS['reg_pt']['project']['rewrite']['slug']==='portfolio/items' && $GLOBALS['reg_tax']['project_type'][0]===['project','post']);
$t('flush only once', $GLOBALS['flushed']===1);

$code=Exporter::php(); $t('export is valid PHP', (function($c){ $f=tempnam('/tmp','x'); file_put_contents($f,"<?php\n".$c); exec('php -l '.escapeshellarg($f),$o,$r); return $r===0; })($code));

$_POST=['editing'=>'project','singular'=>'<script>alert(1)</script>Pro"ject','plural'=>'"><img src=x onerror=alert(1)>'];
$run('handle_save_post_type');
ob_start(); $page->render(); $html=ob_get_clean();
$t('no raw script/img in render', !str_contains($html,'<script>') && !str_contains($html,'<img'));

$_GET=['group'=>'post_types','key'=>'project']; $run('handle_delete');
$t('delete uses item-specific nonce', $GLOBALS['last_nonce']==='qcm_delete_post_types_project');
$all=Store::all(); $t('post type deleted & detached from taxonomy', !isset($all['post_types']['project']) && $all['taxonomies']['project_type']['object_types']===['post']);
$_GET=['group'=>'options','key'=>'x']; $run('handle_delete'); $t('invalid group rejected', $notice()[0]==='error');

require dirname( __DIR__ ) . '/uninstall.php';
$t('uninstall removes options', !isset($GLOBALS['opt']['qcm_definitions']));
exit($ok?0:1);
