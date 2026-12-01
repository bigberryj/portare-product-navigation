<?php
if (home_url() !== 'https://portare.up.railway.app' || wp_get_environment_type() !== 'staging') { throw new RuntimeException('Wrong target'); }
$menu = wp_get_nav_menu_items('main-menu');
$root = array_values(array_filter($menu, static function($i) { return (int)$i->menu_item_parent===0 && $i->title==='Products'; }));
if(count($root)!==1) { throw new RuntimeException('Ambiguous root'); }
$pages = array();
foreach ($menu as $item) {
    if ((int)$item->menu_item_parent !== (int)$root[0]->ID) { continue; }
    $url = strpos($item->url, '/')===0 ? home_url($item->url) : $item->url;
    $id = url_to_postid($url);
    if (!$id || get_post_status($id)!=='publish') { throw new RuntimeException('Unresolved page: '.$item->title); }
    $pages[] = array('id'=>$id,'title'=>$item->title,'url'=>$url);
}
if(count($pages)!==9) { throw new RuntimeException('Expected nine pages'); }
$ids = array_column($pages,'id');
$ids = array_unique(array_merge($ids, get_posts(array('post_type'=>array('editor-template','brizy-global-block','brizy-project'),'post_status'=>'any','numberposts'=>-1,'fields'=>'ids'))));
sort($ids);
$snapshot=array();
foreach ($ids as $id) {
    $post=get_post($id,ARRAY_A);
    $snapshot[$id]=array('post'=>hash('sha256',serialize($post)),'meta'=>array());
    global $wpdb;
    $rows=$wpdb->get_results($wpdb->prepare("SELECT meta_id,meta_key,meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key <> '_edit_lock' ORDER BY meta_id",$id),ARRAY_A);
    foreach($rows as $row){ $snapshot[$id]['meta'][$row['meta_id']]=array('key'=>$row['meta_key'],'sha256'=>hash('sha256',$row['meta_value'])); }
}
$menu_state=array();foreach($menu as $i){$menu_state[]=array('id'=>$i->ID,'parent'=>$i->menu_item_parent,'order'=>$i->menu_order,'url'=>$i->url,'title'=>$i->title);}
echo 'PPN_JSON:'.json_encode(array('pages'=>$pages,'content'=>$snapshot,'menu'=>$menu_state)).PHP_EOL;
