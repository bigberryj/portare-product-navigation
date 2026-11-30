<?php
const ABSPATH = __DIR__;
function add_action(...$args) {}
function wp_parse_url($url, $component = -1) { return parse_url($url, $component); }
function home_url($path) { return 'https://portare.up.railway.app' . $path; }
function wp_strip_all_tags($text) { return strip_tags($text); }
require dirname(__DIR__) . '/portare-product-navigation.php';
$count = 0;
function check($test, $label) { global $count; ++$count; if (!$test) { throw new RuntimeException($label); } }
function item($id,$parent,$order,$title,$url) {return (object)array('ID'=>$id,'menu_item_parent'=>$parent,'menu_order'=>$order,'title'=>$title,'url'=>$url);}
$items = array(item(1,0,1,'Products','#'),item(2,1,2,'Dining','/dining/'),item(3,2,3,'Rectangle','/dining/#rectangle'),item(4,1,4,'Buffet','/buffet/'),item(5,1,5,'Custom Activation','/custom/'),item(6,1,6,'Chairs','/product/theportarechair/'),item(7,1,7,'Accessories','/accessories/'),item(8,7,8,'Cover','/cover/'),item(9,0,9,'Contact','/contact/'));
$seq=ppn_sequence(array_reverse($items));
check(count($seq)===5,'only immediate children');
check(array_column($seq,'title')===array('Dining','Buffet','Custom Activation','Chairs','Accessories'),'menu order, not supplied array order');
check(ppn_neighbors($seq,'/dining/')['next']['title']==='Buffet','dining next buffet');
check(ppn_neighbors($seq,'/buffet/')['next']['title']==='Custom Activation','buffet next custom');
check(ppn_neighbors($seq,'/dining/')['previous']['title']==='Accessories','previous loops');
check(ppn_neighbors($seq,'/accessories/')['next']['title']==='Dining','next loops');
check(ppn_neighbors($seq,'/cover/')===array(),'leaf excluded');
check(ppn_neighbors($seq,'/contact/')===array(),'unrelated excluded');
check(ppn_neighbors($seq,'/product/theportarechair/')['previous']['title']==='Custom Activation','exact new chairs URL');
check(ppn_sequence(false)===array(),'missing menu');
check(ppn_sequence(array())===array(),'empty menu');
check(ppn_neighbors(array(),'/dining/')===array(),'no links');
check(ppn_neighbors(array($seq[0]),'/dining/')===array(),'one item no navigation');
foreach(array('https://foreign.test/dining/','javascript:alert(1)','//foreign.test/dining/','/dining/#section','/dining/?x=1','#','/','https://user:pass@portare.up.railway.app/dining/') as $bad) { check(ppn_path($bad)==='', 'reject unsafe/section URL'); }
check(ppn_path('/product/theportarechair')==='/product/theportarechair/','slash normalization');
check(ppn_path('https://portare.up.railway.app/product/theportarechair/')==='/product/theportarechair/','absolute local URL');
$items[]=item(10,1,10,'Duplicate','/dining/');check(count(ppn_sequence($items))===5,'dedupe');
$items[]=item(11,0,11,'Products','#');check(ppn_sequence($items)===array(),'ambiguous root fails closed');
echo "PASS $count PHP assertions\n";
