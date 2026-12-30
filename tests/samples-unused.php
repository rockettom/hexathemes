<?php
// Run: wp eval-file tests/samples-unused.php  (a throw-away site with HexaThemes active). Prints "(bad)" lines when a published preview loses its photos.
use HexaThemes\Samples;
$ids=array(); $upload=wp_upload_dir();
foreach(array('keepme','dropme','partkeep') as $n){
  $f=$upload['path']."/$n.png"; file_put_contents($f, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
  $a=wp_insert_attachment(array('post_mime_type'=>'image/png','post_title'=>$n,'post_status'=>'inherit'),$f);
  update_post_meta($a,'_hexathemes_sample','1'); $ids[$n]=$a; }
$pub=wp_insert_post(array('post_type'=>'page','post_status'=>'publish','post_title'=>'pub preview','post_content'=>'<img src="x/keepme.png">'));
update_post_meta($pub,'_hexathemes_preview','1');
$dr=wp_insert_post(array('post_type'=>'page','post_status'=>'draft','post_title'=>'draft preview','post_content'=>'<img src="x/dropme.png">'));
update_post_meta($dr,'_hexathemes_preview','1');
$part=wp_insert_post(array('post_type'=>'post','post_status'=>'publish','post_title'=>'part','post_content'=>'<img src="x/partkeep.png">'));
$un=Samples::unused();
echo 'keepme '.(in_array($ids['keepme'],$un)?'DELETABLE(bad)':'kept(ok)')."\n";
echo 'dropme '.(in_array($ids['dropme'],$un)?'deletable(ok)':'KEPT(bad)')."\n";
echo 'partkeep '.(in_array($ids['partkeep'],$un)?'DELETABLE(bad)':'kept(ok)')."\n";
foreach($ids as $a) wp_delete_attachment($a,true); foreach(array($pub,$dr,$part) as $p) wp_delete_post($p,true);
